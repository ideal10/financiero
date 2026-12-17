<?php

use App\Http\Controllers\Tesoreria\Herramientas\CambioBancoMenuController;
use App\Http\Controllers\Tesoreria\Herramientas\DeclaracionRetencionesController;
use App\Http\Controllers\Tesoreria\Ica\RetencionesController;
use App\Http\Controllers\Tesoreria\Ica\ReversionLiquidacionIcaController;
use App\Http\Controllers\Tesoreria\Informes\InformeIcaActividadController;
use App\Http\Controllers\Tesoreria\Informes\InformeRetencionesController;
use App\Http\Controllers\Tesoreria\Informes\ReporteLegalizacionesController;
use App\Http\Controllers\Tesoreria\Informes\ReporteRecaudosPorClasificarController;
use App\Http\Controllers\Tesoreria\Ingresos\OtrosRecaudosController;
use App\Http\Controllers\Tesoreria\Pagos\CambioBancoEgresoController;
use App\Http\Controllers\Tesoreria\Pagos\CambioBancoEgresoNominaController;
use App\Http\Controllers\Tesoreria\Pagos\EgresoNomina\EgresoNominaController;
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
use App\Http\Controllers\Tesoreria\Recaudos\RecaudoPorClasificarController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudosController;
use App\Http\Controllers\Tesoreria\Recaudos\ReciboCajaController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionLiquidacionIngresosInternosController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionLiquidacionRecaudoTransferenciaController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionOtrosTributosController;
use App\Http\Routing\LegacyRouteAction;
use Illuminate\Support\Facades\Route;

/* Pagos */

//Pagos de nómina
Route::any('tesoreria/pagos/nomina/menu/{params?}', [EgresoNominaController::class, 'menu'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/empleados/crear/{params?}', [EgresoNominaController::class, 'crearEmpleados'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/planilla/crear/{params?}', [EgresoNominaController::class, 'crearPlanilla'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/descuentos/crear/{params?}', [EgresoNominaController::class, 'crearDescuentos'])->where('params', '.*');

Route::any('tesoreria/pagos/nomina/empleados/ver/{params?}', [EgresoNominaController::class, 'verEmpleados'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/planilla/ver/{params?}', [EgresoNominaController::class, 'verPlanilla'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/descuentos/ver/{params?}', [EgresoNominaController::class, 'verDescuentos'])->where('params', '.*');

Route::any('tesoreria/pagos/nomina/empleados/buscar/{params?}', [EgresoNominaController::class, 'buscarEmpleados'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/planilla/buscar/{params?}', [EgresoNominaController::class, 'buscarPlanilla'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/descuentos/buscar/{params?}', [EgresoNominaController::class, 'buscarDescuentos'])->where('params', '.*');

Route::any('tesoreria/pagos/nomina/empleados/pdf/{params?}', [EgresoNominaController::class, 'pdf'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/planilla/pdf/{params?}', [EgresoNominaController::class, 'pdf'])->where('params', '.*');
Route::any('tesoreria/pagos/nomina/descuentos/pdf/{params?}', [EgresoNominaController::class, 'pdf'])->where('params', '.*');

//Pago terceros
Route::any('tesoreria/pagos/terceros/crear/{params?}', [PagoTercerosController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/pagos/terceros/buscar/{params?}', [PagoTercerosController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/pagos/terceros/ver/{params?}', [PagoTercerosController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/pagos/terceros/pdf/{params?}', [PagoTercerosController::class, 'pdf'])->where('params', '.*');

//Obligaciones
Route::any('tesoreria/pagos/obligaciones/crear/{params?}', [ObligacionesController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/pagos/obligaciones/buscar/{params?}', [ObligacionesController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/pagos/obligaciones/ver/{params?}', [ObligacionesController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/pagos/obligaciones/pdf/{params?}', [ObligacionesController::class, 'pdf'])->where('params', '.*');

//Cambio de banco
Route::any('tesoreria/cambio-banco/menu/{params?}', [CambioBancoMenuController::class, 'menu'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/egresos/buscar/{params?}', [CambioBancoEgresoController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/egresos/ver/{params?}', [CambioBancoEgresoController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/egresos-nomina/buscar/{params?}', [CambioBancoEgresoNominaController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/egresos-nomina/ver/{params?}', [CambioBancoEgresoNominaController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/recibos-caja/buscar/{params?}', [CambioBancoReciboController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/recibos-caja/ver/{params?}', [CambioBancoReciboController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/recaudos-transferencia/buscar/{params?}', [CambioBancoRecaudoTransferenciaController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/recaudos-transferencia/ver/{params?}', [CambioBancoRecaudoTransferenciaController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/ingresos-internos/buscar/{params?}', [CambioBancoIngresoInternoController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/cambio-banco/ingresos-internos/ver/{params?}', [CambioBancoIngresoInternoController::class, 'ver'])->where('params', '.*');

//Predial
Route::any('tesoreria/predial/reconocimiento/{params?}', [ReconocimientoLiquidacionController::class, 'reconocimiento'])->where('params', '.*');

/* Recaudos */
Route::any('tesoreria/recaudos/transferencia/buscar/{params?}', [RecaudosController::class, 'buscarTransferencia'])->where('params', '.*');
Route::any('tesoreria/recaudos/transferencia/crear/{params?}', [RecaudosController::class, 'crearTransferencia'])->where('params', '.*');
Route::any('tesoreria/recaudos/transferencia/ver/{params?}', [RecaudosController::class, 'verTransferencia'])->where('params', '.*');
Route::any('tesoreria/recaudos/transferencia/pdf/{params?}', [RecaudosController::class, 'pdf'])->where('params', '.*');

Route::any('tesoreria/recaudos/ingresos-internos/buscar/{params?}', [RecaudosController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/recaudos/ingresos-internos/crear/{params?}', [RecaudosController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/recaudos/ingresos-internos/ver/{params?}', [RecaudosController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/recaudos/ingresos-internos/pdf/{params?}', [RecaudosController::class, 'pdf'])->where('params', '.*');

Route::any('tesoreria/liquidaciones/ingresos-internos/buscar/{params?}', [LiquidacionesController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/ingresos-internos/crear/{params?}', [LiquidacionesController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/ingresos-internos/ver/{params?}', [LiquidacionesController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/ingresos-internos/pdf/{params?}', [LiquidacionesController::class, 'pdf'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/crear/{params?}', [ReversionLiquidacionIngresosInternosController::class, 'crear'])->where('params', '.*');

Route::any('tesoreria/liquidaciones/transferencia/buscar/{params?}', [LiquidacionesController::class, 'buscarTransferencia'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/transferencia/crear/{params?}', [LiquidacionesController::class, 'crearTransferencia'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/transferencia/ver/{params?}', [LiquidacionesController::class, 'verTransferencia'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/transferencia/pdf/{params?}', [LiquidacionesController::class, 'pdf'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/crear/{params?}', [ReversionLiquidacionRecaudoTransferenciaController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/bienes-servicios/crear/{params?}', [LiquidacionBienesServiciosController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/bienes-servicios/buscar/{params?}', [LiquidacionBienesServiciosController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/liquidaciones/bienes-servicios/ver/{params?}', [LiquidacionBienesServiciosController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/recaudos/bienes-servicios/crear/{params?}', [IngresoBienesServiciosController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/recaudos/bienes-servicios/buscar/{params?}', [IngresoBienesServiciosController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/recaudos/bienes-servicios/ver/{params?}', [IngresoBienesServiciosController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/recaudos/por-clasificar/crear/{params?}', [RecaudoPorClasificarController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/recaudos/por-clasificar/buscar/{params?}', [RecaudoPorClasificarController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/recaudos/por-clasificar/ver/{params?}', [RecaudoPorClasificarController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/recaudos/identificar/crear/{params?}', [IdentificarRecaudoController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/recaudos/identificar/buscar/{params?}', [IdentificarRecaudoController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/recaudos/identificar/ver/{params?}', [IdentificarRecaudoController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/recaudos/recibos-caja/crear/{params?}', [ReciboCajaController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/recaudos/recibos-caja/buscar/{params?}', [ReciboCajaController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/recaudos/recibos-caja/ver/{params?}', [ReciboCajaController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/recaudos/anular-recibos-caja/buscar/{params?}', [AnularReciboCajaController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/recaudos/anular-recibos-caja/ver/{params?}', [AnularReciboCajaController::class, 'ver'])->where('params', '.*');

//Otros recaudos
Route::any('tesoreria/ingresos/otros-recaudos/ver/{params?}', [OtrosRecaudosController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/ingresos/otros-recaudos/crear/{params?}', [OtrosRecaudosController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/ingresos/otros-recaudos/buscar/{params?}', [OtrosRecaudosController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/ingresos/otros-recaudos/pdf/{params?}', [OtrosRecaudosController::class, 'pdf'])->where('params', '.*');
Route::any('tesoreria/ingresos/otros-recaudos/factura-pdf/{params?}', [OtrosRecaudosController::class, 'facturaPdf'])->where('params', '.*');
Route::any('tesoreria/recaudos/reversion-otros-tributos/crear/{params?}', [ReversionOtrosTributosController::class, 'crear'])->where('params', '.*');

Route::any('tesoreria/recaudo/recaudo-archivo-plano/crear/{params?}', ['uses' => LegacyRouteAction::class, 'error' => 2])->where('params', '.*'); // Tesoreria/Recaudo/RecaudoArchivoPlano/crear does not exist

/* ICA */
Route::any('tesoreria/ica/reversion-liquidacion-ica/crear/{params?}', [ReversionLiquidacionIcaController::class, 'crear'])->where('params', '.*');

//Retenciones
Route::any('tesoreria/ica/buscar/{params?}', [RetencionesController::class, 'buscar'])->where('params', '.*');
Route::any('tesoreria/ica/crear/{params?}', [RetencionesController::class, 'crear'])->where('params', '.*');
Route::any('tesoreria/ica/ver/{params?}', [RetencionesController::class, 'ver'])->where('params', '.*');
Route::any('tesoreria/ica/pdf/{params?}', [RetencionesController::class, 'pdf'])->where('params', '.*');

/* SCAFFOLD:InformeRetenciones — Informe de retenciones */
Route::any('tesoreria/informes/retenciones/menu/{params?}', [InformeRetencionesController::class, 'menu'])->where('params', '.*');
Route::any('tesoreria/informes/retenciones/general/{params?}', [InformeRetencionesController::class, 'general'])->where('params', '.*');
Route::any('tesoreria/informes/retenciones/detallado/{params?}', [InformeRetencionesController::class, 'detallado'])->where('params', '.*');
/* /SCAFFOLD:InformeRetenciones */

Route::any('tesoreria/informes/reporte-legalizaciones/reporte/{params?}', [ReporteLegalizacionesController::class, 'reporte'])->where('params', '.*');

Route::any('tesoreria/informes/recaudos-por-clasificar/{params?}', [ReporteRecaudosPorClasificarController::class, 'reporte'])->where('params', '.*');

Route::any('tesoreria/informes/informe-ica-actividad/reporte/{params?}', [InformeIcaActividadController::class, 'informeIcaActividad'])->where('params', '.*');

//Informe de retenciones
Route::any('tesoreria/herramientas/declaracion-retenciones/menu/{params?}', [DeclaracionRetencionesController::class, 'menu'])->where('params', '.*');
Route::any('tesoreria/herramientas/declaracion-retenciones/por-documento/{params?}', [DeclaracionRetencionesController::class, 'documento'])->where('params', '.*');
Route::any('tesoreria/herramientas/declaracion-retenciones/por-banco/{params?}', [DeclaracionRetencionesController::class, 'banco'])->where('params', '.*');
Route::any('tesoreria/herramientas/declaracion-retenciones/exportar/{params?}', [DeclaracionRetencionesController::class, 'exportar'])->where('params', '.*');
