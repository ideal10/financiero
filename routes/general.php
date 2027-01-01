<?php

use App\Http\Controllers\Auth\IdentityProviderController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\General\AyudaController;
use App\Http\Controllers\General\InicioController;
use App\Http\Controllers\General\PublicacionesController;
use App\Http\Controllers\Mipg\Procesos\AgendaController;
use Illuminate\Support\Facades\Route;

Route::any('principal/inicio', [InicioController::class, 'inicio']);
Route::get('principal/ayuda-rapida', [AyudaController::class, 'rapida']);
Route::any('principal/ayuda/{slugUrl?}', [AyudaController::class, 'index']);
Route::any('principal/publicaciones/{fuente?}/{publicacion?}', [PublicacionesController::class, 'index']);
//Agenda: it is in Herramientas MIPG (routes/mipg.php). Its first address and
//those of the deleted pages, which the legacy screens still open, lead there.
Route::get('principal/agenda', [AgendaController::class, 'redirigir']);
Route::any('plan-agenda', [AgendaController::class, 'redirigir']);
Route::any('plan-agendabusca', [AgendaController::class, 'redirigir']);

Route::any('auth/login', [LoginController::class, 'login']);
Route::any('auth/logout', LogoutController::class);
// Sign-in through the central AMS issuer. In legacy mode the first one leads to the password form.
Route::get('identity/login', [IdentityProviderController::class, 'redirect']);
Route::get('identity/callback', [IdentityProviderController::class, 'callback']);

//Modulos
Route::any('principal/modulo/{slug?}', [InicioController::class, 'modulo']);
Route::redirect('acti-principal', 'principal/modulo/activos-fijos');
Route::redirect('adm-principal', 'principal/modulo/adminstracion');
Route::redirect('inve-principal', 'principal/modulo/almacen');
Route::redirect('trans-principal', 'principal/modulo/area-de-movilidad');
Route::redirect('cont-principal', 'principal/modulo/contabilidad');
Route::redirect('contra-principal', 'principal/modulo/contratacion');
Route::redirect('hum-principal', 'principal/modulo/gestion-humana');
Route::redirect('meci-principal', 'principal/modulo/herramientas-mipg');
Route::redirect('info-principal', 'principal/modulo/informes');
Route::redirect('para-principal', 'principal/modulo/parametrizacion');
Route::redirect('plan-principal', 'principal/modulo/planeacion');
Route::redirect('ccp-principal', 'principal/modulo/presupuesto-ccpet');
Route::redirect('serv-principal', 'principal/modulo/servicios-publicos');
Route::redirect('teso-principal', 'principal/modulo/tesoreria');
