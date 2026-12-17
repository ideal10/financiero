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
Route::any('planeacion/procesos/plan-indicativo/buscar', [PlanIndicativoController::class, 'buscar']);
Route::any('planeacion/procesos/plan-indicativo/ver/{consecutivo?}', [PlanIndicativoController::class, 'ver']);
Route::any('planeacion/procesos/plan-indicativo/crear', [PlanIndicativoController::class, 'crear']);

//Banco de proyectos
Route::any('planeacion/procesos/banco-proyectos/buscar', [BancoProyectosController::class, 'buscar']);
Route::any('planeacion/procesos/banco-proyectos/ver/{consecutivo?}', [BancoProyectosController::class, 'ver']);
Route::any('planeacion/procesos/banco-proyectos/crear', [BancoProyectosController::class, 'crear']);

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

//Certificado de proyecto
Route::any('planeacion/procesos/certificado-proyecto/buscar', [CertificadoProyectoController::class, 'buscar']);
Route::any('planeacion/procesos/certificado-proyecto/ver/{consecutivo?}', [CertificadoProyectoController::class, 'ver']);
Route::any('planeacion/procesos/certificado-proyecto/crear', [CertificadoProyectoController::class, 'crear']);
Route::any('planeacion/procesos/certificado-proyecto/pdf/{id?}', [CertificadoProyectoController::class, 'pdf']);

//Acto administrativo
Route::any('planeacion/procesos/acto-administrativo/crear', [ActoAdministrativoController::class, 'crearActo']);
Route::any('planeacion/procesos/acto-administrativo/ver/{consecutivo?}', [ActoAdministrativoController::class, 'verActo']);
Route::any('planeacion/procesos/acto-administrativo/buscar', [ActoAdministrativoController::class, 'buscarActo']);

//Modificaciones
Route::any('planeacion/procesos/modificacion-proyecto/crear/{modificacionUrl?}/{actoUrl?}/{tipoModificacionUrl?}', [ModificacionesController::class, 'crearModificacion']);
Route::any('planeacion/procesos/modificacion-proyecto/buscar/{modificacionUrl?}/{actoUrl?}/{tipoModificacionUrl?}', [ModificacionesController::class, 'buscarModificacion']);
Route::any('planeacion/procesos/modificacion-proyecto/pdf/{modificacionUrl?}/{actoUrl?}/{tipoModificacionUrl?}', [ModificacionesController::class, 'pdf'])->middleware('menu:planeacion/procesos/modificacion-proyecto/crear');
Route::any('planeacion/procesos/modificacion-proyecto/excel/{modificacionUrl?}/{actoUrl?}/{tipoModificacionUrl?}', [ModificacionesController::class, 'excel'])->middleware('menu:planeacion/procesos/modificacion-proyecto/crear');

/* Reportes */

//POAI
Route::any('planeacion/reportes/poai/buscar', [PoaiController::class, 'buscar']);

//Seguimiento al plan de desarrollo territorial
Route::any('planeacion/reportes/seguimiento-pdt/buscar', [SeguimientoPdtController::class, 'buscar']);
Route::any('planeacion/reportes/seguimiento-pdt-fuentes/buscar', [SeguimientoPdtFuentesController::class, 'buscar']);

//Informe SGP
Route::any('planeacion/reportes/informe-sgp/buscar', [InformeSgpController::class, 'buscar']);
