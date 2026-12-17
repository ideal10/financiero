<?php

use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CabecerasRepetidasController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CompararBancoEgresoController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CompararBancoEgresoNominaController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CompararDocumentoOrigenController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CompararIngresosContabilidadController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CompararNominaContabilidadController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CompararRecibosCajaContabilidadController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CompararRetencionesContabilidadController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CompararTesoreriaContabilidadController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesAnuladosController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesCompletosController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesDescuadradosCentroCostoController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesDescuadradosController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesIncompletosController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesNegativosController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesSinContabilizacionController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesSinCuentaController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ComprobantesSinUtilizarController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CuentasNoAuxiliaresController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\CuentasNoExistentesController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\EstadoComprobantesMenuController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\LiquidacionesSinRecaudoController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\RazonabilidadSaldosFinalesController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\ReportePredialReciboCajaController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\TrazabilidadAlmacenController;
use App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes\VariacionesRelativasController;
use App\Http\Controllers\Contabilidad\Herramientas\NivelCuentasController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\AprobarNomina\AprobarNominaController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\EgresoNomina\EgresoNominaController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\MenuReflejarController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\ReflejarReciboCajaController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\ReflejarTrasladosBancariosController;
use App\Http\Controllers\Contabilidad\Procesos\CierreCostosController;
use App\Http\Controllers\Contabilidad\Procesos\CierrePredialController;
use App\Http\Controllers\Contabilidad\Procesos\CierreResultadosController;
use App\Http\Controllers\Contabilidad\Procesos\ComprobanteController;
use App\Http\Controllers\Contabilidad\Procesos\ConciliacionBancariaController;
use App\Http\Controllers\Contabilidad\Procesos\RadicarDestinoController;
use App\Http\Controllers\Contabilidad\Recursos\CatalogoCuentasController;
use App\Http\Controllers\Contabilidad\Reportes\AuxiliarCuentaController;
use App\Http\Controllers\Contabilidad\Reportes\AuxiliarCuentaTerceroController;
use App\Http\Controllers\Contabilidad\Reportes\AuxiliarCuentasController;
use App\Http\Controllers\Contabilidad\Reportes\AuxiliarTerceroController;
use App\Http\Controllers\Contabilidad\Reportes\AuxiliarTerceroCuentaController;
use App\Http\Controllers\Contabilidad\Reportes\AuxiliaresMenuController;
use App\Http\Controllers\Contabilidad\Reportes\BalancePruebaController;
use App\Http\Controllers\Contabilidad\Reportes\BalancePruebaTercerosController;
use App\Http\Controllers\Contabilidad\Reportes\EstadosFinancierosController;
use App\Http\Controllers\Contabilidad\Reportes\InformeConciliacionController;
use App\Http\Controllers\Contabilidad\Reportes\LibroDiarioController;
use App\Http\Controllers\Contabilidad\Reportes\LibroMayorController;
use App\Http\Controllers\Contabilidad\Reportes\LibrosOficialesController;
use App\Http\Controllers\Contabilidad\Reportes\MovimientosPeriodoController;
use App\Http\Controllers\Tesoreria\Pagos\PagoTerceros\PagoTercerosController;
use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionesController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudosController;
use Illuminate\Support\Facades\Route;

/* Recursos */

//Catalogo de cuentas
Route::any('contabilidad/recursos/catalogo-cuentas/buscar/{params?}', [CatalogoCuentasController::class, 'buscar'])->where('params', '.*');
Route::any('contabilidad/recursos/catalogo-cuentas/crear/{params?}', [CatalogoCuentasController::class, 'crear'])->where('params', '.*');
Route::any('contabilidad/recursos/catalogo-cuentas/ver/{params?}', [CatalogoCuentasController::class, 'ver'])->where('params', '.*');

/* Procesos */

Route::any('contabilidad/procesos/radicar-destino/crear/{params?}', [RadicarDestinoController::class, 'crear'])->where('params', '.*');
Route::any('contabilidad/procesos/radicar-destino/buscar/{params?}', [RadicarDestinoController::class, 'buscar'])->where('params', '.*');
Route::any('contabilidad/procesos/radicar-destino/ver/{params?}', [RadicarDestinoController::class, 'ver'])->where('params', '.*');

//Comprobante
Route::any('contabilidad/procesos/comprobantes/buscar/{params?}', [ComprobanteController::class, 'buscar'])->where('params', '.*');
Route::any('contabilidad/procesos/comprobantes/crear/{params?}', [ComprobanteController::class, 'crear'])->where('params', '.*');

//Cierre de resultados
Route::any('contabilidad/procesos/cierre-resultados/{params?}', [CierreResultadosController::class, 'crear'])->where('params', '.*');

//Cierre de costos
Route::any('contabilidad/procesos/cierre-costos/{params?}', [CierreCostosController::class, 'crear'])->where('params', '.*');

//Cierre predial y bomberil
Route::any('contabilidad/procesos/cierre-predial/{params?}', [CierrePredialController::class, 'crear'])->where('params', '.*');

//Conciliacion bancaria
Route::any('contabilidad/procesos/conciliacion-bancaria/{params?}', [ConciliacionBancariaController::class, 'conciliar'])->where('params', '.*');

/* Reportes */
Route::any('contabilidad/reportes/auxiliares/menu/{params?}', [AuxiliaresMenuController::class, 'menu'])->where('params', '.*');
Route::any('contabilidad/reportes/balance-prueba/{params?}', [BalancePruebaController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/auxiliar-cuenta/{params?}', [AuxiliarCuentaController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/auxiliar-tercero/{params?}', [AuxiliarTerceroController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/auxiliar-cuenta-tercero/{params?}', [AuxiliarCuentaTerceroController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/auxiliar-tercero-cuenta/{params?}', [AuxiliarTerceroCuentaController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/movimientos-periodo/{params?}', [MovimientosPeriodoController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/auxiliar-cuentas/{params?}', [AuxiliarCuentasController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/balance-prueba-terceros/{params?}', [BalancePruebaTercerosController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/informe-conciliacion/{params?}', [InformeConciliacionController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/libros-oficiales/menu/{params?}', [LibrosOficialesController::class, 'menu'])->where('params', '.*');
Route::any('contabilidad/reportes/libro-mayor/{params?}', [LibroMayorController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/libro-diario/{params?}', [LibroDiarioController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/reportes/estados-financieros/menu/{params?}', [EstadosFinancierosController::class, 'menu'])->where('params', '.*');
Route::any('contabilidad/reportes/estados-financieros/situacion-financiera/{params?}', [EstadosFinancierosController::class, 'situacionFinanciera'])->where('params', '.*');
Route::any('contabilidad/reportes/estados-financieros/resultados/{params?}', [EstadosFinancierosController::class, 'resultados'])->where('params', '.*');

/* Herramientas */
Route::any('contabilidad/herramientas/estado-comprobantes/menu/{params?}', [EstadoComprobantesMenuController::class, 'menu'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/estructura/{params?}', [EstadoComprobantesMenuController::class, 'estructura'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparacion/{params?}', [EstadoComprobantesMenuController::class, 'comparacion'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/trazabilidad/{params?}', [EstadoComprobantesMenuController::class, 'trazabilidad'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/liquidaciones-sin-recaudo/reporte/{params?}', [LiquidacionesSinRecaudoController::class, 'liquidacionSinRecaudo'])->where('params', '.*');

Route::any('contabilidad/herramientas/estado-comprobantes/reporte-predial-recibo-caja/reporte/{params?}', [ReportePredialReciboCajaController::class, 'reportePredialReciboCaja'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados/{params?}', [ComprobantesDescuadradosController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados-centro-costo/{params?}', [ComprobantesDescuadradosCentroCostoController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion/{params?}', [ComprobantesSinContabilizacionController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales/{params?}', [RazonabilidadSaldosFinalesController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-incompletos/{params?}', [ComprobantesIncompletosController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-completos/{params?}', [ComprobantesCompletosController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-sin-cuenta/{params?}', [ComprobantesSinCuentaController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-anulados/{params?}', [ComprobantesAnuladosController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar/{params?}', [ComprobantesSinUtilizarController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/cuentas-no-auxiliares/{params?}', [CuentasNoAuxiliaresController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/cuentas-no-existentes/{params?}', [CuentasNoExistentesController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/cabeceras-repetidas/{params?}', [CabecerasRepetidasController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-negativos/{params?}', [ComprobantesNegativosController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/variaciones-relativas/{params?}', [VariacionesRelativasController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso/{params?}', [CompararBancoEgresoController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina/{params?}', [CompararBancoEgresoNominaController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-traslados-bancarios/{params?}', [CompararTesoreriaContabilidadController::class, 'trasladosBancarios'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recaudo-terceros/{params?}', [CompararTesoreriaContabilidadController::class, 'recaudoTerceros'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-otros-egresos/{params?}', [CompararTesoreriaContabilidadController::class, 'otrosEgresos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-ingresos-internos/{params?}', [CompararIngresosContabilidadController::class, 'ingresosInternos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recaudo-por-clasificar/{params?}', [CompararIngresosContabilidadController::class, 'recaudoPorClasificar'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recaudo-transferencias/{params?}', [CompararIngresosContabilidadController::class, 'recaudoTransferencias'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-otros-recaudos/{params?}', [CompararIngresosContabilidadController::class, 'otrosRecaudos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-retenciones-ica/{params?}', [CompararIngresosContabilidadController::class, 'retencionesIca'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recibos-caja/{params?}', [CompararRecibosCajaContabilidadController::class, 'recibosCaja'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recaudo-servicios-publicos/{params?}', [CompararRecibosCajaContabilidadController::class, 'serviciosPublicos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos-internos/{params?}', [CompararIngresosContabilidadController::class, 'liquidacionIngresosInternos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-recaudo-transferencia/{params?}', [CompararIngresosContabilidadController::class, 'liquidacionRecaudoTransferencia'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-hasta-2025/{params?}', [CompararNominaContabilidadController::class, 'liquidacionNomina'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-2026/{params?}', [CompararNominaContabilidadController::class, 'liquidacionNomina2026'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-egreso-nomina-2026/{params?}', [CompararNominaContabilidadController::class, 'egresoNomina2026'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-retenciones/{params?}', [CompararRetencionesContabilidadController::class, 'reporte'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos/{params?}', [CompararDocumentoOrigenController::class, 'liquidacionIngresos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos-recibos/{params?}', [CompararDocumentoOrigenController::class, 'liquidacionIngresosRecibos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-obligacion-egresos/{params?}', [CompararDocumentoOrigenController::class, 'obligacionEgresos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-egresos-obligacion/{params?}', [CompararDocumentoOrigenController::class, 'egresosObligacion'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos-hasta-2025/{params?}', [CompararDocumentoOrigenController::class, 'nominaEgresosHasta2025'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos/{params?}', [CompararDocumentoOrigenController::class, 'nominaEgresos'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/trazabilidad-radicados/{params?}', [TrazabilidadAlmacenController::class, 'radicados'])->where('params', '.*');
Route::any('contabilidad/herramientas/estado-comprobantes/trazabilidad-entradas-almacen/{params?}', [TrazabilidadAlmacenController::class, 'entradas'])->where('params', '.*');

Route::any('contabilidad/herramientas/nivel-cuentas/{params?}', [NivelCuentasController::class, 'editar'])->where('params', '.*');

/* Reflejar documentos */
Route::any('contabilidad/herramientas/reflejar/egreso-nomina/buscar/{params?}', [EgresoNominaController::class, 'buscar'])->where('params', '.*');
Route::any('contabilidad/herramientas/reflejar/egreso-nomina/ver/{params?}', [EgresoNominaController::class, 'ver'])->where('params', '.*');

Route::any('contabilidad/herramientas/reflejar/aprobar-nomina/buscar/{params?}', [AprobarNominaController::class, 'buscar'])->where('params', '.*');
Route::any('contabilidad/herramientas/reflejar/aprobar-nomina/ver/{params?}', [AprobarNominaController::class, 'ver'])->where('params', '.*');

Route::any('contabilidad/herramientas/reflejar/traslados-bancarios/ver/{params?}', [ReflejarTrasladosBancariosController::class, 'ver'])->where('params', '.*');
Route::any('contabilidad/herramientas/reflejar/recibo-caja/ver/{params?}', [ReflejarReciboCajaController::class, 'ver'])->where('params', '.*');

Route::any('contabilidad/herramientas/liquidacion-ingresos-internos/buscar/{params?}', [LiquidacionesController::class, 'buscarReflejar'])->where('params', '.*');
Route::any('contabilidad/herramientas/liquidacion-ingresos-internos/ver/{params?}', [LiquidacionesController::class, 'verReflejar'])->where('params', '.*');

Route::any('contabilidad/herramientas/liquidacion-transferencia/buscar/{params?}', [LiquidacionesController::class, 'buscarTransferenciaReflejar'])->where('params', '.*');
Route::any('contabilidad/herramientas/liquidacion-transferencia/ver/{params?}', [LiquidacionesController::class, 'verTransferenciaReflejar'])->where('params', '.*');

Route::any('contabilidad/herramientas/comprobante-ingresos-internos/buscar/{params?}', [RecaudosController::class, 'buscarReflejar'])->where('params', '.*');
Route::any('contabilidad/herramientas/comprobante-ingresos-internos/ver/{params?}', [RecaudosController::class, 'verReflejar'])->where('params', '.*');

Route::any('contabilidad/herramientas/comprobante-transferencia/buscar/{params?}', [RecaudosController::class, 'buscarTransferenciaReflejar'])->where('params', '.*');
Route::any('contabilidad/herramientas/comprobante-transferencia/ver/{params?}', [RecaudosController::class, 'verTransferenciaReflejar'])->where('params', '.*');

Route::any('contabilidad/herramientas/pago-recaudo-terceros/buscar/{params?}', [PagoTercerosController::class, 'buscarReflejar'])->where('params', '.*');
Route::any('contabilidad/herramientas/pago-recaudo-terceros/ver/{params?}', [PagoTercerosController::class, 'verReflejar'])->where('params', '.*');

Route::any('contabilidad/herramientas/reflejar/menu/{params?}', [MenuReflejarController::class, 'menu'])->where('params', '.*');
