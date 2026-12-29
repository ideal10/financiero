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
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\ReflejarLiquidacionIngresosInternosController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\ReflejarLiquidacionTransferenciaController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\ReflejarPagoTercerosController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\ReflejarRecaudoIngresosInternosController;
use App\Http\Controllers\Contabilidad\Herramientas\Reflejar\ReflejarRecaudoTransferenciaController;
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
use Illuminate\Support\Facades\Route;

/* Recursos */

//Catalogo de cuentas
Route::any('contabilidad/recursos/catalogo-cuentas/buscar', [CatalogoCuentasController::class, 'buscar']);
Route::any('contabilidad/recursos/catalogo-cuentas/crear', [CatalogoCuentasController::class, 'crear']);
Route::any('contabilidad/recursos/catalogo-cuentas/ver/{id?}', [CatalogoCuentasController::class, 'ver']);

/* Procesos */

Route::any('contabilidad/procesos/radicar-destino/crear', [RadicarDestinoController::class, 'crear']);
Route::any('contabilidad/procesos/radicar-destino/buscar', [RadicarDestinoController::class, 'buscar']);
Route::any('contabilidad/procesos/radicar-destino/ver/{id?}', [RadicarDestinoController::class, 'ver']);

//Comprobante
Route::any('contabilidad/procesos/comprobantes/buscar/{categoria?}/{tipoComprobante?}/{idComprobante?}', [ComprobanteController::class, 'buscar']);
Route::any('contabilidad/procesos/comprobantes/crear', [ComprobanteController::class, 'crear']);

//Cierre de resultados
Route::any('contabilidad/procesos/cierre-resultados', [CierreResultadosController::class, 'crear']);
Route::any('contabilidad/procesos/cierre-resultados/buscar', [CierreResultadosController::class, 'buscar']);

//Cierre de costos
Route::any('contabilidad/procesos/cierre-costos', [CierreCostosController::class, 'crear']);
Route::any('contabilidad/procesos/cierre-costos/buscar', [CierreCostosController::class, 'buscar']);

//Cierre predial y bomberil
Route::any('contabilidad/procesos/cierre-predial', [CierrePredialController::class, 'crear']);

//Conciliacion bancaria
Route::any('contabilidad/procesos/conciliacion-bancaria', [ConciliacionBancariaController::class, 'conciliar']);

/* Reportes */
Route::any('contabilidad/reportes/auxiliares/menu', [AuxiliaresMenuController::class, 'menu']);
Route::any('contabilidad/reportes/balance-prueba', [BalancePruebaController::class, 'reporte']);
Route::any('contabilidad/reportes/auxiliar-cuenta', [AuxiliarCuentaController::class, 'reporte']);
Route::any('contabilidad/reportes/auxiliar-tercero', [AuxiliarTerceroController::class, 'reporte']);
Route::any('contabilidad/reportes/auxiliar-cuenta-tercero', [AuxiliarCuentaTerceroController::class, 'reporte']);
Route::any('contabilidad/reportes/auxiliar-tercero-cuenta', [AuxiliarTerceroCuentaController::class, 'reporte']);
Route::any('contabilidad/reportes/movimientos-periodo', [MovimientosPeriodoController::class, 'reporte']);
Route::any('contabilidad/reportes/auxiliar-cuentas', [AuxiliarCuentasController::class, 'reporte']);
Route::any('contabilidad/reportes/balance-prueba-terceros', [BalancePruebaTercerosController::class, 'reporte']);
Route::any('contabilidad/reportes/informe-conciliacion', [InformeConciliacionController::class, 'reporte']);
Route::any('contabilidad/reportes/libros-oficiales/menu', [LibrosOficialesController::class, 'menu']);
Route::any('contabilidad/reportes/libro-mayor', [LibroMayorController::class, 'reporte']);
Route::any('contabilidad/reportes/libro-diario', [LibroDiarioController::class, 'reporte']);
Route::any('contabilidad/reportes/estados-financieros/menu', [EstadosFinancierosController::class, 'menu']);
Route::any('contabilidad/reportes/estados-financieros/situacion-financiera', [EstadosFinancierosController::class, 'situacionFinanciera']);
Route::any('contabilidad/reportes/estados-financieros/resultados', [EstadosFinancierosController::class, 'resultados']);

/* Herramientas */
Route::any('contabilidad/herramientas/estado-comprobantes/menu', [EstadoComprobantesMenuController::class, 'menu']);
Route::any('contabilidad/herramientas/estado-comprobantes/estructura', [EstadoComprobantesMenuController::class, 'estructura']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparacion', [EstadoComprobantesMenuController::class, 'comparacion']);
Route::any('contabilidad/herramientas/estado-comprobantes/trazabilidad', [EstadoComprobantesMenuController::class, 'trazabilidad']);
Route::any('contabilidad/herramientas/estado-comprobantes/liquidaciones-sin-recaudo/reporte', [LiquidacionesSinRecaudoController::class, 'liquidacionSinRecaudo']);

Route::any('contabilidad/herramientas/estado-comprobantes/reporte-predial-recibo-caja/reporte', [ReportePredialReciboCajaController::class, 'reportePredialReciboCaja']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados', [ComprobantesDescuadradosController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados-centro-costo', [ComprobantesDescuadradosCentroCostoController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion', [ComprobantesSinContabilizacionController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales', [RazonabilidadSaldosFinalesController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-incompletos', [ComprobantesIncompletosController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-completos', [ComprobantesCompletosController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-sin-cuenta', [ComprobantesSinCuentaController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-anulados', [ComprobantesAnuladosController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar', [ComprobantesSinUtilizarController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/cuentas-no-auxiliares', [CuentasNoAuxiliaresController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/cuentas-no-existentes', [CuentasNoExistentesController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/cabeceras-repetidas', [CabecerasRepetidasController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comprobantes-negativos', [ComprobantesNegativosController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/variaciones-relativas', [VariacionesRelativasController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso', [CompararBancoEgresoController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina', [CompararBancoEgresoNominaController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-traslados-bancarios', [CompararTesoreriaContabilidadController::class, 'trasladosBancarios']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recaudo-terceros', [CompararTesoreriaContabilidadController::class, 'recaudoTerceros']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-otros-egresos', [CompararTesoreriaContabilidadController::class, 'otrosEgresos']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-ingresos-internos', [CompararIngresosContabilidadController::class, 'ingresosInternos']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recaudo-por-clasificar', [CompararIngresosContabilidadController::class, 'recaudoPorClasificar']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recaudo-transferencias', [CompararIngresosContabilidadController::class, 'recaudoTransferencias']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-otros-recaudos', [CompararIngresosContabilidadController::class, 'otrosRecaudos']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-retenciones-ica', [CompararIngresosContabilidadController::class, 'retencionesIca']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recibos-caja', [CompararRecibosCajaContabilidadController::class, 'recibosCaja']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-recaudo-servicios-publicos', [CompararRecibosCajaContabilidadController::class, 'serviciosPublicos']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos-internos', [CompararIngresosContabilidadController::class, 'liquidacionIngresosInternos']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-recaudo-transferencia', [CompararIngresosContabilidadController::class, 'liquidacionRecaudoTransferencia']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-hasta-2025', [CompararNominaContabilidadController::class, 'liquidacionNomina']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-2026', [CompararNominaContabilidadController::class, 'liquidacionNomina2026']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-egreso-nomina-2026', [CompararNominaContabilidadController::class, 'egresoNomina2026']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-retenciones', [CompararRetencionesContabilidadController::class, 'reporte']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos', [CompararDocumentoOrigenController::class, 'liquidacionIngresos']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos-recibos', [CompararDocumentoOrigenController::class, 'liquidacionIngresosRecibos']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-obligacion-egresos', [CompararDocumentoOrigenController::class, 'obligacionEgresos']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-egresos-obligacion', [CompararDocumentoOrigenController::class, 'egresosObligacion']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos-hasta-2025', [CompararDocumentoOrigenController::class, 'nominaEgresosHasta2025']);
Route::any('contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos', [CompararDocumentoOrigenController::class, 'nominaEgresos']);
Route::any('contabilidad/herramientas/estado-comprobantes/trazabilidad-radicados', [TrazabilidadAlmacenController::class, 'radicados']);
Route::any('contabilidad/herramientas/estado-comprobantes/trazabilidad-entradas-almacen', [TrazabilidadAlmacenController::class, 'entradas']);

Route::any('contabilidad/herramientas/nivel-cuentas', [NivelCuentasController::class, 'editar']);

/* Reflejar documentos */
Route::any('contabilidad/herramientas/reflejar/egreso-nomina/buscar', [EgresoNominaController::class, 'buscar']);
Route::any('contabilidad/herramientas/reflejar/egreso-nomina/ver/{id?}', [EgresoNominaController::class, 'ver']);

Route::any('contabilidad/herramientas/reflejar/aprobar-nomina/buscar', [AprobarNominaController::class, 'buscar']);
Route::any('contabilidad/herramientas/reflejar/aprobar-nomina/ver/{id?}', [AprobarNominaController::class, 'ver']);

Route::any('contabilidad/herramientas/reflejar/traslados-bancarios/ver/{id?}', [ReflejarTrasladosBancariosController::class, 'ver']);
Route::any('contabilidad/herramientas/reflejar/recibo-caja/ver/{id?}', [ReflejarReciboCajaController::class, 'ver']);

Route::any('contabilidad/herramientas/liquidacion-ingresos-internos/buscar', [ReflejarLiquidacionIngresosInternosController::class, 'buscar']);
Route::any('contabilidad/herramientas/liquidacion-ingresos-internos/ver/{id?}', [ReflejarLiquidacionIngresosInternosController::class, 'ver']);
Route::any('contabilidad/herramientas/liquidacion-ingresos-internos/pdf/{id?}', [ReflejarLiquidacionIngresosInternosController::class, 'pdf']);
Route::post('contabilidad/herramientas/liquidacion-ingresos-internos/busqueda', [ReflejarLiquidacionIngresosInternosController::class, 'getBusqueda']);
Route::post('contabilidad/herramientas/liquidacion-ingresos-internos/datos', [ReflejarLiquidacionIngresosInternosController::class, 'getDatos']);
Route::post('contabilidad/herramientas/liquidacion-ingresos-internos/reflejar', [ReflejarLiquidacionIngresosInternosController::class, 'reflejar']);

Route::any('contabilidad/herramientas/liquidacion-transferencia/buscar', [ReflejarLiquidacionTransferenciaController::class, 'buscar']);
Route::any('contabilidad/herramientas/liquidacion-transferencia/ver/{id?}', [ReflejarLiquidacionTransferenciaController::class, 'ver']);
Route::any('contabilidad/herramientas/liquidacion-transferencia/pdf/{id?}', [ReflejarLiquidacionTransferenciaController::class, 'pdf']);
Route::post('contabilidad/herramientas/liquidacion-transferencia/busqueda', [ReflejarLiquidacionTransferenciaController::class, 'getBusqueda']);
Route::post('contabilidad/herramientas/liquidacion-transferencia/datos', [ReflejarLiquidacionTransferenciaController::class, 'getDatos']);
Route::post('contabilidad/herramientas/liquidacion-transferencia/reflejar', [ReflejarLiquidacionTransferenciaController::class, 'reflejar']);

Route::any('contabilidad/herramientas/comprobante-ingresos-internos/buscar', [ReflejarRecaudoIngresosInternosController::class, 'buscar']);
Route::any('contabilidad/herramientas/comprobante-ingresos-internos/ver/{id?}', [ReflejarRecaudoIngresosInternosController::class, 'ver']);
Route::any('contabilidad/herramientas/comprobante-ingresos-internos/pdf/{id?}', [ReflejarRecaudoIngresosInternosController::class, 'pdf']);
Route::post('contabilidad/herramientas/comprobante-ingresos-internos/busqueda', [ReflejarRecaudoIngresosInternosController::class, 'getBusqueda']);
Route::post('contabilidad/herramientas/comprobante-ingresos-internos/datos', [ReflejarRecaudoIngresosInternosController::class, 'getDatos']);
Route::post('contabilidad/herramientas/comprobante-ingresos-internos/reflejar', [ReflejarRecaudoIngresosInternosController::class, 'reflejar']);

Route::any('contabilidad/herramientas/comprobante-transferencia/buscar', [ReflejarRecaudoTransferenciaController::class, 'buscar']);
Route::any('contabilidad/herramientas/comprobante-transferencia/ver/{id?}', [ReflejarRecaudoTransferenciaController::class, 'ver']);
Route::any('contabilidad/herramientas/comprobante-transferencia/pdf/{id?}', [ReflejarRecaudoTransferenciaController::class, 'pdf']);
Route::post('contabilidad/herramientas/comprobante-transferencia/busqueda', [ReflejarRecaudoTransferenciaController::class, 'getBusqueda']);
Route::post('contabilidad/herramientas/comprobante-transferencia/datos', [ReflejarRecaudoTransferenciaController::class, 'getDatos']);
Route::post('contabilidad/herramientas/comprobante-transferencia/reflejar', [ReflejarRecaudoTransferenciaController::class, 'reflejar']);

Route::any('contabilidad/herramientas/pago-recaudo-terceros/buscar', [ReflejarPagoTercerosController::class, 'buscar']);
Route::any('contabilidad/herramientas/pago-recaudo-terceros/ver/{id?}', [ReflejarPagoTercerosController::class, 'ver']);
Route::post('contabilidad/herramientas/pago-recaudo-terceros/pdf', [ReflejarPagoTercerosController::class, 'pdf']);
Route::post('contabilidad/herramientas/pago-recaudo-terceros/busqueda', [ReflejarPagoTercerosController::class, 'getBusqueda']);
Route::post('contabilidad/herramientas/pago-recaudo-terceros/datos', [ReflejarPagoTercerosController::class, 'getDatos']);
Route::post('contabilidad/herramientas/pago-recaudo-terceros/reflejar', [ReflejarPagoTercerosController::class, 'reflejar']);

Route::any('contabilidad/herramientas/reflejar/menu', [MenuReflejarController::class, 'menu']);
