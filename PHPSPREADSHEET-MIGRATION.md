# PHPExcel → PhpSpreadsheet migration checklist

Tracks blocker 1 of [UPGRADE-PHP-8.5.md](UPGRADE-PHP-8.5.md): the 265 live
files that used PHPExcel, grouped by module. **Status: all modules done.** Work one module at a time
and commit each module together with its ticked boxes, so this file and git
always agree on what is done.

## Procedure (historical)

The migration is finished. The helper script `tools/phpspreadsheet-migrate.sh`,
which ran the Rector config on one module's unticked files, linted them and
listed the leftovers, was removed together with `tools/`. The rules and configs
now live in `app/Console/Rector/` (`App\Console\Rector`): run a config by hand
with `vendor/bin/rector process --config=app/Console/Rector/config/phpspreadsheet.php <paths>`,
then `php app/Console/Rector/config/phpspreadsheet-import-names.php <file>...` to
turn the fully qualified names into imports. Fix what Rector reports by hand and
read the diff: the `*ByColumnAndRow` column shifts, the `require` of
`PHPExcel/Classes/PHPExcel.php`, and that each page still loads
`vendor/autoload.php`.

## What the Rector rules do

| Rule | Change |
|---|---|
| `RenameClassRector` | `PHPExcel_*` classes → `PhpOffice\PhpSpreadsheet\*`, imported with `use`. |
| `StaticCallsRector` | Writer/reader names `'Excel2007'` → `'Xlsx'`, `'Excel5'` → `'Xls'`, …; `PHPExcel_Cell::` column helpers → `Coordinate::`, with `stringFromColumnIndex()` shifted to 1-based. |
| `ColumnAndRowToCoordinateArrayRector` | `setCellValueByColumnAndRow($c, $r, $v)` → `setCellValue([$c + 1, $r], $v)`, and the same for `getStyle`, `mergeCells`, `getCell`, `setCellValueExplicit`. Calls whose arguments do not map one to one are left for review. |
| `StyleArrayKeysRector` | `allborders` → `allBorders`, border `style` → `borderStyle`, fill `type` → `fillType`, `startcolor` → `startColor`, alignment `wrap` → `wrapText`, … PhpSpreadsheet silently ignores the old keys, so without this borders and fills vanish from the exports. |
| `ExplicitStringDataTypeRector` | `setCellValueExplicit($c, $v)` → adds `DataType::TYPE_STRING`, PHPExcel's default; PhpSpreadsheet requires the argument. |
| `ExplicitNumericCastRector` | `setCellValueExplicit($c, $v, TYPE_NUMERIC)` → `(float) $v`. PHPExcel cast the value; PhpSpreadsheet throws on `''` or `'1.234,56'`. |

## Modules

## Module: transporte (Transporte)

5 files. Review notes: fully automatic; the two base-gravable importers only use `columnIndexFromString()`, which was already 1-based.

- [x] `app/Http/Controllers/TransBaseGravableController.php`
- [x] `app/Http/Controllers/TransLiquidacionTramiteExportController.php`
- [x] `transporte/controllers/BaseCarteraController.php`
- [x] `transporte/controllers/BaseGravableController.php`
- [x] `Vistas/TransBaseGravable/trans-base-gravable-excel-plantilla.php`

## Module: almacen (Almacén y activos fijos)

9 files. Review notes: fully automatic; the two leftovers are comments.

- [x] `acti-depreciaractivosexcel.php`
- [x] `acti-excelReporteActivosFijos.php`
- [x] `acti-reporteactivoscsv.php`
- [x] `inve-buscarArticulosExcel.php`
- [x] `inve-disponibilidadInventarioExcel.php`
- [x] `inve-editagestioninventarioexcel.php`
- [x] `inve-excelGestionKardex.php`
- [x] `inve-historialInventarioExcel.php`
- [x] `Vistas/Almacen/Informes/SeguimientoPaa/seguimiento-paa-excel.php`

## Module: gestion-humana (Gestión humana)

11 files. Review notes: removed the `require_once` of `PHPExcel/Classes/PHPExcel.php` from `hum-buscadescuentosnomexcel.php` (`comun.inc` loads the autoloader).

- [x] `app/Http/Controllers/GestionHumana/Procesos/Nomina/Descuentos/DescuentosController.php`
- [x] `hum-buscadescuentosnomexcel.php`
- [x] `hum-desprendible2excel.php`
- [x] `hum-liquidarnominaexcel.php`
- [x] `hum-reporteCostosGlobalexcel.php`
- [x] `hum-reportegdesexcel.php`
- [x] `hum-reportenominaexcel2.php`
- [x] `Vistas/GestionHumana/Procesos/Nomina/Descuentos/descuentos-plantilla.php`
- [x] `Vistas/GestionHumana/Procesos/Nomina/Liquidacion/pagos-excel.php`
- [x] `Vistas/GestionHumana/Procesos/Nomina/Liquidacion/planilla-excel.php`
- [x] `Vistas/GestionHumana/Reportes/reporte-descuentos-globalizado-excel.php`

## Module: otros (Shared helpers and small modules)

8 files. Review notes: `contra-plancompraslistaexcel.php` was already on PhpSpreadsheet but kept the PHPExcel border keys, so its borders were silently dropped; fixed. The `informe-cargue-*` leftovers are inside `/* */` comments.

- [x] `contra-plancompraslistaexcel.php` (deleted: replaced by `modules/Almacen/Adquisiciones/`)
- [x] `Librerias/core/Helpers.php`
- [x] `meci-listadoorganizacionalexcel.php`
- [x] `tercerosExcel.php`
- [x] `Vistas/Administracion/Reportes/auditoria-excel.php`
- [x] `Vistas/Informes/Tesoreria/informe-cargue-adic-excel.php`
- [x] `Vistas/Informes/Tesoreria/informe-cargue-contratos-excel.php`
- [x] `Vistas/ModuloPlantilla/modulo-plantilla-excel-buscar.php`

## Module: planeacion (Planeación)

23 files. Review notes: the plan-indicativo exports compute columns (`$col-2`, `$col++`); checked that each shift is exactly +1.

- [x] `plan-acradicacionexcel.php`
- [x] `planeacion/paa/controllers/carguePaa_controller.php` (deleted: replaced by `modules/Almacen/Adquisiciones/`)
- [x] `planeacion/planDesarrollo/controllers/cargueIndicadores_controller.php` (deleted: unused)
- [x] `planeacion/planDesarrollo/controllers/cargueIsgr_controller.php`
- [x] `planeacion/planDesarrollo/controllers/cargueProductos_controller.php`
- [x] `planeacion/planIndicativo/controllers/cargueIndicativo_controller.php`
- [x] `planeacion/planPlurianual/controllers/carguePlurianual_controller.php`
- [x] `plan-formatoIndicadorProductos.php`
- [x] `plan-formatoIndicativoCargue.php`
- [x] `plan-formatoIsgrCargaExcel.php`
- [x] `plan-formatoPaa.php` (deleted: replaced by `modules/Almacen/Adquisiciones/PlantillaPaaSpreadsheet.php`)
- [x] `plan-formatoPlurianualCarga.php`
- [x] `plan-indicadorProductoExcel.php`
- [x] `plan-indicativoExcel.php`
- [x] `plan-isgrExcel.php`
- [x] `plan-plancomprasexcel.php`
- [x] `plan-plantillaIndicadoresExcel.php` (deleted: unused)
- [x] `plan-plurianualExcel.php`
- [x] `plan-pqesbuscarexcel.php`
- [x] `plan-solicitudCdpExcel.php`
- [x] `Vistas/Planeacion/Reportes/Poai/poai-excel.php`
- [x] `Vistas/Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-excel.php`
- [x] `Vistas/Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-fuentes-excel.php`

## Module: contabilidad (Contabilidad)

32 files. Review notes: `cont-comparacion-nomina_egreso_excel.php` loaded only `PHPExcel/Classes/PHPExcel.php`; it now loads `vendor/autoload.php`. The `contabilidad_vue` report controllers relied on the two-argument `setCellValueExplicit()` (see `ExplicitStringDataTypeRector`). `cont-generarExogenaExcel.php` steps back one column through `stringFromColumnIndex()`; checked.

- [x] `contabilidad_vue/exogena_conceptos/carga/cont-conceptosCarga.php`
- [x] `contabilidad_vue/operacion_reciproca/cont-reciprocaAcumuladas.php`
- [x] `contabilidad_vue/operacion_reciproca/cont-reciproca.php`
- [x] `contabilidad_vue/procesos/controllers/ConciliacionExportController.php`
- [x] `contabilidad_vue/reportes/controllers/BalanceExportController.php`
- [x] `contabilidad_vue/reportes/controllers/EstadoFinancieroExportController.php`
- [x] `contabilidad_vue/reportes/controllers/EstadoResultadosExportController.php`
- [x] `cont-auxiliarcuentaexcel_new.php`
- [x] `cont-auxiliartercerocuentaexcel_new.php`
- [x] `cont-auxiliartercerocuentaexcel.php`
- [x] `cont-balanceGeneral-excel.php`
- [x] `cont-balancepruebanicspexcel.php`
- [x] `cont-comparacion-nomina_egreso_excel.php`
- [x] `cont-comprobantes.php`
- [x] `cont-conceptosExogenaCargaExcel.php`
- [x] `cont-conciliacionexcel.php`
- [x] `cont-cuentasnicspxls1.php`
- [x] `cont-cuentasnicspxls.php`
- [x] `cont-excelConciliacion.php`
- [x] `cont-formato-comprobante.php`
- [x] `cont-generarExogenaExcel.php`
- [x] `cont-importarchip.php`
- [x] `cont-reportepersonalizadosexcel.php`
- [x] `app/Http/Controllers/Contabilidad/Procesos/ComprobanteController.php`
- [x] `cont-saldobancosexcel.php`
- [x] `cont-var_trimestra_excel.php`
- [x] `cont-var_trimestra_relativas_excel.php`
- [x] `excel-saldos-movimientos.php`
- [x] `Vistas/Contabilidad/Herramientas/EstadoComprobantes/liquidaciones-sin-recaudo-excel.php`
- [x] `Vistas/Contabilidad/Procesos/Comprobante/comprobante-excel-buscar.php`
- [x] `Vistas/Contabilidad/Procesos/Comprobante/comprobante-formato-crear.php`
- [x] `Vistas/Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-excel-buscar.php`

## Module: servicios-publicos (Servicios públicos)

41 files. Review notes: fully automatic.

- [x] `app/Http/Controllers/ServiciosPublicos/Procesos/CargueLecturasController.php`
- [x] `app/Http/Controllers/ServiciosPublicos/Procesos/OrdenEntregaRutaController.php`
- [x] `serv-buscarAcuerdoPagoExcel.php`
- [x] `serv-buscaRadicadosPqrExcel.php`
- [x] `serv-buscaRespuestasPqrExcel.php`
- [x] `serv-buscarRecaudoFacturaExcel.php`
- [x] `serv-excel-acuerdoPago.php`
- [x] `serv-excel-anticipos-doce.php`
- [x] `serv-excelCarteraIntereses.php`
- [x] `serv-excel-facturacion-cont-doce.php`
- [x] `serv-excelHistoricoConsumos.php`
- [x] `serv-excel-ingresos-doce.php`
- [x] `serv-excel-lecturas.php`
- [x] `serv-excel-recaudo.php`
- [x] `serv-excel_reporte_cartera.php`
- [x] `serv-excelReporteFacturacion.php`
- [x] `serv-excel-reporteIGAC-acueducto-doce.php`
- [x] `serv-excel-reporteIGAC-acueducto.php`
- [x] `serv-excel-reporteIGAC-alcantarillado.php`
- [x] `serv-excel-reporteIGAC-aseo.php`
- [x] `serv-excel-reporteRecaudoCartera.php`
- [x] `serv-excel-reporte-suspensiones.php`
- [x] `serv-informePqrExcel.php`
- [x] `serv-informe-recaudos-excel-doce.php`
- [x] `serv-informeSubsidiosExcel.php`
- [x] `serv-informeSubsidioUsuarioExcel.php`
- [x] `serv-recaudosbuscarexcel.php`
- [x] `serv-reporteLecturasEXCEL.php`
- [x] `serv-reporteLiquidacionSIGLOXXIExcel.php`
- [x] `serv-reporteRecaudosExcel.php`
- [x] `serv-reporteRecaudosPorServicioExcel.php`
- [x] `serv-reporteSubsidiosExcel.php`
- [x] `serv-verEstadoCarteraExcel.php`
- [x] `Vistas/ServiciosPublicos/Procesos/CargueLecturas/cargue-lecturas-excel-buscar.php`
- [x] `Vistas/ServiciosPublicos/Procesos/CargueLecturas/cargue-lecturas-formato-crear.php`
- [x] `Vistas/ServiciosPublicos/Procesos/Criticas/criticas-excel-buscar.php`
- [x] `Vistas/ServiciosPublicos/Procesos/OrdenEntregaRuta/orden-entrega-ruta-formato.php`
- [x] `Vistas/ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-anticipo-excel-buscar.php`
- [x] `Vistas/ServiciosPublicos/Procesos/RecaudoDoce/recaudo-doce-excel.php`
- [x] `Vistas/ServiciosPublicos/Procesos/Usuarios/usuarios-excel-buscar.php`
- [x] `Vistas/ServiciosPublicos/Recursos/OtrosCobros/otros-cobros-excel-buscar.php`

## Module: presupuesto (Presupuesto)

59 files. Review notes: removed the `require_once` of `PHPExcel/Classes/PHPExcel.php` from the two `ccp-ejecucionpresupuestalcuipoexcel` pages. Checked that the `NamedRange` and list validation of `registro_formato_cargue_inventario.php` survive an xlsx round trip.

- [x] `ccp-auxiliarGastosCuentaExcel.php`
- [x] `ccp-auxiliarIngresosCuentaExcel.php`
- [x] `ccp-buscacdpexcel.php`
- [x] `ccp-buscacdpexcelr.php`
- [x] `ccp-buscarContratosExcel.php`
- [x] `ccp-buscarpexcel.php`
- [x] `ccp-buscarpexcelr.php`
- [x] `ccp-buscarSaldosRpExcel.php`
- [x] `ccp-buscarSaldosRpRubroExcel.php`
- [x] `ccp-buscaterceros-excel.php`
- [x] `ccp-ejecuciongastosexcel1.php`
- [x] `ccp-ejecuciongastosexcel.php`
- [x] `ccp-ejecucioningresosexcel.php`
- [x] `ccp-ejecucionpresupuestal2022excel.php`
- [x] `ccp-ejecucionpresupuestalcuipoexcel2.php`
- [x] `ccp-ejecucionpresupuestalcuipoexcel3.php`
- [x] `ccp-ejecucionpresupuestalcuipoexcel.php`
- [x] `ccp-ejecucionpresupuestal-vue-excel-copy.php`
- [x] `ccp-ejecucionpresupuestal-vue-excel.php`
- [x] `ccp-excelAdicion.php`
- [x] `ccp-excelAuxiliarComprobante.php`
- [x] `ccp-excelAuxiliarGastos.php`
- [x] `ccp-excelAuxiliarIngresos.php`
- [x] `ccp-excelInformeCDP.php`
- [x] `ccp-excelInformeRP.php`
- [x] `ccp-excelPresuGastos.php`
- [x] `ccp-excelPresuIngresos.php`
- [x] `ccp-excelReduccion.php`
- [x] `ccp-excelrubrosseleccionados.php`
- [x] `ccp-excelTraslado.php`
- [x] `ccp-informeCapturaGastosExcel.php`
- [x] `ccp-reportegastosinversionsectorexcel.php`
- [x] `cpp-diferenciaFuentesExcel.php`
- [x] `cpp-informeCapturaIngresosExcel.php`
- [x] `presu-auxiliarregistrosexcel.php`
- [x] `presu-buscaterceros-excel.php`
- [x] `presu-importacuentas.php`
- [x] `presupuesto_ccpet/contrato/ccpet-reporteContratosExcel.php`
- [x] `presupuesto_ccpet/contrato/ccpet-reporteRegistrosExcel.php`
- [x] `presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalExportController.php`
- [x] `presupuesto_ccpet/controllers/RegistroPresupuestalExportController.php`
- [x] `presupuesto_ccpet/registroContrato/controllers/registro_controller.php`
- [x] `presupuesto_ccpet/registroContrato/controllers/registro_formato_cargue_inventario.php`
- [x] `presupuesto_ccpet/reporte_fuentes/controllers/reporte_controller_export.php`
- [x] `presupuesto_ccpet/reporte_pac/reportepac_controller_export.php`
- [x] `presupuesto_ccpet/reportes/controllers/ConsolidadoCdpExportController.php`
- [x] `presupuesto_ccpet/reportes/controllers/ConsolidadoRpExportController.php`
- [x] `presupuesto_ccpet/reportes/controllers/ConsolidadoSolicitudExportController.php`
- [x] `Vistas/Presupuesto/Herramientas/SeleccionCuentasGastos/seleccion-cuentas-gastos-excel-buscar.php`
- [x] `Vistas/Presupuesto/Herramientas/SeleccionCuentasIngresos/seleccion-cuentas-ingresos-excel-buscar.php`
- [x] `Vistas/Presupuesto/Procesos/Modificaciones/modificaciones-excel.php`
- [x] `Vistas/Presupuesto/Reportes/Detalle/auxiliar-excel.php`
- [x] `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-gastos-ptto-excel-detallado.php`
- [x] `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-gastos-ptto-excel-general.php`
- [x] `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-ingresos-ptto-excel-detallado.php`
- [x] `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-ingresos-ptto-excel-general.php`
- [x] `Vistas/Presupuesto/Reportes/Otros/consolidado-cdp-excel.php`
- [x] `Vistas/Presupuesto/Reportes/Otros/consolidado-rp-excel.php`
- [x] `vue/presupuesto_ccp/ccp-ejecucionpresupuestal-export-excel.php`

## Module: tesoreria-modulo (Tesorería (tesoreria/ and Vistas/Tesoreria/))

27 files. Review notes: fully automatic.

- [x] `tesoreria/controllers/ReporteComisionExportController.php`
- [x] `tesoreria/declaracion_retenciones/controllers/DeclaracionRetencionesBancoExportController.php`
- [x] `tesoreria/declaracion_retenciones/controllers/DeclaracionRetencionesExportController.php`
- [x] `tesoreria/declaracion_retenciones/controllers/PagoRetencionesExportController.php`
- [x] `tesoreria/ingresos/controllers/GirarChequesExportController.php`
- [x] `tesoreria/ingresos/controllers/IngresoInternoExportController.php`
- [x] `tesoreria/ingresos/controllers/LiquidacionescxpExportController.php`
- [x] `tesoreria/ingresos/controllers/LiquidacionIngresoExportController.php`
- [x] `tesoreria/ingresos/controllers/PagoTercerosExportController.php`
- [x] `tesoreria/ingresos/controllers/PagoTercerosVigantExportController.php`
- [x] `tesoreria/ingresos/controllers/RecaudoIdentificadoExportController.php`
- [x] `tesoreria/ingresos/controllers/RecaudoSinIdentificarExportController.php`
- [x] `tesoreria/reportes/controllers/ReporteEgresoExportController.php`
- [x] `Vistas/Tesoreria/Herramientas/declaracion-retenciones-banco-excel.php`
- [x] `Vistas/Tesoreria/Herramientas/declaracion-retenciones-documento-excel.php`
- [x] `Vistas/Tesoreria/Ica/retenciones-buscar-excel.php`
- [x] `Vistas/Tesoreria/Ica/retenciones-plantilla.php`
- [x] `Vistas/Tesoreria/Informes/informe-cargue-contratos-excel.php`
- [x] `Vistas/Tesoreria/Informes/informe-egresos-excel.php`
- [x] `Vistas/Tesoreria/Informes/informe-ica-actividad-excel.php`
- [x] `Vistas/Tesoreria/Informes/informe-pagos-rubros-banco-excel.php`
- [x] `Vistas/Tesoreria/Informes/InformeRetenciones/detallado-excel.php`
- [x] `Vistas/Tesoreria/Informes/InformeRetenciones/general-excel.php`
- [x] `Vistas/Tesoreria/Informes/ReporteLegalizaciones/reporte-excel.php`
- [x] `Vistas/Tesoreria/Ingresos/OtrosRecaudos/otros-recaudos-excel.php`
- [x] `Vistas/Tesoreria/Pagos/EgresoNomina/teso-egreso-nomina-excel-buscar.php`
- [x] `Vistas/Tesoreria/Recaudos/liquidacion-ingresos-internos-excel.php` (deleted: replaced by `modules/Tesoreria/IngresosInternos/LiquidacionSpreadsheet.php`)

## Module: tesoreria-paginas (Tesorería (teso-*.php pages))

50 files. Review notes: `teso-superavit.php` reads the uploaded sheet with `getCellByColumnAndRow(0..3)`, now `getCell([1..4])`; checked. PHPStan also reports that `$objPHPExcel` might be undefined in `teso-buscaingresosexcel.php`, which predates the migration.

- [x] `teso-abonosPredialExcel.php`
- [x] `teso-anularrecibodecajaexcel.php`
- [x] `teso-buscaactividadesexcel.php`
- [x] `teso-buscabaseindustriaexcel.php`
- [x] `teso-buscacuentasbancosexcel.php`
- [x] `teso-buscaegresoexcel.php`
- [x] `teso-buscagirarchequesexcel.php`
- [x] `teso-buscaindustriaexcel.php`
- [x] `teso-buscaingresosexcel.php`
- [x] `teso-buscanotasbancariasexcel.php`
- [x] `teso-buscapagoterceros-vigante-excel.php`
- [x] `teso-buscapredialexcel.php`
- [x] `teso-buscarecaudosexcel.php` (eliminado: el Excel de `tesoreria/ingresos/otros-recaudos/buscar` lo arma `LiquidacionSpreadsheet`)
- [x] `teso-buscarecibocajaexcel1.php`
- [x] `teso-buscareportecobropredialexcel.php`
- [x] `teso-buscareservasexcel.php`
- [x] `teso-buscasinrecaudosexcel.php`
- [x] `teso-buscatercerosexcel.php`
- [x] `teso-consignacionesexcel.php`
- [x] `teso-egresoregistrosexcel.php`
- [x] `teso-exogena10012276excel.php`
- [x] `teso-exogena1001excel.php`
- [x] `teso-exogena1009excel.php`
- [x] `teso-exogena1476excel.php`
- [x] `teso-exogena1481excel.php`
- [x] `teso-exogena2276excel.php`
- [x] `teso-ingresosidentificarexcel.php`
- [x] `teso-ingresosinternosexcel.php`
- [x] `teso-IngresosOtrosTributosExcel.php`
- [x] `teso-ingresossinidentificarexcel.php`
- [x] `teso-inscripcionIndustriaExcel.php`
- [x] `teso-liquidapredialexcel.php`
- [x] `teso-liquidarrecaudotransferenciaexcel.php` (eliminado: el Excel de `tesoreria/liquidaciones/transferencia/buscar` lo arma `LiquidacionSpreadsheet`)
- [x] `teso-notasBancariasExcel.php`
- [x] `teso-pagonominaexcel.php`
- [x] `teso-recaudoterceroexcel.php`
- [x] `teso-recaudotransferenciaexcel.php` (eliminado: el Excel de `tesoreria/recaudos/transferencia/buscar` lo arma `RecaudoSpreadsheet`)
- [x] `teso-recibodecajaexcel.php`
- [x] `teso-reporegresoscsv.php`
- [x] `teso-reportecodigoingresoxls.php`
- [x] `teso-reporteidentificadosexcel.php`
- [x] `teso-reporteingresosexcel.php`
- [x] `teso-reportenotasbancariasexcell.php`
- [x] `teso-reporteprediosexcel.php`
- [x] `teso-saldoscxpexcel.php`
- [x] `teso-saldosrpexcel.php`
- [x] `teso-superavitccpetexcel.php`
- [x] `teso-superavit-import.php`
- [x] `teso-superavit.php`
- [x] `teso-trasladosbancosexcel.php`

## Not migrated: dead generation

These 62 files also use PHPExcel but call `conectar_bd()` or the removed
`mysql_*` API, so they already fail on PHP 7.4. Delete them with the rest of
the dead pages instead of migrating them.

- `ccp-adicioning-import.php`
- `ccp-buscacdpexcelpr.php`
- `ccp-traslados-import.php`
- `ccp-traslados.php`
- `conceptos-contables-import.php`
- `cont-buscacatalogocuentasexcel.php`
- `cont-buscatipodocexcel.php`
- `cont-homologacioncuentascsv.php`
- `contra-informecontratosexccel.php`
- `gestionactivosexcel.php`
- `hum-pagonominaexcel.php`
- `hum-reportegeneraldescuentosexcel.php`
- `inve-kardexcsv.php`
- `inve-reportecodigosxls.php`
- `inve-saldoinvexcel.php`
- `meci-gestiondocmaestrosexcel.php`
- `meci-listadomarcolegalexcel.php`
- `plan-actareasxcel.php`
- `plan-saldosexcel.php`
- `presu-adicioning-import.php`
- `presu-adicioning.php`
- `presu-auxiliarcpexcel.php`
- `presu-auxiliardisponibilidadexcel.php`
- `presu-auxiliarregistrosexcel3.php`
- `presu-buscacdpexcel.php`
- `presu-buscacdpexcelpr.php`
- `presu-buscacdpexcelr.php`
- `presu-buscarpexcel.php`
- `presu-buscarpexcelpr.php`
- `presu-buscarpexcelr.php`
- `presu-cuentas-import10.php`
- `presu-cuentas-import.php`
- `presu-ejecuciongastosexcel2.php`
- `presu-importar-conceptos.php`
- `presu-inicial-import.php`
- `presu-listadoregistrosexcel.php`
- `presu-presuinicial1.php`
- `presu-presuinicial.php`
- `presu-reportecontratosexcel.php`
- `presu-traslados-import.php`
- `presu-traslados.php`
- `serv-reportegenusuariosexcel.php`
- `teso-buscaanularchequesexcel.php`
- `teso-buscachequerasexcel.php`
- `teso-buscadescincentivosexcel.php`
- `teso-buscagastosbancariosexcel.php`
- `teso-buscaingresossfexcel.php`
- `teso-buscapredialexcel1.php`
- `teso-buscarecibocajaexcel.php`
- `teso-buscareportecitacionexcel.php`
- `teso-buscaretencionesexcel.php`
- `teso-buscasancionesexcel.php`
- `teso-estratificacionexcel.php`
- `teso-exogena1001excel1.php`
- `teso-exogena_2276excel.php`
- `teso-liquidapredialexcel1.php`
- `teso-listadobaseindustria.php`
- `teso-reporegresosexcel.php`
- `teso-reporegresosnominaexcel.php`
- `teso-reporegresostercerosexcel.php`
- `teso-reporotrosegresosexcel.php`
- `teso-reportecobropredial_masivoexcel.php`
