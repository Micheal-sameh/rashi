# Rashi

Rashi is a competitions and quizzes platform with a points-and-rewards economy. It has two front ends on one Laravel codebase: a Blade **admin dashboard** and a mobile **REST API** (consumed by the Flutter app).

Features: competitions and quizzes (questions, answers, leaderboards), points and rewards, orders, groups/families, bonus/penalty requests with approval, point transfers between users, push and in-app notifications, info videos, social media links, and PDF/Google Drive exports.

## Stack

- Laravel 12, PHP 8.2+, MySQL
- Laravel Sanctum (API tokens) plus rashi refresh tokens
- spatie/laravel-permission (roles) and spatie/laravel-medialibrary (uploads)
- Laravel Reverb (websockets), database queues, scheduler
- Firebase Cloud Messaging (push notifications)
- Google Drive (exports)
- Avarewase SSO (OAuth2 + PKCE) for login
- L5-Swagger for API docs

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# set DB_* in .env, then:
php artisan migrate --seed
npm install && npm run dev   # front-end assets

php artisan serve
php artisan queue:work       # separate terminal
php artisan schedule:work    # separate terminal
php artisan reverb:start     # separate terminal (websockets)
```

### Docker

`docker-compose.yml` defines the services `app` (php-fpm, exposed on `127.0.0.1:1601`), `queue` (`queue:work`), `scheduler` (`schedule:work`) and `reverb` (`reverb:start`, port 8080). The image is built from `docker/php/Dockerfile`; the containers join the external `central_net` network.

```bash
docker compose up -d --build
docker exec rashi php artisan migrate --seed
```

## Roles

Seeded by `RolesAndPermissionSeeder`: `admin` (has `view_all_orders`) and `user`. `UserDatabaseSeeder` creates a super admin with the `admin` role; its password comes from `SEED_ADMIN_PASSWORD` (required in production, otherwise seeding of that user is skipped). The dashboard (`role:admin` routes) is admin-only; the mobile API is used by regular users.

## Authentication

Web admin dashboard:
- **Avarewase SSO** at `/auth/login/avarewase` (callback `/auth/login/avarewase/callback`); only admins are let in.
- **Membership code + password** (`POST /auth/login`) is a dev-only fallback and returns 404 in production.
- All login endpoints are rate limited by the `login` limiter (5 per minute per identifier and IP).

Mobile API (`routes/api.php`, prefix `/api`):
- `POST /api/auth/sso/login`: the only way to log in; exchanges an Avarewase SSO access token for a rashi token (see [FLUTTER_SSO_INTEGRATION.md](FLUTTER_SSO_INTEGRATION.md)).
- `POST /api/auth/refresh`: rotates the refresh token and issues a new access token.
- `POST /api/auth/logout`: revokes the current token (Sanctum).

A user created by first-time SSO login gets the `user` role. Admin rights must be granted manually (assign the `admin` role).

## Key environment variables

See `.env.example` for the full list.

| Variable | Purpose |
|---|---|
| `AVAREWASE_SSO_BASE_URL`, `_CLIENT_ID`, `_CLIENT_SECRET`, `_REDIRECT_URI`, `_SCOPES` | Web SSO client (`config/avarewase-sso.php`) |
| `AVAREWASE_SSO_ALLOWED_AUDIENCES` | Comma-separated client id(s) accepted by `POST /api/auth/sso/login`; must include the mobile client id |
| `AVAREWASE_SSO_LOGOUT_SECRET`, `AVAREWASE_SSO_LOGOUT_WEBHOOK_ENABLED` | Back-channel logout webhook |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` | Websockets |
| `REVERB_ALLOWED_ORIGINS`, `CORS_ALLOWED_ORIGINS` | Allowed origins |
| `FIREBASE_CREDENTIALS` | Path to the FCM service account JSON |
| `QUEUE_CONNECTION` | Queue driver (`database` by default) |
| `SANCTUM_EXPIRATION` | Access token lifetime in minutes (60 default) |
| `REFRESH_TOKEN_EXPIRATION` | Refresh token lifetime in minutes (10080 default) |
| `SESSION_SECURE_COOKIE` | Set `true` behind HTTPS |
| `SEED_ADMIN_PASSWORD` | Password of the seeded admin |
| `SWAGGER_AUTH_USERNAME`, `SWAGGER_AUTH_PASSWORD` | Basic auth for `/api/swagger` (`config/l5-swagger-auth.php`) |

## Testing

Tests run against an isolated MySQL database named `rashi_testing`; `phpunit.xml` forces `DB_DATABASE=rashi_testing`, so the development database is never touched. Create that database first, then:

```bash
composer test
```

`composer lint` / `composer format` run Pint.

## API docs

Swagger UI is served at `/api/swagger` (behind the `swagger.auth` basic-auth middleware). Regenerate the OpenAPI spec and write it to `resources/api-docs/api-docs.json` (served behind the same auth) with:

```bash
php artisan docs:sync
```

## CI and deploy

- `.github/workflows/ci.yml`: on pull requests and pushes to branches other than `ar-sso`, runs Pint and PHPStan (both non-blocking for now; `phpstan-baseline.neon` may be out of date) and `php artisan test` against MySQL 8 (`rashi_testing`).
- `.github/workflows/deploy.yml`: on push to `ar-sso`, runs the CI workflow and, only if it passes, SSHes to the server and runs `deploy.sh`. One deploy runs at a time.
- `deploy.sh`: dumps the database (and stops if that fails), records the previous commit, updates the code, installs dependencies, migrates, builds assets, caches config and restarts the workers.

Server requirements:

- The checkout at `PROJECT_PATH` is on `ar-sso`, and its user can run `git fetch`, `docker` and `docker compose`.
- `mysql:8` can be pulled, and the database user can dump the database. The dump assumes a MySQL 8 server: `BACKUP_IMAGE` can select another MySQL client image, but a MariaDB server needs the `mysqldump` options in `deploy.sh` changed.
- Backups go to `~/rashi-backups` (`BACKUP_DIR`) and the last 14 are kept. They are on the same machine, so copy them elsewhere too. They are only taken on deploy; schedule your own for daily backups.
- GitHub secrets: `SERVER_HOST`, `SERVER_USER`, `SERVER_SSH_KEY`, `PROJECT_PATH`.

Rolling back: the header of `deploy.sh` has the steps for the image, the code (by git SHA, from `~/rashi-backups/deploys.log`) and the database.

Release steps: [docs/DEPLOYMENT_CHECKLIST.md](docs/DEPLOYMENT_CHECKLIST.md). Other guides live in `docs/`.
