# Parametros estados financieros (Parametrización)

Parametrización > Contabilidad > Parametros estados financieros: en qué parte de cada
[estado financiero](estados-financieros.md) va cada cuenta (`param_cuentas_reporte`). El menú
abre dos opciones, que son la misma pantalla:

| Opción | Ruta (`/parametrizacion/contabilidad/estados-financieros/…`) | Cuentas | Puede ir en |
|---|---|---|---|
| Situación financiera | `situacion-financiera` | Las de 6 cifras de las clases 1 y 2 | Corriente, No corriente |
| Resultados | `resultados` | Las de 4 cifras de las clases 4, 5 y 6 | Ingresos operacionales, Costos de venta, Gastos operacionales, Ingresos no operacionales, Gastos no operacionales |

No hay Crear ni Buscar aparte: la lista es la del plan de cuentas y se filtra en la misma
pantalla. Permisos, los de `…/estados-financieros/menu`: `r` para ver y `w` para guardar.

## Reglas

- Cada cuenta va en una sola parte, o en ninguna ("Sin clasificar").
- Las cuentas en negrilla agrupan a otras y no se guardan: muestran dónde van las suyas, o
  "Varias" si no van en la misma. Escoger en una se aplica a todas las suyas **que están en
  la lista**, así que con un filtro no toca las que no se ven.
- Se busca por el comienzo del código o por palabras del nombre. Buscar una que agrupa trae
  todas las suyas. Los botones dejan solo las de una parte.
- Al cambiar una cuenta no sale de la lista hasta que se busca otra vez.
- También salen las cuentas inactivas, porque los informes de años anteriores las usan.
- Los informes cambian de inmediato, también los de años anteriores.
- Queda en Auditoría cuántas cuentas cambiaron y cuáles, agrupadas por el cambio.

## Diferencias con las pantallas anteriores

- Eran `Vistas/Parametrizacion/Contabilidad/estados-*.php`, `situacion_financiera.js` y su
  modelo, que se eliminaron.
- Al guardar borraba y volvía a crear todas las cuentas. Ahora solo escribe las que cambiaron.
- Antes no tenía filtros, ni avisaba de los cambios sin guardar.

## Cómo se verificó

Con pruebas (`tests/Unit/Modules/Contabilidad/ParametroEstadoFinanciero/`) y, en el navegador,
con una copia de los datos: 1.572 cuentas en situación financiera y 125 en resultados, y se
clasificó un grupo completo.

## Dónde vive el código

- `modules/Contabilidad/ParametroEstadoFinanciero/`; `EstadoFinanciero` dice en qué se
  diferencian los dos.
- Controlador: `app/Http/Controllers/Parametrizacion/Contabilidad/EstadosFinancierosController.php`,
  sobre `ParametroUnicoController`.
- Pantallas: `assets/js/Parametrizacion/Contabilidad/EstadosFinancieros/`, con el
  [stylebook](../stylebook.md).
