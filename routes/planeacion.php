<?php

use App\Http\Controllers\Planeacion\Procesos\ActoAdministrativoController;
use App\Http\Controllers\Planeacion\Procesos\BancoProyectosController;
use App\Http\Controllers\Planeacion\Procesos\CertificadoProyectoController;
use App\Http\Controllers\Planeacion\Procesos\InscripcionProyectoController;
use App\Http\Controllers\Planeacion\Procesos\ModificacionProyectoController;
use App\Http\Controllers\Planeacion\Procesos\PlanIndicativoController;
use App\Http\Controllers\Planeacion\Procesos\SolicitudProyectoController;
use App\Http\Controllers\Planeacion\Reportes\InformeSgpController;
use App\Http\Controllers\Planeacion\Reportes\PoaiController;
use App\Http\Controllers\Planeacion\Reportes\RadiografiaProyectoController;
use App\Http\Controllers\Planeacion\Reportes\SeguimientoPdtController;
use App\Http\Controllers\Planeacion\Reportes\SeguimientoPdtFuentesController;
use App\Http\Controllers\Planeacion\Reportes\TableroProyectosController;
use Illuminate\Support\Facades\Route;

/* Procesos */

//Plan indicativo
Route::any('planeacion/procesos/plan-indicativo/buscar', [PlanIndicativoController::class, 'buscar']);
Route::any('planeacion/procesos/plan-indicativo/ver/{consecutivo?}', [PlanIndicativoController::class, 'ver']);
Route::any('planeacion/procesos/plan-indicativo/crear', [PlanIndicativoController::class, 'crear']);

//Banco de proyectos
Route::any('planeacion/procesos/banco-proyectos/buscar', [BancoProyectosController::class, 'buscar']);
Route::any('planeacion/procesos/banco-proyectos/ver/{consecutivo?}', [BancoProyectosController::class, 'ver']);
Route::any('planeacion/procesos/banco-proyectos/crear', [BancoProyectosController::class, 'crear']);
Route::post('planeacion/procesos/banco-proyectos/datos-iniciales', [BancoProyectosController::class, 'getDatosIniciales']);
Route::post('planeacion/procesos/banco-proyectos/datos', [BancoProyectosController::class, 'getDatos']);
Route::post('planeacion/procesos/banco-proyectos/indicadores', [BancoProyectosController::class, 'getIndicadores']);
Route::post('planeacion/procesos/banco-proyectos/dependencias', [BancoProyectosController::class, 'getDependencias']);
Route::post('planeacion/procesos/banco-proyectos/guardar', [BancoProyectosController::class, 'guardar']);
Route::post('planeacion/procesos/banco-proyectos/anular', [BancoProyectosController::class, 'anular']);
Route::post('planeacion/procesos/banco-proyectos/busqueda', [BancoProyectosController::class, 'getBusqueda']);
Route::post('planeacion/procesos/banco-proyectos/excel', [BancoProyectosController::class, 'excel']);

//Inscripción de proyecto
Route::any('planeacion/procesos/inscripcion-proyecto/buscar', [InscripcionProyectoController::class, 'buscar']);
Route::any('planeacion/procesos/inscripcion-proyecto/ver/{consecutivo?}', [InscripcionProyectoController::class, 'ver']);
Route::any('planeacion/procesos/inscripcion-proyecto/crear', [InscripcionProyectoController::class, 'crear']);
Route::any('planeacion/procesos/inscripcion-proyecto/pdf/{id?}', [InscripcionProyectoController::class, 'pdf']);

//Solicitud de proyecto
Route::any('planeacion/procesos/solicitud-proyecto/buscar', [SolicitudProyectoController::class, 'buscar']);
Route::any('planeacion/procesos/solicitud-proyecto/ver/{consecutivo?}', [SolicitudProyectoController::class, 'ver']);
Route::any('planeacion/procesos/solicitud-proyecto/crear', [SolicitudProyectoController::class, 'crear']);
Route::any('planeacion/procesos/solicitud-proyecto/pdf/{id?}', [SolicitudProyectoController::class, 'pdf']);
Route::post('planeacion/procesos/solicitud-proyecto/datos-iniciales', [SolicitudProyectoController::class, 'getDatosIniciales']);
Route::post('planeacion/procesos/solicitud-proyecto/datos', [SolicitudProyectoController::class, 'getDatos']);
Route::post('planeacion/procesos/solicitud-proyecto/proyectos', [SolicitudProyectoController::class, 'getProyectos']);
Route::post('planeacion/procesos/solicitud-proyecto/recursos', [SolicitudProyectoController::class, 'getRecursos']);
Route::post('planeacion/procesos/solicitud-proyecto/guardar', [SolicitudProyectoController::class, 'guardar']);
Route::post('planeacion/procesos/solicitud-proyecto/anular', [SolicitudProyectoController::class, 'anular']);
Route::post('planeacion/procesos/solicitud-proyecto/busqueda', [SolicitudProyectoController::class, 'getBusqueda']);
Route::post('planeacion/procesos/solicitud-proyecto/excel', [SolicitudProyectoController::class, 'excel']);

//Certificado de proyecto
Route::any('planeacion/procesos/certificado-proyecto/buscar', [CertificadoProyectoController::class, 'buscar']);
Route::any('planeacion/procesos/certificado-proyecto/ver/{consecutivo?}/{vigencia?}', [CertificadoProyectoController::class, 'ver']);
Route::any('planeacion/procesos/certificado-proyecto/crear', [CertificadoProyectoController::class, 'crear']);
Route::any('planeacion/procesos/certificado-proyecto/pdf/{id?}/{vigencia?}', [CertificadoProyectoController::class, 'pdf']);
Route::post('planeacion/procesos/certificado-proyecto/datos', [CertificadoProyectoController::class, 'getDatos']);
Route::post('planeacion/procesos/certificado-proyecto/solicitudes', [CertificadoProyectoController::class, 'getSolicitudes']);
Route::post('planeacion/procesos/certificado-proyecto/solicitud', [CertificadoProyectoController::class, 'getSolicitud']);
Route::post('planeacion/procesos/certificado-proyecto/guardar', [CertificadoProyectoController::class, 'guardar']);
Route::post('planeacion/procesos/certificado-proyecto/anular', [CertificadoProyectoController::class, 'anular']);
Route::post('planeacion/procesos/certificado-proyecto/busqueda', [CertificadoProyectoController::class, 'getBusqueda']);
Route::post('planeacion/procesos/certificado-proyecto/excel', [CertificadoProyectoController::class, 'excel']);

//Acto administrativo
Route::any('planeacion/procesos/acto-administrativo/buscar', [ActoAdministrativoController::class, 'buscar']);
Route::any('planeacion/procesos/acto-administrativo/ver/{consecutivo?}', [ActoAdministrativoController::class, 'ver']);
Route::any('planeacion/procesos/acto-administrativo/crear', [ActoAdministrativoController::class, 'crear']);
Route::any('planeacion/procesos/acto-administrativo/pdf/{id?}', [ActoAdministrativoController::class, 'pdf']);
Route::post('planeacion/procesos/acto-administrativo/datos', [ActoAdministrativoController::class, 'getDatos']);
Route::post('planeacion/procesos/acto-administrativo/guardar', [ActoAdministrativoController::class, 'guardar']);
Route::post('planeacion/procesos/acto-administrativo/anular', [ActoAdministrativoController::class, 'anular']);
Route::post('planeacion/procesos/acto-administrativo/busqueda', [ActoAdministrativoController::class, 'getBusqueda']);
Route::post('planeacion/procesos/acto-administrativo/excel', [ActoAdministrativoController::class, 'excel']);

//Modificación al proyecto (el último dato de pdf y excel es de los enlaces antiguos y no se usa)
Route::any('planeacion/procesos/modificacion-proyecto/buscar', [ModificacionProyectoController::class, 'buscar']);
Route::any('planeacion/procesos/modificacion-proyecto/ver/{tipo?}/{acto?}', [ModificacionProyectoController::class, 'ver']);
Route::any('planeacion/procesos/modificacion-proyecto/crear/{tipo?}/{acto?}', [ModificacionProyectoController::class, 'crear']);
Route::any('planeacion/procesos/modificacion-proyecto/pdf/{tipo?}/{acto?}/{antiguo?}', [ModificacionProyectoController::class, 'pdf']);
Route::any('planeacion/procesos/modificacion-proyecto/excel/{tipo?}/{acto?}/{antiguo?}', [ModificacionProyectoController::class, 'excel']);
Route::post('planeacion/procesos/modificacion-proyecto/actos', [ModificacionProyectoController::class, 'getActos']);
Route::post('planeacion/procesos/modificacion-proyecto/datos', [ModificacionProyectoController::class, 'getDatos']);
Route::post('planeacion/procesos/modificacion-proyecto/rubros', [ModificacionProyectoController::class, 'getRubros']);
Route::post('planeacion/procesos/modificacion-proyecto/guardar', [ModificacionProyectoController::class, 'guardar']);
Route::post('planeacion/procesos/modificacion-proyecto/reabrir', [ModificacionProyectoController::class, 'reabrir']);
Route::post('planeacion/procesos/modificacion-proyecto/busqueda', [ModificacionProyectoController::class, 'getBusqueda']);
Route::post('planeacion/procesos/modificacion-proyecto/listado-excel', [ModificacionProyectoController::class, 'listadoExcel']);

/* Reportes */

//POAI
Route::any('planeacion/reportes/poai/buscar', [PoaiController::class, 'buscar']);
Route::post('planeacion/reportes/poai/planes', [PoaiController::class, 'getPlanes']);
Route::post('planeacion/reportes/poai/datos', [PoaiController::class, 'getDatos']);
Route::get('planeacion/reportes/poai/pdf', [PoaiController::class, 'pdf']);
Route::get('planeacion/reportes/poai/excel', [PoaiController::class, 'excel']);

//Radiografía de proyectos
Route::any('planeacion/reportes/radiografia-proyecto/buscar', [RadiografiaProyectoController::class, 'buscar']);
Route::get('planeacion/reportes/radiografia-proyecto/ver/{bpin}', [RadiografiaProyectoController::class, 'ver']);
Route::post('planeacion/reportes/radiografia-proyecto/busqueda', [RadiografiaProyectoController::class, 'getBusqueda']);
Route::post('planeacion/reportes/radiografia-proyecto/datos', [RadiografiaProyectoController::class, 'getDatos']);
Route::post('planeacion/reportes/radiografia-proyecto/documentos', [RadiografiaProyectoController::class, 'getDocumentos']);
Route::get('planeacion/reportes/radiografia-proyecto/excel/{bpin?}', [RadiografiaProyectoController::class, 'excel']);
Route::get('planeacion/reportes/radiografia-proyecto/pdf/{bpin?}', [RadiografiaProyectoController::class, 'pdf']);

//Gráficas de los proyectos
Route::get('planeacion/reportes/graficos/tablero', [TableroProyectosController::class, 'tablero']);
Route::post('planeacion/reportes/graficos/tablero/datos', [TableroProyectosController::class, 'getDatos']);
Route::post('planeacion/reportes/graficos/tablero/meses', [TableroProyectosController::class, 'getMeses']);
Route::get('planeacion/reportes/graficos/tablero/pdf', [TableroProyectosController::class, 'pdf']);

//Seguimiento al plan de desarrollo territorial
Route::any('planeacion/reportes/seguimiento-pdt/buscar', [SeguimientoPdtController::class, 'buscar']);
Route::post('planeacion/reportes/seguimiento-pdt/datos', [SeguimientoPdtController::class, 'getDatos']);
Route::get('planeacion/reportes/seguimiento-pdt/pdf', [SeguimientoPdtController::class, 'pdf']);
Route::get('planeacion/reportes/seguimiento-pdt/excel', [SeguimientoPdtController::class, 'excel']);
Route::any('planeacion/reportes/seguimiento-pdt-fuentes/buscar', [SeguimientoPdtFuentesController::class, 'buscar']);
Route::post('planeacion/reportes/seguimiento-pdt-fuentes/datos', [SeguimientoPdtFuentesController::class, 'getDatos']);
Route::get('planeacion/reportes/seguimiento-pdt-fuentes/pdf', [SeguimientoPdtFuentesController::class, 'pdf']);
Route::get('planeacion/reportes/seguimiento-pdt-fuentes/excel', [SeguimientoPdtFuentesController::class, 'excel']);

//Informe SGP
Route::any('planeacion/reportes/informe-sgp/buscar', [InformeSgpController::class, 'buscar']);
Route::post('planeacion/reportes/informe-sgp/datos', [InformeSgpController::class, 'getDatos']);
Route::get('planeacion/reportes/informe-sgp/pdf', [InformeSgpController::class, 'pdf']);
Route::get('planeacion/reportes/informe-sgp/excel', [InformeSgpController::class, 'excel']);
