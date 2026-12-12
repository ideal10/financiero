# Catálogo de cuentas NICSP › Buscar

Esta guía describe la pantalla **Buscar** del catálogo de cuentas NICSP
(`/contabilidad/recursos/catalogo-cuentas/buscar`). Ya estaba en Vue; se
rehízo para que **cargue más rápido sin cambiar lo que muestra**. Crear y Ver
siguen como estaban (`catalogo_cuentas.js` y `CatalogoCuentasModel`).

## Qué hace

Lista las cuentas de `cuentasnicsp` con su número, descripción, tipo,
naturaleza y estado, ordenadas por número. Sin paginación, como antes.

**Filtros:** número (contiene), nombre (contiene, sin distinguir mayúsculas
ni tildes), naturaleza, estado y tipo de catálogo. Un filtro vacío no
restringe. Enter en los campos de texto busca.

**Tipo de catálogo:**

- **Con auxiliares** (el de entrada): las cuentas auxiliares y las cuentas
  mayores que tienen alguna auxiliar cuyo número empieza por el suyo (o es
  igual). Esa auxiliar puede estar inactiva o no cumplir los filtros: se mira
  todo el catálogo. Los filtros se aplican a las filas que se muestran.
- **Todas:** todas las cuentas con número.

**Acciones de cada fila:** doble clic o Editar abren Ver. Con el permiso de
eliminar (`d`) salen Anular (auxiliares activas: quedan inactivas) y
Eliminar (auxiliares: no se borra si la usa un comprobante,
`comprobante_det`, o un concepto contable, `conceptoscontables_det`).

**Excel:** las cuentas de la búsqueda actual.

## Por qué era lenta

1. **La consulta de "Con auxiliares"** unía `cuentasnicsp` consigo misma con
   `cn2.cuenta LIKE CONCAT(cn1.cuenta, '%')`, que compara cada cuenta con
   todas las demás, y la corría **dos veces** (las filas y un conteo para una
   paginación que estaba comentada). Con unas 6.000 cuentas eran 1,4 s por
   consulta.
2. **La tabla** dibujaba todas las filas de una vez, y cada botón de fila era
   el componente `app-button`, que trae los ~17 íconos del sistema y oculta
   los que no usa: miles de filas ponían más de cien mil nodos en la página.

## Cómo lo hace ahora

- `ChartOfAccountsRepository::search()` lee el catálogo una vez, con los
  filtros como parámetros de una consulta preparada. En "Con auxiliares" lee
  aparte los números de las cuentas auxiliares, y
  `ChartOfAccountsSelection` arma con ellos el conjunto de sus prefijos y
  busca ahí cada cuenta mayor. Las mayores repetidas salen una vez, como con
  el `DISTINCT` legacy.
- La tabla dibuja 200 filas y agrega otras 200 al acercarse al final del
  desplazamiento. Los botones son el mismo HTML que producía `app-button`,
  con solo su ícono.
- Los filtros y la búsqueda se piden en paralelo al abrir.

## Qué cambió

Las filas, su orden y las acciones son los mismos. Cambió lo siguiente:

- **Excel:** antes listaba siempre el catálogo "Con auxiliares" completo, sin
  importar los filtros, en una hoja sin formato. Ahora lista la búsqueda
  actual, con el encabezado de la entidad y su logo, los filtros, la paleta
  del sistema, las mayores en negrilla, las inactivas en gris con el estado en
  rojo, el total de cuentas, la fila de títulos fija y con filtros, y en
  horizontal a una página de ancho. Con los filtros de entrada es la misma
  lista de antes.
- **Anular y Eliminar** exigen en el servidor el permiso de eliminar de la
  opción, como ya lo hacían sus botones.
- **Consultas preparadas:** antes los filtros y el número de cuenta iban
  pegados en el SQL, y Anular comparaba el número sin comillas.
- Los espacios al inicio y al final de los filtros de texto no cuentan.

## Cómo se comprobó

Los tests (`tests/Unit/Accounting/ChartOfAccounts/`) cubren la selección sin
base de datos (mayores con y sin auxiliares, número igual, `AUXILIAR` en
mayúsculas, repetidas), los filtros, el Excel y, sobre una base desechable,
la búsqueda contra la consulta legacy tal cual con doce combinaciones de
filtros, Anular y Eliminar.

Además se comparó la consulta legacy con la clase nueva en las seis bases
locales (de 782 a 6.312 cuentas), con cinco búsquedas por base: las mismas
filas en todos los casos. La búsqueda de entrada bajó de 0,7–1,4 s por
consulta (dos por búsqueda) a 0,03–0,05 s.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Búsqueda y acciones | `app/Accounting/ChartOfAccounts/ChartOfAccountsRepository.php` |
| Catálogo con auxiliares | `app/Accounting/ChartOfAccounts/ChartOfAccountsSelection.php` |
| Filtros | `app/Accounting/ChartOfAccounts/ChartOfAccountsFilters.php` |
| Excel | `app/Accounting/ChartOfAccounts/ChartOfAccountsSpreadsheet.php` |
| Controlador | `Controladores/Contabilidad/Recursos/CatalogoCuentas.php` |
| Vista | `Vistas/Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-buscar.php` |
| Vue | `assets/js/Contabilidad/Recursos/catalogo_cuentas_buscar.js` |
| Tests | `tests/Unit/Accounting/ChartOfAccounts/` |

Quedaron retirados (con nota `RETIRED`, sin borrar) los métodos de búsqueda,
Anular y Eliminar de `CatalogoCuentasModel` y la vista
`catalogo-cuentas-excel-buscar.php`.
