<?php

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
