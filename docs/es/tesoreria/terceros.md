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
`inve-`, `trans-` y `serv-terceros*.php`) siguen siendo legacy y usan
`vue/terceros/` y `tercerosExcel.php`, que por eso no se borraron.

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

Crear toma el id máximo más uno y deja el tercero activo (`S`). Una persona
jurídica guarda la razón social (sin nombres); una natural, los nombres (sin
razón social). Editar escribe régimen, nombres, razón social, contacto,
departamento, municipio y tipos, y reemplaza las cuentas bancarias. Cada
acción se audita en `gen_auditoria` (función "Terceros") y en `auditoria`
(con el nombre de la opción de menú).

## Dónde vive el código

- Dominio: `modules/Tesoreria/Tercero/` — `TerceroForm` (lo que se publica
  y sus reglas), `CuentaBancariaTercero`, `DigitoVerificacion`,
  `TerceroRecorder` (crear, editar), `TerceroCatalog` (listas),
  `BusquedaTerceroQuery` / `TerceroEncontrado` / `BusquedaTerceroSpreadsheet`,
  `TerceroQuery` (Editar), `AuditoriaTercero`.
- Controlador: `app/Http/Controllers/Parametrizacion/Tesoreria/TercerosController.php`.
- Rutas: `routes/parametrizacion.php`.
- Vistas: `Vistas/Parametrizacion/Tesoreria/Terceros/` (`buscar.php`,
  `crear.php`, `editar.php`, `_formulario.php`).
- Vue: `assets/js/Parametrizacion/Tesoreria/Terceros/` (`terceros_buscar.js`,
  `terceros_formulario.js`).
- Pruebas: `tests/Unit/Modules/Tesoreria/Tercero/`.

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

## Enlaces viejos

Borrados: `teso-buscaterceros.php`, `teso-terceros.php`,
`teso-editaterceros.php`. El menú apunta a Buscar. Los botones "Crear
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
