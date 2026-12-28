<?php

use App\Http\Controllers\Informes\Contabilidad\CatalogosExogenaController;
use App\Http\Controllers\Informes\Contabilidad\ConceptosExogenaController;
use App\Http\Controllers\Informes\Contabilidad\FormatosExogenaController;
use App\Http\Controllers\Informes\Contabilidad\InformacionExogenaController;
use App\Http\Controllers\Informes\Contratacion\ReporteContratosController;
use App\Http\Controllers\Informes\Presupuesto\AsignacionParametrosIngresoController;
use App\Http\Controllers\Informes\Presupuesto\FormatoFutController;
use App\Http\Controllers\Informes\Presupuesto\InformesFutController;
use App\Http\Controllers\Informes\Tesoreria\InformeCargueAdicController;
use App\Http\Controllers\Informes\Tesoreria\InformeCargueContratosController;
use App\Http\Controllers\Informes\Tesoreria\InformeLiquidacionContratosController;
use App\Http\Controllers\Tesoreria\Informes\InformeEgresosController;
use App\Http\Controllers\Tesoreria\Informes\InformePagoRubrosController;
use Illuminate\Support\Facades\Route;
use Modules\Contabilidad\Exogena\Catalogo\Catalogo;

/* Presupuesto */

Route::any('informes/presupuesto/parametrizacion-de-ingresos-fondos-especiales', [AsignacionParametrosIngresoController::class, 'index']);
Route::any('informes/presupuesto/fut/registro-presupuestal', [InformesFutController::class, 'registroPresupuestal']);
Route::any('informes/presupuesto/fut/formato-05', [FormatoFutController::class, 'formato5']);
Route::any('informes/presupuesto/fut/exportar-formato-05', [FormatoFutController::class, 'exportarFormato5']);

/* Tesoreria */

Route::any('informes/tesoreria/egresos', [InformeEgresosController::class, 'informe']);
Route::any('informes/tesoreria/pagos-por-rubro', [InformePagoRubrosController::class, 'informe']);
Route::any('informes/tesoreria/informe-cargue-contratos/reporte', [InformeCargueContratosController::class, 'InformeCargueContratos']);
Route::any('informes/tesoreria/informe-cargue-adic/reporte', [InformeCargueAdicController::class, 'InformeCargueAdic']);
Route::any('informes/tesoreria/informe-liquidacion-contratos/reporte', [InformeLiquidacionContratosController::class, 'InformeLiquidacionContratos']);

/* Contratacion */

// El reporte de contratos. Reemplaza ccpet-reporteContratos.
Route::redirect('ccpet-reporteContratos', 'informes/contratacion/contratos');
Route::get('informes/contratacion/contratos', [ReporteContratosController::class, 'reporte']);
Route::post('informes/contratacion/contratos/opciones', [ReporteContratosController::class, 'getOpciones']);
Route::post('informes/contratacion/contratos/datos', [ReporteContratosController::class, 'getDatos']);
Route::post('informes/contratacion/contratos/movimientos', [ReporteContratosController::class, 'getMovimientos']);
Route::get('informes/contratacion/contratos/pdf', [ReporteContratosController::class, 'pdf']);
Route::get('informes/contratacion/contratos/excel', [ReporteContratosController::class, 'excel']);

/* Contabilidad */

Route::get('informes/contabilidad/informacion-exogena', [InformacionExogenaController::class, 'menu']);
Route::get('informes/contabilidad/informacion-exogena/carga', [InformacionExogenaController::class, 'carga']);
Route::get('informes/contabilidad/informacion-exogena/carga/plantilla', [InformacionExogenaController::class, 'plantilla']);
Route::post('informes/contabilidad/informacion-exogena/carga/cargar', [InformacionExogenaController::class, 'cargar']);
Route::get('informes/contabilidad/informacion-exogena/generar', [InformacionExogenaController::class, 'generar']);
Route::post('informes/contabilidad/informacion-exogena/generar/formatos', [InformacionExogenaController::class, 'getFormatos']);
Route::post('informes/contabilidad/informacion-exogena/generar/datos', [InformacionExogenaController::class, 'getReporte']);
Route::post('informes/contabilidad/informacion-exogena/generar/excel', [InformacionExogenaController::class, 'excel']);
Route::get('informes/contabilidad/informacion-exogena/{catalogo}/buscar', [CatalogosExogenaController::class, 'buscar'])->whereIn('catalogo', Catalogo::slugs());
Route::get('informes/contabilidad/informacion-exogena/{catalogo}/crear', [CatalogosExogenaController::class, 'crear'])->whereIn('catalogo', Catalogo::slugs());
Route::get('informes/contabilidad/informacion-exogena/{catalogo}/ver/{id}', [CatalogosExogenaController::class, 'ver'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/busqueda', [CatalogosExogenaController::class, 'getBusqueda'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/datos', [CatalogosExogenaController::class, 'getDatos'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/guardar', [CatalogosExogenaController::class, 'guardar'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/actualizar', [CatalogosExogenaController::class, 'actualizar'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/estado', [CatalogosExogenaController::class, 'cambiarEstado'])->whereIn('catalogo', Catalogo::slugs());
Route::get('informes/contabilidad/informacion-exogena/configurar-conceptos/buscar', [ConceptosExogenaController::class, 'buscar']);
Route::get('informes/contabilidad/informacion-exogena/configurar-conceptos/crear', [ConceptosExogenaController::class, 'crear']);
Route::get('informes/contabilidad/informacion-exogena/configurar-conceptos/ver/{id}', [ConceptosExogenaController::class, 'ver']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/busqueda', [ConceptosExogenaController::class, 'getBusqueda']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/datos', [ConceptosExogenaController::class, 'getDatos']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/guardar', [ConceptosExogenaController::class, 'guardar']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/actualizar', [ConceptosExogenaController::class, 'actualizar']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/estado', [ConceptosExogenaController::class, 'cambiarEstado']);
Route::get('informes/contabilidad/informacion-exogena/configurar-formatos/buscar', [FormatosExogenaController::class, 'buscar']);
Route::get('informes/contabilidad/informacion-exogena/configurar-formatos/crear', [FormatosExogenaController::class, 'crear']);
Route::get('informes/contabilidad/informacion-exogena/configurar-formatos/ver/{formato}', [FormatosExogenaController::class, 'ver']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/busqueda', [FormatosExogenaController::class, 'getBusqueda']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/datos', [FormatosExogenaController::class, 'getDatos']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/cuentas', [FormatosExogenaController::class, 'getCuentas']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/guardar', [FormatosExogenaController::class, 'guardar']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/actualizar', [FormatosExogenaController::class, 'actualizar']);
