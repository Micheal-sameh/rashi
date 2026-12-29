#!/bin/bash

# Deploy script for the live (Linux) server
# Usage:
#   ./deploy.sh            # code-only deploy (no image rebuild)
#   ./deploy.sh --rebuild  # also rebuild the PHP image (use when docker/php/Dockerfile changed)
#   ./deploy.sh --rollback # switch containers back to the previous image build (code and database are not touched)
#
# Without an argument, DEPLOY_MODE=code|rebuild|rollback does the same (used by craf-deploy.yml).
#
# Every deploy dumps the database BEFORE anything changes and stops if the dump fails.
# The previous git SHA is written to $BACKUP_DIR/deploys.log.
#
# Settings (environment variables, all optional):
#   BACKUP_DIR    where dumps and deploys.log go      (default: $HOME/rashi-backups)
#   KEEP_BACKUPS  number of dumps to keep             (default: 14)
#   BACKUP_IMAGE  image that provides mysqldump       (default: mysql:8)
#   SKIP_BACKUP   "true" to deploy without a dump     (first install only)
#   DEPLOY_SHA    commit to deploy                    (default: latest origin/main)
#   DEPLOY_DIR    project directory                   (default: the folder of this script)
#
# Rolling back code (the previous SHA of each deploy is in deploys.log):
#   Preferred: `git revert` the bad commit on main and let the deploy run.
#   Emergency, on the server:
#     git reset --hard <previous-sha>
#     docker compose up -d
#     docker compose exec -T app composer install --no-dev --optimize-autoloader
#     docker compose exec -T app php artisan optimize
#     docker compose exec -T app php artisan queue:restart
#     docker compose restart reverb
#     npm ci && npm run build
#   The next deploy brings main back, so revert the bad commit there first.
#
# Restoring the database (loses data written since the dump):
#   docker compose exec -T app php artisan down
#   read -rsp 'DB password: ' MYSQL_PWD && export MYSQL_PWD
#   gunzip -c <dump>.sql.gz | docker run --rm -i --network container:rashi -e MYSQL_PWD mysql:8 \
#       mysql -h <DB_HOST from .env> -u <user> <database>
#   unset MYSQL_PWD
#   docker compose exec -T app php artisan up

set -euo pipefail

BRANCH="main"
IMAGE="rashi-php"
APP_CONTAINER="rashi"
KEEP_BUILDS=2

BACKUP_DIR="${BACKUP_DIR:-$HOME/rashi-backups}"
KEEP_BACKUPS="${KEEP_BACKUPS:-14}"
BACKUP_IMAGE="${BACKUP_IMAGE:-mysql:8}"

BACKUP_FILE="none"
CNF=""
PARTIAL=""

cleanup() {
    [[ -z "$CNF" ]] || rm -f "$CNF"
    [[ -z "$PARTIAL" ]] || rm -f "$PARTIAL"
}

# Connection settings come from Laravel inside the app container, so they are exactly
# what `migrate` will use. They go to a private option file, never to the terminal or argv.
write_db_option_file() {
    docker compose exec -T app php -d display_errors=stderr -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $c = $app->make("db")->connection()->getConfig();
        if (! in_array($c["driver"] ?? "", ["mysql", "mariadb"], true)) {
            fwrite(STDERR, "Backup supports MySQL/MariaDB only\n");
            exit(1);
        }
        $q = fn ($v) => "\"".addcslashes((string) $v, "\\\"")."\"";
        echo "# database=", $c["database"], "\n[client]\n";
        echo "host=", $q($c["host"]), "\nport=", (int) $c["port"], "\nprotocol=tcp\n";
        echo "user=", $q($c["username"]), "\npassword=", $q($c["password"]), "\n";
    ' > "$CNF"
}

backup_database() {
    if [[ "${SKIP_BACKUP:-}" == "true" ]]; then
        echo "==> WARNING: SKIP_BACKUP=true, deploying without a database backup"
        return
    fi

    echo "==> Backing up the database"
    chmod 700 "$BACKUP_DIR"

    CNF=$(mktemp)
    write_db_option_file

    local database target
    database=$(sed -n 's/^# database=//p' "$CNF")
    if [[ -z "$database" ]]; then
        echo "Could not read the database settings from the app container; aborting"
        exit 1
    fi

    target="$BACKUP_DIR/rashi-$(date +%Y%m%d%H%M%S).sql.gz"
    PARTIAL="$target.partial"

    # Shares the app container's network, so the database host resolves as it does for the app.
    # --no-tablespaces avoids needing the PROCESS privilege.
    docker run --rm --network "container:$APP_CONTAINER" \
        -v "$CNF:/tmp/client.cnf:ro" \
        "$BACKUP_IMAGE" \
        mysqldump --defaults-extra-file=/tmp/client.cnf \
        --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF \
        "$database" </dev/null | gzip > "$PARTIAL"

    # mysqldump writes this trailer only when it finished
    if ! gzip -dc "$PARTIAL" | tail -n 1 | grep 'Dump completed' >/dev/null; then
        echo "Database dump is incomplete; aborting"
        exit 1
    fi

    mv "$PARTIAL" "$target"
    PARTIAL=""
    rm -f "$CNF"
    CNF=""
    BACKUP_FILE="$target"
    echo "    saved $target"

    ls -1 "$BACKUP_DIR"/rashi-*.sql.gz | sort -r | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm -f --
}

rollback_image() {
    local previous
    previous=$(docker image ls "$IMAGE" --format '{{.Tag}}' | grep -E '^[0-9]{14}$' | sort -r | sed -n 2p)
    if [[ -z "$previous" ]]; then
        echo "No previous build found to roll back to"
        exit 1
    fi
    echo "==> Rolling back to $IMAGE:$previous"
    docker tag "$IMAGE:$previous" "$IMAGE:latest"
    docker compose up -d
    echo "==> Rollback complete (image only; see the header of this script for code and database)"
}

deploy() {
    local rebuild=false option="${1:-}"
    if [[ -z "$option" ]]; then
        case "${DEPLOY_MODE:-code}" in
            code) ;;
            rebuild|rollback) option="--$DEPLOY_MODE" ;;
            *) echo "Unknown DEPLOY_MODE: $DEPLOY_MODE"; exit 1 ;;
        esac
    fi
    case "$option" in
        "") ;;
        --rebuild) rebuild=true ;;
        --rollback) rollback_image; return ;;
        *) echo "Unknown option: $option"; exit 1 ;;
    esac

    if [[ "$(git rev-parse --abbrev-ref HEAD)" != "$BRANCH" ]]; then
        echo "The server checkout is not on $BRANCH; aborting"
        exit 1
    fi

    # Private files while backing up; git and npm output must stay readable by the containers
    local previous_sha old_umask
    old_umask=$(umask)
    umask 077
    mkdir -p "$BACKUP_DIR"
    backup_database
    previous_sha=$(git rev-parse HEAD)
    echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) previous=$previous_sha backup=$BACKUP_FILE" >> "$BACKUP_DIR/deploys.log"
    umask "$old_umask"

    echo "==> Pulling latest code ($BRANCH), previous commit $previous_sha"
    git fetch origin "$BRANCH"
    git merge --ff-only "${DEPLOY_SHA:-origin/$BRANCH}"

    if $rebuild; then
        # Build while the old containers keep serving; downtime is only the swap in `up -d`
        echo "==> Building image"
        docker compose build
        # Also tag the build with a timestamp so older builds stay available for rollback
        docker tag "$IMAGE:latest" "$IMAGE:$(date +%Y%m%d%H%M%S)"
    fi

    # Also starts services that were newly added to docker-compose.yml
    echo "==> Updating containers"
    docker compose up -d

    if $rebuild; then
        echo "==> Keeping last $KEEP_BUILDS builds, removing older ones"
        docker image ls "$IMAGE" --format '{{.Tag}}' \
            | grep -E '^[0-9]{14}$' \
            | sort -r \
            | tail -n +$((KEEP_BUILDS + 1)) \
            | xargs -r -I{} docker rmi "$IMAGE:{}"
        docker image prune -f
        docker builder prune -f --filter until=168h
    fi

    echo "==> Installing Composer dependencies"
    docker compose exec -T app composer install --no-dev --optimize-autoloader --no-interaction

    echo "==> Running migrations"
    docker compose exec -T app php artisan migrate --force

    echo "==> Building frontend assets"
    if command -v npm >/dev/null 2>&1; then
        npm ci
        npm run build
    else
        echo "    WARNING: npm not found on host, skipping asset build (public/build is not in git)"
    fi

    echo "==> Caching config, routes, views"
    docker compose exec -T app php artisan optimize

    echo "==> Checking SSO logout configuration"
    if ! docker compose exec -T app php artisan sso:check-config; then
        echo "    WARNING: revoked SSO users may stay logged in until the above is fixed in .env"
    fi

    echo "==> Restarting background workers"
    # Workers finish their current job, then exit; `restart: unless-stopped` brings them back with new code
    docker compose exec -T app php artisan queue:restart
    docker compose restart reverb

    echo "==> Deploy complete (previous commit: $previous_sha)"
}

# Everything runs from functions and the last line ends with `exit`, so bash has read
# the whole file before the merge above can replace it.
main() {
    cd "${DEPLOY_DIR:-$(dirname "$0")}"
    trap cleanup EXIT

    if command -v flock >/dev/null 2>&1; then
        exec 9> .git/deploy.lock
        flock -n 9 || { echo "Another deploy is running"; exit 1; }
    fi

    deploy "$@"
}

main "$@"; exit
