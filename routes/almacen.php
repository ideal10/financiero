<?php

use App\Http\Controllers\Almacen\Informes\SeguimientoPaaController;
use App\Http\Controllers\Almacen\Movimientos\CarguePaaController;
use App\Http\Controllers\Almacen\Movimientos\CertificadoPaaController;
use App\Http\Controllers\Almacen\Movimientos\EntradaNoContableController;
use App\Http\Controllers\Almacen\Movimientos\PlanAdquisicionesController;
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

/* Plan anual de adquisiciones */
Route::get('almacen/movimientos/plan-adquisiciones/buscar', [PlanAdquisicionesController::class, 'buscar']);
Route::get('almacen/movimientos/plan-adquisiciones/crear', [PlanAdquisicionesController::class, 'crear']);
Route::get('almacen/movimientos/plan-adquisiciones/ver/{id}', [PlanAdquisicionesController::class, 'ver'])->whereNumber('id');
Route::post('almacen/movimientos/plan-adquisiciones/filtros', [PlanAdquisicionesController::class, 'getFiltros']);
Route::post('almacen/movimientos/plan-adquisiciones/busqueda', [PlanAdquisicionesController::class, 'getBusqueda']);
Route::post('almacen/movimientos/plan-adquisiciones/datos-iniciales', [PlanAdquisicionesController::class, 'getDatosIniciales']);
Route::post('almacen/movimientos/plan-adquisiciones/productos', [PlanAdquisicionesController::class, 'getProductos']);
Route::post('almacen/movimientos/plan-adquisiciones/datos', [PlanAdquisicionesController::class, 'getDatos']);
Route::post('almacen/movimientos/plan-adquisiciones/numero', [PlanAdquisicionesController::class, 'getNumero']);
Route::post('almacen/movimientos/plan-adquisiciones/guardar', [PlanAdquisicionesController::class, 'guardar']);
Route::post('almacen/movimientos/plan-adquisiciones/anular', [PlanAdquisicionesController::class, 'anular']);
Route::post('almacen/movimientos/plan-adquisiciones/excel', [PlanAdquisicionesController::class, 'excel']);
Route::post('almacen/movimientos/plan-adquisiciones/pdf-listado', [PlanAdquisicionesController::class, 'pdfListado']);
Route::post('almacen/movimientos/plan-adquisiciones/constancia', [PlanAdquisicionesController::class, 'constancia']);

/* Plan anual de adquisiciones: cargue masivo */
Route::get('almacen/movimientos/plan-adquisiciones/cargue', [CarguePaaController::class, 'crear']);
Route::get('almacen/movimientos/plan-adquisiciones/cargue/plantilla/{tipo}', [CarguePaaController::class, 'plantilla']);
Route::post('almacen/movimientos/plan-adquisiciones/cargue/datos-iniciales', [CarguePaaController::class, 'getDatosIniciales']);
Route::post('almacen/movimientos/plan-adquisiciones/cargue/leer', [CarguePaaController::class, 'leer']);
Route::post('almacen/movimientos/plan-adquisiciones/cargue/validar', [CarguePaaController::class, 'validar']);
Route::post('almacen/movimientos/plan-adquisiciones/cargue/guardar', [CarguePaaController::class, 'guardar']);

/* certificado de paa */
Route::any('almacen/movimientos/certificado-paa/buscar', [CertificadoPaaController::class, 'buscar']);
Route::any('almacen/movimientos/certificado-paa/crear', [CertificadoPaaController::class, 'crear']);
Route::any('almacen/movimientos/certificado-paa/ver/{consecutivo?}', [CertificadoPaaController::class, 'ver']);

/* INFORMES */

/* Seguimiento de plan anual de adquisiciones */
Route::any('almacen/informes/seguimiento/paa', [SeguimientoPaaController::class, 'buscar']);
