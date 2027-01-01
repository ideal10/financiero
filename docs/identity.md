# Staff identity in financiero

This guide covers how financiero knows who a staff user is: the legacy
`usuarios` table being retired, the `App\Identity` services that replace every
direct access to it, and the switch between today's password login and
sign-in through AMS (OpenID Connect, AMS plan
`docs/plans/ideal10-oauth-sso.md`). The Spanish version is
[es/identidad.md](es/identidad.md).

## Status

This work lives on `feature/ams-integration`, the one financiero branch of the
AMS stack; its AMS side is `feature/ideal10-oauth-sso`.

| Phase | What | State |
|---|---|---|
| 0 | Inventory of every `usuarios` query and a guard test against new ones | done |
| 1 | `App\Identity` core in legacy mode: `UserDirectory`, `LoginSession`, `IDENTITY_MODE` | done |
| 2 | Login paths go through the services | pending |
| 3 | Module-by-module move of the queries ([inventory](user-table-inventory.md)) | pending |
| 4 | User administration screens | pending |
| 5 | `user_access` table replaces `usuarios` as the store | pending |
| 6 | Sign-in through AMS (mode `idp`) | done, off by default ([below](#sign-in-through-ams)) |
| 7 | `usuarios` renamed to `usuarios_retired`, then dropped | pending |

## Modes

The mode says how staff sign in and where users are read from. With
`TENANCY_ENABLED=true` each tenant has its own, in `tenants.identity_mode` of
the central registry (`Database/Central/2027_01_01_000000`, applied with
`php central-migrate`); while that column is empty, and always with tenancy off,
it is `IDENTITY_MODE` (`.env` or the container environment).
`App\Identity\IdentityConfig::mode()` is the one place that decides it.

- `legacy` (the default when neither says anything): password login against
  `usuarios`, exactly as before.
- `idp`: sign-in through AMS's central identity provider (one OpenID Connect
  issuer for the whole IDEAL.10 ecosystem, not one per tenant), and only
  through it. The login page goes straight to the issuer, so whoever already
  has an IDEAL.10 session enters without a click, and `Auth/Login/loginUser`
  refuses every password (403). There is no fallback form. Users are still read
  from `usuarios` (until phase 5), and the AMS token says which one it is. See
  [Sign-in through AMS](#sign-in-through-ams).

Any other value throws instead of falling back, so a typo cannot silently
change how people log in.

### Changing the mode

```sh
php identity-configure --tenant=<domain> --check        # could people sign in through AMS?
php identity-configure --tenant=<domain> --mode=idp     # the same check, then the change
php identity-configure --tenant=<domain> --mode=legacy  # back to passwords
php identity-configure --tenant=<domain> --mode=default # whatever IDENTITY_MODE says
```

`--all` instead of `--tenant` does it for every active tenant: each gets its
line, one that fails does not stop the others, and the exit code is 1 if any
did. With tenancy off the same options work without `--tenant` and write
`.env`; where it cannot be written, or the container already sets the variable
(Coolify), the command says what to set there instead.

The change takes effect on the next request, without a restart, and open
sessions stay open. Save the client ([below](#one-client-per-tenant)) before the
mode, in its own run.

The check (`App\Identity\Oidc\SignInCheck`) asks the issuer, from this server,
whether the address, the clocks, the client, its secret and the redirect URI
work, and whether AMS says which user enters (`financiero_user` in
`claims_supported`). `--mode=idp` changes nothing when it fails. It cannot tell
whether the entity id is the right one, nor whether anyone has verified their
user in AMS: sign in once with a real account after turning it on.

**With AMS down**, `--mode=legacy` brings the passwords back: it never contacts
AMS. People use the password they had before. It also replaces a saved mode that
nobody knows, which stops everyone of that tenant.

## Reading users

Code outside `App\Identity` never queries `usuarios`. Legacy pages use the
per-request directory:

```php
use App\Identity\Identity;

$name = Identity::users()->byDocument($cedula)?->displayName ?? '';
```

New classes take an `App\Identity\UserDirectory` in their constructor and the
page passes `Identity::users()`, so tests can hand them a fake.

A query that joined `usuarios` to show names becomes two steps: run the query
without the join, then resolve the keys in one batch.

```php
$rows = Query::select($db, 'SELECT id, usuario, fecha FROM adm_firma_det WHERE ...', [...]);
$users = Identity::users()->manyByLocalIds(array_map(intval(...), array_column($rows, 'usuario')));
foreach ($rows as &$row) {
    $row['nombre_usuario'] = $users[(int) $row['usuario']]->displayName ?? '';
}
```

`manyByDocuments()` and `manyByUsernames()` do the same for tables that store
`cc_usu` or `usu_usu`. Their results are keyed by the value as requested;
numeric documents become int keys (plain PHP), which `$users[$cedula]` still
finds.

### `User` and the `usuarios` columns

| `User` | `usuarios` | Notes |
|---|---|---|
| `localId` | `id_usu` | Stays the key in both modes: `usuarios_privilegios`, `modulo_rol.usuario_id`, `adm_firma_det.usuario` and `$_SESSION['idusuario']` store it. |
| `sub` | — | AMS subject: the ULID of the central AMS account. Always null: the sign-in resolves the user by `id_usu`. |
| `document` | `cc_usu` | Not unique, see below. |
| `username` | `usu_usu` | Unique. |
| `displayName` | `nom_usu` | |
| `email` | `correo` | Null when blank. |
| `photo` | `foto_usu` | File name under the uploads disk; null when blank. |
| `roleId`, `roleName` | `id_rol`, `roles.nom_rol` | `roleName` is null when the role was deleted. |
| `active` | `est_usu` | Only `'1'` is active. |
| — | `pass_usu` | Never leaves the login path. |

## Session contract

`App\Identity\LoginSession::values()` returns the `$_SESSION` keys a signed-in
user gets, the same ones and with the same value types that
`Modelos/Auth/LoginModel.php::sessionLogin()` wrote, because about 1,150 legacy
files read them. Values that came from the database are strings (PDO
stringified them), except `idusuario`.

| Key | Value | Type |
|---|---|---|
| `id` | `id_usu` | string |
| `info` | `nombre`, `estado`, `id`, `id_rol`, `documento`, `usuario`, `foto` (`usuario_defecto.png` when none), `correo`, `rol` | array of strings |
| `vigencia` | current fiscal year | int |
| `usuario` | `nom_usu` | string |
| `perfil` | `roles.nom_rol` | string |
| `idusuario` | `id_usu` | int |
| `nickusu` | `usu_usu` | string |
| `cedulausu` | `cc_usu` | string |
| `correousu` | `correo` | string |
| `nivel` | `id_rol` | string |
| `fotousuario` | uploads URL of `informacion/fotos_usuarios/<photo>` | string |
| `prcrear`, `preditar`, `prdesactivar`, `preliminar` | always `1` | int |

The caller still sets `login`, the number format keys from `dominios`
(`spdecimal`, `spmillares`, `ndecimales`), the permissions (`getPermisos()`)
and the access log (`setLog()`).

## Edge cases

What the code and the data do today, which the services keep or make explicit:

- **Documents are not unique.** `cc_usu` has no unique key, and the dev
  database already has two users sharing a document. Many legacy
  tables store `cc_usu` as "who did it", so `byDocument()` must pick one: the
  active user with the lowest `id_usu`, else the inactive one with the lowest
  `id_usu`. Legacy queries picked whichever row MariaDB returned first.
- **Documents were compared as numbers.** Some legacy queries write
  `cc_usu = $cedula` unquoted, which compares numerically (`'0123'` equals
  `123`). The services compare as strings.
- **Case and trailing spaces.** The table is latin1 with a case-insensitive
  collation, so `JPerez` and `jperez ` find `jperez`. The legacy directory
  keeps that.
- **States.** `est_usu` is `'1'` (active), `'0'` (inactive) and, in the dev
  database, also `'2'`, whose meaning no code records; it cannot log in, so
  it is treated as inactive.
- **Inactive users still resolve.** Lookups return inactive users so signed
  documents and audit lists keep showing names; check `User::$active` before
  letting one act.
- **Deleted roles.** Login joined `roles` with an INNER JOIN, so a user whose
  role was deleted could not log in and vanished from lists. The directory
  still finds such users, with a null `roleName`. Deleting a role also
  deleted its users (`DELETE FROM usuarios WHERE id_rol = …` in
  `PerfilesModel`), and `UsuariosModel` deletes users outright, which leaves
  their `id_usu` dangling in audit columns.
- **The superadmin.** `id_usu = 1` (the Ideal 10 support account, document
  `900633164`) is hidden from every other user in the users list, may log in
  while the entity is suspended (`configbasica.estado` not `S`), and two
  migrations force it (`updateSuperAdmin()`, `2026_05_12_000018_update_usuario_ideal`).
- **Passwords.** `pass_usu` holds plain text or a SHA-256 hash: the MVC login
  hashes a plain password on the first successful login. Credentials were
  interpolated into SQL.
- **Two session ids.** `$_SESSION['id']` (string, set by the login
  controller) and `$_SESSION['idusuario']` (int) hold the same `id_usu`.
- **Default photo.** A user with no photo gets `fotousuario` built from
  `usuario_defecto.png` under `informacion/fotos_usuarios/`, not
  `imagenes/usuario_on.png` (the check for an empty photo ran after the
  default was filled in). `principal.php` used `imagenes/usuario_on.png`.
- **Disabled privileges.** `usuarios_privilegios` is still read by the old
  `principal.php` login but ignored: every user gets the four `pr*` flags set
  to 1, and `modulo_rol` decides access.
- **Tenancy.** With `TENANCY_ENABLED`, the session is bound to the tenant
  (`App\Tenancy::guardSession()`), and users are read from that tenant's DB.

## Sign-in through AMS

Mode `idp` with this deployment's registration on the AMS issuer.
AMS prints the values when an operator registers the entity's Financiero
(`php artisan identity:client {entity}` on AMS):

| Variable | Value |
|---|---|
| `IDENTITY_ISSUER` | The issuer URL, e.g. `https://accounts.ideal-10.com` |
| `IDENTITY_CLIENT_ID`, `IDENTITY_CLIENT_SECRET` | The client AMS registered for this entity's Financiero |
| `IDENTITY_REDIRECT_URI` | `{this deployment}/identity/callback` |
| `IDENTITY_ENTITY_ID` | The AMS entity ULID; the ID token's `entity.id` must match it |

Write the last four with `php identity-configure --client-id=<id>
--client-secret=<secret> --redirect-uri=<url> --entity-id=<ulid>`: with
tenancy off it replaces (or appends) only those four lines of `.env`, keeping
the rest. It prints what it saved, never the secret. With tenancy on, see
[One client per tenant](#one-client-per-tenant).

### One client per tenant

With `TENANCY_ENABLED=true` one installation serves several entities, and AMS
registers a client for each. `App\Identity\Oidc\OidcClientConfig` then takes
the client only from the current tenant's row of the central `tenants` registry
(through `Tenancy::setting()`): `identity_client_id`, `identity_client_secret`,
`identity_redirect_uri` and `identity_entity_id`. The four `.env` variables are
not read, not even for an empty column: they would be the client of another
entity, whose secret would open this one. `IDENTITY_ISSUER` (one issuer for the
whole ecosystem) always comes from `.env`, and `IDENTITY_MODE` is only the mode
of the tenants without one of their own. With tenancy off the four come from
`.env`. A missing setting is named in the error and in the log, and the person
is told that the sign-in is not configured.

A tenant's client is set with

```sh
php identity-configure --tenant=<domain> --client-id=<id> \
    --client-secret=<secret> --redirect-uri=<url> --entity-id=<ulid>
```

`--client-secret=-` reads the secret from standard input, which keeps it out of
the shell history.

With tenancy on `--tenant` and the four values are required, an unknown
domain is refused, and `.env` is not written (`App\TenantIdentityClient`
writes the row). Or, signed in as the superadmin on the tenant's host, in the
"Cliente SSO" part of the "Puente AMS" screen
(`administracion/sistema/ams-bridge/estado`, actions `guardar-identidad` and
`revelar-identidad`): client id, redirect URI and entity id are shown and
saved as typed, the secret is masked
until "Mostrar secreto" fetches it, and a blank secret keeps the saved one.
That part is not shown with tenancy off. Like `db_password`, the columns are
stored in plain text.

Flow (`App\Identity\Oidc`, routes in `routes/general.php`, controller
`App\Http\Controllers\Auth\IdentityProviderController`). In legacy mode
`identity/login` ends the open session and shows the password form, so "Abrir
Financiero" in AMS works in both modes, and `identity/callback` is not found.

1. `identity/login` (`OidcSignIn::begin()`): reads the issuer's discovery
   document, keeps a random `state`, `nonce` and PKCE verifier in
   `$_SESSION['identity_oidc']` (ten minutes, five at a time) and redirects to
   the authorization endpoint with scopes `openid profile email entity`. Before
   that it runs the pending migrations and updates the menu
   (`LoginController::updateDatabase()`), as the login page does: whoever comes
   from "Abrir Financiero" never goes through that page.
2. `identity/callback` (`OidcSignIn::complete()`): checks `state` (one use),
   `iss` (RFC 9207) and `error`, trades the code at the token endpoint
   (`client_secret_basic` plus the verifier), and verifies the ID token
   (`IdTokenVerifier`: RS256 against the issuer's JWKS, `iss`, `aud`/`azp`,
   `exp`/`iat` with 60 s leeway, `nonce`, `sub`, and `entity.id` equal to
   `IDENTITY_ENTITY_ID`, or the tenant's `identity_entity_id`).
3. The token says which local user it is (`OidcSignIn::localUser()`). AMS knows
   it because the person verified their user there, with their Financiero
   password or through an operator:
   - `financiero_user: {id, document_hash}`: `usuarios.id_usu` and the SHA-256 of
     its `cc_usu`. Both must match an active user with a role, so an id that
     now belongs to someone else does not enter. Never user 1.
   - `support: true`, without `financiero_user`: user 1, for the IDEAL.10
     support staff. Any other value is refused.

   Nothing is matched by email. A token with neither is refused, and the page
   sends the person to "Sus entidades" in AMS (`IdentityConfig::accountUrl()`)
   to verify their user. `identity_subjects`, the links by email of the first
   version, is no longer read or written.
4. The session is the password login's: the suspended-entity rule
   (`configbasica.estado`), `LoginModel::sessionLogin()`, `login` and the menu
   timestamp. The ID token is kept in `$_SESSION['identity_id_token']`. Whatever
   another person's session had in this browser is dropped first, also when the
   sign-in is refused or AMS does not answer.

   While it is open, every request checks that the user could still enter
   (`App\Identity\OpenSession::endIfRevoked()`): deactivating or deleting them in
   Usuarios signs them out on their next click. In legacy mode an open session
   stays, as always.
5. `auth/logout` ends the local session and, with that token, sends the
   browser to the issuer's `end_session_endpoint`, which returns to
   `auth/login`. Without the token (a session from before idp mode) it sends
   the client id alone: with the issuer's session left open, `auth/login` would
   sign the person in again.

Failures return to `auth/login?sso=failed` with a Spanish message
(`$_SESSION['identity_error']`); the technical cause goes to the PHP error
log. When AMS does not answer (two seconds to connect) the message says so and
to call support.

In idp mode `auth/login` has no screen of its own: it redirects to
`identity/login` (`LoginController::directSignInUrl()`). Financiero cannot read
the issuer's session cookie, which belongs to another host; the issuer detects
it and answers with a code at once, or shows the one login page. Only
`?sso=failed` shows a page (`Vistas/Auth/login-idp.php`, its own CSS, no entity
name or logo) and starts nothing by itself, so a failure cannot loop. It links
"Intentar de nuevo" to `identity/login`, "Usar otra cuenta" to
`identity/login?prompt=login` (the issuer asks who signs in even with a session
open) and "¿Olvidó su contraseña?" to the issuer's
`{IDENTITY_ISSUER}/password/forgot` (`IdentityConfig::forgotPasswordUrl()`),
where people create or change their central password by mail.
`IdentityConfig::acceptsPasswordLogin()` is the one check: the page and
`LoginController::loginUser()` both use it. No JWT package is used: `RsaJwk`
builds the PEM key from the JWK and ext-openssl verifies.

AMS side: `docs/plans/ideal10-oauth-sso.md` in AMS.

### What AMS asks about the users

Two endpoints let AMS link a central account to its Financiero user. They work
in both modes, and their bearer is the **client secret** of the tenant
(`identity_client_secret`), not the bridge token:

| Endpoint | Answers |
|---|---|
| `GET /api/identity-users?after=&limit=` or `?id=` | The users in order of `id_usu`, up to 500 a page; `next` is where the following page starts. Id, document, username, name, email and whether they could sign in today. |
| `POST /api/identity-verify` `{username, password}` | `verified` with the user, or `not_verified`, always the same for an unknown user, a wrong password, an inactive one or user 1. |

Neither ever gives user 1, the password or its hash. Verifying changes nothing:
no session, no access log, and a plain text password stays as it was. The
password is cleaned as the login form does (`App\Identity\Legacy\LoginText`).

### Where `App\Identity` lives

`App\Identity` stays in `app/` and is not moved to `modules/`: identity is
technical kernel shared by every module (like `App\Users` and `App\Audit`),
not a business domain, and [architecture.md](architecture.md) keeps `modules/`
for business logic. Decided on the 2026-12-21 restack.

## Guard and inventory

`tests/Unit/Identity/UserTableGuardTest.php` fails when a file gains a query on
`usuarios`, or loses one without the allowlist being regenerated. Only
`app/Identity/Legacy/` may query the table. After moving a query behind the
services, run

```sh
php tools/identity/user-table-inventory.php --allowlist --docs
```

and commit the updated allowlist and [inventory](user-table-inventory.md).
`php tools/identity/user-table-inventory.php` alone prints each query with its
line.

## Tests

`tests/Unit/Identity/` (the sign-in through AMS in `Oidc/`, against a fake
issuer with Guzzle's MockHandler). `tests/Unit/Http/SignInOverHttpTest.php` goes
through the front controller with an issuer of its own, and
`tests/Unit/Http/IdentityEndpointsTest.php` calls the two endpoints. `LegacyUserDirectoryDatabaseTest` creates a throwaway
database on the server of `TEST_DB_HOST` (`_PORT`, `_USER`, `_PASSWORD`) and is
skipped when it is not set.

The per-tenant client: `Oidc/OidcClientConfigTest` (tenancy off unchanged,
the client only from the tenant's columns, the issuer from
`.env`), `tests/Unit/TenantIdentityClientTest.php` (the registry columns) and
`tests/Unit/IdentityConfigureTest.php` (the CLI, run as a process; the
tenancy-off cases run a copy of the script in a temporary directory so the
checkout's `.env` is never written). The last two use the
`PROPERTY_TAX_TEST_DB_*` throwaway database.
