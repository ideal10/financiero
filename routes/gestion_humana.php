<?php

use App\Http\Controllers\GestionHumana\Procesos\Contratos\CertificadoLaboralController;
use App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosLaborales\ContratosLaboralesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Aprobaciones\AprobacionesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Descuentos\DescuentosController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Incapacidades\IncapacidadesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaMenuController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Pagos\PagosController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Planillas\PlanillasController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Preliquidacion\PreliquidacionController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Retenciones\RetencionesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Solicitudes\SolicitudesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Vacaciones\VacacionesController;
use App\Http\Controllers\GestionHumana\Reportes\DesprendibleNominaController;
use App\Http\Controllers\GestionHumana\Reportes\ReporteDescuentosGlobalizadoController;
use App\Http\Controllers\GestionHumana\Reportes\ReporteEntidadController;
use App\Http\Controllers\GestionHumana\Reportes\ReporteVariablesPagoController;
use App\Http\Controllers\GestionHumana\Reportes\ReportesNominaController;
use Illuminate\Support\Facades\Route;

/* Procesos */

//Contratos: una sola opción. Los enlaces de su menú y de las pantallas que se eliminaron llegan a Buscar.
Route::redirect('gestion-humana/procesos/contratos/menu', 'gestion-humana/procesos/contratos/contratos-laborales/buscar');
Route::redirect('gestion-humana/procesos/contratos/motivos-retiro/{pagina}/{id?}', 'gestion-humana/procesos/contratos/contratos-laborales/buscar');
Route::redirect('gestion-humana/procesos/contratos/contratos-novedades/{pagina}/{id?}', 'gestion-humana/procesos/contratos/contratos-laborales/buscar');
Route::any('gestion-humana/procesos/contratos/contratos-laborales/crear', [ContratosLaboralesController::class, 'crear']);
Route::any('gestion-humana/procesos/contratos/contratos-laborales/ver/{id?}', [ContratosLaboralesController::class, 'ver']);
Route::any('gestion-humana/procesos/contratos/contratos-laborales/buscar', [ContratosLaboralesController::class, 'buscar']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/busqueda', [ContratosLaboralesController::class, 'busqueda']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/excel', [ContratosLaboralesController::class, 'excel']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/vinculacion', [ContratosLaboralesController::class, 'vinculacion']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/opciones', [ContratosLaboralesController::class, 'opciones']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/datos', [ContratosLaboralesController::class, 'datos']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/guardar', [ContratosLaboralesController::class, 'guardar']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/terceros', [ContratosLaboralesController::class, 'terceros']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/cargos', [ContratosLaboralesController::class, 'cargos']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/cuentas', [ContratosLaboralesController::class, 'cuentas']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/proyectos', [ContratosLaboralesController::class, 'proyectos']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/fuentes', [ContratosLaboralesController::class, 'fuentes']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/cambiar-cargo', [ContratosLaboralesController::class, 'cambiarCargo']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/renovar', [ContratosLaboralesController::class, 'renovar']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/retirar', [ContratosLaboralesController::class, 'retirar']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/fecha-retiro', [ContratosLaboralesController::class, 'fechaRetiro']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/deshacer', [ContratosLaboralesController::class, 'deshacer']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/motivos', [ContratosLaboralesController::class, 'motivos']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/guardar-motivo', [ContratosLaboralesController::class, 'guardarMotivo']);
Route::post('gestion-humana/procesos/contratos/contratos-laborales/eliminar-motivo', [ContratosLaboralesController::class, 'eliminarMotivo']);
Route::get('gestion-humana/procesos/contratos/contratos-laborales/pdf/{id}', [ContratosLaboralesController::class, 'pdf'])->whereNumber('id');

Route::get('gestion-humana/procesos/contratos/certificado-laboral/datos/{contrato}', [CertificadoLaboralController::class, 'datos'])->whereNumber('contrato');
Route::post('gestion-humana/procesos/contratos/certificado-laboral/expedir', [CertificadoLaboralController::class, 'expedir']);
Route::get('gestion-humana/procesos/contratos/certificado-laboral/pdf/{numero}', [CertificadoLaboralController::class, 'pdf'])->whereNumber('numero');



/**Nómina */

Route::any('gestion-humana/procesos/nomina/menu', [NominaMenuController::class, 'menu']);
//Descuentos
Route::any('gestion-humana/procesos/nomina/descuentos/buscar', [DescuentosController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/descuentos/crear', [DescuentosController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/descuentos/ver/{id?}', [DescuentosController::class, 'ver']);
Route::any('gestion-humana/procesos/nomina/descuentos/plantilla', [DescuentosController::class, 'plantilla']);
Route::post('gestion-humana/procesos/nomina/descuentos/busqueda', [DescuentosController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/descuentos/excel', [DescuentosController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/descuentos/opciones', [DescuentosController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/descuentos/datos', [DescuentosController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/descuentos/cupo', [DescuentosController::class, 'cupo']);
Route::post('gestion-humana/procesos/nomina/descuentos/guardar', [DescuentosController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/descuentos/estado', [DescuentosController::class, 'estado']);
Route::post('gestion-humana/procesos/nomina/descuentos/cargar', [DescuentosController::class, 'cargar']);
//Vacaciones
Route::any('gestion-humana/procesos/nomina/vacaciones/buscar', [VacacionesController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/vacaciones/crear', [VacacionesController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/vacaciones/ver/{id?}', [VacacionesController::class, 'ver']);
Route::post('gestion-humana/procesos/nomina/vacaciones/busqueda', [VacacionesController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/vacaciones/excel', [VacacionesController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/vacaciones/opciones', [VacacionesController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/vacaciones/datos', [VacacionesController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/vacaciones/calcular', [VacacionesController::class, 'calcular']);
Route::post('gestion-humana/procesos/nomina/vacaciones/guardar', [VacacionesController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/vacaciones/estado', [VacacionesController::class, 'estado']);
//Incapacidades
Route::any('gestion-humana/procesos/nomina/incapacidades/buscar', [IncapacidadesController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/incapacidades/crear', [IncapacidadesController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/incapacidades/ver/{id?}', [IncapacidadesController::class, 'ver']);
Route::post('gestion-humana/procesos/nomina/incapacidades/busqueda', [IncapacidadesController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/incapacidades/excel', [IncapacidadesController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/incapacidades/opciones', [IncapacidadesController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/incapacidades/datos', [IncapacidadesController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/incapacidades/calcular', [IncapacidadesController::class, 'calcular']);
Route::post('gestion-humana/procesos/nomina/incapacidades/guardar', [IncapacidadesController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/incapacidades/estado', [IncapacidadesController::class, 'estado']);
//Preliquidaciones
Route::any('gestion-humana/procesos/nomina/preliquidacion/buscar', [PreliquidacionController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/preliquidacion/crear', [PreliquidacionController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/preliquidacion/ver/{id?}', [PreliquidacionController::class, 'ver']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/busqueda', [PreliquidacionController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/excel', [PreliquidacionController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/opciones', [PreliquidacionController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/contratos', [PreliquidacionController::class, 'contratos']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/datos', [PreliquidacionController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/calcular', [PreliquidacionController::class, 'calcular']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/guardar', [PreliquidacionController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/estado', [PreliquidacionController::class, 'estado']);
Route::post('gestion-humana/procesos/nomina/preliquidacion/eliminar', [PreliquidacionController::class, 'eliminar']);
//Retenciones
Route::any('gestion-humana/procesos/nomina/retenciones/buscar', [RetencionesController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/retenciones/crear', [RetencionesController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/retenciones/ver/{id?}', [RetencionesController::class, 'ver']);
Route::post('gestion-humana/procesos/nomina/retenciones/busqueda', [RetencionesController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/retenciones/excel', [RetencionesController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/retenciones/opciones', [RetencionesController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/retenciones/datos', [RetencionesController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/retenciones/calcular', [RetencionesController::class, 'calcular']);
Route::post('gestion-humana/procesos/nomina/retenciones/guardar', [RetencionesController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/retenciones/estado', [RetencionesController::class, 'estado']);
//Pagos: incluye los retroactivos, que eran otra opción
Route::redirect('gestion-humana/procesos/nomina/retroactivos', 'gestion-humana/procesos/nomina/pagos/crear?tipo=retroactivo');
Route::any('gestion-humana/procesos/nomina/pagos/buscar', [PagosController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/pagos/crear', [PagosController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/pagos/ver/{id?}', [PagosController::class, 'ver']);
Route::post('gestion-humana/procesos/nomina/pagos/busqueda', [PagosController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/pagos/excel', [PagosController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/pagos/opciones', [PagosController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/pagos/datos', [PagosController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/pagos/calcular', [PagosController::class, 'calcular']);
Route::post('gestion-humana/procesos/nomina/pagos/guardar', [PagosController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/pagos/anular', [PagosController::class, 'anular']);
Route::post('gestion-humana/procesos/nomina/pagos/pdf', [PagosController::class, 'pdf']);
Route::post('gestion-humana/procesos/nomina/pagos/detalle', [PagosController::class, 'detalle']);
//Planilla: compara con el archivo del operador, que era otra opción
Route::redirect('gestion-humana/procesos/nomina/validar/{id?}', 'gestion-humana/procesos/nomina/planilla/buscar');
Route::any('gestion-humana/procesos/nomina/planilla/buscar', [PlanillasController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/planilla/crear', [PlanillasController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/planilla/ver/{id?}', [PlanillasController::class, 'ver']);
Route::post('gestion-humana/procesos/nomina/planilla/busqueda', [PlanillasController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/planilla/excel', [PlanillasController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/planilla/opciones', [PlanillasController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/planilla/datos', [PlanillasController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/planilla/calcular', [PlanillasController::class, 'calcular']);
Route::post('gestion-humana/procesos/nomina/planilla/guardar', [PlanillasController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/planilla/anular', [PlanillasController::class, 'anular']);
Route::post('gestion-humana/procesos/nomina/planilla/comparar', [PlanillasController::class, 'comparar']);
Route::post('gestion-humana/procesos/nomina/planilla/pdf', [PlanillasController::class, 'pdf']);
Route::post('gestion-humana/procesos/nomina/planilla/detalle', [PlanillasController::class, 'detalle']);
//Solicitud cdp
Route::any('gestion-humana/procesos/nomina/solicitud/buscar', [SolicitudesController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/solicitud/crear', [SolicitudesController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/solicitud/ver/{id?}', [SolicitudesController::class, 'ver']);
Route::post('gestion-humana/procesos/nomina/solicitud/busqueda', [SolicitudesController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/solicitud/excel', [SolicitudesController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/solicitud/opciones', [SolicitudesController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/solicitud/datos', [SolicitudesController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/solicitud/calcular', [SolicitudesController::class, 'calcular']);
Route::post('gestion-humana/procesos/nomina/solicitud/guardar', [SolicitudesController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/solicitud/anular', [SolicitudesController::class, 'anular']);
Route::post('gestion-humana/procesos/nomina/solicitud/pdf', [SolicitudesController::class, 'pdf']);
//Aprobar
Route::any('gestion-humana/procesos/nomina/aprobar/buscar', [AprobacionesController::class, 'buscar']);
Route::any('gestion-humana/procesos/nomina/aprobar/crear', [AprobacionesController::class, 'crear']);
Route::any('gestion-humana/procesos/nomina/aprobar/ver/{id?}', [AprobacionesController::class, 'ver']);
Route::post('gestion-humana/procesos/nomina/aprobar/busqueda', [AprobacionesController::class, 'busqueda']);
Route::post('gestion-humana/procesos/nomina/aprobar/excel', [AprobacionesController::class, 'excel']);
Route::post('gestion-humana/procesos/nomina/aprobar/opciones', [AprobacionesController::class, 'opciones']);
Route::post('gestion-humana/procesos/nomina/aprobar/datos', [AprobacionesController::class, 'datos']);
Route::post('gestion-humana/procesos/nomina/aprobar/calcular', [AprobacionesController::class, 'calcular']);
Route::post('gestion-humana/procesos/nomina/aprobar/guardar', [AprobacionesController::class, 'guardar']);
Route::post('gestion-humana/procesos/nomina/aprobar/anular', [AprobacionesController::class, 'anular']);
Route::post('gestion-humana/procesos/nomina/aprobar/pdf', [AprobacionesController::class, 'pdf']);

/* Reportes */

//Reporte de nómina por entidad
Route::any('gestion-humana/reportes/nomina-entidad', [ReporteEntidadController::class, 'nominas']);
Route::any('gestion-humana/reportes/nomina-entidad-pdf/{consecutivo?}', [ReporteEntidadController::class, 'pdf']);

Route::any('gestion-humana/reportes/desprendible', [DesprendibleNominaController::class, 'reporte']);

Route::any('gestion-humana/reportes/reportes-nomina', [ReportesNominaController::class, 'index']);
Route::any('gestion-humana/reportes/reportes-nomina-pdf/{id?}', [ReportesNominaController::class, 'pdf']);
Route::any('gestion-humana/reportes/reportes-nomina-excel/{id?}', [ReportesNominaController::class, 'excel']);

Route::any('gestion-humana/reportes/reporte-descuentos-globalizado/reporte', [ReporteDescuentosGlobalizadoController::class, 'ReporteDescuentosGlobalizado']);

Route::any('gestion-humana/reportes/reporte-variables-pago/reporte', [ReporteVariablesPagoController::class, 'ReporteVariablesPago']);
