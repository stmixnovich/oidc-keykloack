# PHP8 + Keycloak (OpenID Connect) SSO: IdP + 2 clients (clientA/clientB)

This repository contains a **Keycloak IdP** and two **PHP 8.2** clients that authenticate users via **OpenID Connect (Authorization Code Flow)** and display `userinfo`.

## What's inside

- **Keycloak**: `http://localhost:8080` (via `kc-proxy`)
  - Admin: `admin / admin`
  - Realm: `sso` (imported automatically)
  - User: `demo / demo`
- **clientA**: `http://localhost:8081`
- **clientB**: `http://localhost:8082`

## Running

```bash
docker compose up --build
```

## Testing SSO

1. Open `http://localhost:8081` → click "Login via Keycloak (SSO)" → login: `demo`, password: `demo`.
2. In the same tab/browser, open `http://localhost:8082` → click "Login via Keycloak (SSO)".
   - You will be redirected back **without re-entering login/password** (SSO).

## Important files

- `docker-compose.yml` — Keycloak + Postgres + 2 PHP clients
- `keycloak/realm-import/sso-realm.json` — realm `sso` with `clientA/clientB` and user `demo`
- `clientA/public/*` and `clientB/public/*` — pages:
  - `index.php` — status/profile
  - `login.php` — redirect to Keycloak authorize endpoint
  - `callback.php` — exchange code for token + request `userinfo`
  - `logout.php` — local logout + redirect to Keycloak logout

## Features

- **PKCE** enabled (S256)
- **Refresh token** auto-refresh in `index.php`
- **Custom login theme** (`sso-demo`) in `keycloak/themes/sso-demo/login/*`

