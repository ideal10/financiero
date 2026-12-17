<?php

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

Route::any('informes/presupuesto/parametrizacion-de-ingresos-fondos-especiales/{params?}', [AsignacionParametrosIngresoController::class, 'index'])->where('params', '.*');
Route::any('informes/presupuesto/fut/registro-presupuestal/{params?}', [InformesFutController::class, 'registroPresupuestal'])->where('params', '.*');
Route::any('informes/presupuesto/fut/formato-05/{params?}', [FormatoFutController::class, 'formato5'])->where('params', '.*');
Route::any('informes/presupuesto/fut/exportar-formato-05/{params?}', [FormatoFutController::class, 'exportarFormato5'])->where('params', '.*');

/* Tesoreria */

Route::any('informes/tesoreria/egresos/{params?}', [InformeEgresosController::class, 'informe'])->where('params', '.*');
Route::any('informes/tesoreria/pagos-por-rubro/{params?}', [InformePagoRubrosController::class, 'informe'])->where('params', '.*');
Route::any('informes/tesoreria/informe-cargue-contratos/reporte/{params?}', [InformeCargueContratosController::class, 'InformeCargueContratos'])->where('params', '.*');
Route::any('informes/tesoreria/informe-cargue-adic/reporte/{params?}', [InformeCargueAdicController::class, 'InformeCargueAdic'])->where('params', '.*');
Route::any('informes/tesoreria/informe-liquidacion-contratos/reporte/{params?}', [InformeLiquidacionContratosController::class, 'InformeLiquidacionContratos'])->where('params', '.*');
