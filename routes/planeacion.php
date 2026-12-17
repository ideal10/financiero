<?php

use App\Http\Controllers\Planeacion\Procesos\BancoProyectosController;
use App\Http\Controllers\Planeacion\Procesos\CertificadoProyectoController;
use App\Http\Controllers\Planeacion\Procesos\InscripcionProyectoController;
use App\Http\Controllers\Planeacion\Procesos\PlanIndicativoController;
use App\Http\Controllers\Planeacion\Procesos\SolicitudProyectoController;
use App\Http\Controllers\Planeacion\Reportes\InformeSgpController;
use App\Http\Controllers\Planeacion\Reportes\PoaiController;
use App\Http\Controllers\Planeacion\Reportes\SeguimientoPdtController;
use App\Http\Controllers\Planeacion\Reportes\SeguimientoPdtFuentesController;
use App\Http\Controllers\Presupuesto\Procesos\ActoAdministrativoController;
use App\Http\Controllers\Presupuesto\Procesos\ModificacionesController;
use Illuminate\Support\Facades\Route;

/* Procesos */

//Plan indicativo
Route::any('planeacion/procesos/plan-indicativo/buscar/{params?}', [PlanIndicativoController::class, 'buscar'])->where('params', '.*');
Route::any('planeacion/procesos/plan-indicativo/ver/{params?}', [PlanIndicativoController::class, 'ver'])->where('params', '.*');
Route::any('planeacion/procesos/plan-indicativo/crear/{params?}', [PlanIndicativoController::class, 'crear'])->where('params', '.*');

//Banco de proyectos
Route::any('planeacion/procesos/banco-proyectos/buscar/{params?}', [BancoProyectosController::class, 'buscar'])->where('params', '.*');
Route::any('planeacion/procesos/banco-proyectos/ver/{params?}', [BancoProyectosController::class, 'ver'])->where('params', '.*');
Route::any('planeacion/procesos/banco-proyectos/crear/{params?}', [BancoProyectosController::class, 'crear'])->where('params', '.*');

//Inscripción de proyecto
Route::any('planeacion/procesos/inscripcion-proyecto/buscar/{params?}', [InscripcionProyectoController::class, 'buscar'])->where('params', '.*');
Route::any('planeacion/procesos/inscripcion-proyecto/ver/{params?}', [InscripcionProyectoController::class, 'ver'])->where('params', '.*');
Route::any('planeacion/procesos/inscripcion-proyecto/crear/{params?}', [InscripcionProyectoController::class, 'crear'])->where('params', '.*');
Route::any('planeacion/procesos/inscripcion-proyecto/pdf/{params?}', [InscripcionProyectoController::class, 'pdf'])->where('params', '.*');

//Solicitud de proyecto
Route::any('planeacion/procesos/solicitud-proyecto/buscar/{params?}', [SolicitudProyectoController::class, 'buscar'])->where('params', '.*');
Route::any('planeacion/procesos/solicitud-proyecto/ver/{params?}', [SolicitudProyectoController::class, 'ver'])->where('params', '.*');
Route::any('planeacion/procesos/solicitud-proyecto/crear/{params?}', [SolicitudProyectoController::class, 'crear'])->where('params', '.*');
Route::any('planeacion/procesos/solicitud-proyecto/pdf/{params?}', [SolicitudProyectoController::class, 'pdf'])->where('params', '.*');

//Certificado de proyecto
Route::any('planeacion/procesos/certificado-proyecto/buscar/{params?}', [CertificadoProyectoController::class, 'buscar'])->where('params', '.*');
Route::any('planeacion/procesos/certificado-proyecto/ver/{params?}', [CertificadoProyectoController::class, 'ver'])->where('params', '.*');
Route::any('planeacion/procesos/certificado-proyecto/crear/{params?}', [CertificadoProyectoController::class, 'crear'])->where('params', '.*');
Route::any('planeacion/procesos/certificado-proyecto/pdf/{params?}', [CertificadoProyectoController::class, 'pdf'])->where('params', '.*');

//Acto administrativo
Route::any('planeacion/procesos/acto-administrativo/crear/{params?}', [ActoAdministrativoController::class, 'crearActo'])->where('params', '.*');
Route::any('planeacion/procesos/acto-administrativo/ver/{params?}', [ActoAdministrativoController::class, 'verActo'])->where('params', '.*');
Route::any('planeacion/procesos/acto-administrativo/buscar/{params?}', [ActoAdministrativoController::class, 'buscarActo'])->where('params', '.*');

//Modificaciones
Route::any('planeacion/procesos/modificacion-proyecto/crear/{params?}', [ModificacionesController::class, 'crearModificacion'])->where('params', '.*');
Route::any('planeacion/procesos/modificacion-proyecto/buscar/{params?}', [ModificacionesController::class, 'buscarModificacion'])->where('params', '.*');
Route::any('planeacion/procesos/modificacion-proyecto/pdf/{params?}', [ModificacionesController::class, 'pdf'])->where('params', '.*');
Route::any('planeacion/procesos/modificacion-proyecto/excel/{params?}', [ModificacionesController::class, 'excel'])->where('params', '.*');

/* Reportes */

//POAI
Route::any('planeacion/reportes/poai/buscar/{params?}', [PoaiController::class, 'buscar'])->where('params', '.*');

//Seguimiento al plan de desarrollo territorial
Route::any('planeacion/reportes/seguimiento-pdt/buscar/{params?}', [SeguimientoPdtController::class, 'buscar'])->where('params', '.*');
Route::any('planeacion/reportes/seguimiento-pdt-fuentes/buscar/{params?}', [SeguimientoPdtFuentesController::class, 'buscar'])->where('params', '.*');

//Informe SGP
Route::any('planeacion/reportes/informe-sgp/buscar/{params?}', [InformeSgpController::class, 'buscar'])->where('params', '.*');
