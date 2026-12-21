<?php

use App\Http\Controllers\Tesoreria\Herramientas\CambioBancoMenuController;
use App\Http\Controllers\Tesoreria\Herramientas\DeclaracionRetencionesController;
use App\Http\Controllers\Tesoreria\Ica\RetencionesController;
use App\Http\Controllers\Tesoreria\Ica\ReversionLiquidacionIcaController;
use App\Http\Controllers\Tesoreria\Informes\InformeIcaActividadController;
use App\Http\Controllers\Tesoreria\Informes\InformeRetencionesController;
use App\Http\Controllers\Tesoreria\Informes\ReporteLegalizacionesController;
use App\Http\Controllers\Tesoreria\Informes\ReporteRecaudosPorClasificarController;
use App\Http\Controllers\Tesoreria\Ingresos\IngresosMenuController;
use App\Http\Controllers\Tesoreria\Ingresos\IngresosOtrosTributosController;
use App\Http\Controllers\Tesoreria\Ingresos\IngresosPredialController;
use App\Http\Controllers\Tesoreria\Ingresos\OtrosRecaudosController;
use App\Http\Controllers\Tesoreria\Pagos\CambioBancoEgresoController;
use App\Http\Controllers\Tesoreria\Pagos\CambioBancoEgresoNominaController;
use App\Http\Controllers\Tesoreria\Pagos\DevolucionComisionController;
use App\Http\Controllers\Tesoreria\Pagos\EgresoNomina\EgresoNominaController;
use App\Http\Controllers\Tesoreria\Pagos\EgresosController;
use App\Http\Controllers\Tesoreria\Pagos\NotasBancariasController;
use App\Http\Controllers\Tesoreria\Pagos\Obligaciones\ObligacionesController;
use App\Http\Controllers\Tesoreria\Pagos\PagoTerceros\PagoTercerosController;
use App\Http\Controllers\Tesoreria\Predial\ReconocimientoLiquidacionController;
use App\Http\Controllers\Tesoreria\Recaudos\AnularReciboCajaController;
use App\Http\Controllers\Tesoreria\Recaudos\CambioBancoIngresoInternoController;
use App\Http\Controllers\Tesoreria\Recaudos\CambioBancoRecaudoTransferenciaController;
use App\Http\Controllers\Tesoreria\Recaudos\CambioBancoReciboController;
use App\Http\Controllers\Tesoreria\Recaudos\IdentificarRecaudoController;
use App\Http\Controllers\Tesoreria\Recaudos\IngresoBienesServiciosController;
use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionBienesServiciosController;
use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionesController;
use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionTransferenciaController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudoPorClasificarController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudosController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudoTransferenciaController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudoTransferenciaSgrController;
use App\Http\Controllers\Tesoreria\Recaudos\ReciboCajaController;
use App\Http\Controllers\Tesoreria\Recaudos\ReservasController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionLiquidacionIngresosInternosController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionLiquidacionRecaudoTransferenciaController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionOtrosTributosController;
use App\Http\Controllers\Tesoreria\Recaudos\SuperavitController;
use App\Http\Controllers\Tesoreria\Recursos\RetencionesPagoController;
use Illuminate\Support\Facades\Route;

/* Recursos */

//Retenciones pagos
Route::get('tesoreria/recursos/retenciones-pagos/buscar', [RetencionesPagoController::class, 'buscar']);
Route::get('tesoreria/recursos/retenciones-pagos/crear', [RetencionesPagoController::class, 'crear']);
Route::get('tesoreria/recursos/retenciones-pagos/ver/{codigo}', [RetencionesPagoController::class, 'ver']);
Route::get('tesoreria/recursos/retenciones-pagos/editar/{codigo}', [RetencionesPagoController::class, 'editar']);
Route::post('tesoreria/recursos/retenciones-pagos/busqueda', [RetencionesPagoController::class, 'getBusqueda']);
Route::post('tesoreria/recursos/retenciones-pagos/estado', [RetencionesPagoController::class, 'cambiarEstado']);
Route::post('tesoreria/recursos/retenciones-pagos/datos-iniciales', [RetencionesPagoController::class, 'getDatosIniciales']);
Route::post('tesoreria/recursos/retenciones-pagos/cuentas', [RetencionesPagoController::class, 'getCuentas']);
Route::post('tesoreria/recursos/retenciones-pagos/cuenta', [RetencionesPagoController::class, 'getCuenta']);
Route::post('tesoreria/recursos/retenciones-pagos/fuentes', [RetencionesPagoController::class, 'getFuentes']);
Route::post('tesoreria/recursos/retenciones-pagos/clasificadoras', [RetencionesPagoController::class, 'getClasificadoras']);
Route::post('tesoreria/recursos/retenciones-pagos/guardar', [RetencionesPagoController::class, 'guardar']);
Route::post('tesoreria/recursos/retenciones-pagos/actualizar', [RetencionesPagoController::class, 'actualizar']);
Route::post('tesoreria/recursos/retenciones-pagos/datos', [RetencionesPagoController::class, 'getDatos']);
Route::post('tesoreria/recursos/retenciones-pagos/pdf', [RetencionesPagoController::class, 'pdf']);
Route::post('tesoreria/recursos/retenciones-pagos/excel', [RetencionesPagoController::class, 'excel']);

/* Pagos */

//Devolución de comisión
Route::get('tesoreria/pagos/devolucion-comision/crear', [DevolucionComisionController::class, 'crear']);
Route::get('tesoreria/pagos/devolucion-comision/buscar', [DevolucionComisionController::class, 'buscar']);
Route::get('tesoreria/pagos/devolucion-comision/ver/{consecutivo}', [DevolucionComisionController::class, 'ver']);
Route::post('tesoreria/pagos/devolucion-comision/datos-iniciales', [DevolucionComisionController::class, 'getDatosIniciales']);
Route::post('tesoreria/pagos/devolucion-comision/guardar', [DevolucionComisionController::class, 'guardar']);
Route::post('tesoreria/pagos/devolucion-comision/busqueda', [DevolucionComisionController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/devolucion-comision/anular', [DevolucionComisionController::class, 'anular']);
Route::post('tesoreria/pagos/devolucion-comision/excel', [DevolucionComisionController::class, 'excel']);
Route::post('tesoreria/pagos/devolucion-comision/datos', [DevolucionComisionController::class, 'getDatos']);
Route::post('tesoreria/pagos/devolucion-comision/pdf', [DevolucionComisionController::class, 'pdf']);

Route::get('tesoreria/pagos/egresos/crear', [EgresosController::class, 'crear']);
Route::get('tesoreria/pagos/egresos/buscar', [EgresosController::class, 'buscar']);
Route::get('tesoreria/pagos/egresos/ver/{numero}', [EgresosController::class, 'ver']);
Route::get('tesoreria/pagos/egresos/editar/{numero}', [EgresosController::class, 'editar']);
Route::post('tesoreria/pagos/egresos/datos-iniciales', [EgresosController::class, 'getDatosIniciales']);
Route::post('tesoreria/pagos/egresos/ordenes', [EgresosController::class, 'getOrdenes']);
Route::post('tesoreria/pagos/egresos/orden', [EgresosController::class, 'getOrden']);
Route::post('tesoreria/pagos/egresos/cuentas', [EgresosController::class, 'getCuentas']);
Route::post('tesoreria/pagos/egresos/cheque', [EgresosController::class, 'getCheque']);
Route::post('tesoreria/pagos/egresos/guardar', [EgresosController::class, 'guardar']);
Route::post('tesoreria/pagos/egresos/busqueda', [EgresosController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/egresos/anular', [EgresosController::class, 'anular']);
Route::post('tesoreria/pagos/egresos/reversar', [EgresosController::class, 'reversar']);
Route::post('tesoreria/pagos/egresos/actualizar', [EgresosController::class, 'actualizar']);
Route::post('tesoreria/pagos/egresos/datos', [EgresosController::class, 'getDatos']);
Route::post('tesoreria/pagos/egresos/pdf', [EgresosController::class, 'pdf']);
Route::post('tesoreria/pagos/egresos/excel', [EgresosController::class, 'excel']);

Route::get('tesoreria/pagos/notas-bancarias/crear', [NotasBancariasController::class, 'crear']);
Route::get('tesoreria/pagos/notas-bancarias/buscar', [NotasBancariasController::class, 'buscar']);
Route::get('tesoreria/pagos/notas-bancarias/ver/{numero}', [NotasBancariasController::class, 'ver']);
Route::post('tesoreria/pagos/notas-bancarias/datos-iniciales', [NotasBancariasController::class, 'getDatosIniciales']);
Route::post('tesoreria/pagos/notas-bancarias/gastos', [NotasBancariasController::class, 'getGastos']);
Route::post('tesoreria/pagos/notas-bancarias/cuenta', [NotasBancariasController::class, 'getCuenta']);
Route::post('tesoreria/pagos/notas-bancarias/guardar', [NotasBancariasController::class, 'guardar']);
Route::post('tesoreria/pagos/notas-bancarias/actualizar', [NotasBancariasController::class, 'actualizar']);
Route::post('tesoreria/pagos/notas-bancarias/busqueda', [NotasBancariasController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/notas-bancarias/anular', [NotasBancariasController::class, 'anular']);
Route::post('tesoreria/pagos/notas-bancarias/excel', [NotasBancariasController::class, 'excel']);
Route::post('tesoreria/pagos/notas-bancarias/datos', [NotasBancariasController::class, 'getDatos']);
Route::post('tesoreria/pagos/notas-bancarias/pdf', [NotasBancariasController::class, 'pdf']);

Route::get('tesoreria/recaudos/superavit/crear', [SuperavitController::class, 'crear']);
Route::get('tesoreria/recaudos/superavit/buscar', [SuperavitController::class, 'buscar']);
Route::get('tesoreria/recaudos/superavit/ver/{consecutivo}', [SuperavitController::class, 'ver']);
Route::post('tesoreria/recaudos/superavit/datos-iniciales', [SuperavitController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/superavit/ingresos', [SuperavitController::class, 'getIngresos']);
Route::post('tesoreria/recaudos/superavit/guardar', [SuperavitController::class, 'guardar']);
Route::post('tesoreria/recaudos/superavit/actualizar', [SuperavitController::class, 'actualizar']);
Route::post('tesoreria/recaudos/superavit/busqueda', [SuperavitController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/superavit/anular', [SuperavitController::class, 'anular']);
Route::post('tesoreria/recaudos/superavit/excel', [SuperavitController::class, 'excel']);
Route::post('tesoreria/recaudos/superavit/datos', [SuperavitController::class, 'getDatos']);
Route::post('tesoreria/recaudos/superavit/pdf', [SuperavitController::class, 'pdf']);

Route::get('tesoreria/recaudos/reservas/crear', [ReservasController::class, 'crear']);
Route::get('tesoreria/recaudos/reservas/buscar', [ReservasController::class, 'buscar']);
Route::get('tesoreria/recaudos/reservas/ver/{consecutivo}', [ReservasController::class, 'ver']);
Route::post('tesoreria/recaudos/reservas/datos-iniciales', [ReservasController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/reservas/acuerdos', [ReservasController::class, 'getAcuerdos']);
Route::post('tesoreria/recaudos/reservas/ingresos', [ReservasController::class, 'getIngresos']);
Route::post('tesoreria/recaudos/reservas/guardar', [ReservasController::class, 'guardar']);
Route::post('tesoreria/recaudos/reservas/actualizar', [ReservasController::class, 'actualizar']);
Route::post('tesoreria/recaudos/reservas/busqueda', [ReservasController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/reservas/anular', [ReservasController::class, 'anular']);
Route::post('tesoreria/recaudos/reservas/excel', [ReservasController::class, 'excel']);
Route::post('tesoreria/recaudos/reservas/datos', [ReservasController::class, 'getDatos']);
Route::post('tesoreria/recaudos/reservas/pdf', [ReservasController::class, 'pdf']);

//Pagos de nómina
Route::any('tesoreria/pagos/nomina/menu', [EgresoNominaController::class, 'menu']);
Route::any('tesoreria/pagos/nomina/empleados/crear', [EgresoNominaController::class, 'crearEmpleados']);
Route::any('tesoreria/pagos/nomina/planilla/crear', [EgresoNominaController::class, 'crearPlanilla']);
Route::any('tesoreria/pagos/nomina/descuentos/crear', [EgresoNominaController::class, 'crearDescuentos']);

Route::any('tesoreria/pagos/nomina/empleados/ver/{tipoEgreso?}/{id?}', [EgresoNominaController::class, 'verEmpleados']);
Route::any('tesoreria/pagos/nomina/planilla/ver/{tipoEgreso?}/{id?}', [EgresoNominaController::class, 'verPlanilla']);
Route::any('tesoreria/pagos/nomina/descuentos/ver/{tipoEgreso?}/{id?}', [EgresoNominaController::class, 'verDescuentos']);

Route::any('tesoreria/pagos/nomina/empleados/buscar', [EgresoNominaController::class, 'buscarEmpleados']);
Route::any('tesoreria/pagos/nomina/planilla/buscar', [EgresoNominaController::class, 'buscarPlanilla']);
Route::any('tesoreria/pagos/nomina/descuentos/buscar', [EgresoNominaController::class, 'buscarDescuentos']);

Route::any('tesoreria/pagos/nomina/empleados/pdf/{tipoEgreso?}/{id?}', [EgresoNominaController::class, 'pdf']);
Route::any('tesoreria/pagos/nomina/planilla/pdf/{tipoEgreso?}/{id?}', [EgresoNominaController::class, 'pdf']);
Route::any('tesoreria/pagos/nomina/descuentos/pdf/{tipoEgreso?}/{id?}', [EgresoNominaController::class, 'pdf']);

//Pago terceros
Route::any('tesoreria/pagos/terceros/crear', [PagoTercerosController::class, 'crear']);
Route::any('tesoreria/pagos/terceros/buscar', [PagoTercerosController::class, 'buscar']);
Route::any('tesoreria/pagos/terceros/ver/{id?}', [PagoTercerosController::class, 'ver']);
Route::any('tesoreria/pagos/terceros/pdf/{id?}', [PagoTercerosController::class, 'pdf']);

//Obligaciones
Route::any('tesoreria/pagos/obligaciones/crear', [ObligacionesController::class, 'crear']);
Route::any('tesoreria/pagos/obligaciones/buscar', [ObligacionesController::class, 'buscar']);
Route::any('tesoreria/pagos/obligaciones/ver/{id?}', [ObligacionesController::class, 'ver']);
Route::any('tesoreria/pagos/obligaciones/pdf/{id?}', [ObligacionesController::class, 'pdf']);

//Cambio de banco
Route::any('tesoreria/cambio-banco/menu', [CambioBancoMenuController::class, 'menu']);
Route::any('tesoreria/cambio-banco/egresos/buscar', [CambioBancoEgresoController::class, 'buscar']);
Route::any('tesoreria/cambio-banco/egresos/ver/{id?}', [CambioBancoEgresoController::class, 'ver']);
Route::any('tesoreria/cambio-banco/egresos-nomina/buscar', [CambioBancoEgresoNominaController::class, 'buscar']);
Route::any('tesoreria/cambio-banco/egresos-nomina/ver/{id?}', [CambioBancoEgresoNominaController::class, 'ver']);
Route::any('tesoreria/cambio-banco/recibos-caja/buscar', [CambioBancoReciboController::class, 'buscar']);
Route::any('tesoreria/cambio-banco/recibos-caja/ver/{id?}', [CambioBancoReciboController::class, 'ver']);
Route::any('tesoreria/cambio-banco/recaudos-transferencia/buscar', [CambioBancoRecaudoTransferenciaController::class, 'buscar']);
Route::any('tesoreria/cambio-banco/recaudos-transferencia/ver/{id?}', [CambioBancoRecaudoTransferenciaController::class, 'ver']);
Route::any('tesoreria/cambio-banco/ingresos-internos/buscar', [CambioBancoIngresoInternoController::class, 'buscar']);
Route::any('tesoreria/cambio-banco/ingresos-internos/ver/{id?}', [CambioBancoIngresoInternoController::class, 'ver']);

//Predial
Route::any('tesoreria/predial/reconocimiento', [ReconocimientoLiquidacionController::class, 'reconocimiento']);

/* Recaudos */
Route::any('tesoreria/recaudos/transferencia/buscar', [RecaudoTransferenciaController::class, 'buscar']);
Route::any('tesoreria/recaudos/transferencia/crear', [RecaudoTransferenciaController::class, 'crear']);
Route::any('tesoreria/recaudos/transferencia/ver/{id?}', [RecaudoTransferenciaController::class, 'ver']);
Route::post('tesoreria/recaudos/transferencia/excel', [RecaudoTransferenciaController::class, 'excel']);
Route::any('tesoreria/recaudos/transferencia/pdf/{id?}', [RecaudoTransferenciaController::class, 'pdf']);
Route::post('tesoreria/recaudos/transferencia/busqueda', [RecaudoTransferenciaController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/transferencia/liquidaciones', [RecaudoTransferenciaController::class, 'getLiquidaciones']);
Route::post('tesoreria/recaudos/transferencia/cuentas-bancarias', [RecaudoTransferenciaController::class, 'getCuentasBancarias']);
Route::post('tesoreria/recaudos/transferencia/medios-pago', [RecaudoTransferenciaController::class, 'getMediosPago']);
Route::post('tesoreria/recaudos/transferencia/datos', [RecaudoTransferenciaController::class, 'getDatos']);
Route::post('tesoreria/recaudos/transferencia/guardar', [RecaudoTransferenciaController::class, 'guardar']);
Route::post('tesoreria/recaudos/transferencia/actualizar', [RecaudoTransferenciaController::class, 'actualizar']);
Route::post('tesoreria/recaudos/transferencia/anular', [RecaudoTransferenciaController::class, 'anular']);

Route::get('tesoreria/recaudos/transferencia-sgr/crear', [RecaudoTransferenciaSgrController::class, 'crear']);
Route::get('tesoreria/recaudos/transferencia-sgr/buscar', [RecaudoTransferenciaSgrController::class, 'buscar']);
Route::get('tesoreria/recaudos/transferencia-sgr/ver/{consecutivo}', [RecaudoTransferenciaSgrController::class, 'ver']);
Route::post('tesoreria/recaudos/transferencia-sgr/datos-iniciales', [RecaudoTransferenciaSgrController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/transferencia-sgr/retenciones', [RecaudoTransferenciaSgrController::class, 'getRetenciones']);
Route::post('tesoreria/recaudos/transferencia-sgr/cuentas-bancarias', [RecaudoTransferenciaSgrController::class, 'getCuentasBancarias']);
Route::post('tesoreria/recaudos/transferencia-sgr/fuentes', [RecaudoTransferenciaSgrController::class, 'getFuentes']);
Route::post('tesoreria/recaudos/transferencia-sgr/terceros', [RecaudoTransferenciaSgrController::class, 'getTerceros']);
Route::post('tesoreria/recaudos/transferencia-sgr/tercero', [RecaudoTransferenciaSgrController::class, 'getTercero']);
Route::post('tesoreria/recaudos/transferencia-sgr/letras', [RecaudoTransferenciaSgrController::class, 'getLetras']);
Route::post('tesoreria/recaudos/transferencia-sgr/guardar', [RecaudoTransferenciaSgrController::class, 'guardar']);
Route::post('tesoreria/recaudos/transferencia-sgr/busqueda', [RecaudoTransferenciaSgrController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/transferencia-sgr/anular', [RecaudoTransferenciaSgrController::class, 'anular']);
Route::post('tesoreria/recaudos/transferencia-sgr/datos', [RecaudoTransferenciaSgrController::class, 'getDatos']);
Route::post('tesoreria/recaudos/transferencia-sgr/pdf', [RecaudoTransferenciaSgrController::class, 'pdf']);

Route::any('tesoreria/recaudos/ingresos-internos/buscar', [RecaudosController::class, 'buscar']);
Route::any('tesoreria/recaudos/ingresos-internos/crear', [RecaudosController::class, 'crear']);
Route::any('tesoreria/recaudos/ingresos-internos/ver/{id?}', [RecaudosController::class, 'ver']);
Route::any('tesoreria/recaudos/ingresos-internos/pdf/{id?}/{tipo?}', [RecaudosController::class, 'pdf'])->middleware('menu:tesoreria/recaudos/ingresos-internos/crear');

Route::any('tesoreria/liquidaciones/ingresos-internos/buscar', [LiquidacionesController::class, 'buscar']);
Route::any('tesoreria/liquidaciones/ingresos-internos/crear', [LiquidacionesController::class, 'crear']);
Route::any('tesoreria/liquidaciones/ingresos-internos/ver/{id?}', [LiquidacionesController::class, 'ver']);
Route::any('tesoreria/liquidaciones/ingresos-internos/pdf/{id?}/{tipo?}', [LiquidacionesController::class, 'pdf'])->middleware('menu:tesoreria/liquidaciones/ingresos-internos/crear');
Route::get('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/crear', [ReversionLiquidacionIngresosInternosController::class, 'crear']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/buscar', [ReversionLiquidacionIngresosInternosController::class, 'buscar']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/ver/{consecutivo}', [ReversionLiquidacionIngresosInternosController::class, 'ver']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/datos-iniciales', [ReversionLiquidacionIngresosInternosController::class, 'getDatosIniciales']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/liquidaciones', [ReversionLiquidacionIngresosInternosController::class, 'getLiquidaciones']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/lineas', [ReversionLiquidacionIngresosInternosController::class, 'getLineas']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/guardar', [ReversionLiquidacionIngresosInternosController::class, 'guardar']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/busqueda', [ReversionLiquidacionIngresosInternosController::class, 'getBusqueda']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/datos', [ReversionLiquidacionIngresosInternosController::class, 'getDatos']);

Route::any('tesoreria/liquidaciones/transferencia/buscar', [LiquidacionTransferenciaController::class, 'buscar']);
Route::any('tesoreria/liquidaciones/transferencia/crear', [LiquidacionTransferenciaController::class, 'crear']);
Route::any('tesoreria/liquidaciones/transferencia/ver/{id?}', [LiquidacionTransferenciaController::class, 'ver']);
Route::any('tesoreria/liquidaciones/transferencia/pdf/{id?}/{tipo?}', [LiquidacionTransferenciaController::class, 'pdf']);
Route::post('tesoreria/liquidaciones/transferencia/excel', [LiquidacionTransferenciaController::class, 'excel']);
Route::post('tesoreria/liquidaciones/transferencia/busqueda', [LiquidacionTransferenciaController::class, 'getBusqueda']);
Route::post('tesoreria/liquidaciones/transferencia/datos-iniciales', [LiquidacionTransferenciaController::class, 'getDatosIniciales']);
Route::post('tesoreria/liquidaciones/transferencia/terceros', [LiquidacionTransferenciaController::class, 'getTerceros']);
Route::post('tesoreria/liquidaciones/transferencia/datos', [LiquidacionTransferenciaController::class, 'getDatos']);
Route::post('tesoreria/liquidaciones/transferencia/guardar', [LiquidacionTransferenciaController::class, 'guardar']);
Route::post('tesoreria/liquidaciones/transferencia/actualizar', [LiquidacionTransferenciaController::class, 'actualizar']);
Route::post('tesoreria/liquidaciones/transferencia/anular', [LiquidacionTransferenciaController::class, 'anular']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/crear', [ReversionLiquidacionRecaudoTransferenciaController::class, 'crear']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/buscar', [ReversionLiquidacionRecaudoTransferenciaController::class, 'buscar']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/ver/{consecutivo}', [ReversionLiquidacionRecaudoTransferenciaController::class, 'ver']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/datos-iniciales', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getDatosIniciales']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/liquidaciones', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getLiquidaciones']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/lineas', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getLineas']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/guardar', [ReversionLiquidacionRecaudoTransferenciaController::class, 'guardar']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/busqueda', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getBusqueda']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/datos', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getDatos']);
Route::any('tesoreria/liquidaciones/bienes-servicios/crear', [LiquidacionBienesServiciosController::class, 'crear']);
Route::any('tesoreria/liquidaciones/bienes-servicios/buscar', [LiquidacionBienesServiciosController::class, 'buscar']);
Route::any('tesoreria/liquidaciones/bienes-servicios/ver/{id?}', [LiquidacionBienesServiciosController::class, 'ver']);
Route::any('tesoreria/recaudos/bienes-servicios/crear', [IngresoBienesServiciosController::class, 'crear']);
Route::any('tesoreria/recaudos/bienes-servicios/buscar', [IngresoBienesServiciosController::class, 'buscar']);
Route::any('tesoreria/recaudos/bienes-servicios/ver/{id?}', [IngresoBienesServiciosController::class, 'ver']);
Route::any('tesoreria/recaudos/por-clasificar/crear', [RecaudoPorClasificarController::class, 'crear']);
Route::any('tesoreria/recaudos/por-clasificar/buscar', [RecaudoPorClasificarController::class, 'buscar']);
Route::any('tesoreria/recaudos/por-clasificar/ver/{id?}', [RecaudoPorClasificarController::class, 'ver']);
Route::any('tesoreria/recaudos/identificar/crear', [IdentificarRecaudoController::class, 'crear']);
Route::any('tesoreria/recaudos/identificar/buscar', [IdentificarRecaudoController::class, 'buscar']);
Route::any('tesoreria/recaudos/identificar/ver/{id?}', [IdentificarRecaudoController::class, 'ver']);
Route::any('tesoreria/recaudos/recibos-caja/crear', [ReciboCajaController::class, 'crear']);
Route::any('tesoreria/recaudos/recibos-caja/buscar', [ReciboCajaController::class, 'buscar']);
Route::any('tesoreria/recaudos/recibos-caja/ver/{id?}', [ReciboCajaController::class, 'ver']);
Route::any('tesoreria/recaudos/anular-recibos-caja/buscar', [AnularReciboCajaController::class, 'buscar']);
Route::any('tesoreria/recaudos/anular-recibos-caja/ver/{id?}', [AnularReciboCajaController::class, 'ver']);

//Menu ingresos
Route::any('tesoreria/ingresos/menu', [IngresosMenuController::class, 'menu']);

//Ingresos predial
Route::get('tesoreria/ingresos/predial/buscar', [IngresosPredialController::class, 'buscar']);
Route::get('tesoreria/ingresos/predial/crear', [IngresosPredialController::class, 'crear']);
Route::get('tesoreria/ingresos/predial/editar/{codigo}', [IngresosPredialController::class, 'editar']);
Route::post('tesoreria/ingresos/predial/datos-iniciales', [IngresosPredialController::class, 'getDatosIniciales']);
Route::post('tesoreria/ingresos/predial/cuentas', [IngresosPredialController::class, 'getCuentas']);
Route::post('tesoreria/ingresos/predial/cuenta', [IngresosPredialController::class, 'getCuenta']);
Route::post('tesoreria/ingresos/predial/fuentes', [IngresosPredialController::class, 'getFuentes']);
Route::post('tesoreria/ingresos/predial/clasificadoras', [IngresosPredialController::class, 'getClasificadoras']);
Route::post('tesoreria/ingresos/predial/datos', [IngresosPredialController::class, 'getDatos']);
Route::post('tesoreria/ingresos/predial/guardar', [IngresosPredialController::class, 'guardar']);
Route::post('tesoreria/ingresos/predial/actualizar', [IngresosPredialController::class, 'actualizar']);
Route::post('tesoreria/ingresos/predial/busqueda', [IngresosPredialController::class, 'getBusqueda']);
Route::post('tesoreria/ingresos/predial/estado', [IngresosPredialController::class, 'cambiarEstado']);
Route::post('tesoreria/ingresos/predial/excel', [IngresosPredialController::class, 'excel']);

//Ingresos otros tributos (Recaudo Impuestos)
Route::get('tesoreria/ingresos/otros-tributos/buscar', [IngresosOtrosTributosController::class, 'buscar']);
Route::get('tesoreria/ingresos/otros-tributos/crear', [IngresosOtrosTributosController::class, 'crear']);
Route::get('tesoreria/ingresos/otros-tributos/editar/{codigo}', [IngresosOtrosTributosController::class, 'editar']);
Route::post('tesoreria/ingresos/otros-tributos/datos-iniciales', [IngresosOtrosTributosController::class, 'getDatosIniciales']);
Route::post('tesoreria/ingresos/otros-tributos/cuentas', [IngresosOtrosTributosController::class, 'getCuentas']);
Route::post('tesoreria/ingresos/otros-tributos/cuenta', [IngresosOtrosTributosController::class, 'getCuenta']);
Route::post('tesoreria/ingresos/otros-tributos/fuentes', [IngresosOtrosTributosController::class, 'getFuentes']);
Route::post('tesoreria/ingresos/otros-tributos/clasificadoras', [IngresosOtrosTributosController::class, 'getClasificadoras']);
Route::post('tesoreria/ingresos/otros-tributos/datos', [IngresosOtrosTributosController::class, 'getDatos']);
Route::post('tesoreria/ingresos/otros-tributos/guardar', [IngresosOtrosTributosController::class, 'guardar']);
Route::post('tesoreria/ingresos/otros-tributos/actualizar', [IngresosOtrosTributosController::class, 'actualizar']);
Route::post('tesoreria/ingresos/otros-tributos/busqueda', [IngresosOtrosTributosController::class, 'getBusqueda']);
Route::post('tesoreria/ingresos/otros-tributos/excel', [IngresosOtrosTributosController::class, 'excel']);

//Otros recaudos
Route::any('tesoreria/ingresos/otros-recaudos/ver/{consecutivo?}', [OtrosRecaudosController::class, 'ver']);
Route::any('tesoreria/ingresos/otros-recaudos/crear', [OtrosRecaudosController::class, 'crear']);
Route::any('tesoreria/ingresos/otros-recaudos/buscar', [OtrosRecaudosController::class, 'buscar']);
Route::any('tesoreria/ingresos/otros-recaudos/pdf/{identificador?}', [OtrosRecaudosController::class, 'pdf']);
Route::any('tesoreria/ingresos/otros-recaudos/factura-pdf/{identificador?}', [OtrosRecaudosController::class, 'facturaPdf']);
Route::get('tesoreria/recaudos/reversion-otros-tributos/crear', [ReversionOtrosTributosController::class, 'crear']);
Route::get('tesoreria/recaudos/reversion-otros-tributos/buscar', [ReversionOtrosTributosController::class, 'buscar']);
Route::get('tesoreria/recaudos/reversion-otros-tributos/ver/{consecutivo}', [ReversionOtrosTributosController::class, 'ver']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/datos-iniciales', [ReversionOtrosTributosController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/liquidaciones', [ReversionOtrosTributosController::class, 'getLiquidaciones']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/lineas', [ReversionOtrosTributosController::class, 'getLineas']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/guardar', [ReversionOtrosTributosController::class, 'guardar']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/busqueda', [ReversionOtrosTributosController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/datos', [ReversionOtrosTributosController::class, 'getDatos']);


/* ICA */
Route::any('tesoreria/ica/reversion-liquidacion-ica/crear', [ReversionLiquidacionIcaController::class, 'crear']);

//Retenciones
Route::any('tesoreria/ica/buscar', [RetencionesController::class, 'buscar']);
Route::any('tesoreria/ica/crear', [RetencionesController::class, 'crear']);
Route::any('tesoreria/ica/ver/{id?}', [RetencionesController::class, 'ver']);
Route::any('tesoreria/ica/pdf/{intId}', [RetencionesController::class, 'pdf']);

/* SCAFFOLD:InformeRetenciones — Informe de retenciones */
Route::any('tesoreria/informes/retenciones/menu', [InformeRetencionesController::class, 'menu']);
Route::any('tesoreria/informes/retenciones/general', [InformeRetencionesController::class, 'general']);
Route::any('tesoreria/informes/retenciones/detallado/{consecutivo?}', [InformeRetencionesController::class, 'detallado']);
/* /SCAFFOLD:InformeRetenciones */

Route::any('tesoreria/informes/reporte-legalizaciones/reporte', [ReporteLegalizacionesController::class, 'reporte']);

Route::any('tesoreria/informes/recaudos-por-clasificar', [ReporteRecaudosPorClasificarController::class, 'reporte']);

Route::any('tesoreria/informes/informe-ica-actividad/reporte', [InformeIcaActividadController::class, 'informeIcaActividad']);

//Informe de retenciones
Route::any('tesoreria/herramientas/declaracion-retenciones/menu', [DeclaracionRetencionesController::class, 'menu']);
Route::any('tesoreria/herramientas/declaracion-retenciones/por-documento', [DeclaracionRetencionesController::class, 'documento']);
Route::any('tesoreria/herramientas/declaracion-retenciones/por-banco', [DeclaracionRetencionesController::class, 'banco']);
Route::any('tesoreria/herramientas/declaracion-retenciones/exportar', [DeclaracionRetencionesController::class, 'exportar']);
