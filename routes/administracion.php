<?php

use App\Http\Controllers\Administracion\Recursos\FirmasController;
use App\Http\Controllers\Administracion\Reportes\AuditoriaController;
use App\Http\Controllers\Administracion\Sistema\AmsBridgeController;
use App\Http\Controllers\Administracion\Sistema\MenuController;
use App\Http\Controllers\Administracion\Sistema\ModulosController;
use App\Http\Controllers\Administracion\Sistema\OpcionController;
use App\Http\Controllers\Administracion\Sistema\PerfilesController;
use App\Http\Controllers\Administracion\Sistema\SeccionController;
use App\Http\Controllers\Administracion\Sistema\UsuariosController;
use Illuminate\Support\Facades\Route;

/* Sistema */

//Modulos
Route::any('administracion/sistema/modulos/buscar', [ModulosController::class, 'buscar']);
Route::any('administracion/sistema/modulos/crear', [ModulosController::class, 'crear']);
Route::any('administracion/sistema/modulos/ver/{id?}', [ModulosController::class, 'ver']);

//Menú de módulos
Route::any('administracion/sistema/menu/buscar', [MenuController::class, 'buscar']);
Route::any('administracion/sistema/menu/crear', [MenuController::class, 'crear']);
Route::any('administracion/sistema/menu/ver/{id?}', [MenuController::class, 'ver']);

//Secciones de menú
Route::any('administracion/sistema/seccion/buscar', [SeccionController::class, 'buscar']);
Route::any('administracion/sistema/seccion/crear', [SeccionController::class, 'crear']);
Route::any('administracion/sistema/seccion/ver/{id?}', [SeccionController::class, 'ver']);

//Opciones de menú
Route::any('administracion/sistema/opcion/buscar', [OpcionController::class, 'buscar']);
Route::any('administracion/sistema/opcion/crear', [OpcionController::class, 'crear']);
Route::any('administracion/sistema/opcion/ver/{id?}', [OpcionController::class, 'ver']);

//Puente AMS (sin entrada de menú: solo por URL directa)
Route::any('administracion/sistema/ams-bridge/estado', [AmsBridgeController::class, 'estado']);
Route::any('administracion/sistema/ams-bridge/comprobar', [AmsBridgeController::class, 'comprobar']);
Route::any('administracion/sistema/ams-bridge/guardar', [AmsBridgeController::class, 'guardar']);
Route::any('administracion/sistema/ams-bridge/revelar', [AmsBridgeController::class, 'revelar']);
Route::any('administracion/sistema/ams-bridge/guardar-identidad', [AmsBridgeController::class, 'guardarIdentidad']);
Route::any('administracion/sistema/ams-bridge/revelar-identidad', [AmsBridgeController::class, 'revelarIdentidad']);

//Perfiles
Route::any('administracion/sistema/perfiles/buscar', [PerfilesController::class, 'buscar']);
Route::any('administracion/sistema/perfiles/crear', [PerfilesController::class, 'crear']);
Route::any('administracion/sistema/perfiles/ver/{id?}', [PerfilesController::class, 'ver']);

//Usuarios
Route::any('administracion/sistema/usuarios/perfil', [UsuariosController::class, 'perfil']);
Route::any('administracion/sistema/usuarios/buscar', [UsuariosController::class, 'buscar']);
Route::any('administracion/sistema/usuarios/crear', [UsuariosController::class, 'crear']);
Route::any('administracion/sistema/usuarios/ver/{id?}', [UsuariosController::class, 'ver']);

/* Recursos */

//Firmas PDF
Route::any('administracion/recursos/firmas/buscar', [FirmasController::class, 'buscar']);
Route::any('administracion/recursos/firmas/crear', [FirmasController::class, 'crear']);
Route::any('administracion/recursos/firmas/ver/{id?}', [FirmasController::class, 'ver']);

//Reportes
Route::any('administracion/reportes/auditoria', [AuditoriaController::class, 'index']);
Route::any('administracion/reportes/auditoria-pdf', [AuditoriaController::class, 'pdf']);
Route::any('administracion/reportes/auditoria-excel', [AuditoriaController::class, 'excel']);
