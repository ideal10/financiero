# Identidad del personal en financiero

Esta guía explica cómo sabe financiero quién es un usuario del personal: la
tabla heredada `usuarios`, que se está retirando; los servicios de
`App\Identity`, que reemplazan todo acceso directo a ella; y el cambio entre el
inicio de sesión con contraseña de hoy y el inicio de sesión a través de AMS
(OpenID Connect, plan de AMS `docs/plans/ideal10-oauth-sso.md`). La versión en
inglés es [../identity.md](../identity.md).

## Estado

Este trabajo vive en `feature/ams-integration`, la única rama de financiero de
la pila de AMS; su lado en AMS es `feature/ideal10-oauth-sso`.

| Fase | Qué | Estado |
|---|---|---|
| 0 | Inventario de cada consulta a `usuarios` y prueba que impide agregar nuevas | hecha |
| 1 | Núcleo de `App\Identity` en modo heredado: `UserDirectory`, `LoginSession`, `IDENTITY_MODE` | hecha |
| 2 | Los inicios de sesión pasan por los servicios | pendiente |
| 3 | Traslado de las consultas módulo por módulo ([inventario](inventario-tabla-usuarios.md)) | pendiente |
| 4 | Pantallas de administración de usuarios | pendiente |
| 5 | La tabla `user_access` reemplaza a `usuarios` como almacén | pendiente |
| 6 | Inicio de sesión a través de AMS (modo `idp`) | hecha, apagada por defecto ([abajo](#inicio-de-sesión-a-través-de-ams)) |
| 7 | `usuarios` se renombra a `usuarios_retired` y luego se elimina | pendiente |

## Modos

El modo dice cómo inicia sesión el personal y de dónde se leen los usuarios.
Con `TENANCY_ENABLED=true` cada inquilino tiene el suyo, en
`tenants.identity_mode` del registro central
(`Database/Central/2027_01_01_000000`, se aplica con `php central-migrate`);
mientras esa columna esté vacía, y siempre con la tenencia apagada, es
`IDENTITY_MODE` (en `.env` o en el entorno del contenedor).
`App\Identity\IdentityConfig::mode()` es el único lugar que lo decide.

- `legacy` (por defecto si ninguno dice nada): contraseña contra `usuarios`,
  igual que antes.
- `idp`: inicio de sesión a través del proveedor de identidad central de AMS
  (un solo emisor OpenID Connect para todo el ecosistema IDEAL.10, no uno por
  inquilino), y solo a través de él. La página de ingreso va directo al emisor,
  así que quien ya tiene una sesión de IDEAL.10 entra sin pulsar nada, y
  `Auth/Login/loginUser` rechaza toda contraseña (403). No hay formulario de
  respaldo. Los usuarios se siguen leyendo de `usuarios` (hasta la fase 5) y el
  token de AMS dice cuál es. Ver
  [Inicio de sesión a través de AMS](#inicio-de-sesión-a-través-de-ams).

Cualquier otro valor lanza una excepción en vez de usar un valor por defecto,
para que un error de escritura no cambie en silencio cómo inicia sesión la
gente.

### Cambiar el modo

```sh
php identity-configure --tenant=<dominio> --check        # ¿se podría entrar con AMS?
php identity-configure --tenant=<dominio> --mode=idp     # la misma revisión y luego el cambio
php identity-configure --tenant=<dominio> --mode=legacy  # volver a las contraseñas
php identity-configure --tenant=<dominio> --mode=default # lo que diga IDENTITY_MODE
```

`--all` en lugar de `--tenant` lo hace con todos los inquilinos activos: cada
uno tiene su línea, el que falla no detiene a los demás y el código de salida es
1 si alguno falló. Con la tenencia apagada las mismas opciones van sin
`--tenant` y escriben `.env`; si no se puede escribir, o el contenedor ya define
la variable (Coolify), el comando dice qué poner allí.

El cambio rige desde la siguiente petición, sin reiniciar, y las sesiones
abiertas siguen abiertas. Guarde el cliente ([abajo](#un-cliente-por-inquilino))
antes que el modo, en otra ejecución.

La revisión (`App\Identity\Oidc\SignInCheck`) le pregunta al emisor, desde este
servidor, si funcionan la dirección, los relojes, el cliente, su secreto y la
URI de retorno, y si AMS dice qué usuario entra (`financiero_user` en
`claims_supported`). Si falla, `--mode=idp` no cambia nada. No puede saber si el
ID de la entidad es el correcto ni si alguien ya verificó su usuario en AMS:
después de activarlo, entre una vez con una cuenta real.

**Con AMS caído**, `--mode=legacy` devuelve las contraseñas: nunca se comunica
con AMS. Cada persona usa la contraseña que tenía antes. También reemplaza un
modo guardado que nadie conoce, que deja por fuera a todo el inquilino.

## Leer usuarios

El código fuera de `App\Identity` nunca consulta `usuarios`. Las páginas
heredadas usan el directorio de la petición:

```php
use App\Identity\Identity;

$name = Identity::users()->byDocument($cedula)?->displayName ?? '';
```

Las clases nuevas reciben un `App\Identity\UserDirectory` en el constructor y
la página les pasa `Identity::users()`, así las pruebas pueden darles uno falso.

Una consulta que unía `usuarios` para mostrar nombres pasa a dos pasos:
ejecutar la consulta sin la unión y resolver las claves en un solo lote.

```php
$rows = Query::select($db, 'SELECT id, usuario, fecha FROM adm_firma_det WHERE ...', [...]);
$users = Identity::users()->manyByLocalIds(array_map(intval(...), array_column($rows, 'usuario')));
foreach ($rows as &$row) {
    $row['nombre_usuario'] = $users[(int) $row['usuario']]->displayName ?? '';
}
```

`manyByDocuments()` y `manyByUsernames()` hacen lo mismo para las tablas que
guardan `cc_usu` o `usu_usu`. Sus resultados usan como clave el valor tal como
se pidió; los documentos numéricos quedan como claves enteras (así funciona
PHP), y `$users[$cedula]` los sigue encontrando.

### `User` y las columnas de `usuarios`

| `User` | `usuarios` | Notas |
|---|---|---|
| `localId` | `id_usu` | Sigue siendo la clave en ambos modos: la guardan `usuarios_privilegios`, `modulo_rol.usuario_id`, `adm_firma_det.usuario` y `$_SESSION['idusuario']`. |
| `sub` | — | Sujeto de AMS: el ULID de la cuenta central en AMS. Siempre null: el ingreso resuelve el usuario por `id_usu`. |
| `document` | `cc_usu` | No es único, ver abajo. |
| `username` | `usu_usu` | Único. |
| `displayName` | `nom_usu` | |
| `email` | `correo` | Null si está vacío. |
| `photo` | `foto_usu` | Nombre del archivo en el disco de cargas; null si está vacío. |
| `roleId`, `roleName` | `id_rol`, `roles.nom_rol` | `roleName` es null si el rol fue eliminado. |
| `active` | `est_usu` | Solo `'1'` es activo. |
| — | `pass_usu` | Nunca sale del inicio de sesión. |

## Contrato de la sesión

`App\Identity\LoginSession::values()` devuelve las claves de `$_SESSION` que
recibe un usuario con sesión iniciada: las mismas, con los mismos tipos de
valor, que escribía `Modelos/Auth/LoginModel.php::sessionLogin()`, porque unos
1.150 archivos heredados las leen. Los valores que venían de la base de datos
son cadenas (PDO los convertía), salvo `idusuario`.

| Clave | Valor | Tipo |
|---|---|---|
| `id` | `id_usu` | cadena |
| `info` | `nombre`, `estado`, `id`, `id_rol`, `documento`, `usuario`, `foto` (`usuario_defecto.png` si no tiene), `correo`, `rol` | arreglo de cadenas |
| `vigencia` | vigencia actual | entero |
| `usuario` | `nom_usu` | cadena |
| `perfil` | `roles.nom_rol` | cadena |
| `idusuario` | `id_usu` | entero |
| `nickusu` | `usu_usu` | cadena |
| `cedulausu` | `cc_usu` | cadena |
| `correousu` | `correo` | cadena |
| `nivel` | `id_rol` | cadena |
| `fotousuario` | URL de cargas de `informacion/fotos_usuarios/<foto>` | cadena |
| `prcrear`, `preditar`, `prdesactivar`, `preliminar` | siempre `1` | entero |

Quien llama sigue fijando `login`, las claves de formato numérico de
`dominios` (`spdecimal`, `spmillares`, `ndecimales`), los permisos
(`getPermisos()`) y el registro de acceso (`setLog()`).

## Casos especiales

Lo que hacen hoy el código y los datos, que los servicios conservan o hacen
explícito:

- **Los documentos no son únicos.** `cc_usu` no tiene clave única, y la base
  de datos de desarrollo ya tiene dos usuarios con el mismo documento. Muchas
  tablas heredadas guardan `cc_usu` como "quién lo hizo", así que
  `byDocument()` debe elegir uno: el usuario activo con el menor `id_usu`, si
  no, el inactivo con el menor `id_usu`. Las consultas heredadas tomaban la
  primera fila que devolviera MariaDB.
- **Los documentos se comparaban como números.** Algunas consultas heredadas
  escriben `cc_usu = $cedula` sin comillas, lo que compara numéricamente
  (`'0123'` es igual a `123`). Los servicios comparan como cadenas.
- **Mayúsculas y espacios finales.** La tabla es latin1 con una intercalación
  que no distingue mayúsculas, así que `JPerez` y `jperez ` encuentran a
  `jperez`. El directorio heredado lo conserva.
- **Estados.** `est_usu` es `'1'` (activo), `'0'` (inactivo) y, en la base de
  datos de desarrollo, también `'2'`, cuyo significado no registra ningún
  código; no puede iniciar sesión, así que se trata como inactivo.
- **Los usuarios inactivos se siguen resolviendo.** Las búsquedas devuelven
  usuarios inactivos para que los documentos firmados y las listas de
  auditoría sigan mostrando nombres; revise `User::$active` antes de dejar que
  uno actúe.
- **Roles eliminados.** El inicio de sesión unía `roles` con INNER JOIN, así
  que un usuario cuyo rol se eliminó no podía entrar y desaparecía de las
  listas. El directorio sigue encontrando a esos usuarios, con `roleName` en
  null. Eliminar un rol también eliminaba a sus usuarios (`DELETE FROM
  usuarios WHERE id_rol = …` en `PerfilesModel`), y `UsuariosModel` elimina
  usuarios directamente, lo que deja su `id_usu` huérfano en las columnas de
  auditoría.
- **El superadministrador.** `id_usu = 1` (la cuenta de soporte de Ideal 10,
  documento `900633164`) está oculto para todos los demás en la lista de
  usuarios, puede iniciar sesión aunque la entidad esté suspendida
  (`configbasica.estado` distinto de `S`), y dos migraciones lo fuerzan
  (`updateSuperAdmin()`, `2026_05_12_000018_update_usuario_ideal`).
- **Contraseñas.** `pass_usu` guarda texto plano o un hash SHA-256: el inicio
  de sesión MVC convierte a hash una contraseña en texto plano en el primer
  inicio exitoso. Las credenciales se interpolaban en el SQL.
- **Dos identificadores de sesión.** `$_SESSION['id']` (cadena, fijado por el
  controlador de inicio de sesión) y `$_SESSION['idusuario']` (entero) tienen
  el mismo `id_usu`.
- **Foto por defecto.** Un usuario sin foto recibe `fotousuario` construido
  con `usuario_defecto.png` bajo `informacion/fotos_usuarios/`, no
  `imagenes/usuario_on.png` (la verificación de foto vacía se hacía después de
  poner el valor por defecto). `principal.php` usaba `imagenes/usuario_on.png`.
- **Privilegios desactivados.** El inicio de sesión antiguo de
  `principal.php` todavía lee `usuarios_privilegios`, pero lo ignora: todo
  usuario recibe los cuatro indicadores `pr*` en 1, y `modulo_rol` decide el
  acceso.
- **Multi-tenancy.** Con `TENANCY_ENABLED`, la sesión queda ligada al tenant
  (`App\Tenancy::guardSession()`) y los usuarios se leen de la base de datos de
  ese tenant.

## Inicio de sesión a través de AMS

Modo `idp` con el registro de este despliegue en el emisor de AMS.
AMS imprime los valores cuando un operador registra el Financiero de la
entidad (`php artisan identity:client {entidad}` en AMS):

| Variable | Valor |
|---|---|
| `IDENTITY_ISSUER` | URL del emisor, p. ej. `https://accounts.ideal-10.com` |
| `IDENTITY_CLIENT_ID`, `IDENTITY_CLIENT_SECRET` | El cliente que AMS registró para el Financiero de esta entidad |
| `IDENTITY_REDIRECT_URI` | `{este despliegue}/identity/callback` |
| `IDENTITY_ENTITY_ID` | ULID de la entidad en AMS; `entity.id` del ID token debe coincidir |

Los cuatro últimos se escriben con `php identity-configure --client-id=<id>
--client-secret=<secreto> --redirect-uri=<url> --entity-id=<ulid>`: con la
tenencia apagada reemplaza (o agrega) solo esas cuatro líneas de `.env` y
conserva el resto. Imprime lo que guardó, nunca el secreto. Con la tenencia
activa, ver [Un cliente por inquilino](#un-cliente-por-inquilino).

### Un cliente por inquilino

Con `TENANCY_ENABLED=true` una instalación atiende a varias entidades, y AMS
registra un cliente para cada una. `App\Identity\Oidc\OidcClientConfig` toma
entonces el cliente solo de la fila del inquilino actual en el registro central
`tenants` (con `Tenancy::setting()`): `identity_client_id`,
`identity_client_secret`, `identity_redirect_uri` e `identity_entity_id`. Las
cuatro variables de `.env` no se leen, ni siquiera para una columna vacía: serían
el cliente de otra entidad, cuyo secreto abriría esta. `IDENTITY_ISSUER` (un solo
emisor para todo el ecosistema) sale siempre de `.env`, e `IDENTITY_MODE` es solo
el modo de los inquilinos que no tienen uno propio. Con la tenencia apagada los
cuatro salen de `.env`. Un ajuste que falta se nombra en el error y en el log, y
a la persona se le dice que el ingreso no está configurado.

El cliente de un inquilino se fija con

```sh
php identity-configure --tenant=<dominio> --client-id=<id> \
    --client-secret=<secreto> --redirect-uri=<url> --entity-id=<ulid>
```

`--client-secret=-` lee el secreto de la entrada estándar, para que no quede en
el historial de la consola.

Con la tenencia activa `--tenant` y los cuatro valores son obligatorios, un
dominio desconocido se rechaza y `.env` no se escribe (`App\TenantIdentityClient`
escribe la fila). O bien, con el superadministrador en el host del inquilino,
en la parte "Cliente SSO" de la pantalla "Puente AMS"
(`administracion/sistema/ams-bridge/estado`, acciones `guardar-identidad` y
`revelar-identidad`): el ID del cliente, la URI de retorno y el ID de la
entidad se muestran y se guardan como se escriben,
el secreto se ve oculto hasta que "Mostrar secreto" lo trae, y un secreto en
blanco conserva el guardado. Esa parte no aparece con la tenencia apagada. Como
`db_password`, las columnas se guardan en texto plano.

Flujo (`App\Identity\Oidc`, rutas en `routes/general.php`, controlador
`App\Http\Controllers\Auth\IdentityProviderController`). En modo heredado
`identity/login` cierra la sesión abierta y muestra el formulario de contraseña,
así que "Abrir Financiero" en AMS sirve en ambos modos, e `identity/callback` no
existe.

1. `identity/login` (`OidcSignIn::begin()`): lee el documento de descubrimiento
   del emisor, guarda `state`, `nonce` y el verificador PKCE en
   `$_SESSION['identity_oidc']` (diez minutos, cinco a la vez) y redirige al
   endpoint de autorización con los alcances `openid profile email entity`. Antes
   ejecuta las migraciones pendientes y actualiza el menú
   (`LoginController::updateDatabase()`), como la página de ingreso: quien llega
   desde "Abrir Financiero" nunca pasa por ella.
2. `identity/callback` (`OidcSignIn::complete()`): revisa `state` (un solo
   uso), `iss` (RFC 9207) y `error`, cambia el código en el endpoint de tokens
   (`client_secret_basic` y el verificador) y valida el ID token
   (`IdTokenVerifier`: RS256 con el JWKS del emisor, `iss`, `aud`/`azp`,
   `exp`/`iat` con 60 s de tolerancia, `nonce`, `sub` y `entity.id` igual a
   `IDENTITY_ENTITY_ID`, o al `identity_entity_id` del inquilino).
3. El token dice qué usuario local es (`OidcSignIn::localUser()`). AMS lo sabe
   porque la persona verificó allí su usuario, con su contraseña de Financiero o
   por medio de un operador:
   - `financiero_user: {id, document_hash}`: `usuarios.id_usu` y el SHA-256 de su
     `cc_usu`. Los dos deben coincidir con un usuario activo y con rol, así que
     no entra un id que ahora es de otra persona. Nunca el usuario 1.
   - `support: true`, sin `financiero_user`: el usuario 1, para el personal de
     soporte de IDEAL.10. Cualquier otro valor se rechaza.

   Nada se asocia por correo. Un token sin ninguno de los dos se rechaza, y la
   página lleva a la persona a "Sus entidades" en AMS
   (`IdentityConfig::accountUrl()`) para que verifique su usuario.
   `identity_subjects`, los vínculos por correo de la primera versión, ya no se
   lee ni se escribe.
4. La sesión es la del ingreso con contraseña: la regla de entidad suspendida
   (`configbasica.estado`), `LoginModel::sessionLogin()`, `login` y la marca
   del menú. El ID token queda en `$_SESSION['identity_id_token']`. Antes se borra
   lo que hubiera dejado en este navegador la sesión de otra persona, también
   cuando el ingreso se rechaza o AMS no responde.

   Mientras está abierta, cada solicitud comprueba que el usuario todavía podría
   ingresar (`App\Identity\OpenSession::endIfRevoked()`): al desactivarlo o
   eliminarlo en Usuarios queda fuera en su siguiente clic. En modo legacy una
   sesión abierta sigue abierta, como siempre.
5. `auth/logout` cierra la sesión local y, con ese token, envía el navegador al
   `end_session_endpoint` del emisor, que regresa a `auth/login`. Sin el token
   (una sesión anterior al modo idp) envía solo el id del cliente: si la sesión
   del emisor quedara abierta, `auth/login` volvería a ingresar a la persona.

Los fallos vuelven a `auth/login?sso=failed` con un mensaje
(`$_SESSION['identity_error']`); la causa técnica va al log de errores de PHP.
Cuando AMS no responde (dos segundos para conectar) el mensaje lo dice y pide
llamar a soporte.

En modo idp `auth/login` no tiene pantalla propia: redirige a `identity/login`
(`LoginController::directSignInUrl()`). Financiero no puede leer la cookie de
sesión del emisor, que es de otro host; el emisor la detecta y responde de
inmediato con un código, o muestra la única página de ingreso. Solo
`?sso=failed` muestra una página (`Vistas/Auth/login-idp.php`, con su propio
CSS, sin nombre ni logo de la entidad) y no inicia nada por su cuenta, así que
un fallo no puede quedar en un ciclo. Enlaza "Intentar de nuevo" a
`identity/login`, "Usar otra cuenta" a `identity/login?prompt=login` (el emisor
pregunta quién ingresa aunque haya una sesión abierta) y "¿Olvidó su
contraseña?" a `{IDENTITY_ISSUER}/password/forgot` del emisor
(`IdentityConfig::forgotPasswordUrl()`), donde las personas crean o cambian su
contraseña central por correo. `IdentityConfig::acceptsPasswordLogin()` es la
única verificación: la usan la página y `LoginController::loginUser()`.
No se usa ningún paquete JWT: `RsaJwk` arma la llave PEM a partir del JWK y
ext-openssl verifica.

Lado de AMS: `docs/plans/ideal10-oauth-sso.md` en AMS.

### Qué pregunta AMS sobre los usuarios

Con dos endpoints AMS vincula una cuenta central con su usuario de Financiero.
Funcionan en ambos modos, y su token es el **secreto del cliente** del inquilino
(`identity_client_secret`), no el del puente:

| Endpoint | Responde |
|---|---|
| `GET /api/identity-users?after=&limit=` o `?id=` | Los usuarios en orden de `id_usu`, hasta 500 por página; `next` es dónde empieza la siguiente. Id, documento, usuario, nombre, correo y si hoy podría ingresar. |
| `POST /api/identity-verify` `{username, password}` | `verified` con el usuario, o `not_verified`, siempre igual para un usuario que no existe, una contraseña errada, uno inactivo o el usuario 1. |

Ninguno entrega nunca el usuario 1, la contraseña ni su hash. Verificar no cambia
nada: no abre sesión, no deja registro de acceso y una contraseña en texto plano
queda como estaba. La contraseña se limpia igual que en el formulario de ingreso
(`App\Identity\Legacy\LoginText`).

### Dónde vive `App\Identity`

`App\Identity` se queda en `app/` y no pasa a `modules/`: la identidad es
núcleo técnico compartido por todos los módulos (como `App\Users` y
`App\Audit`), no un dominio de negocio, y [arquitectura](arquitectura.md)
reserva `modules/` para la lógica de negocio. Decidido en el rebase del
2026-12-21.

## Prueba de control e inventario

`tests/Unit/Identity/UserTableGuardTest.php` falla cuando un archivo gana una
consulta a `usuarios`, o pierde una sin que se regenere la lista permitida.
Solo `app/Identity/Legacy/` puede consultar la tabla. Después de pasar una
consulta a los servicios, ejecute

```sh
php tools/identity/user-table-inventory.php --allowlist --docs
```

y confirme la lista permitida y el [inventario](inventario-tabla-usuarios.md)
actualizados. `php tools/identity/user-table-inventory.php` solo imprime cada
consulta con su línea.

## Pruebas

`tests/Unit/Identity/`. `tests/Unit/Http/SignInOverHttpTest.php` pasa por el
controlador frontal con un emisor propio, y
`tests/Unit/Http/IdentityEndpointsTest.php` llama a los dos endpoints.
`LegacyUserDirectoryDatabaseTest` crea una base de
datos desechable en el servidor de `TEST_DB_HOST` (`_PORT`, `_USER`,
`_PASSWORD`) y se omite si no está definido.

El cliente por inquilino: `Oidc/OidcClientConfigTest` (tenencia apagada sin
cambios, el cliente solo de las columnas del inquilino, el emisor de
`.env`), `tests/Unit/TenantIdentityClientTest.php` (las
columnas del registro) y `tests/Unit/IdentityConfigureTest.php` (el comando,
ejecutado como proceso; los casos sin tenencia ejecutan una copia del script en
un directorio temporal para no escribir nunca el `.env` del checkout). Los dos
últimos usan la base desechable de `PROPERTY_TAX_TEST_DB_*`.
