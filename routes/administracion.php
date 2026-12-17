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
Route::any('administracion/sistema/modulos/buscar/{params?}', [ModulosController::class, 'buscar'])->where('params', '.*');
Route::any('administracion/sistema/modulos/crear/{params?}', [ModulosController::class, 'crear'])->where('params', '.*');
Route::any('administracion/sistema/modulos/ver/{params?}', [ModulosController::class, 'ver'])->where('params', '.*');

//Menú de módulos
Route::any('administracion/sistema/menu/buscar/{params?}', [MenuController::class, 'buscar'])->where('params', '.*');
Route::any('administracion/sistema/menu/crear/{params?}', [MenuController::class, 'crear'])->where('params', '.*');
Route::any('administracion/sistema/menu/ver/{params?}', [MenuController::class, 'ver'])->where('params', '.*');

//Secciones de menú
Route::any('administracion/sistema/seccion/buscar/{params?}', [SeccionController::class, 'buscar'])->where('params', '.*');
Route::any('administracion/sistema/seccion/crear/{params?}', [SeccionController::class, 'crear'])->where('params', '.*');
Route::any('administracion/sistema/seccion/ver/{params?}', [SeccionController::class, 'ver'])->where('params', '.*');

//Opciones de menú
Route::any('administracion/sistema/opcion/buscar/{params?}', [OpcionController::class, 'buscar'])->where('params', '.*');
Route::any('administracion/sistema/opcion/crear/{params?}', [OpcionController::class, 'crear'])->where('params', '.*');
Route::any('administracion/sistema/opcion/ver/{params?}', [OpcionController::class, 'ver'])->where('params', '.*');

//Puente AMS (sin entrada de menú: solo por URL directa)
Route::any('administracion/sistema/ams-bridge/estado/{params?}', [AmsBridgeController::class, 'estado'])->where('params', '.*');
Route::any('administracion/sistema/ams-bridge/comprobar/{params?}', [AmsBridgeController::class, 'comprobar'])->where('params', '.*');
Route::any('administracion/sistema/ams-bridge/guardar/{params?}', [AmsBridgeController::class, 'guardar'])->where('params', '.*');

//Perfiles
Route::any('administracion/sistema/perfiles/buscar/{params?}', [PerfilesController::class, 'buscar'])->where('params', '.*');
Route::any('administracion/sistema/perfiles/crear/{params?}', [PerfilesController::class, 'crear'])->where('params', '.*');
Route::any('administracion/sistema/perfiles/ver/{params?}', [PerfilesController::class, 'ver'])->where('params', '.*');

//Usuarios
Route::any('administracion/sistema/usuarios/perfil/{params?}', [UsuariosController::class, 'perfil'])->where('params', '.*');
Route::any('administracion/sistema/usuarios/buscar/{params?}', [UsuariosController::class, 'buscar'])->where('params', '.*');
Route::any('administracion/sistema/usuarios/crear/{params?}', [UsuariosController::class, 'crear'])->where('params', '.*');
Route::any('administracion/sistema/usuarios/ver/{params?}', [UsuariosController::class, 'ver'])->where('params', '.*');

/* Recursos */

//Firmas PDF
Route::any('administracion/recursos/firmas/buscar/{params?}', [FirmasController::class, 'buscar'])->where('params', '.*');
Route::any('administracion/recursos/firmas/crear/{params?}', [FirmasController::class, 'crear'])->where('params', '.*');
Route::any('administracion/recursos/firmas/ver/{params?}', [FirmasController::class, 'ver'])->where('params', '.*');

//Reportes
Route::any('administracion/reportes/auditoria/{params?}', [AuditoriaController::class, 'index'])->where('params', '.*');
Route::any('administracion/reportes/auditoria-pdf/{params?}', [AuditoriaController::class, 'pdf'])->where('params', '.*');
Route::any('administracion/reportes/auditoria-excel/{params?}', [AuditoriaController::class, 'excel'])->where('params', '.*');
