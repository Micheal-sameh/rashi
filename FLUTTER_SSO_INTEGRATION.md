# Flutter App: Login via Avarewase SSO

How the rashi Flutter app authenticates through the Avarewase SSO and gets a
rashi API token to use for everything else.

## Architecture

```
Flutter app ──(1. PKCE)──► auth.avarewase.com (SSO)
     │                            │
     │◄──(2. access_token)────────┘
     │
     ▼
POST rashiwrafi.avarewase.com/api/auth/sso/login   { access_token }
     │
     ▼
rashi backend validates the token against the SSO, provisions/updates
the User (+ stage + groups), returns its own Sanctum token
     │
     ▼
Flutter stores that Sanctum token, uses it as Bearer for every other
rashi API call from then on
```

The mobile app never talks to rashi with the SSO's token directly — it
trades the SSO token for a rashi-issued one, once, at login.

## 1. Register a mobile OAuth client on the SSO

Needs its own client, separate from the web admin one — public (no secret,
since a compiled app can't keep one), PKCE-only, with a custom URI scheme
redirect instead of an https one:

| Field | Value |
|---|---|
| Grant Type | Authorization Code (PKCE) |
| Public client | yes (no secret issued) |
| Redirect URI | e.g. `com.avarewase.rashi://oauth/callback` |
| Scopes | `openid profile email` |

Registered via `OAuthClientService::registerClient()` on the SSO admin (same
mechanism used for the web client) — the redirect URI must match exactly
whatever scheme the app is built with.

## 2. Flutter side: do the PKCE flow against the SSO

Use [`flutter_appauth`](https://pub.dev/packages/flutter_appauth) — it
handles PKCE generation, opens the system browser/Custom Tab, and catches
the redirect:

```dart
final appAuth = FlutterAppAuth();

final result = await appAuth.authorizeAndExchangeCode(
  AuthorizationTokenRequest(
    ssoClientId,                          // the public client_id from step 1
    'com.avarewase.rashi://oauth/callback',
    issuer: null,
    serviceConfiguration: AuthorizationServiceConfiguration(
      authorizationEndpoint: 'https://auth.avarewase.com/oauth/authorize',
      tokenEndpoint: 'https://auth.avarewase.com/oauth/token',
    ),
    scopes: ['openid', 'profile', 'email'],
  ),
);

final ssoAccessToken = result.accessToken;
```

This never touches rashi — it's purely the app talking to the SSO.
`flutter_appauth` does PKCE (`code_challenge`/`code_verifier`) for you
automatically for a public client.

## 3. Exchange the SSO token for a rashi token

```dart
final response = await http.post(
  Uri.parse('https://rashiwrafi.avarewase.com/api/auth/sso/login'),
  headers: {'Accept': 'application/json'},
  body: {
    'access_token': ssoAccessToken,   // required, string, max 4096 chars
    'fcm_token': fcmToken,            // optional, registers the device for push notifications
    'device_type': 'android',         // optional: ios | android | web
    'imei': deviceId,                 // optional device identifier (max 255)
  },
);
```

Success response:

```json
{
  "status_code": 200,
  "message": "...",
  "data": {
    "token": "<sanctum access token>",
    "refresh_token": "<rashi refresh token>",
    "user": {
      "id": 1, "name": "...", "email": "...", "membership_code": "...",
      "phone": "...", "score": 0, "points": 0, "role": "user",
      "groups": [{ "id": 2, "name": "..." }],
      "stage": { "id": 1, "name": "...", "code": "..." },
      "profile_image": "https://..."
    }
  },
  "additional_data": null
}
```

That's `POST /api/auth/sso/login`
(`app/Http/Controllers/Api/SsoAuthController.php`) — it validates the SSO
token via `/api/userinfo`, checks the token's audience, runs it through
`RashiAvarewaseUserProvisioner` (matches/creates the user, syncs stage +
groups), and returns the token pair via `IssuesSanctumTokens`
(`app/Traits/IssuesSanctumTokens.php`).

Error responses are `{ "status_code": <code>, "message": "..." }`:

| Status | Meaning |
|---|---|
| 401 | SSO token rejected, or its audience is not an allowed client |
| 422 | Provisioning failed (e.g. no `membership_code`, or request validation) |
| 503 | SSO server unreachable |
| 429 | Rate limited |

The route uses `throttle:login`: 5 attempts per minute per IP (plus
identifier, when sent).

**Server config that must match**: the backend env
`AVAREWASE_SSO_ALLOWED_AUDIENCES` (comma-separated) must contain the mobile
client id from step 1. If it doesn't, every SSO login returns 401.

## 4. Use the rashi token for everything else

```dart
headers: {'Authorization': 'Bearer $rashiToken'}
```

No change to any other endpoint. QR-code login (`POST /api/auth/login`) has
been removed; SSO is the only way to log in.

## Things to plan for

- **Expiry and refresh**: the Sanctum access token expires after
  `sanctum.expiration` minutes (60 by default; set in
  `IssuesSanctumTokens::generateToken`). Login also returns a `refresh_token`
  (valid `REFRESH_TOKEN_EXPIRATION` minutes, 7 days by default). On a 401,
  call `POST /api/auth/refresh` with `{ "refresh_token": "..." }`; it returns
  `data.token` and a new `data.refresh_token` (the old one is rotated out, so
  always store the new one). Same `throttle:login` limit. If refresh itself
  fails with 401, redo the SSO flow (AppAuth caches the SSO refresh token, so
  no new browser prompt is needed) and call `/api/auth/sso/login` again.
- **Logout**: calling rashi's `POST /api/auth/logout` only revokes the
  rashi Sanctum token — it doesn't touch the SSO session. To also end the
  SSO side, call `appAuth.endSession(...)` against `auth.avarewase.com`.
- **Membership code requirement**: the provisioner throws a 422 if the SSO
  identity has no `membership_code` and no existing local match — same
  constraint as the web flow, since rashi keys everything off it.
