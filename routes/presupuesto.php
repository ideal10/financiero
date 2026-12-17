<?php

use App\Http\Controllers\Presupuesto\Herramientas\ClasificadoresGastosController;
use App\Http\Controllers\Presupuesto\Herramientas\ClasificadoresIngresosController;
use App\Http\Controllers\Presupuesto\Herramientas\ReversionRubrosController;
use App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentasGastosController;
use App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentasIngresosController;
use App\Http\Controllers\Presupuesto\Procesos\ActoAdministrativoController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpNomina\CdpNominaController;
use App\Http\Controllers\Presupuesto\Procesos\CrearRubrosController;
use App\Http\Controllers\Presupuesto\Procesos\GastosInicialController;
use App\Http\Controllers\Presupuesto\Procesos\IngresosInicialController;
use App\Http\Controllers\Presupuesto\Procesos\InversionInicialController;
use App\Http\Controllers\Presupuesto\Procesos\ModificacionesController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestalController;
use App\Http\Controllers\Presupuesto\Reportes\Detalle\AuxiliarController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionGastosPttoController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionIngresosPttoController;
use App\Http\Controllers\Presupuesto\Reportes\Otros\ConsolidadoCdpController;
use App\Http\Controllers\Presupuesto\Reportes\Otros\ConsolidadoRpController;
use App\Http\Routing\LegacyRouteAction;
use Illuminate\Support\Facades\Route;

/* Procesos */

//Cdp nomina
Route::any('presupuesto/procesos/cdp/nomina/crear/{params?}', [CdpNominaController::class, 'crear'])->where('params', '.*');
Route::any('presupuesto/procesos/cdp/nomina/buscar/{params?}', [CdpNominaController::class, 'buscar'])->where('params', '.*');
Route::any('presupuesto/procesos/cdp/nomina/ver/{params?}', [CdpNominaController::class, 'ver'])->where('params', '.*');

//Rp
Route::any('presupuesto/procesos/registro-presupuestal/menu/{params?}', [RegistroPresupuestalController::class, 'menu'])->where('params', '.*');
Route::any('presupuesto/procesos/registro-presupuestal/nomina-crear/{params?}', [RegistroPresupuestalController::class, 'crearNomina'])->where('params', '.*');

//Captura presupuesto inicial
Route::any('presupuesto/procesos/captura-presupuesto-inicial-ingresos/buscar/{params?}', [IngresosInicialController::class, 'buscar'])->where('params', '.*');
Route::any('presupuesto/procesos/captura-presupuesto-inicial-gastos/buscar/{params?}', [GastosInicialController::class, 'buscar'])->where('params', '.*');
Route::any('presupuesto/procesos/captura-presupuesto-inicial-inversion/buscar/{params?}', [InversionInicialController::class, 'buscar'])->where('params', '.*');

//Acto administrativo
Route::any('presupuesto/procesos/acto-administrativo/crear/{params?}', [ActoAdministrativoController::class, 'crear'])->where('params', '.*');
Route::any('presupuesto/procesos/acto-administrativo/ver/{params?}', [ActoAdministrativoController::class, 'ver'])->where('params', '.*');
Route::any('presupuesto/procesos/acto-administrativo/buscar/{params?}', [ActoAdministrativoController::class, 'buscar'])->where('params', '.*');

//Modificaciones
Route::any('presupuesto/procesos/modificacion-programacion-presupuestal/crear/{params?}', [ModificacionesController::class, 'crear'])->where('params', '.*');
Route::any('presupuesto/procesos/modificacion-programacion-presupuestal/buscar/{params?}', [ModificacionesController::class, 'buscar'])->where('params', '.*');
Route::any('presupuesto/procesos/modificacion-programacion-presupuestal/pdf/{params?}', [ModificacionesController::class, 'pdf'])->where('params', '.*');
Route::any('presupuesto/procesos/modificacion-programacion-presupuestal/excel/{params?}', [ModificacionesController::class, 'excel'])->where('params', '.*');

//Creación de rubros
Route::any('presupuesto/procesos/creacion-rubros/crear/{params?}', [CrearRubrosController::class, 'crear'])->where('params', '.*');

/* Herramientas */

//Selecciona cuentas ingresos
Route::any('presupuesto/herramientas/seleccion-cuentas-ingresos/buscar/{params?}', [SeleccionCuentasIngresosController::class, 'buscar'])->where('params', '.*');

//Seleccion cuentas gastos
Route::any('presupuesto/herramientas/seleccion-cuentas-gastos/buscar/{params?}', [SeleccionCuentasGastosController::class, 'buscar'])->where('params', '.*');

//Reversion rubros
Route::any('presupuesto/herramientas/reversion-rubros/crear/{params?}', [ReversionRubrosController::class, 'crear'])->where('params', '.*');
Route::any('presupuesto/herramientas/reversion-rubros/buscar/{params?}', [ReversionRubrosController::class, 'buscar'])->where('params', '.*');
Route::any('presupuesto/herramientas/reversion-rubros/ver/{params?}', [ReversionRubrosController::class, 'ver'])->where('params', '.*');

//Clasificacion Ingresos
Route::any('presupuesto/herramientas/clasificadores-ingresos/crear/{params?}', [ClasificadoresIngresosController::class, 'crear'])->where('params', '.*');
Route::any('presupuesto/herramientas/clasificadores-ingresos/buscar/{params?}', [ClasificadoresIngresosController::class, 'buscar'])->where('params', '.*');
Route::any('presupuesto/herramientas/clasificadores-ingresos/ver/{params?}', [ClasificadoresIngresosController::class, 'ver'])->where('params', '.*');

//Clasificacion Gastos
Route::any('presupuesto/herramientas/clasificadores-gastos/crear/{params?}', [ClasificadoresGastosController::class, 'crear'])->where('params', '.*');
Route::any('presupuesto/herramientas/clasificadores-gastos/buscar/{params?}', [ClasificadoresGastosController::class, 'buscar'])->where('params', '.*');
Route::any('presupuesto/herramientas/clasificadores-gastos/ver/{params?}', [ClasificadoresGastosController::class, 'ver'])->where('params', '.*');

/* Reportes */

//Ejecuciones presupuestales
Route::any('presupuesto/reportes/ejecuciones/gastos/{params?}', [EjecucionGastosPttoController::class, 'reporte'])->where('params', '.*');
Route::any('presupuesto/reportes/ejecuciones/excel/{params?}', [EjecucionGastosPttoController::class, 'excel'])->where('params', '.*');

Route::any('presupuesto/reportes/ejecuciones/ingresos/{params?}', [EjecucionIngresosPttoController::class, 'reporte'])->where('params', '.*');
Route::any('presupuesto/reportes/ejecuciones/ingresos-general-excel/{params?}', [EjecucionIngresosPttoController::class, 'excel'])->where('params', '.*');

Route::any('presupuesto/reportes/auxiliar/gastos/{params?}', [AuxiliarController::class, 'gastos'])->where('params', '.*');
Route::any('presupuesto/reportes/auxiliar/ingresos/{params?}', [AuxiliarController::class, 'ingresos'])->where('params', '.*');
Route::any('presupuesto/reportes/auxiliar/excel/{params?}', [AuxiliarController::class, 'excel'])->where('params', '.*');

//Otros reportes
Route::any('presupuesto/reportes/otros/consolidado-rp/{params?}', [ConsolidadoRpController::class, 'reporte'])->where('params', '.*');
Route::any('presupuesto/reportes/otros/consolidado-cdp/{params?}', [ConsolidadoCdpController::class, 'reporte'])->where('params', '.*');
Route::any('presupuesto/reportes/otros/consolidado-rp-excel/{params?}', [ConsolidadoRpController::class, 'excel'])->where('params', '.*');
Route::any('presupuesto/reportes/otros/consolidado-cdp-excel/{params?}', [ConsolidadoCdpController::class, 'excel'])->where('params', '.*');

//comparar Nomina - CDP - RP - Egresos
Route::any('presupuesto/reportes/nomina-cdp-rp-egreso/{params?}', ['uses' => LegacyRouteAction::class, 'error' => 2])->where('params', '.*'); // Presupuesto/Reportes/NominaCdpRpEgreso/reporte does not exist
