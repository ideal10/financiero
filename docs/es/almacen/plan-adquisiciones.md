# Plan anual de adquisiciones (PAA): buscar, crear y visualizar

Almacén › Movimientos › Plan anual de adquisiciones › Catálogo de plan anual de
adquisiciones. Un registro de `contraplancompras` a la vez; para muchos, el
[cargue masivo](cargue-paa.md).

Reemplaza a `plan-plancomprasbuscar.php`, `plan-planAnualCompras.php` y
`plan-planAnualComprasEditar.php`, que se eliminaron con `planeacion/paa/` y
`planeacion/planCompras/{crear,editar}/`.

## Qué hace

- **Buscar**: los PAA de una vigencia, por código o descripción, modalidad,
  fuente, responsable y estado. Muestra activos o anulados, nunca juntos, para
  que los totales tengan sentido. El **Excel** y el **PDF** llevan todos los
  resultados del filtro, no solo la página visible. El doble clic en una fila abre
  Visualizar.
- **Crear**: pide los datos y por lo menos un código UNSPSC. El número se asigna
  al guardar: el mayor de la vigencia más uno, contando los anulados. El
  buscador de códigos trae clases (`tipo` 4, terminadas en 00) y productos (`tipo` 5).
- **Visualizar**: los datos, lo que usa el PAA y su constancia. Si nada lo usa,
  se puede modificar o anular. Para modificarlo hay que escribir el motivo.
- **Constancia** (PDF): confirma que el PAA está creado en el sistema, con sus
  datos y valores. No es un certificado ni reserva saldo, y así lo dice. La firman
  quienes firman el certificado de PAA en la fecha de impresión. No queda en los
  documentos firmados.

## Reglas

- Las del [cargue masivo](cargue-paa.md): modalidad, fuente y códigos del
  catálogo, valores mayores que cero, el de la vigencia no mayor que el total, y
  vigencias futuras coherentes con su estado.
- **PAA repetido** (misma descripción y mismo valor en la vigencia): se guarda
  solo si el usuario lo confirma.
- **En uso**: tiene certificados sin anular o solicitudes en trámite. No se
  modifica ni se anula aquí; se cambia con una
  [solicitud de modificación](solicitudes-paa.md). Vuelve a ser editable si se
  anulan todos.
- **Motivo de la edición**: obligatorio al modificar, hasta 300 caracteres. Sin él
  el servidor rechaza el cambio. Queda en la auditoría junto a lo que cambió; no se
  guarda en `contraplancompras`.
- Las **solicitudes de CDP** no se muestran ni bloquean, por ahora: esa validación
  pasaría a la aprobación del certificado.
- Un PAA **anulado** o de una **vigencia bloqueada** tampoco cambia.
- El **responsable** se guarda como `NOMBRE-CARGO` en `contacto_respon`. Se separa
  en el primer guion.
- La auditoría guarda los datos al crear, solo lo que cambió al modificar y el
  cambio de estado al anular.

## Diferencias con las pantallas anteriores

- El uso se revisaba en las solicitudes de CDP (comparando el código del PAA con
  `plan_solicitud_cdp.id_paa`, que guarda el `id`); ahora, en los certificados.
- Un PAA en uso se podía modificar.
- Modificar no pedía un motivo.
- «Eliminar» ahora es «Anular», solo desde Visualizar y no desde Buscar, y los
  anulados se pueden consultar.
- Al editar se perdía lo que seguía a un segundo guion del responsable.
- El cargo es opcional, como en el cargue masivo.
- La vigencia se elige al crear; antes era la del usuario. Al buscar, la inicial
  es el año actual.
- `<`, `>` y el número recorren los PAA de la misma vigencia; antes, los de todas.
- Permisos y reglas se validan en el servidor, y todo queda en la auditoría.

Se conserva: el orden por registro, las columnas y los formatos de Excel y PDF, y
las fechas de creación e inicio libres.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Consulta | `PaaRepository`, `PaaSearch`, `Paa`, `UsoPaa` en `modules/Almacen/Adquisiciones/` |
| Guardado | `RegistroPaaRecorder`, `DatosPaa`, `PaaStore` (compartido con el cargue masivo) |
| Documentos | `ConstanciaPaaPdf`, `ListadoPaaPdf`, `ListadoPaaSpreadsheet` |
| Controlador | `app/Http/Controllers/Almacen/Movimientos/PlanAdquisicionesController.php` |
| Rutas | `routes/almacen.php` |
| Pantallas | `assets/js/Almacen/Movimientos/PlanAdquisiciones/`, con la librería ([stylebook](../stylebook.md)): `buscar.js`, `crear.js` y `ver.js`; el formulario, los códigos y los datos (`formulario_paa.js`, `codigos_paa.js`, `datos_paa.js`) se comparten con las solicitudes |
| Pruebas | `tests/Unit/Modules/Almacen/Adquisiciones/` |

Rutas, bajo `almacen/movimientos/plan-adquisiciones/`: `buscar`, `crear` y
`ver/{id}` (el `id`, no el número); y por POST `busqueda`,
`datos-iniciales`, `productos`, `datos`, `numero`, `guardar`, `anular`, `excel`,
`pdf-listado` y `constancia`.

Un rol sin permiso en la opción nueva usa el que tenga en la anterior
(`plan-menuPlanAnualAdquisiciones`).

## Lo que sigue en las pantallas legacy

`plan-listadoPlanCompras.php` (Planeación) usa
`planeacion/planCompras/buscar/`, `plan-plancompraspdf.php` y
`plan-plancomprasexcel.php`.

Las páginas `contra-plancompras*` (crear, buscar, editar, reporte y sus PDF y
Excel) se eliminaron: cambiaban el PAA sin motivo, sin revisar su uso y sin
auditoría. La migración `2026_12_23_000109` oculta la opción «Reporte Plan de
Compras» que abría una de ellas; sus permisos no pasan al catálogo, donde también
se edita y se anula.

## Cómo se verificó

En el navegador, sobre una copia de la base de desarrollo: los 170 PAA de la
vigencia 2026 y sus dos totales iguales a los de la tabla; crear, editar y
anular con su registro de auditoría; el aviso de PAA repetido; el rechazo al
modificar o anular uno en uso y a un rol sin permiso; la constancia de un PAA
activo y de uno anulado. Las reglas tienen pruebas automáticas.
