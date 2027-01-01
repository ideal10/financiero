# Terceros

Parametrización > Tesorería > Tercero contribuyente: buscar, crear y editar
los terceros (`terceros`) y sus cuentas bancarias (`teso_cuentas_terceros`).
Reemplaza tres páginas legacy:

| Pantalla | Página legacy | Ruta nueva |
|---|---|---|
| Buscar | `teso-buscaterceros.php` | `/parametrizacion/tesoreria/terceros/buscar` |
| Crear | `teso-terceros.php` | `/parametrizacion/tesoreria/terceros/crear` |
| Editar | `teso-editaterceros.php?id=` | `/parametrizacion/tesoreria/terceros/editar/{id}` |

Usan los permisos de la opción de menú (`opciones.legacy.490`, y la
`opciones.legacy.92` inactiva de Tesorería, antes `teso-buscaterceros`,
ahora la ruta de Buscar; mientras el menú de una base no se sincronice, se
leen bajo el nombre viejo): `r` para buscar, exportar y abrir Editar, `w`
para abrir Crear y crear, `u` para guardar cambios.

Las copias de esta pantalla en otros módulos (`cont-`, `ccp-`, `acti-`,
`inve-`, `trans-` y `serv-terceros*.php`) siguen siendo páginas legacy, pero
leen y guardan con los endpoints de abajo: ver
[Copias en otros módulos](#copias-en-otros-módulos).

## Qué hace

**Buscar.** Un texto que busca en el documento, la razón social o los
nombres, el tipo de tercero (contribuyente, proveedor, empleado) y el estado;
por página (25 a 500 o todos). Columnas: ítem, documento, razón social,
nombre, estado (Activo / Desactivado). Doble clic abre Editar. **Excel**:
todos los terceros que encuentran los filtros (ítem, documento, razón social,
nombre y estado; los desactivados en gris).

**Crear.** Una sola página, con el estilo de los formularios de Presupuesto:

1. *Identificación*: tipo de persona, tipo de documento (los que admite el
   tipo de persona, según `documentopersona`), régimen y documento (solo
   números; al salir del campo dice debajo si ya existe y, si es NIT, calcula
   el dígito de verificación).
2. *Nombres y apellidos* (persona natural) o *Razón social* (jurídica).
3. *Contacto y ubicación*: dirección, departamento, municipio, teléfono,
   celular, página web y e-mail.
4. *Tipo de tercero*: contribuyente, proveedor, empleado; uno o varios.

A la derecha, el resumen con la lista de lo que falta para guardar. Debajo, las
cuentas bancarias: tipo, banco (de los activos) y número; se agregan y se
eliminan. La misma cuenta no se agrega dos veces, y no se guarda con una cuenta
escrita y sin agregar, porque se perdería.

**Editar.** Lo mismo, con tipo de persona, tipo de documento, documento y
dígito de verificación de solo lectura, el estado y las flechas al tercero
anterior y al siguiente. Señala las cuentas viejas que no dejan guardar (banco
inactivo o número que no es solo dígitos). Sin permiso `u` es la pantalla de
ver: todos los datos, sin formulario. El formulario avisa si hay cambios sin
guardar.

## Reglas al guardar

| Regla | Mensaje |
|---|---|
| Sin tipo de persona, régimen, tipo de documento o documento | Por favor, completa los campos de Tipo persona, Regimen, Tipo documento y Documento. |
| Documento con algo distinto de números (crear) | El documento solo puede tener números, sin puntos ni dígito de verificación (hasta 15). |
| Persona natural sin primer nombre o primer apellido | Por favor, completa el campo Primer nombre y Primer apellido. |
| Persona jurídica sin razón social | Por favor, completa el campo Razón social. |
| Sin dirección, departamento o municipio | Por favor, completa los campos Dirección, Departamento y Municipio. |
| Ningún tipo de tercero | Por favor, selecciona al menos un Tipo de tercero. |
| Sin e-mail | El campo E-mail es obligatorio. |
| Documento ya registrado (crear) | El documento digitado ya existe. |
| Tipo de documento que no admite el tipo de persona | El tipo de documento no corresponde al tipo de persona. |
| Municipio de otro departamento | El municipio no pertenece al departamento. |
| Banco inexistente o inactivo | El banco … no existe o está inactivo. |
| Cuenta sin tipo, banco o con número que no es solo dígitos | Cada cuenta bancaria necesita tipo de cuenta, banco y un número de cuenta de hasta 20 dígitos. |
| Texto más largo que su columna | El campo … no puede tener más de … caracteres. |
| Editar un id que no existe | El tercero no existe. |

Crear toma el id máximo más uno y deja el tercero activo (`S`). Una persona
jurídica guarda la razón social (sin nombres); una natural, los nombres (sin
razón social). Editar escribe régimen, nombres, razón social, contacto,
departamento, municipio y tipos, y reemplaza las cuentas bancarias. Cada
acción se audita en `gen_auditoria` (función "Terceros") y en `auditoria`
(con el nombre de la opción de menú).

## Nombre de un tercero

Todos los módulos nombran a un tercero con `TerceroRecord::name()` (PHP) o
`TerceroRecord::nameSql()` (SQL). Antes cada pantalla lo armaba a su manera y
el mismo tercero salía distinto en cada una. El código nuevo los llama; no
arma el nombre por su cuenta.

- **Persona jurídica** (`persona` 1, sea cual sea su `tipodoc`): la razón
  social sin espacios sobrantes. Los nombres del representante no se
  imprimen: `LUIS ROA ACME SAS` → `ACME SAS`.
- **Cualquier otro**: `nombre1 nombre2 apellido1 apellido2` y luego la razón
  social, nombres primero, sin partes vacías y con un solo espacio entre
  ellas. Una persona natural con razón social muestra las dos:
  `MARIA LOPEZ PANADERIA MARIA`.
- **Lo decide `persona`, no el tipo de documento 31**: una persona natural
  con NIT se nombra por sus nombres.
- **Un segundo nombre o apellido NULL o vacío** ya no deja el nombre en
  blanco ni con dos espacios.
- **Nombres primero en todas partes**, también el tesorero de
  [Parámetros de Tesorería](parametros-tesoreria.md) (cambia cuando se
  vuelven a guardar) y las radicaciones, tareas y agenda de MIPG (el nombre se
  arma al leer, así que también cambia en lo ya registrado).
- **Los buscadores siguen filtrando por cada parte** (nombres, apellidos y
  razón social), a propósito: encuentran más de lo que muestra el nombre.

## Dónde vive el código

- Dominio: `modules/Tesoreria/Tercero/` — `TerceroForm` (lo que se publica
  y sus reglas), `CuentaBancariaTercero`, `DigitoVerificacion`,
  `TerceroRecorder` (crear, editar), `TerceroCatalog` (listas),
  `BusquedaTerceroQuery` / `TerceroEncontrado` / `BusquedaTerceroSpreadsheet`,
  `TerceroQuery` (Editar), `AuditoriaTercero`.
- Nombre a mostrar: `TerceroRecord::name()` (PHP) y `TerceroRecord::nameSql()`
  (SQL); ver [Nombre de un tercero](#nombre-de-un-tercero).
- Controlador: `app/Http/Controllers/Parametrizacion/Tesoreria/TercerosController.php`.
- Rutas: `routes/parametrizacion.php`.
- Vistas: `Vistas/Parametrizacion/Tesoreria/Terceros/` (`buscar.php`,
  `crear.php`, `editar.php`, `_formulario.php`).
- Vue: `assets/js/Parametrizacion/Tesoreria/Terceros/` (`terceros_buscar.js`,
  `terceros_formulario.js`).
- Copias en otros módulos: `vue/terceros/js/terceros.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/Tercero/` y
  `tests/Unit/Http/Controllers/Parametrizacion/Tesoreria/TercerosControllerTest.php`
  (qué opción da los permisos).
- Para AMS: `TerceroBridge`, `TerceroRecord`, `TerceroConflict` y
  `api/terceros-save.php`, `api/terceros-records.php`,
  `api/terceros-fingerprints.php` (ver más abajo).

## Endpoints

Todos `POST` bajo `/parametrizacion/tesoreria/terceros/`; responden JSON
`{status, msg, …}` salvo el Excel.

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | tipos de persona, regímenes, tipos de documento, departamentos, municipios, bancos |
| `documento` | `document`, `document_type` | si el documento está libre y el dígito de verificación de un NIT |
| `busqueda` | `text`, `type`, `status`, `per_page`, `page` | filas, total, páginas |
| `excel` | `text`, `type`, `status` | el Excel |
| `datos` | `id` | el tercero con sus cuentas, los ids vecinos y si puede guardar |
| `guardar` / `actualizar` | el formulario (ver `TerceroForm::fromInput()`), `id` al actualizar | `id` al crear |

Todos aceptan además `opcion`: la opción de búsqueda de una copia en otro
módulo (`TercerosController::SCREEN_OPTIONS`). Si el menú del usuario la
tiene, el endpoint revisa los permisos de esa opción y la nombra en la
auditoría; si no, usa los de esta pantalla.

## Copias en otros módulos

Buscar, Crear y Editar de Contabilidad, Presupuesto, Activos, Almacén,
Tránsito y Servicios públicos:

| Módulo | Buscar | Crear | Editar | `opcion` |
|---|---|---|---|---|
| cont | `cont-buscaterceros.php` | `cont-terceros.php` | `cont-editaterceros.php` | `cont-buscaterceros` |
| ccp | `ccp-buscaterceros.php` | `ccp-terceros.php` | `ccp-editaterceros.php` | `ccp-buscaterceros` |
| acti | `acti-buscaterceros.php` | `acti-terceros.php` | `acti-editaterceros.php` | `acti-buscaterceros` |
| inve | `inve-buscaterceros.php` | `inve-terceros.php` | `inve-editaterceros.php` | `inve-buscaterceros` |
| trans | `trans-buscaterceros.php` | `trans-terceros.php` | `trans-editaterceros.php` | `trans-buscaterceros` |
| serv | `serv-tercerosBuscar.php` | `serv-tercerosCrear.php` | `serv-tercerosEditar.php` | `serv-tercerosBuscar` |

Las páginas no cambiaron. Su script, `vue/terceros/js/terceros.js`, llama a
`datos-iniciales`, `documento`, `busqueda` (sin paginar; filtra en el
navegador como antes), `datos`, `guardar` y `actualizar` con la `opcion` del
módulo, y convierte las respuestas a los campos que las páginas usan. El
Excel de Buscar sigue en `tercerosExcel.php`. Se borró su backend propio,
`vue/terceros/model/terceros.php`, que insertaba y actualizaba por su cuenta
y armaba con el documento escrito la SQL de "¿ya existe?".

### Decisiones al guardar

Una sola regla para todas las pantallas que guardan terceros: guardan con
`TerceroForm` y `TerceroRecorder`, igual que Parametrización > Terceros. Lo
que antes estas copias guardaban mal ahora se rechaza con el mensaje de la
tabla de [Reglas al guardar](#reglas-al-guardar), en la misma ventana de error
(Swal):

- **Jurídica sin razón social** y **natural con NIT sin nombres.** La
  validación del navegador comparaba el objeto persona con 1 y nunca se
  cumplía, y con NIT no pedía nombres; quedaban terceros sin nombre. Ahora el
  navegador y el servidor lo piden según el tipo de persona.
- **Texto más largo que su columna.** Antes se cortaba sin aviso (la base
  corre sin modo estricto); ahora dice qué campo y cuántos caracteres admite.
  Estas páginas no tienen `maxlength`.
- **Cuenta en un banco inactivo**, también al editar un tercero que ya la
  tenía: no se guarda hasta quitar esa cuenta. Es lo que ya hacía
  Parametrización > Terceros; guardar una cuenta que no se puede pagar no
  sirve.
- **Municipio de otro departamento**, **ningún tipo de tercero** y
  **documento con puntos**: el navegador no los dejaba pasar, pero un POST
  directo sí.
- **Documento repetido**: responde "El documento digitado ya existe." Antes
  era un error de base de datos sin respuesta (la pantalla quedaba cargando).

Y lo que se guarda distinto, a favor del dato correcto:

- **Una persona natural con NIT guarda su dígito de verificación** (antes
  quedaba vacío); lo calcula el servidor.
- **Quitar la última cuenta bancaria la borra** (antes una lista vacía no se
  guardaba y la cuenta seguía).
- **La auditoría** lleva la función "Terceros" (antes siempre 1), el id del
  tercero al editar (antes siempre 1) y el detalle en JSON de lo guardado o
  cambiado (antes vacío).

**Permisos.** Antes este backend solo pedía sesión. Ahora leer pide `r`,
crear `w` y editar `u` sobre la opción de búsqueda del módulo, lo mismo que
`acti-` y `serv-` ya pedían para abrir Crear y Editar y que Parametrización >
Terceros pide sobre la suya. Un rol que abría Crear en `cont-`, `ccp-`,
`inve-` o `trans-` sin `w` ya no puede guardar ahí.

## Para AMS (partes)

AMS guarda una copia de los terceros en su tabla `parties` (rama
`feature/parties` de AMS). `terceros` sigue siendo la copia principal de los
campos compartidos: AMS escribe aquí primero y luego actualiza su copia con
lo que le responden. Tres endpoints JSON en `api/`, con el mismo token que
los demás (`AMS_INBOUND_TOKEN`) y el sobre del puente
([arquitectura.md](../arquitectura.md#endpoints-json-para-ams-api)); AMS solo los
llama con su función `parties` activa para la entidad y si la salud de este
Financiero informa la capacidad `terceros`. Código: `TerceroBridge` y `TerceroRecord` en
`modules/Tesoreria/Tercero/`.

| Endpoint | Entrada | Salida |
|---|---|---|
| `POST api/terceros-save.php` | `identification_number`, `document_type`, `person_type` (`legal`/`natural`), `tax_regime`, nombres o `business_name`, `address`, `phone`, `mobile_phone`, `email`, `website`, `department_code`, `municipality_code`, `is_taxpayer`; opcionales `expected_fingerprint` y `user_document` | 201 (creado) o 200 (actualizado) `{created, tercero}`; 422 `data.payload_invalid` con el mensaje de la pantalla; 409 `data.conflict` con `tercero` si cambió desde que AMS lo leyó o tiene otro tipo de documento |
| `GET api/terceros-records.php?identification_numbers[]=` | hasta 1000 documentos | `{items: [tercero]}`; los que no existen se omiten |
| `GET api/terceros-fingerprints.php?after=&limit=` | la página anterior (`next_after`), `limit` hasta 1000 (500 por defecto) | `{items: [{identification_number, fingerprint}], next_after}` en orden de documento |

Un `tercero` lleva `financiero_id`, los campos compartidos (documento, tipo
de documento, dígito de verificación, tipo de persona, nombres, razón
social, contacto, departamento, municipio, régimen, contribuyente, activo),
el `name` para mostrar y el `fingerprint`: sha256 de los campos compartidos,
calculado solo aquí. AMS lo compara para saber qué terceros cambiaron.

Lo que AMS envía al guardar y cada respuesta están en el ejemplo del contrato
(`tests/Fixtures/AmsBridge/v1/terceros_save.json`), igual en los dos
repositorios. Guardar no deja nada pendiente: si este Financiero no responde,
AMS no guarda el tercero y se lo dice al funcionario.

Guardar pasa por `TerceroRecorder`, así que aplica las mismas reglas y la
misma limpieza que la pantalla, y audita en `gen_auditoria` con el
documento del usuario de AMS (`AMS` si no viene). Diferencias, cada una con
su prueba (`TerceroBridgeTest`, `TercerosEndpointsTest`):

- un mismo llamado crea o actualiza, por documento;
- al actualizar se parte del tercero guardado: lo que AMS no envía se
  conserva, y siempre se conservan los tipos proveedor y empleado y las
  cuentas bancarias (`TerceroRecorder::update(..., replaceAccounts: false)`);
- no se escribe en `auditoria`, porque AMS no tiene opción de menú;
- a diferencia de `api/terceros.php`, una lectura que falla responde error, no
  una respuesta vacía.

Como la pantalla exige e-mail, dirección y lugar, AMS no puede actualizar un
tercero incompleto (5603 de 7602 en la base local no tienen e-mail) sin
enviar esos datos: recibe el 422 y muestra su mensaje.

## Enlaces viejos

Borrados: `teso-buscaterceros.php`, `teso-terceros.php`,
`teso-editaterceros.php` y, cuando sus copias en otros módulos pasaron a
estos endpoints, `vue/terceros/model/terceros.php`. El menú apunta a Buscar. Los botones "Crear
tercero" y "Editar tercero" de `teso-industria.php`,
`teso-industria_historial.php`, `teso-baseindustria.php` y
`teso-editarbaseindustria.php` abren las rutas nuevas (los de editar pasaban
`?idter=`, que la página legacy no leía: abrían un formulario vacío).

## Cómo se verificó contra la página legacy

En la base local (7602 terceros, 538 cuentas):

- **Búsqueda**: los 7602 terceros, en el mismo orden y con el mismo
  documento, razón social, nombre y estado que la consulta legacy.
- **Abrir y guardar sin cambios** cada tercero, en una transacción
  revertida: 1288 se guardan; 781 quedan idénticos y el resto cambia solo en
  lo que la legacy también reescribía al guardar (la limpieza de nombres,
  razón social y dirección, y los tipos de tercero vacíos que pasan a `0`).
  6314 se rechazan con las mismas reglas de la legacy: 5603 no tienen
  e-mail, 596 no tienen un régimen válido, 56 ningún tipo de tercero, 24 sin
  dirección o lugar, 24 naturales sin nombre o apellido, 1 jurídica sin razón
  social y 10 con una cuenta cuyo número no es solo dígitos. Son datos a
  completar, no un cambio de la pantalla.
- **Dígito de verificación**: igual a la fórmula legacy (800197268 → 4).

Pruebas: 40 en `tests/Unit/Modules/Tesoreria/Tercero/`. El controlador, las
vistas y el Vue se verifican en el navegador.

## Comportamientos conservados

Cada uno con su prueba:

- Nombres, razón social y dirección se guardan como la legacy: `strtoupper`
  (las vocales tildadas minúsculas quedan minúsculas: "josé" → "JOSe"),
  `replaceChar` (sin tildes; "Peña" → "PEnA"; sin comas ni punto y coma) y
  `strClean` ("Cra 5 # 10" queda con dos espacios) (`TerceroRecorderTest`).
- Teléfono, celular, e-mail y página web, tal como se escribieron
  (`TerceroFormTest`).
- Los tipos de tercero se guardan `1`/`0`; el estado nuevo es `S`.
- Editar no cambia tipo de persona, tipo de documento, documento ni dígito
  de verificación.
- La búsqueda lista activos e inactivos, del id más nuevo al más viejo, con
  razón social y nombres en mayúsculas (`TerceroQueriesTest`).

## Diferencias deliberadas

Cada una con su prueba:

- **El servidor valida** lo que antes solo validaba el navegador, y además
  que el régimen, el tipo de documento para el tipo de persona, el municipio
  del departamento y cada banco existan; el id se lee con bloqueo.
- **Nombres o razón social según el tipo de persona.** La legacy no pedía
  nada a una persona natural con NIT (podía quedar sin nombre) y la
  validación de razón social de la jurídica nunca se cumplía.
- **Una persona natural con NIT guarda su dígito de verificación** (la
  legacy lo calculaba en pantalla pero no lo guardaba).
- **Se pueden borrar todas las cuentas bancarias** al editar (la legacy no
  guardaba una lista vacía).
- **La auditoría de la edición lleva el id del tercero** (la legacy
  registraba siempre 1).
- **La búsqueda y el Excel los hace el servidor**, por páginas (la legacy
  cargaba todos los terceros en el navegador y el Excel se armaba con lo que
  el navegador enviaba).
- **Editar se abre con el permiso `r`** y guarda con `u` (la legacy pedía
  `u` solo para abrirla).
- **Teléfono y celular aceptan cualquier texto** (la legacy usaba campos
  numéricos, que no admiten espacios ni el signo +).
