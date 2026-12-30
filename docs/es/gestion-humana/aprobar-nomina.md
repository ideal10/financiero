# Aprobar nómina

Gestión Humana > Procesos > Aprobar nómina. También se abre desde Menu Nomina, si la persona
tiene permiso. Al aprobar, la liquidación queda lista para el egreso y se crea su comprobante.

## Permisos

Liquidar y aprobar son dos opciones distintas en Perfiles:

| Opción | Qué permite |
|---|---|
| Menu Nomina | Todo lo de nómina, menos aprobar |
| Aprobar nómina | Ver, aprobar y anular aprobaciones |

- La migración le dio a cada rol y usuario, en la opción nueva, lo mismo que tenía en Menu
  Nomina. Nadie perdió acceso. La entidad decide a quién se lo quita, en Perfiles.
- En Aprobar nómina, **Crear** es aprobar y **Eliminar** es anular la aprobación.
- Quien solo aprueba entra por la opción del menú, y no ve el botón para volver a Menu Nomina.

## Qué revisa el sistema

La pantalla solo envía la liquidación, la fecha y, en una planilla, el tercero. El servidor
lee lo demás de la base:

- La liquidación está activa, sin aprobar, y tiene solicitud y CDP activos.
- La solicitud, el CDP y la suma de los RP valen lo mismo. Si no, dice cuál es distinto.
- La fecha no es anterior al último RP y no está bloqueada para el usuario.
- Al anular, la liquidación y la fecha son las de la aprobación guardada. Una que ya tiene
  egreso no se anula.

El botón **Norma: Aprobación de la nómina** muestra el artículo 71 del Decreto 111 de 1996.

## Auditoría

Al aprobar quedan la liquidación, la fecha, la solicitud, el CDP, los RP y el valor. Al
anular, el cambio de estado.

## Diferencias con lo anterior

- El mismo permiso daba para liquidar y para aprobar.
- Los totales, el CDP, los RP y la fecha que se revisaban los enviaba el navegador.
- El último RP se buscaba en la vigencia actual, y no en la de la liquidación.
- En Ver, toda aprobación activa o anulada decía "Pagado".

## Pendiente

La aprobación antigua (`hum-liquidarnominaaprobar.php`), del Menu Nomina hasta 2024, no pide el
permiso nuevo.

## Dónde vive el código

- `modules/GestionHumana/Aprobacion/`: `AprobacionRepository` (lee la base) y
  `LiquidacionPorAprobar` (lo que impide aprobar).
- `app/Navigation/SplitOption.php`: separa una opción del menú copiando sus permisos.
- `AprobarController`, `Vistas/GestionHumana/Procesos/Nomina/Aprobar/` y
  `assets/js/GestionHumana/Procesos/Nomina/aprobar.js`.
- Migraciones `2026_12_30_000171_split_aprobar_nomina_option` y
  `2026_12_30_000172_insert_hum_normas_aprobacion`.
- Pruebas: `SplitOptionTest`, `AprobacionRepositoryTest` y `LiquidacionPorAprobarTest`.

## Cómo se comprobó

En una copia de los datos: las 116 liquidaciones con solicitud y CDP dan los mismos totales y
RP que la ventana. Se anularon y volvieron a aprobar una de empleados (199) y una planilla (74):
el comprobante de la primera quedó igual línea por línea, y el de la segunda, con el mismo
número de líneas y la misma suma.
