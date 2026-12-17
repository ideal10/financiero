<?php

use App\Http\Controllers\Almacen\Informes\SeguimientoPaaController;
use App\Http\Controllers\Almacen\Movimientos\CertificadoPaaController;
use App\Http\Controllers\Almacen\Movimientos\EntradaNoContableController;
use App\Http\Controllers\Almacen\Movimientos\SalidaNoContableController;
use App\Http\Controllers\Almacen\Recursos\ArticuloController;
use App\Http\Controllers\Almacen\Recursos\UnidadController;
use Illuminate\Support\Facades\Route;

/* RECURSOS */

/* Unidad de medida */
Route::any('almacen/recursos/unidad/buscar', [UnidadController::class, 'buscar']);
Route::any('almacen/recursos/unidad/crear', [UnidadController::class, 'crear']);
Route::any('almacen/recursos/unidad/ver/{consecutivo?}', [UnidadController::class, 'ver']);

/* articulos */
Route::any('almacen/recursos/articulo/buscar', [ArticuloController::class, 'buscar']);
Route::any('almacen/recursos/articulo/crear', [ArticuloController::class, 'crear']);
Route::any('almacen/recursos/articulo/ver/{consecutivo?}', [ArticuloController::class, 'ver']);

/* MOVIMIENTOS */

/* SCAFFOLD:EntradaNoContable — Entrada no contable */
Route::any('almacen/movimientos/entrada-no-contable/crear', [EntradaNoContableController::class, 'crear']);
Route::any('almacen/movimientos/entrada-no-contable/buscar', [EntradaNoContableController::class, 'buscar']);
Route::any('almacen/movimientos/entrada-no-contable/ver/{consecutivo?}', [EntradaNoContableController::class, 'ver']);
Route::any('almacen/movimientos/entrada-no-contable/pdf/{identificador?}', [EntradaNoContableController::class, 'pdf']);

/* SCAFFOLD:SalidaNoContable — Salida no contable */
Route::any('almacen/movimientos/salida-no-contable/crear', [SalidaNoContableController::class, 'crear']);
Route::any('almacen/movimientos/salida-no-contable/buscar', [SalidaNoContableController::class, 'buscar']);
Route::any('almacen/movimientos/salida-no-contable/ver/{consecutivo?}', [SalidaNoContableController::class, 'ver']);
Route::any('almacen/movimientos/salida-no-contable/pdf/{identificador?}', [SalidaNoContableController::class, 'pdf']);
/* /SCAFFOLD:SalidaNoContable */

/* certificado de paa */
Route::any('almacen/movimientos/certificado-paa/buscar', [CertificadoPaaController::class, 'buscar']);
Route::any('almacen/movimientos/certificado-paa/crear', [CertificadoPaaController::class, 'crear']);
Route::any('almacen/movimientos/certificado-paa/ver/{consecutivo?}', [CertificadoPaaController::class, 'ver']);

/* INFORMES */

/* Seguimiento de plan anual de adquisiciones */
Route::any('almacen/informes/seguimiento/paa', [SeguimientoPaaController::class, 'buscar']);
