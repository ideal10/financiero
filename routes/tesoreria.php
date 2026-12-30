<?php

use App\Http\Controllers\Tesoreria\CuentasBancariasVentanaController;
use App\Http\Controllers\Tesoreria\Herramientas\CambioBancoController;
use App\Http\Controllers\Tesoreria\Herramientas\CertificadosRetencionController;
use App\Http\Controllers\Tesoreria\Herramientas\DeclaracionRetencionesController;
use App\Http\Controllers\Tesoreria\Herramientas\FuentesBancosController;
use App\Http\Controllers\Tesoreria\Herramientas\NotificacionesEmbargoController;
use App\Http\Controllers\Tesoreria\Ica\RetencionesController;
use App\Http\Controllers\Tesoreria\Ica\ReversionLiquidacionIcaController;
use App\Http\Controllers\Tesoreria\Informes\InformeIcaActividadController;
use App\Http\Controllers\Tesoreria\Informes\InformeRetencionesController;
use App\Http\Controllers\Tesoreria\Informes\InformesTesoreriaController;
use App\Http\Controllers\Tesoreria\Informes\ReporteLegalizacionesController;
use App\Http\Controllers\Tesoreria\Informes\ReporteRecaudosPorClasificarController;
use App\Http\Controllers\Tesoreria\Ingresos\IngresosMenuController;
use App\Http\Controllers\Tesoreria\Ingresos\IngresosOtrosTributosController;
use App\Http\Controllers\Tesoreria\Ingresos\IngresosPredialController;
use App\Http\Controllers\Tesoreria\Ingresos\IngresosVentaController;
use App\Http\Controllers\Tesoreria\Pagos\DevolucionComisionController;
use App\Http\Controllers\Tesoreria\Pagos\EgresoNomina\EgresoNominaController;
use App\Http\Controllers\Tesoreria\Pagos\EgresoNoPresupuestalController;
use App\Http\Controllers\Tesoreria\Pagos\EgresosController;
use App\Http\Controllers\Tesoreria\Pagos\GestionCajaMenor\AcuerdoCajaMenorController;
use App\Http\Controllers\Tesoreria\Pagos\GestionCajaMenor\ComprobanteCajaMenorController;
use App\Http\Controllers\Tesoreria\Pagos\GestionCajaMenor\EgresoCajaMenorController;
use App\Http\Controllers\Tesoreria\Pagos\GestionCajaMenor\GestionCajaMenorController;
use App\Http\Controllers\Tesoreria\Pagos\LegalizacionComisionController;
use App\Http\Controllers\Tesoreria\Pagos\NotasBancariasController;
use App\Http\Controllers\Tesoreria\Pagos\ObligacionesController;
use App\Http\Controllers\Tesoreria\Pagos\PagoTerceros\PagoTercerosController;
use App\Http\Controllers\Tesoreria\Predial\ReconocimientoLiquidacionController;
use App\Http\Controllers\Tesoreria\Recaudos\CierreCajaController;
use App\Http\Controllers\Tesoreria\Recaudos\IdentificarRecaudoController;
use App\Http\Controllers\Tesoreria\Recaudos\IngresoBienesServiciosController;
use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionBienesServiciosController;
use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionIngresosInternosController;
use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionOtrosTributosController;
use App\Http\Controllers\Tesoreria\Recaudos\LiquidacionTransferenciaController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudoIngresosInternosController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudoPorClasificarController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudoTransferenciaController;
use App\Http\Controllers\Tesoreria\Recaudos\RecaudoTransferenciaSgrController;
use App\Http\Controllers\Tesoreria\Recaudos\ReciboCajaController;
use App\Http\Controllers\Tesoreria\Recaudos\ReservasController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionLiquidacionIngresosInternosController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionLiquidacionRecaudoTransferenciaController;
use App\Http\Controllers\Tesoreria\Recaudos\ReversionOtrosTributosController;
use App\Http\Controllers\Tesoreria\Recaudos\SuperavitController;
use App\Http\Controllers\Tesoreria\Recursos\CodigosNotasBancariasController;
use App\Http\Controllers\Tesoreria\Recursos\RetencionesPagoController;
use App\Http\Controllers\Tesoreria\Traslados\ConsignacionesController;
use App\Http\Controllers\Tesoreria\Traslados\TrasladosBancosController;
use Illuminate\Support\Facades\Route;
use Modules\Tesoreria\CambioBanco\TipoDocumento;
use Modules\Tesoreria\Informe\InformeTesoreria;

/* Recursos */

//Retenciones pagos
Route::get('tesoreria/recursos/retenciones-pagos/buscar', [RetencionesPagoController::class, 'buscar']);
Route::get('tesoreria/recursos/retenciones-pagos/crear', [RetencionesPagoController::class, 'crear']);
Route::get('tesoreria/recursos/retenciones-pagos/ver/{codigo}', [RetencionesPagoController::class, 'ver']);
Route::get('tesoreria/recursos/retenciones-pagos/editar/{codigo}', [RetencionesPagoController::class, 'editar']);
Route::post('tesoreria/recursos/retenciones-pagos/busqueda', [RetencionesPagoController::class, 'getBusqueda']);
Route::post('tesoreria/recursos/retenciones-pagos/estado', [RetencionesPagoController::class, 'cambiarEstado']);
Route::post('tesoreria/recursos/retenciones-pagos/datos-iniciales', [RetencionesPagoController::class, 'getDatosIniciales']);
Route::post('tesoreria/recursos/retenciones-pagos/concepto', [RetencionesPagoController::class, 'getConcepto']);
Route::post('tesoreria/recursos/retenciones-pagos/rubros', [RetencionesPagoController::class, 'getRubros']);
Route::post('tesoreria/recursos/retenciones-pagos/cuenta', [RetencionesPagoController::class, 'getCuenta']);
Route::post('tesoreria/recursos/retenciones-pagos/fuente', [RetencionesPagoController::class, 'getFuente']);
Route::post('tesoreria/recursos/retenciones-pagos/clasificadoras', [RetencionesPagoController::class, 'getClasificadoras']);
Route::post('tesoreria/recursos/retenciones-pagos/guardar', [RetencionesPagoController::class, 'guardar']);
Route::post('tesoreria/recursos/retenciones-pagos/actualizar', [RetencionesPagoController::class, 'actualizar']);
Route::post('tesoreria/recursos/retenciones-pagos/datos', [RetencionesPagoController::class, 'getDatos']);
Route::post('tesoreria/recursos/retenciones-pagos/pdf', [RetencionesPagoController::class, 'pdf']);
Route::post('tesoreria/recursos/retenciones-pagos/excel', [RetencionesPagoController::class, 'excel']);

//Notas bancarias: los códigos con que se hacen las Notas DB y CR
Route::get('tesoreria/recursos/notas-bancarias/buscar', [CodigosNotasBancariasController::class, 'buscar']);
Route::get('tesoreria/recursos/notas-bancarias/crear', [CodigosNotasBancariasController::class, 'crear']);
Route::get('tesoreria/recursos/notas-bancarias/ver/{codigo}', [CodigosNotasBancariasController::class, 'ver']);
Route::get('tesoreria/recursos/notas-bancarias/editar/{codigo}', [CodigosNotasBancariasController::class, 'editar']);
Route::post('tesoreria/recursos/notas-bancarias/busqueda', [CodigosNotasBancariasController::class, 'getBusqueda']);
Route::post('tesoreria/recursos/notas-bancarias/datos-iniciales', [CodigosNotasBancariasController::class, 'getDatosIniciales']);
Route::post('tesoreria/recursos/notas-bancarias/datos', [CodigosNotasBancariasController::class, 'getDatos']);
Route::post('tesoreria/recursos/notas-bancarias/concepto', [CodigosNotasBancariasController::class, 'getConcepto']);
Route::post('tesoreria/recursos/notas-bancarias/rubros', [CodigosNotasBancariasController::class, 'getRubros']);
Route::post('tesoreria/recursos/notas-bancarias/cuenta', [CodigosNotasBancariasController::class, 'getCuenta']);
Route::post('tesoreria/recursos/notas-bancarias/fuente', [CodigosNotasBancariasController::class, 'getFuente']);
Route::post('tesoreria/recursos/notas-bancarias/clasificadoras', [CodigosNotasBancariasController::class, 'getClasificadoras']);
Route::post('tesoreria/recursos/notas-bancarias/guardar', [CodigosNotasBancariasController::class, 'guardar']);
Route::post('tesoreria/recursos/notas-bancarias/actualizar', [CodigosNotasBancariasController::class, 'actualizar']);
Route::post('tesoreria/recursos/notas-bancarias/estado', [CodigosNotasBancariasController::class, 'cambiarEstado']);
Route::post('tesoreria/recursos/notas-bancarias/excel', [CodigosNotasBancariasController::class, 'excel']);

/* Pagos */

//Devolución de comisión
Route::get('tesoreria/pagos/devolucion-comision/crear', [DevolucionComisionController::class, 'crear']);
Route::get('tesoreria/pagos/devolucion-comision/buscar', [DevolucionComisionController::class, 'buscar']);
Route::get('tesoreria/pagos/devolucion-comision/ver/{consecutivo}', [DevolucionComisionController::class, 'ver']);
Route::post('tesoreria/pagos/devolucion-comision/datos-iniciales', [DevolucionComisionController::class, 'getDatosIniciales']);
Route::post('tesoreria/pagos/devolucion-comision/obligaciones', [DevolucionComisionController::class, 'getObligaciones']);
Route::post('tesoreria/pagos/devolucion-comision/obligacion', [DevolucionComisionController::class, 'getObligacion']);
Route::post('tesoreria/pagos/devolucion-comision/guardar', [DevolucionComisionController::class, 'guardar']);
Route::post('tesoreria/pagos/devolucion-comision/busqueda', [DevolucionComisionController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/devolucion-comision/anular', [DevolucionComisionController::class, 'anular']);
Route::post('tesoreria/pagos/devolucion-comision/excel', [DevolucionComisionController::class, 'excel']);
Route::post('tesoreria/pagos/devolucion-comision/datos', [DevolucionComisionController::class, 'getDatos']);
Route::post('tesoreria/pagos/devolucion-comision/pdf', [DevolucionComisionController::class, 'pdf']);

//Legalización de comisión
Route::get('tesoreria/pagos/legalizacion-comision/crear', [LegalizacionComisionController::class, 'crear']);
Route::get('tesoreria/pagos/legalizacion-comision/buscar', [LegalizacionComisionController::class, 'buscar']);
Route::get('tesoreria/pagos/legalizacion-comision/ver/{consecutivo}', [LegalizacionComisionController::class, 'ver']);
Route::post('tesoreria/pagos/legalizacion-comision/datos-iniciales', [LegalizacionComisionController::class, 'getDatosIniciales']);
Route::post('tesoreria/pagos/legalizacion-comision/obligaciones', [LegalizacionComisionController::class, 'getObligaciones']);
Route::post('tesoreria/pagos/legalizacion-comision/obligacion', [LegalizacionComisionController::class, 'getObligacion']);
Route::post('tesoreria/pagos/legalizacion-comision/terceros', [LegalizacionComisionController::class, 'getTerceros']);
Route::post('tesoreria/pagos/legalizacion-comision/previsualizar', [LegalizacionComisionController::class, 'previsualizar']);
Route::post('tesoreria/pagos/legalizacion-comision/guardar', [LegalizacionComisionController::class, 'guardar']);
Route::post('tesoreria/pagos/legalizacion-comision/actualizar', [LegalizacionComisionController::class, 'actualizar']);
Route::post('tesoreria/pagos/legalizacion-comision/anular', [LegalizacionComisionController::class, 'anular']);
Route::post('tesoreria/pagos/legalizacion-comision/busqueda', [LegalizacionComisionController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/legalizacion-comision/excel', [LegalizacionComisionController::class, 'excel']);
Route::post('tesoreria/pagos/legalizacion-comision/datos', [LegalizacionComisionController::class, 'getDatos']);
Route::post('tesoreria/pagos/legalizacion-comision/pdf', [LegalizacionComisionController::class, 'pdf']);

//Certificados de retención
Route::get('tesoreria/herramientas/certificados-retencion/crear', [CertificadosRetencionController::class, 'crear']);
Route::get('tesoreria/herramientas/certificados-retencion/buscar', [CertificadosRetencionController::class, 'buscar']);
Route::get('tesoreria/herramientas/certificados-retencion/ver/{consecutivo}', [CertificadosRetencionController::class, 'ver']);
Route::post('tesoreria/herramientas/certificados-retencion/terceros', [CertificadosRetencionController::class, 'getTerceros']);
Route::post('tesoreria/herramientas/certificados-retencion/consultar', [CertificadosRetencionController::class, 'consultar']);
Route::post('tesoreria/herramientas/certificados-retencion/guardar', [CertificadosRetencionController::class, 'guardar']);
Route::post('tesoreria/herramientas/certificados-retencion/anular', [CertificadosRetencionController::class, 'anular']);
Route::post('tesoreria/herramientas/certificados-retencion/busqueda', [CertificadosRetencionController::class, 'getBusqueda']);
Route::post('tesoreria/herramientas/certificados-retencion/excel', [CertificadosRetencionController::class, 'excel']);
Route::post('tesoreria/herramientas/certificados-retencion/excel-consulta', [CertificadosRetencionController::class, 'excelConsulta']);
Route::post('tesoreria/herramientas/certificados-retencion/excel-certificado', [CertificadosRetencionController::class, 'excelCertificado']);
Route::post('tesoreria/herramientas/certificados-retencion/datos', [CertificadosRetencionController::class, 'getDatos']);
Route::post('tesoreria/herramientas/certificados-retencion/pdf', [CertificadosRetencionController::class, 'pdf']);
Route::get('tesoreria/herramientas/embargos/crear', [NotificacionesEmbargoController::class, 'crear']);
Route::get('tesoreria/herramientas/embargos/buscar', [NotificacionesEmbargoController::class, 'buscar']);
Route::get('tesoreria/herramientas/embargos/ver/{consecutivo}', [NotificacionesEmbargoController::class, 'ver']);
Route::get('tesoreria/herramientas/embargos/archivo/{consecutivo}', [NotificacionesEmbargoController::class, 'archivo']);
Route::post('tesoreria/herramientas/embargos/terceros', [NotificacionesEmbargoController::class, 'getTerceros']);
Route::post('tesoreria/herramientas/embargos/tercero', [NotificacionesEmbargoController::class, 'getTercero']);
Route::post('tesoreria/herramientas/embargos/guardar', [NotificacionesEmbargoController::class, 'guardar']);
Route::post('tesoreria/herramientas/embargos/estado', [NotificacionesEmbargoController::class, 'cambiarEstado']);
Route::post('tesoreria/herramientas/embargos/busqueda', [NotificacionesEmbargoController::class, 'getBusqueda']);
Route::post('tesoreria/herramientas/embargos/excel', [NotificacionesEmbargoController::class, 'excel']);
Route::post('tesoreria/herramientas/embargos/datos', [NotificacionesEmbargoController::class, 'getDatos']);

//Cierre de caja
Route::get('tesoreria/recaudos/cierre-caja/crear', [CierreCajaController::class, 'crear']);
Route::get('tesoreria/recaudos/cierre-caja/buscar', [CierreCajaController::class, 'buscar']);
Route::get('tesoreria/recaudos/cierre-caja/ver/{consecutivo}', [CierreCajaController::class, 'ver']);
Route::post('tesoreria/recaudos/cierre-caja/dia', [CierreCajaController::class, 'getDia']);
Route::post('tesoreria/recaudos/cierre-caja/guardar', [CierreCajaController::class, 'guardar']);
Route::post('tesoreria/recaudos/cierre-caja/anular', [CierreCajaController::class, 'anular']);
Route::post('tesoreria/recaudos/cierre-caja/busqueda', [CierreCajaController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/cierre-caja/excel', [CierreCajaController::class, 'excel']);
Route::post('tesoreria/recaudos/cierre-caja/excel-cierre', [CierreCajaController::class, 'excelCierre']);
Route::post('tesoreria/recaudos/cierre-caja/datos', [CierreCajaController::class, 'getDatos']);
Route::post('tesoreria/recaudos/cierre-caja/pdf', [CierreCajaController::class, 'pdf']);

//Egreso no presupuestal
Route::get('tesoreria/pagos/egreso-no-presupuestal/crear', [EgresoNoPresupuestalController::class, 'crear']);
Route::get('tesoreria/pagos/egreso-no-presupuestal/buscar', [EgresoNoPresupuestalController::class, 'buscar']);
Route::get('tesoreria/pagos/egreso-no-presupuestal/ver/{identificador}', [EgresoNoPresupuestalController::class, 'ver']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/datos-iniciales', [EgresoNoPresupuestalController::class, 'getDatosIniciales']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/terceros', [EgresoNoPresupuestalController::class, 'getTerceros']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/previsualizar', [EgresoNoPresupuestalController::class, 'previsualizar']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/guardar', [EgresoNoPresupuestalController::class, 'guardar']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/actualizar', [EgresoNoPresupuestalController::class, 'actualizar']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/anular', [EgresoNoPresupuestalController::class, 'anular']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/busqueda', [EgresoNoPresupuestalController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/excel', [EgresoNoPresupuestalController::class, 'excel']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/datos', [EgresoNoPresupuestalController::class, 'getDatos']);
Route::post('tesoreria/pagos/egreso-no-presupuestal/pdf', [EgresoNoPresupuestalController::class, 'pdf']);

Route::get('tesoreria/pagos/egresos/crear', [EgresosController::class, 'crear']);
Route::get('tesoreria/pagos/egresos/buscar', [EgresosController::class, 'buscar']);
Route::get('tesoreria/pagos/egresos/ver/{numero}', [EgresosController::class, 'ver']);
Route::post('tesoreria/pagos/egresos/datos-iniciales', [EgresosController::class, 'getDatosIniciales']);
Route::post('tesoreria/pagos/egresos/ordenes', [EgresosController::class, 'getOrdenes']);
Route::post('tesoreria/pagos/egresos/orden', [EgresosController::class, 'getOrden']);
Route::post('tesoreria/pagos/egresos/cuentas', [EgresosController::class, 'getCuentas']);
Route::post('tesoreria/pagos/egresos/cheque', [EgresosController::class, 'getCheque']);
Route::post('tesoreria/pagos/egresos/previsualizar', [EgresosController::class, 'previsualizar']);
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
Route::post('tesoreria/pagos/notas-bancarias/previsualizar', [NotasBancariasController::class, 'previsualizar']);
Route::post('tesoreria/pagos/notas-bancarias/guardar', [NotasBancariasController::class, 'guardar']);
Route::post('tesoreria/pagos/notas-bancarias/actualizar', [NotasBancariasController::class, 'actualizar']);
Route::post('tesoreria/pagos/notas-bancarias/busqueda', [NotasBancariasController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/notas-bancarias/anular', [NotasBancariasController::class, 'anular']);
Route::post('tesoreria/pagos/notas-bancarias/excel', [NotasBancariasController::class, 'excel']);
Route::post('tesoreria/pagos/notas-bancarias/datos', [NotasBancariasController::class, 'getDatos']);
Route::post('tesoreria/pagos/notas-bancarias/pdf', [NotasBancariasController::class, 'pdf']);

Route::get('tesoreria/pagos/obligaciones/crear', [ObligacionesController::class, 'crear']);
Route::get('tesoreria/pagos/obligaciones/buscar', [ObligacionesController::class, 'buscar']);
Route::get('tesoreria/pagos/obligaciones/ver/{numero}', [ObligacionesController::class, 'ver']);
Route::post('tesoreria/pagos/obligaciones/rps', [ObligacionesController::class, 'getRps']);
Route::post('tesoreria/pagos/obligaciones/rp', [ObligacionesController::class, 'getRp']);
Route::post('tesoreria/pagos/obligaciones/terceros', [ObligacionesController::class, 'getTerceros']);
Route::post('tesoreria/pagos/obligaciones/cuentas', [ObligacionesController::class, 'getCuentas']);
Route::post('tesoreria/pagos/obligaciones/previsualizar', [ObligacionesController::class, 'previsualizar']);
Route::post('tesoreria/pagos/obligaciones/guardar', [ObligacionesController::class, 'guardar']);
Route::post('tesoreria/pagos/obligaciones/actualizar', [ObligacionesController::class, 'actualizar']);
Route::post('tesoreria/pagos/obligaciones/anular', [ObligacionesController::class, 'anular']);
Route::post('tesoreria/pagos/obligaciones/busqueda', [ObligacionesController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/obligaciones/excel', [ObligacionesController::class, 'excel']);
Route::post('tesoreria/pagos/obligaciones/datos', [ObligacionesController::class, 'getDatos']);
Route::post('tesoreria/pagos/obligaciones/pdf', [ObligacionesController::class, 'pdf']);

Route::get('tesoreria/recaudos/superavit/crear', [SuperavitController::class, 'crear']);
Route::get('tesoreria/recaudos/superavit/buscar', [SuperavitController::class, 'buscar']);
Route::get('tesoreria/recaudos/superavit/ver/{consecutivo}', [SuperavitController::class, 'ver']);
Route::post('tesoreria/recaudos/superavit/datos-iniciales', [SuperavitController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/superavit/ingresos', [SuperavitController::class, 'getIngresos']);
Route::post('tesoreria/recaudos/superavit/revisar-fecha', [SuperavitController::class, 'revisarFecha']);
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
Route::post('tesoreria/recaudos/reservas/ingresos', [ReservasController::class, 'getIngresos']);
Route::post('tesoreria/recaudos/reservas/revisar-fecha', [ReservasController::class, 'revisarFecha']);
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

//Caja menor. Sus datos los piden por la ruta automática (App\Http\Routing\Fallback)
Route::any('tesoreria/pagos/gestion-caja-menor/menu', [GestionCajaMenorController::class, 'menu']);
Route::any('tesoreria/pagos/acuerdo-caja-menor/buscar', [AcuerdoCajaMenorController::class, 'buscar']);
Route::any('tesoreria/pagos/egreso-caja-menor/buscar', [EgresoCajaMenorController::class, 'buscar']);
Route::any('tesoreria/pagos/egreso-caja-menor/crear', [EgresoCajaMenorController::class, 'crear']);
Route::any('tesoreria/pagos/egreso-caja-menor/ver/{params?}', [EgresoCajaMenorController::class, 'ver']);
Route::any('tesoreria/pagos/comprobante-caja-menor/buscar', [ComprobanteCajaMenorController::class, 'buscar']);
Route::any('tesoreria/pagos/comprobante-caja-menor/crear', [ComprobanteCajaMenorController::class, 'crear']);
Route::any('tesoreria/pagos/comprobante-caja-menor/ver/{params?}', [ComprobanteCajaMenorController::class, 'ver']);

//Pago recaudo terceros
Route::any('tesoreria/pagos/terceros/crear', [PagoTercerosController::class, 'crear']);
Route::any('tesoreria/pagos/terceros/buscar', [PagoTercerosController::class, 'buscar']);
Route::any('tesoreria/pagos/terceros/ver/{id?}', [PagoTercerosController::class, 'ver']);
Route::post('tesoreria/pagos/terceros/datos-iniciales', [PagoTercerosController::class, 'getDatosIniciales']);
Route::post('tesoreria/pagos/terceros/terceros', [PagoTercerosController::class, 'getTerceros']);
Route::post('tesoreria/pagos/terceros/liquidar', [PagoTercerosController::class, 'liquidar']);
Route::post('tesoreria/pagos/terceros/guardar', [PagoTercerosController::class, 'guardar']);
Route::post('tesoreria/pagos/terceros/actualizar', [PagoTercerosController::class, 'actualizar']);
Route::post('tesoreria/pagos/terceros/anular', [PagoTercerosController::class, 'anular']);
Route::post('tesoreria/pagos/terceros/busqueda', [PagoTercerosController::class, 'getBusqueda']);
Route::post('tesoreria/pagos/terceros/excel', [PagoTercerosController::class, 'excel']);
Route::post('tesoreria/pagos/terceros/datos', [PagoTercerosController::class, 'getDatos']);
Route::post('tesoreria/pagos/terceros/pdf', [PagoTercerosController::class, 'pdf']);

//Ventana de cuentas bancarias de las páginas antiguas
Route::get('tesoreria/cuentas-bancarias/ventana', [CuentasBancariasVentanaController::class, 'ventana']);

//Obligaciones

//Cambio de banco
Route::get('tesoreria/cambio-banco/menu', [CambioBancoController::class, 'menu']);
Route::get('tesoreria/cambio-banco/historial', [CambioBancoController::class, 'historial']);
Route::post('tesoreria/cambio-banco/historial/busqueda', [CambioBancoController::class, 'getHistorial']);
Route::post('tesoreria/cambio-banco/historial/excel', [CambioBancoController::class, 'excelHistorial']);
Route::get('tesoreria/cambio-banco/{tipo}/buscar', [CambioBancoController::class, 'buscar'])->whereIn('tipo', TipoDocumento::slugs());
Route::get('tesoreria/cambio-banco/{tipo}/ver/{numero}', [CambioBancoController::class, 'ver'])->whereIn('tipo', TipoDocumento::slugs());
Route::post('tesoreria/cambio-banco/{tipo}/busqueda', [CambioBancoController::class, 'getBusqueda'])->whereIn('tipo', TipoDocumento::slugs());
Route::post('tesoreria/cambio-banco/{tipo}/excel', [CambioBancoController::class, 'excel'])->whereIn('tipo', TipoDocumento::slugs());
Route::post('tesoreria/cambio-banco/{tipo}/datos', [CambioBancoController::class, 'getDatos'])->whereIn('tipo', TipoDocumento::slugs());
Route::post('tesoreria/cambio-banco/{tipo}/cuentas', [CambioBancoController::class, 'getCuentas'])->whereIn('tipo', TipoDocumento::slugs());
Route::post('tesoreria/cambio-banco/{tipo}/guardar', [CambioBancoController::class, 'guardar'])->whereIn('tipo', TipoDocumento::slugs());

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
Route::post('tesoreria/recaudos/transferencia/cuentas', [RecaudoTransferenciaController::class, 'getCuentas']);
Route::post('tesoreria/recaudos/transferencia/previsualizar', [RecaudoTransferenciaController::class, 'previsualizar']);
Route::post('tesoreria/recaudos/transferencia/datos', [RecaudoTransferenciaController::class, 'getDatos']);
Route::post('tesoreria/recaudos/transferencia/guardar', [RecaudoTransferenciaController::class, 'guardar']);
Route::post('tesoreria/recaudos/transferencia/actualizar', [RecaudoTransferenciaController::class, 'actualizar']);
Route::post('tesoreria/recaudos/transferencia/anular', [RecaudoTransferenciaController::class, 'anular']);

Route::get('tesoreria/recaudos/transferencia-sgr/crear', [RecaudoTransferenciaSgrController::class, 'crear']);
Route::get('tesoreria/recaudos/transferencia-sgr/buscar', [RecaudoTransferenciaSgrController::class, 'buscar']);
Route::get('tesoreria/recaudos/transferencia-sgr/ver/{consecutivo}', [RecaudoTransferenciaSgrController::class, 'ver']);
Route::post('tesoreria/recaudos/transferencia-sgr/datos-iniciales', [RecaudoTransferenciaSgrController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/transferencia-sgr/retenciones', [RecaudoTransferenciaSgrController::class, 'getRetenciones']);
Route::post('tesoreria/recaudos/transferencia-sgr/terceros', [RecaudoTransferenciaSgrController::class, 'getTerceros']);
Route::post('tesoreria/recaudos/transferencia-sgr/previsualizar', [RecaudoTransferenciaSgrController::class, 'previsualizar']);
Route::post('tesoreria/recaudos/transferencia-sgr/guardar', [RecaudoTransferenciaSgrController::class, 'guardar']);
Route::post('tesoreria/recaudos/transferencia-sgr/busqueda', [RecaudoTransferenciaSgrController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/transferencia-sgr/excel', [RecaudoTransferenciaSgrController::class, 'excel']);
Route::post('tesoreria/recaudos/transferencia-sgr/anular', [RecaudoTransferenciaSgrController::class, 'anular']);
Route::post('tesoreria/recaudos/transferencia-sgr/datos', [RecaudoTransferenciaSgrController::class, 'getDatos']);
Route::post('tesoreria/recaudos/transferencia-sgr/pdf', [RecaudoTransferenciaSgrController::class, 'pdf']);

Route::any('tesoreria/recaudos/ingresos-internos/buscar', [RecaudoIngresosInternosController::class, 'buscar']);
Route::any('tesoreria/recaudos/ingresos-internos/crear', [RecaudoIngresosInternosController::class, 'crear']);
Route::any('tesoreria/recaudos/ingresos-internos/ver/{id?}', [RecaudoIngresosInternosController::class, 'ver']);
Route::any('tesoreria/recaudos/ingresos-internos/pdf/{id?}/{tipo?}', [RecaudoIngresosInternosController::class, 'pdf']);
Route::post('tesoreria/recaudos/ingresos-internos/excel', [RecaudoIngresosInternosController::class, 'excel']);
Route::post('tesoreria/recaudos/ingresos-internos/busqueda', [RecaudoIngresosInternosController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/ingresos-internos/cuentas', [RecaudoIngresosInternosController::class, 'getCuentas']);
Route::post('tesoreria/recaudos/ingresos-internos/liquidaciones', [RecaudoIngresosInternosController::class, 'getLiquidaciones']);
Route::post('tesoreria/recaudos/ingresos-internos/previsualizar', [RecaudoIngresosInternosController::class, 'previsualizar']);
Route::post('tesoreria/recaudos/ingresos-internos/datos', [RecaudoIngresosInternosController::class, 'getDatos']);
Route::post('tesoreria/recaudos/ingresos-internos/guardar', [RecaudoIngresosInternosController::class, 'guardar']);
Route::post('tesoreria/recaudos/ingresos-internos/actualizar', [RecaudoIngresosInternosController::class, 'actualizar']);
Route::post('tesoreria/recaudos/ingresos-internos/anular', [RecaudoIngresosInternosController::class, 'anular']);

Route::any('tesoreria/liquidaciones/ingresos-internos/buscar', [LiquidacionIngresosInternosController::class, 'buscar']);
Route::any('tesoreria/liquidaciones/ingresos-internos/crear', [LiquidacionIngresosInternosController::class, 'crear']);
Route::any('tesoreria/liquidaciones/ingresos-internos/ver/{id?}', [LiquidacionIngresosInternosController::class, 'ver']);
Route::any('tesoreria/liquidaciones/ingresos-internos/pdf/{id?}/{tipo?}', [LiquidacionIngresosInternosController::class, 'pdf']);
Route::post('tesoreria/liquidaciones/ingresos-internos/excel', [LiquidacionIngresosInternosController::class, 'excel']);
Route::post('tesoreria/liquidaciones/ingresos-internos/busqueda', [LiquidacionIngresosInternosController::class, 'getBusqueda']);
Route::post('tesoreria/liquidaciones/ingresos-internos/datos-iniciales', [LiquidacionIngresosInternosController::class, 'getDatosIniciales']);
Route::post('tesoreria/liquidaciones/ingresos-internos/terceros', [LiquidacionIngresosInternosController::class, 'getTerceros']);
Route::post('tesoreria/liquidaciones/ingresos-internos/previsualizar', [LiquidacionIngresosInternosController::class, 'previsualizar']);
Route::post('tesoreria/liquidaciones/ingresos-internos/datos', [LiquidacionIngresosInternosController::class, 'getDatos']);
Route::post('tesoreria/liquidaciones/ingresos-internos/guardar', [LiquidacionIngresosInternosController::class, 'guardar']);
Route::post('tesoreria/liquidaciones/ingresos-internos/actualizar', [LiquidacionIngresosInternosController::class, 'actualizar']);
Route::post('tesoreria/liquidaciones/ingresos-internos/anular', [LiquidacionIngresosInternosController::class, 'anular']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/crear', [ReversionLiquidacionIngresosInternosController::class, 'crear']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/buscar', [ReversionLiquidacionIngresosInternosController::class, 'buscar']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/ver/{consecutivo}', [ReversionLiquidacionIngresosInternosController::class, 'ver']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/liquidaciones', [ReversionLiquidacionIngresosInternosController::class, 'getLiquidaciones']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/liquidacion', [ReversionLiquidacionIngresosInternosController::class, 'getLiquidacion']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/previsualizar', [ReversionLiquidacionIngresosInternosController::class, 'previsualizar']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/guardar', [ReversionLiquidacionIngresosInternosController::class, 'guardar']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/anular', [ReversionLiquidacionIngresosInternosController::class, 'anular']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/busqueda', [ReversionLiquidacionIngresosInternosController::class, 'getBusqueda']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/datos', [ReversionLiquidacionIngresosInternosController::class, 'getDatos']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/excel', [ReversionLiquidacionIngresosInternosController::class, 'excel']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/pdf', [ReversionLiquidacionIngresosInternosController::class, 'pdf']);

Route::any('tesoreria/liquidaciones/transferencia/buscar', [LiquidacionTransferenciaController::class, 'buscar']);
Route::any('tesoreria/liquidaciones/transferencia/crear', [LiquidacionTransferenciaController::class, 'crear']);
Route::any('tesoreria/liquidaciones/transferencia/ver/{id?}', [LiquidacionTransferenciaController::class, 'ver']);
Route::any('tesoreria/liquidaciones/transferencia/pdf/{id?}/{tipo?}', [LiquidacionTransferenciaController::class, 'pdf']);
Route::post('tesoreria/liquidaciones/transferencia/excel', [LiquidacionTransferenciaController::class, 'excel']);
Route::post('tesoreria/liquidaciones/transferencia/busqueda', [LiquidacionTransferenciaController::class, 'getBusqueda']);
Route::post('tesoreria/liquidaciones/transferencia/datos-iniciales', [LiquidacionTransferenciaController::class, 'getDatosIniciales']);
Route::post('tesoreria/liquidaciones/transferencia/terceros', [LiquidacionTransferenciaController::class, 'getTerceros']);
Route::post('tesoreria/liquidaciones/transferencia/previsualizar', [LiquidacionTransferenciaController::class, 'previsualizar']);
Route::post('tesoreria/liquidaciones/transferencia/datos', [LiquidacionTransferenciaController::class, 'getDatos']);
Route::post('tesoreria/liquidaciones/transferencia/guardar', [LiquidacionTransferenciaController::class, 'guardar']);
Route::post('tesoreria/liquidaciones/transferencia/actualizar', [LiquidacionTransferenciaController::class, 'actualizar']);
Route::post('tesoreria/liquidaciones/transferencia/anular', [LiquidacionTransferenciaController::class, 'anular']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/crear', [ReversionLiquidacionRecaudoTransferenciaController::class, 'crear']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/buscar', [ReversionLiquidacionRecaudoTransferenciaController::class, 'buscar']);
Route::get('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/ver/{consecutivo}', [ReversionLiquidacionRecaudoTransferenciaController::class, 'ver']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/liquidaciones', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getLiquidaciones']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/liquidacion', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getLiquidacion']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/previsualizar', [ReversionLiquidacionRecaudoTransferenciaController::class, 'previsualizar']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/guardar', [ReversionLiquidacionRecaudoTransferenciaController::class, 'guardar']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/anular', [ReversionLiquidacionRecaudoTransferenciaController::class, 'anular']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/busqueda', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getBusqueda']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/datos', [ReversionLiquidacionRecaudoTransferenciaController::class, 'getDatos']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/excel', [ReversionLiquidacionRecaudoTransferenciaController::class, 'excel']);
Route::post('tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/pdf', [ReversionLiquidacionRecaudoTransferenciaController::class, 'pdf']);
Route::any('tesoreria/liquidaciones/bienes-servicios/crear', [LiquidacionBienesServiciosController::class, 'crear']);
Route::any('tesoreria/liquidaciones/bienes-servicios/buscar', [LiquidacionBienesServiciosController::class, 'buscar']);
Route::any('tesoreria/liquidaciones/bienes-servicios/ver/{id?}', [LiquidacionBienesServiciosController::class, 'ver']);
Route::post('tesoreria/liquidaciones/bienes-servicios/datos-iniciales', [LiquidacionBienesServiciosController::class, 'getDatosIniciales']);
Route::post('tesoreria/liquidaciones/bienes-servicios/terceros', [LiquidacionBienesServiciosController::class, 'getTerceros']);
Route::post('tesoreria/liquidaciones/bienes-servicios/ingresos', [LiquidacionBienesServiciosController::class, 'getIngresos']);
Route::post('tesoreria/liquidaciones/bienes-servicios/fuentes', [LiquidacionBienesServiciosController::class, 'getFuentes']);
Route::post('tesoreria/liquidaciones/bienes-servicios/previsualizar', [LiquidacionBienesServiciosController::class, 'previsualizar']);
Route::post('tesoreria/liquidaciones/bienes-servicios/guardar', [LiquidacionBienesServiciosController::class, 'guardar']);
Route::post('tesoreria/liquidaciones/bienes-servicios/busqueda', [LiquidacionBienesServiciosController::class, 'getBusqueda']);
Route::post('tesoreria/liquidaciones/bienes-servicios/excel', [LiquidacionBienesServiciosController::class, 'excel']);
Route::any('tesoreria/recaudos/bienes-servicios/crear', [IngresoBienesServiciosController::class, 'crear']);
Route::any('tesoreria/recaudos/bienes-servicios/buscar', [IngresoBienesServiciosController::class, 'buscar']);
Route::any('tesoreria/recaudos/bienes-servicios/ver/{id?}', [IngresoBienesServiciosController::class, 'ver']);
Route::any('tesoreria/recaudos/bienes-servicios/pdf/{id?}', [IngresoBienesServiciosController::class, 'pdf']);
Route::post('tesoreria/recaudos/bienes-servicios/excel', [IngresoBienesServiciosController::class, 'excel']);
Route::post('tesoreria/recaudos/bienes-servicios/busqueda', [IngresoBienesServiciosController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/bienes-servicios/datos-iniciales', [IngresoBienesServiciosController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/bienes-servicios/liquidaciones', [IngresoBienesServiciosController::class, 'getLiquidaciones']);
Route::post('tesoreria/recaudos/bienes-servicios/previsualizar', [IngresoBienesServiciosController::class, 'previsualizar']);
Route::post('tesoreria/recaudos/bienes-servicios/datos', [IngresoBienesServiciosController::class, 'getDatos']);
Route::post('tesoreria/recaudos/bienes-servicios/guardar', [IngresoBienesServiciosController::class, 'guardar']);
Route::post('tesoreria/recaudos/bienes-servicios/actualizar', [IngresoBienesServiciosController::class, 'actualizar']);
Route::post('tesoreria/recaudos/bienes-servicios/anular', [IngresoBienesServiciosController::class, 'anular']);
Route::any('tesoreria/recaudos/por-clasificar/crear', [RecaudoPorClasificarController::class, 'crear']);
Route::any('tesoreria/recaudos/por-clasificar/buscar', [RecaudoPorClasificarController::class, 'buscar']);
Route::any('tesoreria/recaudos/por-clasificar/ver/{id?}', [RecaudoPorClasificarController::class, 'ver']);
Route::post('tesoreria/recaudos/por-clasificar/datos-iniciales', [RecaudoPorClasificarController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/por-clasificar/terceros', [RecaudoPorClasificarController::class, 'getTerceros']);
Route::post('tesoreria/recaudos/por-clasificar/previsualizar', [RecaudoPorClasificarController::class, 'previsualizar']);
Route::post('tesoreria/recaudos/por-clasificar/guardar', [RecaudoPorClasificarController::class, 'guardar']);
Route::post('tesoreria/recaudos/por-clasificar/actualizar', [RecaudoPorClasificarController::class, 'actualizar']);
Route::post('tesoreria/recaudos/por-clasificar/anular', [RecaudoPorClasificarController::class, 'anular']);
Route::post('tesoreria/recaudos/por-clasificar/busqueda', [RecaudoPorClasificarController::class, 'getBuscar']);
Route::post('tesoreria/recaudos/por-clasificar/excel', [RecaudoPorClasificarController::class, 'excel']);
Route::post('tesoreria/recaudos/por-clasificar/datos', [RecaudoPorClasificarController::class, 'getDatos']);
Route::post('tesoreria/recaudos/por-clasificar/identificacion-manual', [RecaudoPorClasificarController::class, 'guardarIdentificacion']);
Route::post('tesoreria/recaudos/por-clasificar/pdf', [RecaudoPorClasificarController::class, 'pdf']);
Route::any('tesoreria/recaudos/identificar/crear', [IdentificarRecaudoController::class, 'crear']);
Route::any('tesoreria/recaudos/identificar/buscar', [IdentificarRecaudoController::class, 'buscar']);
Route::any('tesoreria/recaudos/identificar/ver/{id?}', [IdentificarRecaudoController::class, 'ver']);
Route::post('tesoreria/recaudos/identificar/previsualizar', [IdentificarRecaudoController::class, 'previsualizar']);
Route::post('tesoreria/recaudos/identificar/recaudos', [IdentificarRecaudoController::class, 'getRecaudosPendientes']);
Route::post('tesoreria/recaudos/identificar/recaudo', [IdentificarRecaudoController::class, 'getRecaudo']);
Route::post('tesoreria/recaudos/identificar/guardar', [IdentificarRecaudoController::class, 'guardar']);
Route::post('tesoreria/recaudos/identificar/busqueda', [IdentificarRecaudoController::class, 'getBuscar']);
Route::post('tesoreria/recaudos/identificar/anular', [IdentificarRecaudoController::class, 'anular']);
Route::post('tesoreria/recaudos/identificar/excel', [IdentificarRecaudoController::class, 'excel']);
Route::post('tesoreria/recaudos/identificar/datos', [IdentificarRecaudoController::class, 'getDatos']);
Route::post('tesoreria/recaudos/identificar/pdf', [IdentificarRecaudoController::class, 'pdf']);
Route::any('tesoreria/recaudos/recibos-caja/crear', [ReciboCajaController::class, 'crear']);
Route::post('tesoreria/recaudos/recibos-caja/datos-iniciales', [ReciboCajaController::class, 'getDatosIniciales']);
Route::post('tesoreria/recaudos/recibos-caja/liquidaciones', [ReciboCajaController::class, 'getLiquidaciones']);
Route::post('tesoreria/recaudos/recibos-caja/previsualizar', [ReciboCajaController::class, 'previsualizar']);
Route::post('tesoreria/recaudos/recibos-caja/guardar', [ReciboCajaController::class, 'guardar']);
Route::any('tesoreria/recaudos/recibos-caja/buscar', [ReciboCajaController::class, 'buscar']);
Route::any('tesoreria/recaudos/recibos-caja/ver/{id?}', [ReciboCajaController::class, 'ver']);
Route::post('tesoreria/recaudos/recibos-caja/busqueda', [ReciboCajaController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/recibos-caja/excel', [ReciboCajaController::class, 'excel']);
Route::post('tesoreria/recaudos/recibos-caja/datos', [ReciboCajaController::class, 'getDatos']);
Route::post('tesoreria/recaudos/recibos-caja/anular', [ReciboCajaController::class, 'anular']);
Route::post('tesoreria/recaudos/recibos-caja/terceros', [ReciboCajaController::class, 'getTerceros']);
Route::post('tesoreria/recaudos/recibos-caja/pdf', [ReciboCajaController::class, 'pdf']);
Route::post('tesoreria/recaudos/recibos-caja/cambiar-datos', [ReciboCajaController::class, 'guardarDatos']);
Route::post('tesoreria/recaudos/recibos-caja/fecha', [ReciboCajaController::class, 'guardarFecha']);
Route::post('tesoreria/recaudos/recibos-caja/nota', [ReciboCajaController::class, 'guardarNota']);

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
Route::post('tesoreria/ingresos/otros-tributos/concepto', [IngresosOtrosTributosController::class, 'getConcepto']);
Route::post('tesoreria/ingresos/otros-tributos/rubros', [IngresosOtrosTributosController::class, 'getRubros']);
Route::post('tesoreria/ingresos/otros-tributos/cuenta', [IngresosOtrosTributosController::class, 'getCuenta']);
Route::post('tesoreria/ingresos/otros-tributos/fuente', [IngresosOtrosTributosController::class, 'getFuente']);
Route::post('tesoreria/ingresos/otros-tributos/clasificadoras', [IngresosOtrosTributosController::class, 'getClasificadoras']);
Route::post('tesoreria/ingresos/otros-tributos/datos', [IngresosOtrosTributosController::class, 'getDatos']);
Route::post('tesoreria/ingresos/otros-tributos/guardar', [IngresosOtrosTributosController::class, 'guardar']);
Route::post('tesoreria/ingresos/otros-tributos/actualizar', [IngresosOtrosTributosController::class, 'actualizar']);
Route::post('tesoreria/ingresos/otros-tributos/busqueda', [IngresosOtrosTributosController::class, 'getBusqueda']);
Route::post('tesoreria/ingresos/otros-tributos/excel', [IngresosOtrosTributosController::class, 'excel']);

//Venta de bienes y servicios
Route::get('tesoreria/ingresos/bienes-servicios/buscar', [IngresosVentaController::class, 'buscar']);
Route::get('tesoreria/ingresos/bienes-servicios/crear', [IngresosVentaController::class, 'crear']);
Route::get('tesoreria/ingresos/bienes-servicios/editar/{codigo}', [IngresosVentaController::class, 'editar']);
Route::post('tesoreria/ingresos/bienes-servicios/datos-iniciales', [IngresosVentaController::class, 'getDatosIniciales']);
Route::post('tesoreria/ingresos/bienes-servicios/concepto', [IngresosVentaController::class, 'getConcepto']);
Route::post('tesoreria/ingresos/bienes-servicios/rubros', [IngresosVentaController::class, 'getRubros']);
Route::post('tesoreria/ingresos/bienes-servicios/cuenta', [IngresosVentaController::class, 'getCuenta']);
Route::post('tesoreria/ingresos/bienes-servicios/fuente', [IngresosVentaController::class, 'getFuente']);
Route::post('tesoreria/ingresos/bienes-servicios/clasificadoras', [IngresosVentaController::class, 'getClasificadoras']);
Route::post('tesoreria/ingresos/bienes-servicios/datos', [IngresosVentaController::class, 'getDatos']);
Route::post('tesoreria/ingresos/bienes-servicios/guardar', [IngresosVentaController::class, 'guardar']);
Route::post('tesoreria/ingresos/bienes-servicios/actualizar', [IngresosVentaController::class, 'actualizar']);
Route::post('tesoreria/ingresos/bienes-servicios/busqueda', [IngresosVentaController::class, 'getBusqueda']);
Route::post('tesoreria/ingresos/bienes-servicios/excel', [IngresosVentaController::class, 'excel']);

//Liquidación de otros tributos
Route::any('tesoreria/ingresos/otros-recaudos/ver/{consecutivo?}', [LiquidacionOtrosTributosController::class, 'ver']);
Route::any('tesoreria/ingresos/otros-recaudos/crear', [LiquidacionOtrosTributosController::class, 'crear']);
Route::any('tesoreria/ingresos/otros-recaudos/buscar', [LiquidacionOtrosTributosController::class, 'buscar']);
Route::any('tesoreria/ingresos/otros-recaudos/pdf/{identificador?}', [LiquidacionOtrosTributosController::class, 'pdf']);
Route::any('tesoreria/ingresos/otros-recaudos/factura-pdf/{identificador?}', [LiquidacionOtrosTributosController::class, 'facturaPdf']);
Route::post('tesoreria/ingresos/otros-recaudos/excel', [LiquidacionOtrosTributosController::class, 'excel']);
Route::post('tesoreria/ingresos/otros-recaudos/busqueda', [LiquidacionOtrosTributosController::class, 'getBusqueda']);
Route::post('tesoreria/ingresos/otros-recaudos/datos-iniciales', [LiquidacionOtrosTributosController::class, 'getDatosIniciales']);
Route::post('tesoreria/ingresos/otros-recaudos/terceros', [LiquidacionOtrosTributosController::class, 'getTerceros']);
Route::post('tesoreria/ingresos/otros-recaudos/previsualizar', [LiquidacionOtrosTributosController::class, 'previsualizar']);
Route::post('tesoreria/ingresos/otros-recaudos/datos', [LiquidacionOtrosTributosController::class, 'getDatos']);
Route::post('tesoreria/ingresos/otros-recaudos/guardar', [LiquidacionOtrosTributosController::class, 'guardar']);
Route::post('tesoreria/ingresos/otros-recaudos/actualizar', [LiquidacionOtrosTributosController::class, 'actualizar']);
Route::post('tesoreria/ingresos/otros-recaudos/anular', [LiquidacionOtrosTributosController::class, 'anular']);
Route::post('tesoreria/ingresos/otros-recaudos/registrar-factura', [LiquidacionOtrosTributosController::class, 'registrarFactura']);
Route::get('tesoreria/recaudos/reversion-otros-tributos/crear', [ReversionOtrosTributosController::class, 'crear']);
Route::get('tesoreria/recaudos/reversion-otros-tributos/buscar', [ReversionOtrosTributosController::class, 'buscar']);
Route::get('tesoreria/recaudos/reversion-otros-tributos/ver/{consecutivo}', [ReversionOtrosTributosController::class, 'ver']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/liquidaciones', [ReversionOtrosTributosController::class, 'getLiquidaciones']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/liquidacion', [ReversionOtrosTributosController::class, 'getLiquidacion']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/previsualizar', [ReversionOtrosTributosController::class, 'previsualizar']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/guardar', [ReversionOtrosTributosController::class, 'guardar']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/anular', [ReversionOtrosTributosController::class, 'anular']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/busqueda', [ReversionOtrosTributosController::class, 'getBusqueda']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/datos', [ReversionOtrosTributosController::class, 'getDatos']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/excel', [ReversionOtrosTributosController::class, 'excel']);
Route::post('tesoreria/recaudos/reversion-otros-tributos/pdf', [ReversionOtrosTributosController::class, 'pdf']);


/* Traslados */
Route::get('tesoreria/traslados/consignaciones/crear', [ConsignacionesController::class, 'crear']);
Route::get('tesoreria/traslados/consignaciones/buscar', [ConsignacionesController::class, 'buscar']);
Route::get('tesoreria/traslados/consignaciones/ver/{identificador}', [ConsignacionesController::class, 'ver']);
Route::post('tesoreria/traslados/consignaciones/datos-iniciales', [ConsignacionesController::class, 'getDatosIniciales']);
Route::post('tesoreria/traslados/consignaciones/previsualizar', [ConsignacionesController::class, 'previsualizar']);
Route::post('tesoreria/traslados/consignaciones/guardar', [ConsignacionesController::class, 'guardar']);
Route::post('tesoreria/traslados/consignaciones/actualizar', [ConsignacionesController::class, 'actualizar']);
Route::post('tesoreria/traslados/consignaciones/anular', [ConsignacionesController::class, 'anular']);
Route::post('tesoreria/traslados/consignaciones/busqueda', [ConsignacionesController::class, 'getBusqueda']);
Route::post('tesoreria/traslados/consignaciones/excel', [ConsignacionesController::class, 'excel']);
Route::post('tesoreria/traslados/consignaciones/datos', [ConsignacionesController::class, 'getDatos']);
Route::post('tesoreria/traslados/consignaciones/pdf', [ConsignacionesController::class, 'pdf']);
Route::get('tesoreria/traslados/bancos/crear', [TrasladosBancosController::class, 'crear']);
Route::get('tesoreria/traslados/bancos/buscar', [TrasladosBancosController::class, 'buscar']);
Route::get('tesoreria/traslados/bancos/ver/{identificador}', [TrasladosBancosController::class, 'ver']);
Route::post('tesoreria/traslados/bancos/datos-iniciales', [TrasladosBancosController::class, 'getDatosIniciales']);
Route::post('tesoreria/traslados/bancos/entidad', [TrasladosBancosController::class, 'getEntidad']);
Route::post('tesoreria/traslados/bancos/pendientes', [TrasladosBancosController::class, 'getPendientes']);
Route::post('tesoreria/traslados/bancos/previsualizar', [TrasladosBancosController::class, 'previsualizar']);
Route::post('tesoreria/traslados/bancos/guardar', [TrasladosBancosController::class, 'guardar']);
Route::post('tesoreria/traslados/bancos/actualizar', [TrasladosBancosController::class, 'actualizar']);
Route::post('tesoreria/traslados/bancos/anular', [TrasladosBancosController::class, 'anular']);
Route::post('tesoreria/traslados/bancos/reversar', [TrasladosBancosController::class, 'reversar']);
Route::post('tesoreria/traslados/bancos/busqueda', [TrasladosBancosController::class, 'getBusqueda']);
Route::post('tesoreria/traslados/bancos/excel', [TrasladosBancosController::class, 'excel']);
Route::post('tesoreria/traslados/bancos/datos', [TrasladosBancosController::class, 'getDatos']);
Route::post('tesoreria/traslados/bancos/pdf', [TrasladosBancosController::class, 'pdf']);

/* ICA */
Route::any('tesoreria/ica/reversion-liquidacion-ica/crear', [ReversionLiquidacionIcaController::class, 'crear']);

//Retenciones
Route::any('tesoreria/ica/buscar', [RetencionesController::class, 'buscar']);
Route::any('tesoreria/ica/crear', [RetencionesController::class, 'crear']);
Route::any('tesoreria/ica/ver/{id?}', [RetencionesController::class, 'ver']);
Route::any('tesoreria/ica/pdf/{intId}', [RetencionesController::class, 'pdf']);

//Informes de Retenciones
Route::get('tesoreria/informes/retenciones/menu', [InformeRetencionesController::class, 'menu']);
Route::get('tesoreria/informes/retenciones/general', [InformeRetencionesController::class, 'general']);
Route::get('tesoreria/informes/retenciones/detallado', [InformeRetencionesController::class, 'detallado']);
Route::post('tesoreria/informes/retenciones/datos', [InformeRetencionesController::class, 'getInforme']);
Route::post('tesoreria/informes/retenciones/exportar', [InformeRetencionesController::class, 'exportar']);
Route::post('tesoreria/informes/retenciones/terceros', [InformeRetencionesController::class, 'getTerceros']);

Route::any('tesoreria/informes/reporte-legalizaciones/reporte', [ReporteLegalizacionesController::class, 'reporte']);
Route::post('tesoreria/informes/reporte-legalizaciones/busqueda', [ReporteLegalizacionesController::class, 'getBusqueda']);
Route::post('tesoreria/informes/reporte-legalizaciones/excel', [ReporteLegalizacionesController::class, 'excel']);

//Informes de Tesorería: el menú y sus once informes
Route::get('tesoreria/informes/tesoreria', [InformesTesoreriaController::class, 'menu']);
Route::get('tesoreria/informes/tesoreria/{informe}', [InformesTesoreriaController::class, 'informe'])->whereIn('informe', array_column(InformeTesoreria::tesoreria(), 'value'));
Route::post('tesoreria/informes/tesoreria/datos', [InformesTesoreriaController::class, 'getInforme']);
Route::post('tesoreria/informes/tesoreria/exportar', [InformesTesoreriaController::class, 'exportar']);
Route::post('tesoreria/informes/tesoreria/terceros', [InformesTesoreriaController::class, 'getTerceros']);
Route::any('tesoreria/informes/recaudos-por-clasificar', [ReporteRecaudosPorClasificarController::class, 'reporte']);

//Reporte de actividad ICA: el reporte y sus declaraciones (buscar y ver)
Route::get('tesoreria/informes/informe-ica-actividad/reporte', [InformeIcaActividadController::class, 'informeIcaActividad']);
Route::post('tesoreria/informes/informe-ica-actividad/datos', [InformeIcaActividadController::class, 'getInforme']);
Route::post('tesoreria/informes/informe-ica-actividad/exportar', [InformeIcaActividadController::class, 'exportar']);
Route::post('tesoreria/informes/informe-ica-actividad/terceros', [InformeIcaActividadController::class, 'getTerceros']);
Route::get('tesoreria/informes/informe-ica-actividad/declaraciones/buscar', [InformeIcaActividadController::class, 'buscar']);
Route::get('tesoreria/informes/informe-ica-actividad/declaraciones/ver/{consecutivo?}', [InformeIcaActividadController::class, 'ver']);
Route::post('tesoreria/informes/informe-ica-actividad/declaraciones/busqueda', [InformeIcaActividadController::class, 'getBusqueda']);
Route::post('tesoreria/informes/informe-ica-actividad/declaraciones/datos', [InformeIcaActividadController::class, 'getDatos']);
Route::post('tesoreria/informes/informe-ica-actividad/declaraciones/excel', [InformeIcaActividadController::class, 'excel']);

//Informe de retenciones
Route::get('tesoreria/herramientas/declaracion-retenciones/menu', [DeclaracionRetencionesController::class, 'menu']);
Route::get('tesoreria/herramientas/declaracion-retenciones/por-documento', [DeclaracionRetencionesController::class, 'documento']);
Route::get('tesoreria/herramientas/declaracion-retenciones/por-banco', [DeclaracionRetencionesController::class, 'banco']);
Route::get('tesoreria/herramientas/declaracion-retenciones/pagos', [DeclaracionRetencionesController::class, 'pagos']);
Route::post('tesoreria/herramientas/declaracion-retenciones/informe', [DeclaracionRetencionesController::class, 'getInforme']);
Route::post('tesoreria/herramientas/declaracion-retenciones/exportar', [DeclaracionRetencionesController::class, 'exportar']);

//Relación fuente - banco
Route::get('tesoreria/herramientas/fuentes-bancos', [FuentesBancosController::class, 'index']);
Route::post('tesoreria/herramientas/fuentes-bancos/datos', [FuentesBancosController::class, 'getDatos']);
Route::post('tesoreria/herramientas/fuentes-bancos/guardar', [FuentesBancosController::class, 'guardar']);
Route::post('tesoreria/herramientas/fuentes-bancos/excel', [FuentesBancosController::class, 'excel']);
