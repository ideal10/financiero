<?php

use App\Http\Controllers\Administracion\Recursos\BloqueoAnioController;
use App\Http\Controllers\Administracion\Recursos\FirmasController;
use App\Http\Controllers\Administracion\Recursos\IniciarAnioController;
use App\Http\Controllers\Administracion\Recursos\VigenciasUsuariosController;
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
Route::post('administracion/sistema/perfiles/busqueda', [PerfilesController::class, 'busqueda']);
Route::post('administracion/sistema/perfiles/datos', [PerfilesController::class, 'datos']);
Route::post('administracion/sistema/perfiles/usuarios', [PerfilesController::class, 'usuarios']);
Route::post('administracion/sistema/perfiles/asignar', [PerfilesController::class, 'asignar']);
Route::post('administracion/sistema/perfiles/guardar', [PerfilesController::class, 'guardar']);
Route::post('administracion/sistema/perfiles/eliminar', [PerfilesController::class, 'eliminar']);

//Usuarios
Route::any('administracion/sistema/usuarios/perfil', [UsuariosController::class, 'perfil']);
Route::any('administracion/sistema/usuarios/buscar', [UsuariosController::class, 'buscar']);
Route::any('administracion/sistema/usuarios/crear', [UsuariosController::class, 'crear']);
Route::any('administracion/sistema/usuarios/ver/{id?}', [UsuariosController::class, 'ver']);
Route::post('administracion/sistema/usuarios/busqueda', [UsuariosController::class, 'busqueda']);
Route::post('administracion/sistema/usuarios/datos', [UsuariosController::class, 'datos']);
Route::post('administracion/sistema/usuarios/permisos', [UsuariosController::class, 'permisos']);
Route::post('administracion/sistema/usuarios/guardar', [UsuariosController::class, 'guardar']);
Route::post('administracion/sistema/usuarios/eliminar', [UsuariosController::class, 'eliminar']);

/* Recursos */

//Firmas PDF
Route::any('administracion/recursos/firmas/buscar', [FirmasController::class, 'buscar']);
Route::any('administracion/recursos/firmas/crear', [FirmasController::class, 'crear']);
Route::any('administracion/recursos/firmas/ver/{id?}', [FirmasController::class, 'ver']);
Route::post('administracion/recursos/firmas/busqueda', [FirmasController::class, 'busqueda']);
Route::post('administracion/recursos/firmas/datos', [FirmasController::class, 'datos']);
Route::post('administracion/recursos/firmas/usuarios', [FirmasController::class, 'usuarios']);
Route::post('administracion/recursos/firmas/guardar', [FirmasController::class, 'guardar']);

//Vigencias. Conservan la dirección de las páginas anteriores, que es la de su opción de menú
Route::any('adm-iniciage', [IniciarAnioController::class, 'index']);
Route::post('adm-iniciage/guardar', [IniciarAnioController::class, 'guardar']);
Route::any('adm-bloqueoanio', [BloqueoAnioController::class, 'index']);
Route::any('adm-bloqueoanionuevo', [BloqueoAnioController::class, 'agregar']);
Route::post('adm-bloqueoanio/datos', [BloqueoAnioController::class, 'datos']);
Route::post('adm-bloqueoanio/cambiar', [BloqueoAnioController::class, 'cambiar']);
Route::post('adm-bloqueoanio/guardar', [BloqueoAnioController::class, 'guardar']);
Route::any('adm-bloqueos', [VigenciasUsuariosController::class, 'index']);
Route::post('adm-bloqueos/datos', [VigenciasUsuariosController::class, 'datos']);
Route::post('adm-bloqueos/guardar', [VigenciasUsuariosController::class, 'guardar']);

//Reportes
Route::any('administracion/reportes/auditoria', [AuditoriaController::class, 'index']);
Route::post('administracion/reportes/auditoria/opciones', [AuditoriaController::class, 'getOpciones']);
Route::post('administracion/reportes/auditoria/funciones', [AuditoriaController::class, 'getFunciones']);
Route::post('administracion/reportes/auditoria/datos', [AuditoriaController::class, 'getDatos']);
Route::post('administracion/reportes/auditoria/graficas', [AuditoriaController::class, 'getGraficas']);
Route::get('administracion/reportes/auditoria/detalle/{id}', [AuditoriaController::class, 'getDetalle']);
Route::get('administracion/reportes/auditoria/historial/{id}', [AuditoriaController::class, 'getHistorial']);
Route::post('administracion/reportes/auditoria-pdf', [AuditoriaController::class, 'pdf']);
Route::post('administracion/reportes/auditoria-excel', [AuditoriaController::class, 'excel']);
