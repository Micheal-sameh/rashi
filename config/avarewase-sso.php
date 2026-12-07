<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Avarewase SSO server
    |--------------------------------------------------------------------------
    */
    'base_url' => env('AVAREWASE_SSO_BASE_URL', 'https://auth.avarewase.com'),

    'authorize_path' => '/oauth/authorize',
    'token_path' => '/oauth/token',
    'userinfo_path' => '/api/userinfo',

    /*
    |--------------------------------------------------------------------------
    | OAuth client credentials
    |--------------------------------------------------------------------------
    | Registered via the Avarewase admin panel at /admin/clients.
    */
    'client_id' => env('AVAREWASE_SSO_CLIENT_ID'),
    'client_secret' => env('AVAREWASE_SSO_CLIENT_SECRET'),
    'redirect_uri' => env('AVAREWASE_SSO_REDIRECT_URI'),

    'scopes' => explode(' ', env('AVAREWASE_SSO_SCOPES', 'openid profile email')),

    /*
    |--------------------------------------------------------------------------
    | Accepted access-token audiences (mobile login)
    |--------------------------------------------------------------------------
    | OAuth client IDs whose access tokens POST /api/auth/sso/login will accept
    | (checked against the token's `aud` claim by App\Auth\AvarewaseTokenAudience).
    | Defaults to the rashi mobile app's client ID — public anyway, it ships in
    | the app binary. Comma-separated to allow several (e.g. during a client
    | rotation). Leaving this empty rejects every mobile SSO login.
    */
    'allowed_audiences' => array_filter(array_map('trim', explode(',', env(
        'AVAREWASE_SSO_ALLOWED_AUDIENCES',
        '01a02e99-1ea3-7085-bd1d-a8c2c800ab8a'
    )))),

    /*
    |--------------------------------------------------------------------------
    | HTTP resilience
    |--------------------------------------------------------------------------
    | Applied to every call the package makes to the SSO server (token
    | exchange, userinfo, refresh). No local-login fallback is provided —
    | if the server is unreachable after retries, an
    | Avarewase\SsoClient\Exceptions\AvarewaseConnectionException is thrown.
    */
    'http' => [
        'timeout' => (int) env('AVAREWASE_SSO_HTTP_TIMEOUT', 5),
        'connect_timeout' => (int) env('AVAREWASE_SSO_HTTP_CONNECT_TIMEOUT', 3),
        'retry_times' => (int) env('AVAREWASE_SSO_HTTP_RETRY_TIMES', 2),
        'retry_sleep_ms' => (int) env('AVAREWASE_SSO_HTTP_RETRY_SLEEP_MS', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Local session / guard
    |--------------------------------------------------------------------------
    | The guard name a consuming app should configure in config/auth.php
    | (session driver + eloquent provider). The package logs users into
    | this guard after a successful callback — it does not ship a custom
    | Guard class, it uses Laravel's normal session guard.
    */
    'guard' => env('AVAREWASE_SSO_GUARD', 'web'),

    'user_model' => env('AVAREWASE_SSO_USER_MODEL', 'App\\Models\\User'),

    /*
    |--------------------------------------------------------------------------
    | User provisioning
    |--------------------------------------------------------------------------
    | Class responsible for turning a userinfo payload into a local
    | Authenticatable. Bind your own implementation of
    | Avarewase\SsoClient\Contracts\ProvisionsAvarewaseUsers in your
    | AppServiceProvider to override the default find-or-create behaviour.
    */
    'provisioner' => \App\Auth\RashiAvarewaseUserProvisioner::class,

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    | Disabled: rashi's web dashboard is admin-only, so the login callback
    | needs a role check the package's default controller has no hook for.
    | See App\Http\Controllers\Auth\AvarewaseSsoController and the
    | 'login/avarewase' routes registered in routes/web.php instead. The
    | logout webhook below is independent of this and stays enabled.
    */
    'routes' => [
        'enabled' => env('AVAREWASE_SSO_ROUTES_ENABLED', false),
        'prefix' => 'login/avarewase',
        'middleware' => ['web'],
        'login_name' => 'avarewase.login',
        'callback_name' => 'avarewase.callback',
        'redirect_after_login' => '/home',
    ],

    /*
    |--------------------------------------------------------------------------
    | Back-channel logout webhook
    |--------------------------------------------------------------------------
    | The SSO calls this route when an admin revokes a user's access, so this
    | app can invalidate the local session it created at login time — without
    | it, a revoked SSO token has no effect on an already-logged-in browser
    | session here. Registered outside the 'web' middleware group: this is a
    | server-to-server POST with no cookies/CSRF token, authenticated instead
    | via the signed X-SSO-Signature header (HMAC-SHA256 of the raw JSON body
    | using AVAREWASE_SSO_LOGOUT_SECRET, revealed once in the SSO admin panel
    | when you set this client's "Logout Webhook URL" to this route's URL).
    */
    'logout_webhook' => [
        'enabled' => env('AVAREWASE_SSO_LOGOUT_WEBHOOK_ENABLED', true),
        'path' => env('AVAREWASE_SSO_LOGOUT_WEBHOOK_PATH', 'login/avarewase/logout-webhook'),
        'name' => 'avarewase.logout-webhook',
        'middleware' => ['throttle:30,1'],
        'secret' => env('AVAREWASE_SSO_LOGOUT_SECRET'),
    ],

];
