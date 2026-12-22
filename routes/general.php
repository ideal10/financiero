<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\General\AgendaController;
use App\Http\Controllers\General\AyudaController;
use App\Http\Controllers\General\InicioController;
use App\Http\Controllers\General\PublicacionesController;
use Illuminate\Support\Facades\Route;

Route::any('principal/inicio', [InicioController::class, 'inicio']);
Route::get('principal/ayuda-rapida', [AyudaController::class, 'rapida']);
Route::any('principal/ayuda/{slugUrl?}', [AyudaController::class, 'index']);
Route::any('principal/publicaciones/{fuente?}/{publicacion?}', [PublicacionesController::class, 'index']);
//Agenda
Route::get('principal/agenda', [AgendaController::class, 'index']);
Route::get('principal/agenda/calendario', [AgendaController::class, 'calendario']);
Route::post('principal/agenda/opciones', [AgendaController::class, 'getOpciones']);
Route::post('principal/agenda/periodo', [AgendaController::class, 'getPeriodo']);
Route::post('principal/agenda/listado', [AgendaController::class, 'getListado']);
Route::post('principal/agenda/evento', [AgendaController::class, 'getEvento']);
Route::post('principal/agenda/funcionarios', [AgendaController::class, 'getFuncionarios']);
Route::post('principal/agenda/guardar', [AgendaController::class, 'guardar']);
Route::post('principal/agenda/cumplir', [AgendaController::class, 'cumplir']);
Route::post('principal/agenda/aplazar', [AgendaController::class, 'aplazar']);
Route::post('principal/agenda/eliminar', [AgendaController::class, 'eliminar']);
Route::post('principal/agenda/invitacion', [AgendaController::class, 'invitacion']);
Route::post('principal/agenda/recordatorios', [AgendaController::class, 'getRecordatorios']);
Route::post('principal/agenda/recordatorio/guardar', [AgendaController::class, 'guardarRecordatorio']);
Route::post('principal/agenda/recordatorio/cumplir', [AgendaController::class, 'cumplirRecordatorio']);
Route::post('principal/agenda/recordatorio/eliminar', [AgendaController::class, 'eliminarRecordatorio']);
Route::post('principal/agenda/avisos', [AgendaController::class, 'avisos']);
// The addresses of the deleted pages, which the legacy screens still open.
Route::any('plan-agenda', [AgendaController::class, 'legacy']);
Route::any('plan-agendabusca', [AgendaController::class, 'legacy']);

Route::any('auth/login', [LoginController::class, 'login']);
Route::any('auth/logout', LogoutController::class);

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
