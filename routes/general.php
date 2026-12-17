<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\General\AyudaController;
use App\Http\Controllers\General\InicioController;
use App\Http\Controllers\General\PublicacionesController;
use App\Http\Routing\LegacyRouteAction;
use Illuminate\Support\Facades\Route;

Route::any('principal/inicio', [InicioController::class, 'inicio']);
Route::any('principal/ayuda/{params?}', [AyudaController::class, 'index'])->where('params', '.*');
Route::any('principal/publicaciones/{params?}', [PublicacionesController::class, 'index'])->where('params', '.*');
Route::any('auth/login', [LoginController::class, 'login']);
Route::any('auth/logout', [LogoutController::class, 'Logout']);

//Modulos
Route::any('principal/modulo/{params?}', [InicioController::class, 'modulo'])->where('params', '.*');
Route::any('acti-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/activos-fijos'])->where('params', '.*');
Route::any('adm-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/adminstracion'])->where('params', '.*');
Route::any('inve-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/almacen'])->where('params', '.*');
Route::any('trans-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/area-de-movilidad'])->where('params', '.*');
Route::any('cont-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/contabilidad'])->where('params', '.*');
Route::any('contra-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/contratacion'])->where('params', '.*');
Route::any('hum-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/gestion-humana'])->where('params', '.*');
Route::any('meci-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/herramientas-mipg'])->where('params', '.*');
Route::any('info-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/informes'])->where('params', '.*');
Route::any('para-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/parametrizacion'])->where('params', '.*');
Route::any('plan-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/planeacion'])->where('params', '.*');
Route::any('ccp-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/presupuesto-ccpet'])->where('params', '.*');
Route::any('serv-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/servicios-publicos'])->where('params', '.*');
Route::any('teso-principal/{params?}', ['uses' => LegacyRouteAction::class, 'redirect' => 'principal/modulo/tesoreria'])->where('params', '.*');
