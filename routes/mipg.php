<?php

use App\Http\Controllers\Mipg\Procesos\AtencionCiudadanoController;
use App\Http\Controllers\Mipg\Procesos\PublicacionesController;
use App\Http\Controllers\Mipg\Procesos\TareasController;
use Illuminate\Support\Facades\Route;

//Procesos › Publicaciones: the entity's own publications for the home page
Route::any('mipg/procesos/publicaciones/buscar', [PublicacionesController::class, 'buscar']);
Route::any('mipg/procesos/publicaciones/crear', [PublicacionesController::class, 'crear']);
Route::any('mipg/procesos/publicaciones/ver/{id?}', [PublicacionesController::class, 'ver']);
Route::any('mipg/procesos/publicaciones/guardar', [PublicacionesController::class, 'guardar']);
Route::any('mipg/procesos/publicaciones/imagen', [PublicacionesController::class, 'imagen']);
Route::any('mipg/procesos/publicaciones/eliminar', [PublicacionesController::class, 'eliminar']);

//Procesos › Atención al Ciudadano
Route::any('mipg/procesos/atencion-ciudadano/buscar', [AtencionCiudadanoController::class, 'buscar']);
Route::any('mipg/procesos/atencion-ciudadano/crear', [AtencionCiudadanoController::class, 'crear']);
Route::any('mipg/procesos/atencion-ciudadano/ver/{numero}', [AtencionCiudadanoController::class, 'ver']);
Route::any('mipg/procesos/atencion-ciudadano/filtros', [AtencionCiudadanoController::class, 'getFiltros']);
Route::any('mipg/procesos/atencion-ciudadano/busqueda', [AtencionCiudadanoController::class, 'getBusqueda']);
Route::any('mipg/procesos/atencion-ciudadano/datos-iniciales', [AtencionCiudadanoController::class, 'getDatosIniciales']);
Route::any('mipg/procesos/atencion-ciudadano/terceros', [AtencionCiudadanoController::class, 'getTerceros']);
Route::any('mipg/procesos/atencion-ciudadano/tercero', [AtencionCiudadanoController::class, 'getTercero']);
Route::any('mipg/procesos/atencion-ciudadano/datos', [AtencionCiudadanoController::class, 'getDatos']);
Route::any('mipg/procesos/atencion-ciudadano/guardar', [AtencionCiudadanoController::class, 'guardar']);
Route::any('mipg/procesos/atencion-ciudadano/anular', [AtencionCiudadanoController::class, 'anular']);
Route::any('mipg/procesos/atencion-ciudadano/excel', [AtencionCiudadanoController::class, 'excel']);
Route::any('mipg/procesos/atencion-ciudadano/pdf-listado', [AtencionCiudadanoController::class, 'pdfListado']);
Route::any('mipg/procesos/atencion-ciudadano/pdf', [AtencionCiudadanoController::class, 'pdf']);
Route::any('mipg/procesos/atencion-ciudadano/constancia', [AtencionCiudadanoController::class, 'constancia']);
Route::any('mipg/procesos/atencion-ciudadano/sello', [AtencionCiudadanoController::class, 'sello']);

//Procesos › Tareas: the inbox of each employee and the tasks they assign
Route::any('mipg/procesos/tareas/buscar', [TareasController::class, 'buscar']);
Route::any('mipg/procesos/tareas/crear', [TareasController::class, 'crear']);
Route::any('mipg/procesos/tareas/listado', [TareasController::class, 'getListado']);
Route::any('mipg/procesos/tareas/detalle', [TareasController::class, 'getDetalle']);
Route::any('mipg/procesos/tareas/funcionarios', [TareasController::class, 'getFuncionarios']);
Route::any('mipg/procesos/tareas/datos-iniciales', [TareasController::class, 'getDatosIniciales']);
Route::any('mipg/procesos/tareas/leer', [TareasController::class, 'leer']);
Route::any('mipg/procesos/tareas/responder', [TareasController::class, 'responder']);
Route::any('mipg/procesos/tareas/guardar', [TareasController::class, 'guardar']);
Route::any('mipg/procesos/tareas/anular', [TareasController::class, 'anular']);
Route::any('mipg/procesos/tareas/excel', [TareasController::class, 'excel']);
Route::any('mipg/procesos/tareas/pdf', [TareasController::class, 'pdf']);
