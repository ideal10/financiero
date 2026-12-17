<?php

use App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosLaborales\ContratosLaboralesController;
use App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosMenuController;
use App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosNovedades\ContratosNovedadesController;
use App\Http\Controllers\GestionHumana\Procesos\Contratos\MotivosRetiro\MotivosRetiroController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Aprobar\AprobarController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Descuentos\DescuentosController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Incapacidades\IncapacidadesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Liquidacion\LiquidacionController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaMenuController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Preliquidacion\PreliquidacionController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Retenciones\RetencionesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Retroactivos\RetroactivosController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Solicitud\SolicitudController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Vacaciones\VacacionesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Validar\ValidarController;
use App\Http\Controllers\GestionHumana\Reportes\DesprendibleNominaController;
use App\Http\Controllers\GestionHumana\Reportes\ReporteDescuentosGlobalizadoController;
use App\Http\Controllers\GestionHumana\Reportes\ReporteEntidadController;
use App\Http\Controllers\GestionHumana\Reportes\ReporteVariablesPagoController;
use App\Http\Controllers\GestionHumana\Reportes\ReportesNominaController;
use Illuminate\Support\Facades\Route;

/* Procesos */

//Contratos
Route::any('gestion-humana/procesos/contratos/menu/{params?}', [ContratosMenuController::class, 'menu'])->where('params', '.*');

Route::any('gestion-humana/procesos/contratos/contratos-laborales/crear/{params?}', [ContratosLaboralesController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/contratos/contratos-laborales/ver/{params?}', [ContratosLaboralesController::class, 'ver'])->where('params', '.*');
Route::any('gestion-humana/procesos/contratos/contratos-laborales/buscar/{params?}', [ContratosLaboralesController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/contratos/contratos-laborales/pdf/{params?}', [ContratosLaboralesController::class, 'pdf'])->where('params', '.*');

Route::any('gestion-humana/procesos/contratos/motivos-retiro/buscar/{params?}', [MotivosRetiroController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/contratos/motivos-retiro/crear/{params?}', [MotivosRetiroController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/contratos/motivos-retiro/ver/{params?}', [MotivosRetiroController::class, 'ver'])->where('params', '.*');

Route::any('gestion-humana/procesos/contratos/contratos-novedades/buscar/{params?}', [ContratosNovedadesController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/contratos/contratos-novedades/crear/{params?}', [ContratosNovedadesController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/contratos/contratos-novedades/ver/{params?}', [ContratosNovedadesController::class, 'ver'])->where('params', '.*');

/**Nómina */

Route::any('gestion-humana/procesos/nomina/menu/{params?}', [NominaMenuController::class, 'menu'])->where('params', '.*');
//Descuentos
Route::any('gestion-humana/procesos/nomina/descuentos/buscar/{params?}', [DescuentosController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/descuentos/crear/{params?}', [DescuentosController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/descuentos/ver/{params?}', [DescuentosController::class, 'ver'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/descuentos/plantilla/{params?}', [DescuentosController::class, 'plantilla'])->where('params', '.*');
//Vacaciones
Route::any('gestion-humana/procesos/nomina/vacaciones/buscar/{params?}', [VacacionesController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/vacaciones/crear/{params?}', [VacacionesController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/vacaciones/ver/{params?}', [VacacionesController::class, 'ver'])->where('params', '.*');
//Incapacidades
Route::any('gestion-humana/procesos/nomina/incapacidades/buscar/{params?}', [IncapacidadesController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/incapacidades/crear/{params?}', [IncapacidadesController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/incapacidades/ver/{params?}', [IncapacidadesController::class, 'ver'])->where('params', '.*');
//Preliquidaciones
Route::any('gestion-humana/procesos/nomina/preliquidacion/buscar/{params?}', [PreliquidacionController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/preliquidacion/crear/{params?}', [PreliquidacionController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/preliquidacion/ver/{params?}', [PreliquidacionController::class, 'ver'])->where('params', '.*');
//Retenciones
Route::any('gestion-humana/procesos/nomina/retenciones/buscar/{params?}', [RetencionesController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/retenciones/crear/{params?}', [RetencionesController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/retenciones/ver/{params?}', [RetencionesController::class, 'ver'])->where('params', '.*');
//Pagos
Route::any('gestion-humana/procesos/nomina/pagos/buscar/{params?}', [LiquidacionController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/pagos/crear/{params?}', [LiquidacionController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/pagos/ver/{params?}', [LiquidacionController::class, 'ver'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/pagos/excel/{params?}', [LiquidacionController::class, 'excel'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/liquidacion-pdf/{params?}', [LiquidacionController::class, 'pdf'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/liquidacion-excel/{params?}', [LiquidacionController::class, 'excel'])->where('params', '.*');
//Planilla
Route::any('gestion-humana/procesos/nomina/planilla/buscar/{params?}', [LiquidacionController::class, 'buscarPlanilla'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/planilla/crear/{params?}', [LiquidacionController::class, 'crearPlanilla'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/planilla/ver/{params?}', [LiquidacionController::class, 'verPlanilla'])->where('params', '.*');
//Solicitud cdp
Route::any('gestion-humana/procesos/nomina/solicitud/buscar/{params?}', [SolicitudController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/solicitud/crear/{params?}', [SolicitudController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/solicitud/ver/{params?}', [SolicitudController::class, 'ver'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/solicitud/pdf/{params?}', [SolicitudController::class, 'pdf'])->where('params', '.*');
//Aprobar
Route::any('gestion-humana/procesos/nomina/aprobar/buscar/{params?}', [AprobarController::class, 'buscar'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/aprobar/crear/{params?}', [AprobarController::class, 'crear'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/aprobar/ver/{params?}', [AprobarController::class, 'ver'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/aprobar/pdf/{params?}', [AprobarController::class, 'pdf'])->where('params', '.*');
//Otros
Route::any('gestion-humana/procesos/nomina/validar/{params?}', [ValidarController::class, 'ver'])->where('params', '.*');
Route::any('gestion-humana/procesos/nomina/retroactivos/{params?}', [RetroactivosController::class, 'crear'])->where('params', '.*');

/* Reportes */

//Reporte de nómina por entidad
Route::any('gestion-humana/reportes/nomina-entidad/{params?}', [ReporteEntidadController::class, 'nominas'])->where('params', '.*');
Route::any('gestion-humana/reportes/nomina-entidad-pdf/{params?}', [ReporteEntidadController::class, 'pdf'])->where('params', '.*');

Route::any('gestion-humana/reportes/desprendible/{params?}', [DesprendibleNominaController::class, 'reporte'])->where('params', '.*');

Route::any('gestion-humana/reportes/reportes-nomina/{params?}', [ReportesNominaController::class, 'index'])->where('params', '.*');
Route::any('gestion-humana/reportes/reportes-nomina-pdf/{params?}', [ReportesNominaController::class, 'pdf'])->where('params', '.*');
Route::any('gestion-humana/reportes/reportes-nomina-excel/{params?}', [ReportesNominaController::class, 'excel'])->where('params', '.*');

Route::any('gestion-humana/reportes/reporte-descuentos-globalizado/reporte/{params?}', [ReporteDescuentosGlobalizadoController::class, 'ReporteDescuentosGlobalizado'])->where('params', '.*');

Route::any('gestion-humana/reportes/reporte-variables-pago/reporte/{params?}', [ReporteVariablesPagoController::class, 'ReporteVariablesPago'])->where('params', '.*');
