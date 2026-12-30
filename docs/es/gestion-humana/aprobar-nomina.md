# Aprobar nómina

Gestión Humana > Procesos > Menu Nomina > Aprobar liquidación. Al aprobar, la liquidación
queda lista para el egreso y se crea su comprobante.

Usa el mismo permiso de Menu Nomina: **Crear** es aprobar y **Eliminar** es anular la
aprobación. La entidad decidió no separar los permisos de liquidar y de aprobar.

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

- Los totales, el CDP, los RP y la fecha que se revisaban los enviaba el navegador.
- El último RP se buscaba en la vigencia actual, y no en la de la liquidación.
- En Ver, toda aprobación activa o anulada decía "Pagado".

## El menú de nómina hasta 2024

Se eliminó en diciembre de 2026, con sus páginas de descuentos, retenciones, incapacidades,
vacaciones, novedades, preparación, liquidación, aprobación, ajuste de redondeos y
funcionarios. Las tablas no se tocaron. Se conservan:

- **Bancos** y **Tarifas ARL**, ahora en Menu Nomina: solo se editan allí, y las usan los
  contratos y los terceros.
- `hum-liquidarnominamirar.php`, con su PDF y su Excel, sin los botones para crear y buscar: es
  de consulta, y la abre el [Auxiliar de comprobantes](../presupuesto/auxiliar-comprobantes.md).

El auxiliar de ejecución de gastos abría la aprobación antigua; ahora abre esta pantalla, así
que pide el permiso de Menu Nomina.

## Dónde vive el código

- `modules/GestionHumana/Aprobacion/`: `AprobacionRepository` (lee la base) y
  `LiquidacionPorAprobar` (lo que impide aprobar).
- `AprobarController`, `Vistas/GestionHumana/Procesos/Nomina/Aprobar/` y
  `assets/js/GestionHumana/Procesos/Nomina/aprobar.js`.
- Migraciones `2026_12_30_000172_insert_hum_normas_aprobacion` y
  `2026_12_30_000173_delete_nomina_hasta_2024_options`.
- Pruebas: `AprobacionRepositoryTest`, `LiquidacionPorAprobarTest` y `NominaMenuTest`.

## Cómo se comprobó

En una copia de los datos: las 116 liquidaciones con solicitud y CDP dan los mismos totales y
RP que la ventana. Se anularon y volvieron a aprobar una de empleados (199) y una planilla (74):
el comprobante de la primera quedó igual línea por línea, y el de la segunda, con el mismo
número de líneas y la misma suma.
