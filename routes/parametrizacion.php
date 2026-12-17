<?php

use App\Http\Controllers\Parametrizacion\Almacen\BodegaController;
use App\Http\Controllers\Parametrizacion\Almacen\GrupoInventarioController;
use App\Http\Controllers\Parametrizacion\Almacen\TipoMovimientoController;
use App\Http\Controllers\Parametrizacion\Contabilidad\EstadosFinancierosController;
use App\Http\Controllers\Parametrizacion\Mipg\CaracterizacionFuncionesController;
use App\Http\Controllers\Parametrizacion\Mipg\CaracterizacionMenuController;
use App\Http\Controllers\Parametrizacion\Mipg\CaracterizacionRequisitosController;
use App\Http\Controllers\Parametrizacion\Mipg\CaracterizacionTiposController;
use App\Http\Controllers\Parametrizacion\Nomina\GeneralesController;
use App\Http\Controllers\Parametrizacion\Nomina\HorasMensualesController;
use App\Http\Controllers\Parametrizacion\Nomina\NivelSalarialController;
use App\Http\Controllers\Parametrizacion\Nomina\PagosController;
use App\Http\Controllers\Parametrizacion\Nomina\ParafiscalesController;
use App\Http\Controllers\Parametrizacion\Nomina\ParametrosController;
use App\Http\Controllers\Parametrizacion\Nomina\PeriodosController;
use App\Http\Controllers\Parametrizacion\Planeacion\LineasEstrategicasController;
use App\Http\Controllers\Parametrizacion\Planeacion\PeriodosGobiernoController;
use App\Http\Controllers\Parametrizacion\Planeacion\PlanDesarrolloController;
use App\Http\Controllers\Parametrizacion\Presupuesto\DependenciasController;
use App\Http\Controllers\Parametrizacion\Presupuesto\FormatosFutController;
use App\Http\Controllers\Parametrizacion\Presupuesto\ParametrosController as PresupuestoParametrosController;
use App\Http\Controllers\Parametrizacion\Presupuesto\PlantillasContratoController;
use App\Http\Controllers\Parametrizacion\Presupuesto\SeccionesPresupuestalesController;
use App\Http\Controllers\Parametrizacion\Tesoreria\ParametrosTesoreriaController;
use Illuminate\Support\Facades\Route;

/* MIPG */
//Caracterización de cargos
Route::any('parametrizacion/mipg/caracterizacion/menu/{params?}', [CaracterizacionMenuController::class, 'menu'])->where('params', '.*');

Route::any('parametrizacion/mipg/caracterizacion/funciones/buscar/{params?}', [CaracterizacionFuncionesController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/mipg/caracterizacion/funciones/ver/{params?}', [CaracterizacionFuncionesController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/mipg/caracterizacion/funciones/crear/{params?}', [CaracterizacionFuncionesController::class, 'crear'])->where('params', '.*');

Route::any('parametrizacion/mipg/caracterizacion/requisitos/buscar/{params?}', [CaracterizacionRequisitosController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/mipg/caracterizacion/requisitos/ver/{params?}', [CaracterizacionRequisitosController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/mipg/caracterizacion/requisitos/crear/{params?}', [CaracterizacionRequisitosController::class, 'crear'])->where('params', '.*');

Route::any('parametrizacion/mipg/caracterizacion/tipos/buscar/{params?}', [CaracterizacionTiposController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/mipg/caracterizacion/tipos/ver/{params?}', [CaracterizacionTiposController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/mipg/caracterizacion/tipos/crear/{params?}', [CaracterizacionTiposController::class, 'crear'])->where('params', '.*');

/* NOMINA */

//Variables generales
Route::any('parametrizacion/nomina/generales/buscar/{params?}', [GeneralesController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/nomina/generales/ver/{params?}', [GeneralesController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/nomina/generales/crear/{params?}', [GeneralesController::class, 'crear'])->where('params', '.*');

//Parafiscales
Route::any('parametrizacion/nomina/parafiscales/buscar/{params?}', [ParafiscalesController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/nomina/parafiscales/ver/{params?}', [ParafiscalesController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/nomina/parafiscales/crear/{params?}', [ParafiscalesController::class, 'crear'])->where('params', '.*');

//Variables de pago
Route::any('parametrizacion/nomina/pagos/buscar/{params?}', [PagosController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/nomina/pagos/ver/{params?}', [PagosController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/nomina/pagos/crear/{params?}', [PagosController::class, 'crear'])->where('params', '.*');

//Parámetros
Route::any('parametrizacion/nomina/parametros/{params?}', [ParametrosController::class, 'parametros'])->where('params', '.*');

//Periodos
Route::any('parametrizacion/nomina/periodos/buscar/{params?}', [PeriodosController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/nomina/periodos/ver/{params?}', [PeriodosController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/nomina/periodos/crear/{params?}', [PeriodosController::class, 'crear'])->where('params', '.*');

//Nivel salarial
Route::any('parametrizacion/nomina/nivel-salarial/buscar/{params?}', [NivelSalarialController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/nomina/nivel-salarial/ver/{params?}', [NivelSalarialController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/nomina/nivel-salarial/crear/{params?}', [NivelSalarialController::class, 'crear'])->where('params', '.*');

//Horas mensuales
Route::any('parametrizacion/nomina/horas-mensuales/buscar/{params?}', [HorasMensualesController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/nomina/horas-mensuales/ver/{params?}', [HorasMensualesController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/nomina/horas-mensuales/crear/{params?}', [HorasMensualesController::class, 'crear'])->where('params', '.*');

/* ALMACEN */

/* Tipo Movimiento */
Route::any('parametrizacion/almacen/tipo-movimiento/buscar/{params?}', [TipoMovimientoController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/almacen/tipo-movimiento/crear/{params?}', [TipoMovimientoController::class, 'crear'])->where('params', '.*');
Route::any('parametrizacion/almacen/tipo-movimiento/ver/{params?}', [TipoMovimientoController::class, 'ver'])->where('params', '.*');

/* Bodega */
Route::any('parametrizacion/almacen/bodega/buscar/{params?}', [BodegaController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/almacen/bodega/crear/{params?}', [BodegaController::class, 'crear'])->where('params', '.*');
Route::any('parametrizacion/almacen/bodega/ver/{params?}', [BodegaController::class, 'ver'])->where('params', '.*');

/* Grupo de inventario */
Route::any('parametrizacion/almacen/grupo-inventario/crear/{params?}', [GrupoInventarioController::class, 'crear'])->where('params', '.*');
Route::any('parametrizacion/almacen/grupo-inventario/buscar/{params?}', [GrupoInventarioController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/almacen/grupo-inventario/ver/{params?}', [GrupoInventarioController::class, 'ver'])->where('params', '.*');

/* ACTIVOS FIJOS */

/* CONTABILIDAD */

//Parametrización de estados financieros
Route::any('parametrizacion/contabilidad/estados-financieros/menu/{params?}', [EstadosFinancierosController::class, 'menu'])->where('params', '.*');
Route::any('parametrizacion/contabilidad/estados-financieros/situacion-financiera/{params?}', [EstadosFinancierosController::class, 'situacionFinanciera'])->where('params', '.*');
Route::any('parametrizacion/contabilidad/estados-financieros/resultados/{params?}', [EstadosFinancierosController::class, 'resultados'])->where('params', '.*');

/* PRESUPUESTO */

//Dependencias
Route::any('parametrizacion/presupuesto/dependencias/buscar/{params?}', [DependenciasController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/dependencias/ver/{params?}', [DependenciasController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/dependencias/crear/{params?}', [DependenciasController::class, 'crear'])->where('params', '.*');

//Secciones presupuestales
Route::any('parametrizacion/presupuesto/secciones-presupuestales/buscar/{params?}', [SeccionesPresupuestalesController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/secciones-presupuestales/ver/{params?}', [SeccionesPresupuestalesController::class, 'ver'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/secciones-presupuestales/crear/{params?}', [SeccionesPresupuestalesController::class, 'crear'])->where('params', '.*');

//Parámetros
Route::any('parametrizacion/presupuesto/formatos-fut/menu/{params?}', [FormatosFutController::class, 'menu'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/formatos-fut/codigos/crear/{params?}', [FormatosFutController::class, 'crearCodigo'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/formatos-fut/codigos/ver/{params?}', [FormatosFutController::class, 'verCodigo'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/formatos-fut/codigos/buscar/{params?}', [FormatosFutController::class, 'buscarCodigo'])->where('params', '.*');

Route::any('parametrizacion/presupuesto/formatos-fut/fuentes/crear/{params?}', [FormatosFutController::class, 'crearFuente'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/formatos-fut/fuentes/ver/{params?}', [FormatosFutController::class, 'verFuente'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/formatos-fut/fuentes/buscar/{params?}', [FormatosFutController::class, 'buscarFuente'])->where('params', '.*');

Route::any('parametrizacion/presupuesto/formatos-fut/formatos/crear/{params?}', [FormatosFutController::class, 'crearFormato'])->where('params', '.*'); // @storage-path not-storage: route URL, not a file path
Route::any('parametrizacion/presupuesto/formatos-fut/formatos/ver/{params?}', [FormatosFutController::class, 'verFormato'])->where('params', '.*'); // @storage-path not-storage: route URL, not a file path
Route::any('parametrizacion/presupuesto/formatos-fut/formatos/buscar/{params?}', [FormatosFutController::class, 'buscarFormato'])->where('params', '.*'); // @storage-path not-storage: route URL, not a file path

Route::any('parametrizacion/presupuesto/parametros/menu/{params?}', [PresupuestoParametrosController::class, 'menu'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/parametros/rubro/{params?}', [PresupuestoParametrosController::class, 'rubro'])->where('params', '.*');
Route::any('parametrizacion/presupuesto/plantillas-contrato/{params?}', [PlantillasContratoController::class, 'plantillas'])->where('params', '.*');

/* PLANEACION */

//Periodos de gobierno
Route::any('parametrizacion/planeacion/periodos-gobierno/buscar/{params?}', [PeriodosGobiernoController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/planeacion/periodos-gobierno/crear/{params?}', [PeriodosGobiernoController::class, 'crear'])->where('params', '.*');
Route::any('parametrizacion/planeacion/periodos-gobierno/ver/{params?}', [PeriodosGobiernoController::class, 'ver'])->where('params', '.*');

//Plan de desarrollo
Route::any('parametrizacion/planeacion/plan-desarrollo/buscar/{params?}', [PlanDesarrolloController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/planeacion/plan-desarrollo/crear/{params?}', [PlanDesarrolloController::class, 'crear'])->where('params', '.*');
Route::any('parametrizacion/planeacion/plan-desarrollo/ver/{params?}', [PlanDesarrolloController::class, 'ver'])->where('params', '.*');

//Líneas estratégicas
Route::any('parametrizacion/planeacion/lineas-estrategicas/buscar/{params?}', [LineasEstrategicasController::class, 'buscar'])->where('params', '.*');
Route::any('parametrizacion/planeacion/lineas-estrategicas/crear/{params?}', [LineasEstrategicasController::class, 'crear'])->where('params', '.*');
Route::any('parametrizacion/planeacion/lineas-estrategicas/ver/{params?}', [LineasEstrategicasController::class, 'ver'])->where('params', '.*');

/* Tesorería */
Route::any('parametrizacion/tesoreria/parametros/{params?}', [ParametrosTesoreriaController::class, 'editar'])->where('params', '.*');
