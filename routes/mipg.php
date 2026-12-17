<?php

use App\Http\Controllers\Mipg\Procesos\PublicacionesController;
use Illuminate\Support\Facades\Route;

//Procesos › Publicaciones: the entity's own publications for the home page
Route::any('mipg/procesos/publicaciones/buscar', [PublicacionesController::class, 'buscar']);
Route::any('mipg/procesos/publicaciones/crear', [PublicacionesController::class, 'crear']);
Route::any('mipg/procesos/publicaciones/ver/{params?}', [PublicacionesController::class, 'ver'])->where('params', '.*');
Route::any('mipg/procesos/publicaciones/guardar', [PublicacionesController::class, 'guardar']);
Route::any('mipg/procesos/publicaciones/imagen', [PublicacionesController::class, 'imagen']);
Route::any('mipg/procesos/publicaciones/eliminar', [PublicacionesController::class, 'eliminar']);
