# Catálogo de cuentas NICSP

Esta guía describe las pantallas del catálogo de cuentas NICSP
(`/contabilidad/recursos/catalogo-cuentas/buscar`, `.../crear` y
`.../ver/{cuenta}`). Ya estaban en Vue. **Buscar** se rehízo para que cargue
más rápido sin cambiar lo que muestra; **Crear** y **Ver** se corrigieron para
crear las cuentas con las reglas de la pantalla legacy
(`cont-cuentasaddnicsp.php`).

Desde el 2026-12-28 las tres usan los paneles de las pantallas nuevas: la ficha del
título, la nota de ayuda, los estados como botones y, en Crear y Ver, el
formulario con el resumen de lo que falta para guardar. Las reglas, los permisos,
las filas y el Excel no cambiaron. Lo que sí cambió al usarlas:

- **Estado** se filtra en el navegador, sin volver a buscar, y cada botón dice
  cuántas cuentas hay. El Excel recibe el estado elegido.
- **Naturaleza** y **Tipo de catálogo** buscan al escogerlos; antes había que
  pulsar Buscar. **Limpiar** vuelve a los filtros de entrada.
- **Excel** lleva los filtros de lo que está en la tabla, no los que se hayan
  escrito sin buscar, y avisa si no hay cuentas.
- **Crear** muestra bajo el número por qué no sirve y lo deja escrito para
  corregirlo; antes lo borraba.
- **Anular** y **Eliminar** están en la barra de botones de Ver; antes eran botones de cada fila de Buscar.
- **Ver** muestra el estado de la cuenta y, sin permiso de actualizar, no
  muestra el formulario.

## Con el stylebook

Buscar, Crear y Ver se dibujan con `@ideal10/stylebook`
([guía](../stylebook.md)): las mismas partes, en el mismo orden, con los mismos
campos, columnas, permisos, direcciones y respuestas del servidor. Cambió la
presentación:

- **Títulos:** "Buscar Cuentas NICSP", "Crear Cuenta NICSP" y, en Ver, "Editar
  Cuenta NICSP" con permiso de actualizar o "Ver Cuenta NICSP" sin él. El número
  de la cuenta es un dato más de la ficha.
- **Buscar por páginas:** de 25 a 1000 cuentas o Todos, y 100 al abrir. Antes la
  tabla agregaba filas al bajar. El servidor sigue respondiendo todas las
  cuentas y las páginas se hacen en el navegador; Excel lleva todas.
- **Avisos y preguntas** con las ventanas de la librería, no con SweetAlert.
- **Anular** y **Eliminar** salen en la barra solo cuando la cuenta los admite,
  como antes: `catalogo_cuentas.js` cambia la lista de botones que envió el
  servidor.

El controlador da los datos a `Vistas/Templates/stylebook.php`. Los programas
son `catalogo_cuentas_buscar.js`, `catalogo_cuentas.js` (Crear y Ver) y
`catalogo_cuentas_comun.js`, en `assets/js/Contabilidad/Recursos/`. Las vistas
PHP de las tres pantallas se borraron.

## Buscar

Lista las cuentas de `cuentasnicsp` con su número, descripción, tipo,
naturaleza y estado, ordenadas por número, en páginas de 100 (o de 25 a 1000,
o Todos).

**Filtros:** número (contiene), nombre (contiene, sin distinguir mayúsculas
ni tildes), naturaleza, estado y tipo de catálogo. Un filtro vacío no
restringe. Enter en los campos de texto busca.

**Tipo de catálogo:**

- **Con auxiliares** (el de entrada): las cuentas auxiliares y las cuentas
  mayores que tienen alguna auxiliar cuyo número empieza por el suyo (o es
  igual). Esa auxiliar puede estar inactiva o no cumplir los filtros: se mira
  todo el catálogo. Los filtros se aplican a las filas que se muestran.
- **Todas:** todas las cuentas con número.

Un doble clic en la fila abre la cuenta en Ver.

**Excel:** las cuentas de la búsqueda actual.

### Por qué era lenta

1. **La consulta de "Con auxiliares"** unía `cuentasnicsp` consigo misma con
   `cn2.cuenta LIKE CONCAT(cn1.cuenta, '%')`, que compara cada cuenta con
   todas las demás, y la corría **dos veces** (las filas y un conteo para una
   paginación que estaba comentada). Con unas 6.000 cuentas eran 1,4 s por
   consulta.
2. **La tabla** dibujaba todas las filas de una vez, y cada botón de fila era
   el componente `app-button`, que trae los ~17 íconos del sistema y oculta
   los que no usa: miles de filas ponían más de cien mil nodos en la página.

### Cómo lo hace ahora

- `CatalogoCuentasRepository::search()` lee el catálogo una vez, con los
  filtros como parámetros de una consulta preparada. En "Con auxiliares" lee
  aparte los números de las cuentas auxiliares, y
  `CatalogoCuentasSelection` arma con ellos el conjunto de sus prefijos y
  busca ahí cada cuenta mayor. Las mayores repetidas salen una vez, como con
  el `DISTINCT` legacy.
- La tabla dibuja solo las cuentas de la página. Las filas ya no tienen botones.
- Los filtros y la búsqueda se piden en paralelo al abrir.

### Qué cambió

Las filas y su orden son los mismos. Cambió lo siguiente:

- **Excel:** antes listaba siempre el catálogo "Con auxiliares" completo, sin
  importar los filtros, en una hoja sin formato. Ahora lista la búsqueda
  actual, con el encabezado de la entidad y su logo, los filtros, la paleta
  del sistema, las mayores en negrilla, las inactivas en gris, el total de
  cuentas, la fila de títulos fija y con filtros, y en horizontal a una
  página de ancho. Usa el Excel de listados común
  (`App\Spreadsheet\ListingSpreadsheet`), igual al de los demás listados. Con los filtros de entrada es la misma
  lista de antes.
- **Anular y Eliminar** exigen en el servidor el permiso de eliminar de la
  opción, como ya lo hacían sus botones.
- **Consultas preparadas:** antes los filtros y el número de cuenta iban
  pegados en el SQL, y Anular comparaba el número sin comillas.
- Los espacios al inicio y al final de los filtros de texto no cuentan.
- **Nuevo** solo sale con el permiso de crear.

## Crear

Al salir del número de cuenta, la pantalla lo revisa y llena la naturaleza y
el tipo. Las reglas (`CuentaNuevaRules`) son las de la pantalla legacy:

- solo dígitos, y que la cuenta no exista;
- el largo debe ser el de un nivel activo de `nivelesctasing` (1, 2, 4, 6 y
  9 posiciones en las bases conocidas);
- desde el segundo nivel, debe existir la cuenta del nivel de arriba;
- las clases 2, 3 y 4 son **crédito**, las demás **débito** (se puede
  cambiar);
- el nivel activo más largo es **Auxiliar**, los demás **Mayor**. El tipo no
  se puede cambiar: lo da el número;
- una cuenta mayor se guarda sin centro de costo ni tercero (`N`), una
  auxiliar con ambos (`S`). Queda activa.

Al guardar, el servidor revisa todo de nuevo (`CatalogoCuentasEditor`) y abre
Ver de la cuenta nueva.

## Ver

Muestra la cuenta y deja cambiar su descripción y su naturaleza; el número y
el tipo no cambian. Guardar exige el permiso de actualizar.

Con el permiso de eliminar (`d`), las cuentas auxiliares tienen en la barra de botones **Anular** (si
están activas: quedan inactivas) y **Eliminar** (no se borra si la usa un
comprobante, `comprobante_det`, o un concepto contable,
`conceptoscontables_det`); al eliminar vuelve a Buscar.

## Aviso de cambios sin guardar

Crear y Ver muestran en el título la etiqueta ámbar "Cambios sin guardar" en
cuanto se escribe algo que se perdería: en Crear, el número o la descripción; en Ver, una
descripción o naturaleza distinta de la guardada. Mientras tanto, el
navegador pide confirmar antes de salir de la página (cerrar, recargar o el
menú). El legacy no avisaba.

## Qué se corrigió en Crear y Ver

- **Cuentas vacías o repetidas:** guardar no revisaba nada en el servidor. Si
  la revisión del número llegaba después de abrir la confirmación de guardar,
  se guardaba una cuenta sin número; también se podía repetir una cuenta.
- **Cuenta mayor del segundo nivel:** una cuenta de 2 dígitos no revisaba que
  existiera la de 1 dígito (la condición miraba los dígitos del nivel, no el
  largo de la cuenta).
- **Centro de costo y tercero:** se guardaban en `S` también en las cuentas
  mayores. En las bases locales quedaron así 31 mayores de `financiero` y
  una de `aguas_castillo`; no se cambiaron.
- **Tipo:** salía de fijar el nivel 5 como auxiliar, y se podía cambiar a
  mano. Ahora sale del nivel activo más largo y no se puede cambiar.
- **Números con letras** (`11a5`) pasaban la revisión si el largo coincidía.
- **Ver con tipo en mayúsculas:** en las bases que guardan `MAYOR` y
  `AUXILIAR` (como `aguas_castillo`) el tipo salía vacío.
- **Descripción:** se le quitaban las tildes, la ñ, las comas, los punto y
  coma y otros caracteres. Ahora se guarda como se escribe (sin espacios
  sobrantes), como ya están muchos nombres del catálogo (2.195 de 6.312 en
  `santa_rosalia_alcal` tienen tilde o ñ).
- **Consultas preparadas:** el número iba pegado en el SQL y al actualizar se
  comparaba sin comillas.
- **Permisos:** crear exige el permiso de crear (`w`) y actualizar el de
  actualizar (`u`) de la opción; antes no se revisaban.

## Auditoría

Crear, actualizar, Anular y Eliminar quedan en la auditoría (Administración ›
Reportes › Auditoría) bajo la función **Catálogo de cuentas NICSP**, con el
número de cuenta como consecutivo (`CatalogoCuentasAudit`):

| Acción | Detalle |
|---|---|
| Crear | La cuenta como quedó: descripción, naturaleza, tipo, centro de costo, tercero y estado. |
| Editar | La cuenta, con "antes → después" en la descripción y la naturaleza. Guardar sin cambios no deja registro. |
| Anular | La cuenta, con el estado "Activo → Inactivo". |
| Eliminar | La cuenta completa como estaba, para poder reconstruirla. Un intento rechazado (cuenta usada) no deja registro. |

El registro se escribe en la misma transacción que el cambio: si no se puede
escribir, el cambio se deshace y la pantalla muestra el error. Antes ninguna de
estas acciones quedaba registrada.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/CatalogoCuentas/`) cubren la selección sin
base de datos (mayores con y sin auxiliares, número igual, `AUXILIAR` en
mayúsculas, repetidas), los filtros, el Excel y, sobre una base desechable,
la búsqueda contra la consulta legacy tal cual con doce combinaciones de
filtros, Anular y Eliminar.

Crear y Ver tienen sus tests en `NewAccountRulesTest` (sin base: cada regla
y cada mensaje) y `ChartOfAccountsEditorTest` (base desechable: creación de
mayores y auxiliares, revisión al guardar, actualización, tipo en
mayúsculas, el registro de auditoría de cada acción y que el cambio se
deshace si la auditoría falla). `ChartOfAccountsAuditTest` revisa el
detalle de cada registro.

Además se comparó la consulta legacy con la clase nueva en las seis bases
locales (de 782 a 6.312 cuentas), con cinco búsquedas por base: las mismas
filas en todos los casos. La búsqueda de entrada bajó de 0,7–1,4 s por
consulta (dos por búsqueda) a 0,03–0,05 s.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Búsqueda, acciones y lectura/escritura | `modules/Contabilidad/CatalogoCuentas/CatalogoCuentasRepository.php` |
| Crear, actualizar, Anular y Eliminar | `modules/Contabilidad/CatalogoCuentas/CatalogoCuentasEditor.php`, `CuentaNuevaRules.php`, `NivelCuenta.php`, `InvalidCuenta.php` |
| Auditoría | `modules/Contabilidad/CatalogoCuentas/CatalogoCuentasAudit.php` |
| Catálogo con auxiliares | `modules/Contabilidad/CatalogoCuentas/CatalogoCuentasSelection.php` |
| Filtros | `modules/Contabilidad/CatalogoCuentas/CatalogoCuentasFilters.php` |
| Excel | `modules/Contabilidad/CatalogoCuentas/CatalogoCuentasSpreadsheet.php` |
| Controlador | `app/Http/Controllers/Contabilidad/Recursos/CatalogoCuentasController.php` |
| Página | `Vistas/Templates/stylebook.php` (la de todas las pantallas del stylebook) |
| Vue | `assets/js/Contabilidad/Recursos/catalogo_cuentas_buscar.js` (Buscar), `catalogo_cuentas.js` (Crear y Ver) y `catalogo_cuentas_comun.js`, sobre `assets/js/stylebook/index.js` |
| Tests | `tests/Unit/Modules/Contabilidad/CatalogoCuentas/` |

Quedaron retirados (con nota `RETIRED`, sin borrar) `CatalogoCuentasModel`
y la vista `catalogo-cuentas-excel-buscar.php`.
