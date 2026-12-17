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
Route::any('almacen/recursos/unidad/buscar/{params?}', [UnidadController::class, 'buscar'])->where('params', '.*');
Route::any('almacen/recursos/unidad/crear/{params?}', [UnidadController::class, 'crear'])->where('params', '.*');
Route::any('almacen/recursos/unidad/ver/{params?}', [UnidadController::class, 'ver'])->where('params', '.*');

/* articulos */
Route::any('almacen/recursos/articulo/buscar/{params?}', [ArticuloController::class, 'buscar'])->where('params', '.*');
Route::any('almacen/recursos/articulo/crear/{params?}', [ArticuloController::class, 'crear'])->where('params', '.*');
Route::any('almacen/recursos/articulo/ver/{params?}', [ArticuloController::class, 'ver'])->where('params', '.*');

/* MOVIMIENTOS */

/* SCAFFOLD:EntradaNoContable — Entrada no contable */
Route::any('almacen/movimientos/entrada-no-contable/crear/{params?}', [EntradaNoContableController::class, 'crear'])->where('params', '.*');
Route::any('almacen/movimientos/entrada-no-contable/buscar/{params?}', [EntradaNoContableController::class, 'buscar'])->where('params', '.*');
Route::any('almacen/movimientos/entrada-no-contable/ver/{params?}', [EntradaNoContableController::class, 'ver'])->where('params', '.*');
Route::any('almacen/movimientos/entrada-no-contable/pdf/{params?}', [EntradaNoContableController::class, 'pdf'])->where('params', '.*');

/* SCAFFOLD:SalidaNoContable — Salida no contable */
Route::any('almacen/movimientos/salida-no-contable/crear/{params?}', [SalidaNoContableController::class, 'crear'])->where('params', '.*');
Route::any('almacen/movimientos/salida-no-contable/buscar/{params?}', [SalidaNoContableController::class, 'buscar'])->where('params', '.*');
Route::any('almacen/movimientos/salida-no-contable/ver/{params?}', [SalidaNoContableController::class, 'ver'])->where('params', '.*');
Route::any('almacen/movimientos/salida-no-contable/pdf/{params?}', [SalidaNoContableController::class, 'pdf'])->where('params', '.*');
/* /SCAFFOLD:SalidaNoContable */

/* certificado de paa */
Route::any('almacen/movimientos/certificado-paa/buscar/{params?}', [CertificadoPaaController::class, 'buscar'])->where('params', '.*');
Route::any('almacen/movimientos/certificado-paa/crear/{params?}', [CertificadoPaaController::class, 'crear'])->where('params', '.*');
Route::any('almacen/movimientos/certificado-paa/ver/{params?}', [CertificadoPaaController::class, 'ver'])->where('params', '.*');

/* INFORMES */

/* Seguimiento de plan anual de adquisiciones */
Route::any('almacen/informes/seguimiento/paa/{params?}', [SeguimientoPaaController::class, 'buscar'])->where('params', '.*');
