# Menú de clasificadores presupuestales

Esta guía describe la pantalla **Presupuesto › Herramientas › Clasificadores
presupuestales** (`/presupuesto/herramientas/clasificadores/menu`), que
reemplaza `ccp-visualizarclasificadorpresupuestal.php`.

## Qué hace

Es un menú sin lógica de negocio: tres grupos de tarjetas, y cada una abre su
pantalla.

| Grupo | Tarjeta | Abre |
|---|---|---|
| Clasificadores de la entidad | Clasificadores de gastos | [clasificadores de gastos](clasificadores-gastos.md) |
| | Clasificadores de ingresos | [clasificadores de ingresos](clasificadores-ingresos.md) |
| Cuentas para uso de la entidad | Cuentas de gastos, Cuentas de ingresos | [selección de cuentas](seleccion-cuentas.md) |
| Catálogos de consulta | Bienes transportables | [bienes transportables](clasificador-cpc.md) (secciones 0 a 4) |
| | Servicios | [servicios](clasificador-cpc.md) (secciones 5 a 9) |

Verlo pide el permiso de lectura de la opción. De esa misma opción salen los
permisos de los clasificadores y de la selección de cuentas.

## Dónde vive el código

- Controlador: `app/Http/Controllers/Presupuesto/Herramientas/ClasificadoresMenuController.php`.
- Vista: `Vistas/Presupuesto/Herramientas/Clasificadores/menu.php`.
- Ruta: `routes/presupuesto.php`.

## Qué cambió respecto a la página legacy

- Son las mismas seis pantallas, agrupadas y con una línea que dice qué hace cada
  una. "Crear Clasificadores de…" se llama "Clasificadores de…", porque abre el
  Buscar.
- Las cuentas de gastos e ingresos salen solo con permiso de escritura: sin él,
  la pantalla devolvía al inicio.
- No se pasaron los enlaces que ya estaban ocultos en la página legacy (CCPET,
  programático de inversión, CUIN, fuentes CUIPO, política pública, vigencia del
  gasto y los catálogos complementarios). Sus páginas siguen igual.

## Enlaces viejos

- `ccp-visualizarclasificadorpresupuestal.php` se eliminó. La opción
  (`opciones.legacy.382`) abre la ruta nueva, que lleva sus permisos.
- La migración `2026_12_25_000114_retire_clasificadores_presupuestales_menu.php`
  oculta las opciones sin llave que todavía la abrían y pasa sus permisos.
- El botón "Atrás" de las pantallas que volvían a ella abre el menú nuevo.

## Cómo se verificó

`RoutingTest` resuelve la opción renombrada y `RetiredOptionsTest` revisa la
migración.
