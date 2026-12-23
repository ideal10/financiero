# Menú de ingresos

Esta guía describe la pantalla **Tesorería › Recursos › Menú de Ingresos**
(`/tesoreria/ingresos/menu`), que reemplaza `teso-menuIngresos.php`.

## Qué hace

Es un menú sin lógica de negocio: lista las búsquedas de ingresos y abre la
elegida, en el mismo orden que la página legacy.

| Entrada | Abre |
|---|---|
| Predial | `tesoreria/ingresos/predial/buscar` ([ingresos-predial.md](ingresos-predial.md)) |
| ICA | `teso-buscaIngresosIca.php` |
| Recaudo Impuestos | `tesoreria/ingresos/otros-tributos/buscar` ([ingresos-otros-tributos.md](ingresos-otros-tributos.md)) |
| Venta de bienes y servicios | `tesoreria/ingresos/bienes-servicios/buscar` ([ingresos-venta-bienes-servicios.md](ingresos-venta-bienes-servicios.md)) |

Ver el menú pide el permiso de lectura de la opción `tesoreria/ingresos/menu`.
Cada pantalla enlazada revisa sus propios permisos, como antes.

## Dónde vive el código

- Controlador: `app/Http/Controllers/Tesoreria/Ingresos/IngresosMenuController.php`.
- Vista: `Vistas/Tesoreria/Ingresos/menu.php`.
- Ruta: `routes/tesoreria.php`.

## Qué cambió respecto a la página legacy

- El botón **duplicar ventana** abre el menú de ingresos; en la legacy abría
  Nivel de cuentas de Contabilidad por un enlace copiado.
- El botón de ventana y el título siguen el encabezado de las pantallas
  nuevas, como el menú de Cambio de banco.

## Enlaces viejos

- `teso-menuIngresos.php` se eliminó. La opción del menú **Menu de Ingresos**
  (`opciones.legacy.86`) abre ahora `tesoreria/ingresos/menu`; los permisos
  van con la ruta de la opción.
- La migración `2026_12_21_000082_retire_tesoreria_income_menu.php` oculta
  las opciones sin llave que todavía abrían `teso-menuIngresos` y pasa sus
  permisos a la opción con llave (`App\Navigation\RetiredOptions`).
- La migración `2026_12_22_000105_retire_ingresos_ventas_page.php` hace lo mismo
  con las que abrían `teso-buscaingresosVentas`.
- Los botones "Atrás" de las búsquedas de Predial, ICA, Recaudo Impuestos,
  Venta de bienes y servicios y `teso-buscaingresos.php` vuelven a
  `tesoreria/ingresos/menu`.

## Cómo se verificó

`RoutingTest` resuelve la opción renombrada y `RetiredOptionsTest` comprueba
que la migración solo oculta opciones de páginas eliminadas y apunta a una
llave que declara `Variables.php`. El menú no se probó en el navegador.
