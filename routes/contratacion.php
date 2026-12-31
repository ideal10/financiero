<?php

use App\Http\Controllers\Contratacion\ContratosController;
use App\Http\Controllers\Contratacion\ReporteContratosController;
use App\Http\Controllers\Contratacion\ReportesController;
use App\Http\Controllers\Contratacion\TableroController;
use Illuminate\Support\Facades\Route;

// Tablero
Route::get('contratacion/tablero', [TableroController::class, 'ver']);
Route::post('contratacion/tablero/datos', [TableroController::class, 'datos']);

// Contratos: su hoja de vida y sus novedades
Route::get('contratacion/contratos/buscar', [ContratosController::class, 'buscar']);
Route::get('contratacion/contratos/ver/{id}', [ContratosController::class, 'ver'])->whereNumber('id');
Route::post('contratacion/contratos/busqueda', [ContratosController::class, 'busqueda']);
Route::post('contratacion/contratos/excel', [ContratosController::class, 'excel']);
Route::post('contratacion/contratos/pdf', [ContratosController::class, 'pdf']);
Route::post('contratacion/contratos/datos', [ContratosController::class, 'datos']);
Route::get('contratacion/contratos/hoja-de-vida/{id}', [ContratosController::class, 'hojaDeVida'])->whereNumber('id');
Route::post('contratacion/contratos/registrar', [ContratosController::class, 'registrar']);
Route::post('contratacion/contratos/anular', [ContratosController::class, 'anular']);

// Reportes
Route::get('contratacion/reportes', [ReportesController::class, 'ver']);
Route::post('contratacion/reportes/datos', [ReportesController::class, 'datos']);
Route::post('contratacion/reportes/pdf', [ReportesController::class, 'pdf']);
Route::post('contratacion/reportes/excel', [ReportesController::class, 'excel']);

// Reporte de contratos
Route::get('contratacion/reportes/contratos/buscar', [ReporteContratosController::class, 'buscar']);
Route::post('contratacion/reportes/contratos/opciones', [ReporteContratosController::class, 'getOpciones']);
Route::post('contratacion/reportes/contratos/datos', [ReporteContratosController::class, 'getDatos']);
Route::post('contratacion/reportes/contratos/movimientos', [ReporteContratosController::class, 'getMovimientos']);
Route::get('contratacion/reportes/contratos/pdf', [ReporteContratosController::class, 'pdf']);
Route::get('contratacion/reportes/contratos/excel', [ReporteContratosController::class, 'excel']);
