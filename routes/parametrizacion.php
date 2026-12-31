<?php

use App\Http\Controllers\Almacen\Inventario\BodegasController;
use App\Http\Controllers\Almacen\Inventario\GruposController;
use App\Http\Controllers\Parametrizacion\Almacen\BodegaController;
use App\Http\Controllers\Parametrizacion\Almacen\GrupoInventarioController;
use App\Http\Controllers\Parametrizacion\Almacen\TipoMovimientoController;
use App\Http\Controllers\Parametrizacion\Contabilidad\ActivosContablesController;
use App\Http\Controllers\Parametrizacion\Contabilidad\CategoriaComprobanteController;
use App\Http\Controllers\Parametrizacion\Contabilidad\CentroCostoController;
use App\Http\Controllers\Parametrizacion\Contabilidad\ConceptosCcpetController;
use App\Http\Controllers\Parametrizacion\Contabilidad\ConceptosContablesController;
use App\Http\Controllers\Parametrizacion\Contabilidad\CuentasSectorController;
use App\Http\Controllers\Parametrizacion\Contabilidad\DestinoCompraController;
use App\Http\Controllers\Parametrizacion\Contabilidad\DestinoSalidaAlmacenController;
use App\Http\Controllers\Parametrizacion\Contabilidad\EstadosFinancierosController;
use App\Http\Controllers\Parametrizacion\Contabilidad\ParametrosCierreController;
use App\Http\Controllers\Parametrizacion\Contabilidad\ParametrosCierreCostosController;
use App\Http\Controllers\Parametrizacion\Contabilidad\ProgramacionContableController;
use App\Http\Controllers\Parametrizacion\Contabilidad\TipoComprobanteController;
use App\Http\Controllers\Parametrizacion\Contabilidad\UnionCentroCostoController;
use App\Http\Controllers\Parametrizacion\Mipg\ArchivoAnexoController;
use App\Http\Controllers\Parametrizacion\Mipg\AreasController;
use App\Http\Controllers\Parametrizacion\Mipg\AsignacionCargosController;
use App\Http\Controllers\Parametrizacion\Mipg\CaracterizacionFuncionesController;
use App\Http\Controllers\Parametrizacion\Mipg\CaracterizacionMenuController;
use App\Http\Controllers\Parametrizacion\Mipg\CaracterizacionRequisitosController;
use App\Http\Controllers\Parametrizacion\Mipg\CaracterizacionTiposController;
use App\Http\Controllers\Parametrizacion\Mipg\CargosAdministrativosController;
use App\Http\Controllers\Parametrizacion\Mipg\DependenciasController as MipgDependenciasController;
use App\Http\Controllers\Parametrizacion\Mipg\EntidadController;
use App\Http\Controllers\Parametrizacion\Mipg\EventosAgendaController;
use App\Http\Controllers\Parametrizacion\Mipg\TiposTareaController;
use App\Http\Controllers\Parametrizacion\Nomina\GeneralesController;
use App\Http\Controllers\Parametrizacion\Nomina\NivelSalarialController;
use App\Http\Controllers\Parametrizacion\Nomina\NormasController;
use App\Http\Controllers\Parametrizacion\Nomina\PagosController;
use App\Http\Controllers\Parametrizacion\Nomina\ParafiscalesController;
use App\Http\Controllers\Parametrizacion\Nomina\ParametrosController;
use App\Http\Controllers\Parametrizacion\Nomina\PeriodosController;
use App\Http\Controllers\Parametrizacion\Nomina\DescuentosController;
use App\Http\Controllers\Parametrizacion\Planeacion\LineasEstrategicasController;
use App\Http\Controllers\Parametrizacion\Planeacion\PeriodosGobiernoController;
use App\Http\Controllers\Parametrizacion\Planeacion\PlanDesarrolloController;
use App\Http\Controllers\Parametrizacion\Presupuesto\DependenciasController;
use App\Http\Controllers\Parametrizacion\Presupuesto\FormatosFutController;
use App\Http\Controllers\Parametrizacion\Presupuesto\ParametrosController as PresupuestoParametrosController;
use App\Http\Controllers\Parametrizacion\Presupuesto\PlantillasContratoController;
use App\Http\Controllers\Parametrizacion\Presupuesto\SeccionesPresupuestalesController;
use App\Http\Controllers\Parametrizacion\Presupuesto\VigenciaRegaliasController;
use App\Http\Controllers\Parametrizacion\Tesoreria\CuentasBancariasController;
use App\Http\Controllers\Parametrizacion\Tesoreria\MediosPagoController;
use App\Http\Controllers\Parametrizacion\Tesoreria\ParametrosTesoreriaController;
use App\Http\Controllers\Parametrizacion\Tesoreria\TercerosController;
use Illuminate\Support\Facades\Route;
use Modules\Contabilidad\ParametroEstadoFinanciero\EstadoFinanciero;
use Modules\Contabilidad\ProgramacionContable\TipoActivo;
use Modules\Contabilidad\ProgramacionContable\TipoConcepto;

/* MIPG */
//Caracterización de cargos
Route::any('parametrizacion/mipg/caracterizacion/menu', [CaracterizacionMenuController::class, 'menu']);

Route::any('parametrizacion/mipg/caracterizacion/funciones/buscar', [CaracterizacionFuncionesController::class, 'buscar']);
Route::any('parametrizacion/mipg/caracterizacion/funciones/ver/{consecutivo?}', [CaracterizacionFuncionesController::class, 'ver']);
Route::any('parametrizacion/mipg/caracterizacion/funciones/crear', [CaracterizacionFuncionesController::class, 'crear']);

Route::any('parametrizacion/mipg/caracterizacion/requisitos/buscar', [CaracterizacionRequisitosController::class, 'buscar']);
Route::any('parametrizacion/mipg/caracterizacion/requisitos/ver/{consecutivo?}', [CaracterizacionRequisitosController::class, 'ver']);
Route::any('parametrizacion/mipg/caracterizacion/requisitos/crear', [CaracterizacionRequisitosController::class, 'crear']);

Route::any('parametrizacion/mipg/caracterizacion/tipos/buscar', [CaracterizacionTiposController::class, 'buscar']);
Route::any('parametrizacion/mipg/caracterizacion/tipos/ver/{consecutivo?}', [CaracterizacionTiposController::class, 'ver']);
Route::any('parametrizacion/mipg/caracterizacion/tipos/crear', [CaracterizacionTiposController::class, 'crear']);

//Archivo anexo
Route::get('parametrizacion/mipg/archivo-anexo/buscar', [ArchivoAnexoController::class, 'buscar']);
Route::get('parametrizacion/mipg/archivo-anexo/crear', [ArchivoAnexoController::class, 'crear']);
Route::get('parametrizacion/mipg/archivo-anexo/ver/{codigo}', [ArchivoAnexoController::class, 'ver']);
Route::post('parametrizacion/mipg/archivo-anexo/listado', [ArchivoAnexoController::class, 'getListado']);
Route::post('parametrizacion/mipg/archivo-anexo/opciones', [ArchivoAnexoController::class, 'getOpciones']);
Route::post('parametrizacion/mipg/archivo-anexo/datos', [ArchivoAnexoController::class, 'getDatos']);
Route::post('parametrizacion/mipg/archivo-anexo/guardar', [ArchivoAnexoController::class, 'guardar']);
Route::post('parametrizacion/mipg/archivo-anexo/estado', [ArchivoAnexoController::class, 'estado']);

//Tipos de tareas
Route::get('parametrizacion/mipg/tipos-tarea/buscar', [TiposTareaController::class, 'buscar']);
Route::get('parametrizacion/mipg/tipos-tarea/crear', [TiposTareaController::class, 'crear']);
Route::get('parametrizacion/mipg/tipos-tarea/ver/{codigo}', [TiposTareaController::class, 'ver']);
Route::post('parametrizacion/mipg/tipos-tarea/listado', [TiposTareaController::class, 'getListado']);
Route::post('parametrizacion/mipg/tipos-tarea/opciones', [TiposTareaController::class, 'getOpciones']);
Route::post('parametrizacion/mipg/tipos-tarea/datos', [TiposTareaController::class, 'getDatos']);
Route::post('parametrizacion/mipg/tipos-tarea/guardar', [TiposTareaController::class, 'guardar']);
Route::post('parametrizacion/mipg/tipos-tarea/estado', [TiposTareaController::class, 'estado']);

//Eventos de la agenda
Route::get('parametrizacion/mipg/eventos-agenda/buscar', [EventosAgendaController::class, 'buscar']);
Route::get('parametrizacion/mipg/eventos-agenda/crear', [EventosAgendaController::class, 'crear']);
Route::get('parametrizacion/mipg/eventos-agenda/ver/{codigo}', [EventosAgendaController::class, 'ver']);
Route::post('parametrizacion/mipg/eventos-agenda/listado', [EventosAgendaController::class, 'getListado']);
Route::post('parametrizacion/mipg/eventos-agenda/opciones', [EventosAgendaController::class, 'getOpciones']);
Route::post('parametrizacion/mipg/eventos-agenda/datos', [EventosAgendaController::class, 'getDatos']);
Route::post('parametrizacion/mipg/eventos-agenda/guardar', [EventosAgendaController::class, 'guardar']);
Route::post('parametrizacion/mipg/eventos-agenda/estado', [EventosAgendaController::class, 'estado']);

//Áreas
Route::get('parametrizacion/mipg/areas/buscar', [AreasController::class, 'buscar']);
Route::get('parametrizacion/mipg/areas/crear', [AreasController::class, 'crear']);
Route::get('parametrizacion/mipg/areas/ver/{codigo}', [AreasController::class, 'ver']);
Route::post('parametrizacion/mipg/areas/listado', [AreasController::class, 'getListado']);
Route::post('parametrizacion/mipg/areas/opciones', [AreasController::class, 'getOpciones']);
Route::post('parametrizacion/mipg/areas/datos', [AreasController::class, 'getDatos']);
Route::post('parametrizacion/mipg/areas/guardar', [AreasController::class, 'guardar']);
Route::post('parametrizacion/mipg/areas/estado', [AreasController::class, 'estado']);

//Cargos administrativos
Route::get('parametrizacion/mipg/cargos-administrativos/buscar', [CargosAdministrativosController::class, 'buscar']);
Route::get('parametrizacion/mipg/cargos-administrativos/crear', [CargosAdministrativosController::class, 'crear']);
Route::get('parametrizacion/mipg/cargos-administrativos/ver/{codigo}', [CargosAdministrativosController::class, 'ver']);
Route::post('parametrizacion/mipg/cargos-administrativos/listado', [CargosAdministrativosController::class, 'getListado']);
Route::post('parametrizacion/mipg/cargos-administrativos/opciones', [CargosAdministrativosController::class, 'getOpciones']);
Route::post('parametrizacion/mipg/cargos-administrativos/datos', [CargosAdministrativosController::class, 'getDatos']);
Route::post('parametrizacion/mipg/cargos-administrativos/guardar', [CargosAdministrativosController::class, 'guardar']);
Route::post('parametrizacion/mipg/cargos-administrativos/estado', [CargosAdministrativosController::class, 'estado']);

//Asignación de cargos
Route::get('parametrizacion/mipg/asignacion-cargos/buscar', [AsignacionCargosController::class, 'buscar']);
Route::get('parametrizacion/mipg/asignacion-cargos/crear', [AsignacionCargosController::class, 'crear']);
Route::get('parametrizacion/mipg/asignacion-cargos/ver/{codigo}', [AsignacionCargosController::class, 'ver']);
Route::post('parametrizacion/mipg/asignacion-cargos/listado', [AsignacionCargosController::class, 'getListado']);
Route::post('parametrizacion/mipg/asignacion-cargos/opciones', [AsignacionCargosController::class, 'getOpciones']);
Route::post('parametrizacion/mipg/asignacion-cargos/datos', [AsignacionCargosController::class, 'getDatos']);
Route::post('parametrizacion/mipg/asignacion-cargos/guardar', [AsignacionCargosController::class, 'guardar']);
Route::post('parametrizacion/mipg/asignacion-cargos/estado', [AsignacionCargosController::class, 'estado']);

//Dependencias de la entidad
Route::get('parametrizacion/mipg/dependencias/buscar', [MipgDependenciasController::class, 'buscar']);
Route::get('parametrizacion/mipg/dependencias/crear', [MipgDependenciasController::class, 'crear']);
Route::get('parametrizacion/mipg/dependencias/ver/{codigo}', [MipgDependenciasController::class, 'ver']);
Route::post('parametrizacion/mipg/dependencias/listado', [MipgDependenciasController::class, 'getListado']);
Route::post('parametrizacion/mipg/dependencias/opciones', [MipgDependenciasController::class, 'getOpciones']);
Route::post('parametrizacion/mipg/dependencias/datos', [MipgDependenciasController::class, 'getDatos']);
Route::post('parametrizacion/mipg/dependencias/guardar', [MipgDependenciasController::class, 'guardar']);
Route::post('parametrizacion/mipg/dependencias/estado', [MipgDependenciasController::class, 'estado']);

//Entidad
Route::get('parametrizacion/mipg/entidad', [EntidadController::class, 'index']);
Route::post('parametrizacion/mipg/entidad/datos', [EntidadController::class, 'getDatos']);
Route::post('parametrizacion/mipg/entidad/municipios', [EntidadController::class, 'getMunicipios']);
Route::post('parametrizacion/mipg/entidad/terceros', [EntidadController::class, 'getTerceros']);
Route::post('parametrizacion/mipg/entidad/guardar', [EntidadController::class, 'guardar']);

/* NOMINA */

//Variables generales
Route::get('parametrizacion/nomina/generales/buscar', [GeneralesController::class, 'buscar']);
Route::get('parametrizacion/nomina/generales/ver/{consecutivo?}', [GeneralesController::class, 'ver']);
Route::get('parametrizacion/nomina/generales/crear', [GeneralesController::class, 'crear']);
Route::post('parametrizacion/nomina/generales/getDatosIniciales', [GeneralesController::class, 'getDatosIniciales']);
Route::post('parametrizacion/nomina/generales/getBuscar', [GeneralesController::class, 'getBuscar']);
Route::post('parametrizacion/nomina/generales/getDatos', [GeneralesController::class, 'getDatos']);
Route::post('parametrizacion/nomina/generales/terceros', [GeneralesController::class, 'terceros']);
Route::post('parametrizacion/nomina/generales/guardar', [GeneralesController::class, 'guardar']);
Route::get('parametrizacion/nomina/normas/buscar', [NormasController::class, 'buscar']);
Route::get('parametrizacion/nomina/normas/ver/{consecutivo?}', [NormasController::class, 'ver']);
Route::post('parametrizacion/nomina/normas/getDatosIniciales', [NormasController::class, 'getDatosIniciales']);
Route::post('parametrizacion/nomina/normas/getBuscar', [NormasController::class, 'getBuscar']);
Route::post('parametrizacion/nomina/normas/getDatos', [NormasController::class, 'getDatos']);

//Parafiscales
Route::get('parametrizacion/nomina/parafiscales/buscar', [ParafiscalesController::class, 'buscar']);
Route::get('parametrizacion/nomina/parafiscales/ver/{consecutivo?}', [ParafiscalesController::class, 'ver']);
Route::get('parametrizacion/nomina/parafiscales/crear', [ParafiscalesController::class, 'crear']);
Route::post('parametrizacion/nomina/parafiscales/getDatosIniciales', [ParafiscalesController::class, 'getDatosIniciales']);
Route::post('parametrizacion/nomina/parafiscales/getBuscar', [ParafiscalesController::class, 'getBuscar']);
Route::post('parametrizacion/nomina/parafiscales/getDatos', [ParafiscalesController::class, 'getDatos']);
Route::post('parametrizacion/nomina/parafiscales/guardar', [ParafiscalesController::class, 'guardar']);
Route::post('parametrizacion/nomina/parafiscales/cambiarEstado', [ParafiscalesController::class, 'cambiarEstado']);

//Variables de descuentos
Route::get('parametrizacion/nomina/descuentos/buscar', [DescuentosController::class, 'buscar']);
Route::get('parametrizacion/nomina/descuentos/ver/{consecutivo?}', [DescuentosController::class, 'ver']);
Route::get('parametrizacion/nomina/descuentos/crear', [DescuentosController::class, 'crear']);
Route::post('parametrizacion/nomina/descuentos/getDatosIniciales', [DescuentosController::class, 'getDatosIniciales']);
Route::post('parametrizacion/nomina/descuentos/getBuscar', [DescuentosController::class, 'getBuscar']);
Route::post('parametrizacion/nomina/descuentos/getDatos', [DescuentosController::class, 'getDatos']);
Route::post('parametrizacion/nomina/descuentos/guardar', [DescuentosController::class, 'guardar']);
Route::post('parametrizacion/nomina/descuentos/cambiarEstado', [DescuentosController::class, 'cambiarEstado']);
Route::post('parametrizacion/nomina/descuentos/terceros', [DescuentosController::class, 'terceros']);
Route::post('parametrizacion/nomina/descuentos/cuentas-contables', [DescuentosController::class, 'cuentasContables']);

//Variables de pago
Route::get('parametrizacion/nomina/pagos/buscar', [PagosController::class, 'buscar']);
Route::get('parametrizacion/nomina/pagos/ver/{consecutivo?}', [PagosController::class, 'ver']);
Route::get('parametrizacion/nomina/pagos/crear', [PagosController::class, 'crear']);
Route::post('parametrizacion/nomina/pagos/getDatosIniciales', [PagosController::class, 'getDatosIniciales']);
Route::post('parametrizacion/nomina/pagos/getBuscar', [PagosController::class, 'getBuscar']);
Route::post('parametrizacion/nomina/pagos/getDatos', [PagosController::class, 'getDatos']);
Route::post('parametrizacion/nomina/pagos/guardar', [PagosController::class, 'guardar']);
Route::post('parametrizacion/nomina/pagos/cambiarEstado', [PagosController::class, 'cambiarEstado']);

//Parámetros
Route::get('parametrizacion/nomina/parametros', [ParametrosController::class, 'parametros']);
Route::post('parametrizacion/nomina/parametros/getDatos', [ParametrosController::class, 'getDatos']);
Route::post('parametrizacion/nomina/parametros/terceros', [ParametrosController::class, 'terceros']);
Route::post('parametrizacion/nomina/parametros/guardar', [ParametrosController::class, 'guardar']);

//Periodos
Route::get('parametrizacion/nomina/periodos/buscar', [PeriodosController::class, 'buscar']);
Route::get('parametrizacion/nomina/periodos/ver/{consecutivo?}', [PeriodosController::class, 'ver']);
Route::get('parametrizacion/nomina/periodos/crear', [PeriodosController::class, 'crear']);
Route::post('parametrizacion/nomina/periodos/getDatosIniciales', [PeriodosController::class, 'getDatosIniciales']);
Route::post('parametrizacion/nomina/periodos/getBuscar', [PeriodosController::class, 'getBuscar']);
Route::post('parametrizacion/nomina/periodos/getDatos', [PeriodosController::class, 'getDatos']);
Route::post('parametrizacion/nomina/periodos/guardar', [PeriodosController::class, 'guardar']);
Route::post('parametrizacion/nomina/periodos/cambiarEstado', [PeriodosController::class, 'cambiarEstado']);

//Nivel salarial
Route::get('parametrizacion/nomina/nivel-salarial/buscar', [NivelSalarialController::class, 'buscar']);
Route::get('parametrizacion/nomina/nivel-salarial/ver/{consecutivo?}', [NivelSalarialController::class, 'ver']);
Route::get('parametrizacion/nomina/nivel-salarial/crear', [NivelSalarialController::class, 'crear']);
Route::post('parametrizacion/nomina/nivel-salarial/getDatosIniciales', [NivelSalarialController::class, 'getDatosIniciales']);
Route::post('parametrizacion/nomina/nivel-salarial/getBuscar', [NivelSalarialController::class, 'getBuscar']);
Route::post('parametrizacion/nomina/nivel-salarial/getDatos', [NivelSalarialController::class, 'getDatos']);
Route::post('parametrizacion/nomina/nivel-salarial/guardar', [NivelSalarialController::class, 'guardar']);
Route::post('parametrizacion/nomina/nivel-salarial/cambiarEstado', [NivelSalarialController::class, 'cambiarEstado']);

/* ALMACEN */

/* Tipo Movimiento */
Route::any('parametrizacion/almacen/tipo-movimiento/buscar', [TipoMovimientoController::class, 'buscar']);
Route::any('parametrizacion/almacen/tipo-movimiento/crear', [TipoMovimientoController::class, 'crear']);
Route::any('parametrizacion/almacen/tipo-movimiento/ver/{consecutivo?}', [TipoMovimientoController::class, 'ver']);

/* Bodega */
Route::any('parametrizacion/almacen/bodega/buscar', [BodegaController::class, 'buscar']);
Route::any('parametrizacion/almacen/bodega/crear', [BodegaController::class, 'crear']);
Route::any('parametrizacion/almacen/bodega/ver/{consecutivo?}', [BodegaController::class, 'ver']);

/* Grupo de inventario */
Route::any('parametrizacion/almacen/grupo-inventario/crear', [GrupoInventarioController::class, 'crear']);
Route::any('parametrizacion/almacen/grupo-inventario/buscar', [GrupoInventarioController::class, 'buscar']);
Route::any('parametrizacion/almacen/grupo-inventario/ver/{consecutivo?}', [GrupoInventarioController::class, 'ver']);

/* Bodegas y grupos del inventario permanente */
foreach (['inventario-bodegas' => BodegasController::class, 'inventario-grupos' => GruposController::class] as $catalogo => $controller) {
    Route::get("parametrizacion/almacen/{$catalogo}/buscar", [$controller, 'buscar']);
    Route::post("parametrizacion/almacen/{$catalogo}/busqueda", [$controller, 'getBusqueda']);
    Route::post("parametrizacion/almacen/{$catalogo}/guardar", [$controller, 'guardar']);
}

/* ACTIVOS FIJOS */

/* CONTABILIDAD */

//Parametrización de estados financieros
$estados = array_map(static fn (EstadoFinanciero $estado): string => $estado->ruta(), EstadoFinanciero::cases());
Route::get('parametrizacion/contabilidad/estados-financieros/menu', [EstadosFinancierosController::class, 'menu']);
Route::get('parametrizacion/contabilidad/estados-financieros/{estado}', [EstadosFinancierosController::class, 'ver'])->whereIn('estado', $estados);
Route::post('parametrizacion/contabilidad/estados-financieros/{estado}/getDatos', [EstadosFinancierosController::class, 'getDatos'])->whereIn('estado', $estados);
Route::post('parametrizacion/contabilidad/estados-financieros/{estado}/guardar', [EstadosFinancierosController::class, 'guardar'])->whereIn('estado', $estados);

// Centros de costo y con qué sección presupuestal van
Route::get('parametrizacion/contabilidad/centro-costo/buscar', [CentroCostoController::class, 'buscar']);
Route::get('parametrizacion/contabilidad/centro-costo/crear', [CentroCostoController::class, 'crear']);
Route::get('parametrizacion/contabilidad/centro-costo/ver/{consecutivo?}', [CentroCostoController::class, 'ver']);
Route::post('parametrizacion/contabilidad/centro-costo/getDatosIniciales', [CentroCostoController::class, 'getDatosIniciales']);
Route::post('parametrizacion/contabilidad/centro-costo/getBuscar', [CentroCostoController::class, 'getBuscar']);
Route::post('parametrizacion/contabilidad/centro-costo/getDatos', [CentroCostoController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/centro-costo/cuentas', [CentroCostoController::class, 'cuentas']);
Route::post('parametrizacion/contabilidad/centro-costo/guardar', [CentroCostoController::class, 'guardar']);
Route::post('parametrizacion/contabilidad/centro-costo/cambiarEstado', [CentroCostoController::class, 'cambiarEstado']);
Route::get('parametrizacion/contabilidad/union-centro-costo', [UnionCentroCostoController::class, 'ver']);
Route::post('parametrizacion/contabilidad/union-centro-costo/getDatos', [UnionCentroCostoController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/union-centro-costo/guardar', [UnionCentroCostoController::class, 'guardar']);

// Categorías y tipos de comprobantes
Route::get('parametrizacion/contabilidad/categorias-comprobantes/buscar', [CategoriaComprobanteController::class, 'buscar']);
Route::get('parametrizacion/contabilidad/categorias-comprobantes/crear', [CategoriaComprobanteController::class, 'crear']);
Route::get('parametrizacion/contabilidad/categorias-comprobantes/ver/{consecutivo?}', [CategoriaComprobanteController::class, 'ver']);
Route::post('parametrizacion/contabilidad/categorias-comprobantes/getDatosIniciales', [CategoriaComprobanteController::class, 'getDatosIniciales']);
Route::post('parametrizacion/contabilidad/categorias-comprobantes/getBuscar', [CategoriaComprobanteController::class, 'getBuscar']);
Route::post('parametrizacion/contabilidad/categorias-comprobantes/getDatos', [CategoriaComprobanteController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/categorias-comprobantes/guardar', [CategoriaComprobanteController::class, 'guardar']);
Route::post('parametrizacion/contabilidad/categorias-comprobantes/cambiarEstado', [CategoriaComprobanteController::class, 'cambiarEstado']);
Route::get('parametrizacion/contabilidad/tipos-comprobantes/buscar', [TipoComprobanteController::class, 'buscar']);
Route::get('parametrizacion/contabilidad/tipos-comprobantes/crear', [TipoComprobanteController::class, 'crear']);
Route::get('parametrizacion/contabilidad/tipos-comprobantes/ver/{consecutivo?}', [TipoComprobanteController::class, 'ver']);
Route::post('parametrizacion/contabilidad/tipos-comprobantes/getDatosIniciales', [TipoComprobanteController::class, 'getDatosIniciales']);
Route::post('parametrizacion/contabilidad/tipos-comprobantes/getBuscar', [TipoComprobanteController::class, 'getBuscar']);
Route::post('parametrizacion/contabilidad/tipos-comprobantes/getDatos', [TipoComprobanteController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/tipos-comprobantes/guardar', [TipoComprobanteController::class, 'guardar']);
Route::post('parametrizacion/contabilidad/tipos-comprobantes/cambiarEstado', [TipoComprobanteController::class, 'cambiarEstado']);

// Parámetros de los cierres
Route::get('parametrizacion/contabilidad/parametros-cierre', [ParametrosCierreController::class, 'ver']);
Route::post('parametrizacion/contabilidad/parametros-cierre/getDatos', [ParametrosCierreController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/parametros-cierre/cuentas', [ParametrosCierreController::class, 'cuentas']);
Route::post('parametrizacion/contabilidad/parametros-cierre/guardar', [ParametrosCierreController::class, 'guardar']);
Route::get('parametrizacion/contabilidad/parametros-cierre-costos', [ParametrosCierreCostosController::class, 'ver']);
Route::post('parametrizacion/contabilidad/parametros-cierre-costos/getDatos', [ParametrosCierreCostosController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/parametros-cierre-costos/cuentas', [ParametrosCierreCostosController::class, 'cuentas']);
Route::post('parametrizacion/contabilidad/parametros-cierre-costos/guardar', [ParametrosCierreCostosController::class, 'guardar']);

// Destinos de compra y de salida de almacén
Route::get('parametrizacion/contabilidad/destino-compra/buscar', [DestinoCompraController::class, 'buscar']);
Route::get('parametrizacion/contabilidad/destino-compra/crear', [DestinoCompraController::class, 'crear']);
Route::get('parametrizacion/contabilidad/destino-compra/ver/{consecutivo?}', [DestinoCompraController::class, 'ver']);
Route::post('parametrizacion/contabilidad/destino-compra/getDatosIniciales', [DestinoCompraController::class, 'getDatosIniciales']);
Route::post('parametrizacion/contabilidad/destino-compra/getBuscar', [DestinoCompraController::class, 'getBuscar']);
Route::post('parametrizacion/contabilidad/destino-compra/getDatos', [DestinoCompraController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/destino-compra/cuentas', [DestinoCompraController::class, 'cuentas']);
Route::post('parametrizacion/contabilidad/destino-compra/guardar', [DestinoCompraController::class, 'guardar']);
Route::post('parametrizacion/contabilidad/destino-compra/cambiarEstado', [DestinoCompraController::class, 'cambiarEstado']);
Route::get('parametrizacion/contabilidad/destino-salida-almacen/buscar', [DestinoSalidaAlmacenController::class, 'buscar']);
Route::get('parametrizacion/contabilidad/destino-salida-almacen/crear', [DestinoSalidaAlmacenController::class, 'crear']);
Route::get('parametrizacion/contabilidad/destino-salida-almacen/ver/{consecutivo?}', [DestinoSalidaAlmacenController::class, 'ver']);
Route::post('parametrizacion/contabilidad/destino-salida-almacen/getDatosIniciales', [DestinoSalidaAlmacenController::class, 'getDatosIniciales']);
Route::post('parametrizacion/contabilidad/destino-salida-almacen/getBuscar', [DestinoSalidaAlmacenController::class, 'getBuscar']);
Route::post('parametrizacion/contabilidad/destino-salida-almacen/getDatos', [DestinoSalidaAlmacenController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/destino-salida-almacen/cuentas', [DestinoSalidaAlmacenController::class, 'cuentas']);
Route::post('parametrizacion/contabilidad/destino-salida-almacen/guardar', [DestinoSalidaAlmacenController::class, 'guardar']);
Route::post('parametrizacion/contabilidad/destino-salida-almacen/cambiarEstado', [DestinoSalidaAlmacenController::class, 'cambiarEstado']);

// Programación contable: qué cuentas mueve cada concepto
Route::get('parametrizacion/contabilidad/programacion-contable/menu', [ProgramacionContableController::class, 'menu']);
Route::get('parametrizacion/contabilidad/programacion-contable/ccpet', [ConceptosCcpetController::class, 'ver']);
Route::post('parametrizacion/contabilidad/programacion-contable/ccpet/getDatos', [ConceptosCcpetController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/programacion-contable/ccpet/guardar', [ConceptosCcpetController::class, 'guardar']);
Route::get('parametrizacion/contabilidad/programacion-contable/sectores', [CuentasSectorController::class, 'ver']);
Route::post('parametrizacion/contabilidad/programacion-contable/sectores/getDatos', [CuentasSectorController::class, 'getDatos']);
Route::post('parametrizacion/contabilidad/programacion-contable/sectores/guardar', [CuentasSectorController::class, 'guardar']);
$tiposConcepto = TipoConcepto::rutas();
Route::get('parametrizacion/contabilidad/programacion-contable/conceptos/{tipo}/buscar', [ConceptosContablesController::class, 'buscar'])->whereIn('tipo', $tiposConcepto);
Route::get('parametrizacion/contabilidad/programacion-contable/conceptos/{tipo}/crear', [ConceptosContablesController::class, 'crear'])->whereIn('tipo', $tiposConcepto);
Route::get('parametrizacion/contabilidad/programacion-contable/conceptos/{tipo}/ver/{codigo?}', [ConceptosContablesController::class, 'ver'])->whereIn('tipo', $tiposConcepto);
Route::post('parametrizacion/contabilidad/programacion-contable/conceptos/{tipo}/getDatosIniciales', [ConceptosContablesController::class, 'getDatosIniciales'])->whereIn('tipo', $tiposConcepto);
Route::post('parametrizacion/contabilidad/programacion-contable/conceptos/{tipo}/getBuscar', [ConceptosContablesController::class, 'getBuscar'])->whereIn('tipo', $tiposConcepto);
Route::post('parametrizacion/contabilidad/programacion-contable/conceptos/{tipo}/getDatos', [ConceptosContablesController::class, 'getDatos'])->whereIn('tipo', $tiposConcepto);
Route::post('parametrizacion/contabilidad/programacion-contable/conceptos/{tipo}/cuentas', [ConceptosContablesController::class, 'cuentas'])->whereIn('tipo', $tiposConcepto);
Route::post('parametrizacion/contabilidad/programacion-contable/conceptos/{tipo}/guardar', [ConceptosContablesController::class, 'guardar'])->whereIn('tipo', $tiposConcepto);
$tiposActivo = array_column(TipoActivo::cases(), 'value');
Route::get('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/buscar', [ActivosContablesController::class, 'buscar'])->whereIn('tipo', $tiposActivo);
Route::get('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/crear', [ActivosContablesController::class, 'crear'])->whereIn('tipo', $tiposActivo);
Route::get('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/ver/{consecutivo?}', [ActivosContablesController::class, 'ver'])->whereIn('tipo', $tiposActivo);
Route::post('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/getDatosIniciales', [ActivosContablesController::class, 'getDatosIniciales'])->whereIn('tipo', $tiposActivo);
Route::post('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/getBuscar', [ActivosContablesController::class, 'getBuscar'])->whereIn('tipo', $tiposActivo);
Route::post('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/getDatos', [ActivosContablesController::class, 'getDatos'])->whereIn('tipo', $tiposActivo);
Route::post('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/cuentas', [ActivosContablesController::class, 'cuentas'])->whereIn('tipo', $tiposActivo);
Route::post('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/guardar', [ActivosContablesController::class, 'guardar'])->whereIn('tipo', $tiposActivo);
Route::post('parametrizacion/contabilidad/programacion-contable/activos/{tipo}/cambiarEstado', [ActivosContablesController::class, 'cambiarEstado'])->whereIn('tipo', $tiposActivo);

/* PRESUPUESTO */

//Dependencias
Route::get('parametrizacion/presupuesto/dependencias/buscar', [DependenciasController::class, 'buscar']);
Route::get('parametrizacion/presupuesto/dependencias/ver/{consecutivo?}', [DependenciasController::class, 'ver']);
Route::get('parametrizacion/presupuesto/dependencias/crear', [DependenciasController::class, 'crear']);
Route::post('parametrizacion/presupuesto/dependencias/getDatosIniciales', [DependenciasController::class, 'getDatosIniciales']);
Route::post('parametrizacion/presupuesto/dependencias/getBuscar', [DependenciasController::class, 'getBuscar']);
Route::post('parametrizacion/presupuesto/dependencias/getDatos', [DependenciasController::class, 'getDatos']);
Route::post('parametrizacion/presupuesto/dependencias/guardar', [DependenciasController::class, 'guardar']);

//Secciones presupuestales
Route::get('parametrizacion/presupuesto/secciones-presupuestales/buscar', [SeccionesPresupuestalesController::class, 'buscar']);
Route::get('parametrizacion/presupuesto/secciones-presupuestales/ver/{consecutivo?}', [SeccionesPresupuestalesController::class, 'ver']);
Route::get('parametrizacion/presupuesto/secciones-presupuestales/crear', [SeccionesPresupuestalesController::class, 'crear']);
Route::post('parametrizacion/presupuesto/secciones-presupuestales/getDataSearch', [SeccionesPresupuestalesController::class, 'getDataSearch']);
Route::post('parametrizacion/presupuesto/secciones-presupuestales/getDataVer', [SeccionesPresupuestalesController::class, 'getDataVer']);
Route::post('parametrizacion/presupuesto/secciones-presupuestales/save', [SeccionesPresupuestalesController::class, 'save']);
Route::post('parametrizacion/presupuesto/secciones-presupuestales/update', [SeccionesPresupuestalesController::class, 'update']);

//Vigencia de regalías
Route::get('parametrizacion/presupuesto/vigencia-regalias', [VigenciaRegaliasController::class, 'index']);
Route::post('parametrizacion/presupuesto/vigencia-regalias/getDatos', [VigenciaRegaliasController::class, 'getDatos']);
Route::post('parametrizacion/presupuesto/vigencia-regalias/guardar', [VigenciaRegaliasController::class, 'guardar']);
Route::post('parametrizacion/presupuesto/vigencia-regalias/activar', [VigenciaRegaliasController::class, 'activar']);

//Parámetros
Route::any('parametrizacion/presupuesto/formatos-fut/menu', [FormatosFutController::class, 'menu']);
Route::any('parametrizacion/presupuesto/formatos-fut/codigos/crear', [FormatosFutController::class, 'crearCodigo']);
Route::any('parametrizacion/presupuesto/formatos-fut/codigos/ver/{consecutivo?}', [FormatosFutController::class, 'verCodigo']);
Route::any('parametrizacion/presupuesto/formatos-fut/codigos/buscar', [FormatosFutController::class, 'buscarCodigo']);

Route::any('parametrizacion/presupuesto/formatos-fut/fuentes/crear', [FormatosFutController::class, 'crearFuente']);
Route::any('parametrizacion/presupuesto/formatos-fut/fuentes/ver/{consecutivo?}', [FormatosFutController::class, 'verFuente']);
Route::any('parametrizacion/presupuesto/formatos-fut/fuentes/buscar', [FormatosFutController::class, 'buscarFuente']);

Route::any('parametrizacion/presupuesto/formatos-fut/formatos/crear', [FormatosFutController::class, 'crearFormato']); // @storage-path not-storage: route URL, not a file path
Route::any('parametrizacion/presupuesto/formatos-fut/formatos/ver/{consecutivo?}', [FormatosFutController::class, 'verFormato']); // @storage-path not-storage: route URL, not a file path
Route::any('parametrizacion/presupuesto/formatos-fut/formatos/buscar', [FormatosFutController::class, 'buscarFormato']); // @storage-path not-storage: route URL, not a file path

Route::redirect('parametrizacion/presupuesto/parametros/menu', 'parametrizacion/presupuesto/parametros/rubro');
Route::get('parametrizacion/presupuesto/parametros/rubro', [PresupuestoParametrosController::class, 'rubro']);
Route::post('parametrizacion/presupuesto/parametros/rubro/datos', [PresupuestoParametrosController::class, 'getDatos']);
Route::post('parametrizacion/presupuesto/parametros/rubro/guardar', [PresupuestoParametrosController::class, 'guardar']);
Route::any('parametrizacion/presupuesto/plantillas-contrato', [PlantillasContratoController::class, 'plantillas']);

/* PLANEACION */

//Periodos de gobierno
Route::get('parametrizacion/planeacion/periodos-gobierno/buscar', [PeriodosGobiernoController::class, 'buscar']);
Route::get('parametrizacion/planeacion/periodos-gobierno/crear', [PeriodosGobiernoController::class, 'crear']);
Route::get('parametrizacion/planeacion/periodos-gobierno/ver/{consecutivo?}', [PeriodosGobiernoController::class, 'ver']);
Route::post('parametrizacion/planeacion/periodos-gobierno/getDatosIniciales', [PeriodosGobiernoController::class, 'getDatosIniciales']);
Route::post('parametrizacion/planeacion/periodos-gobierno/getBuscar', [PeriodosGobiernoController::class, 'getBuscar']);
Route::post('parametrizacion/planeacion/periodos-gobierno/getDatos', [PeriodosGobiernoController::class, 'getDatos']);
Route::post('parametrizacion/planeacion/periodos-gobierno/guardar', [PeriodosGobiernoController::class, 'guardar']);
Route::post('parametrizacion/planeacion/periodos-gobierno/cambiarEstado', [PeriodosGobiernoController::class, 'cambiarEstado']);

//Plan de desarrollo
Route::get('parametrizacion/planeacion/plan-desarrollo/buscar', [PlanDesarrolloController::class, 'buscar']);
Route::get('parametrizacion/planeacion/plan-desarrollo/crear', [PlanDesarrolloController::class, 'crear']);
Route::get('parametrizacion/planeacion/plan-desarrollo/ver/{consecutivo?}', [PlanDesarrolloController::class, 'ver']);
Route::post('parametrizacion/planeacion/plan-desarrollo/getDatosIniciales', [PlanDesarrolloController::class, 'getDatosIniciales']);
Route::post('parametrizacion/planeacion/plan-desarrollo/getBuscar', [PlanDesarrolloController::class, 'getBuscar']);
Route::post('parametrizacion/planeacion/plan-desarrollo/getDatos', [PlanDesarrolloController::class, 'getDatos']);
Route::post('parametrizacion/planeacion/plan-desarrollo/guardar', [PlanDesarrolloController::class, 'guardar']);
Route::post('parametrizacion/planeacion/plan-desarrollo/cambiarEstado', [PlanDesarrolloController::class, 'cambiarEstado']);

//Líneas estratégicas
Route::get('parametrizacion/planeacion/lineas-estrategicas/buscar', [LineasEstrategicasController::class, 'buscar']);
Route::get('parametrizacion/planeacion/lineas-estrategicas/crear', [LineasEstrategicasController::class, 'crear']);
Route::get('parametrizacion/planeacion/lineas-estrategicas/ver/{consecutivo?}', [LineasEstrategicasController::class, 'ver']);
Route::post('parametrizacion/planeacion/lineas-estrategicas/getDatosIniciales', [LineasEstrategicasController::class, 'getDatosIniciales']);
Route::post('parametrizacion/planeacion/lineas-estrategicas/getBuscar', [LineasEstrategicasController::class, 'getBuscar']);
Route::post('parametrizacion/planeacion/lineas-estrategicas/getDatos', [LineasEstrategicasController::class, 'getDatos']);
Route::post('parametrizacion/planeacion/lineas-estrategicas/guardar', [LineasEstrategicasController::class, 'guardar']);
Route::post('parametrizacion/planeacion/lineas-estrategicas/cambiarEstado', [LineasEstrategicasController::class, 'cambiarEstado']);

/* Tesorería */
Route::any('parametrizacion/tesoreria/parametros', [ParametrosTesoreriaController::class, 'editar']);

/* Tesorería */
// Terceros
Route::get('parametrizacion/tesoreria/terceros/buscar', [TercerosController::class, 'buscar']);
Route::get('parametrizacion/tesoreria/terceros/crear', [TercerosController::class, 'crear']);
Route::get('parametrizacion/tesoreria/terceros/editar/{id}', [TercerosController::class, 'editar']);
Route::post('parametrizacion/tesoreria/terceros/datos-iniciales', [TercerosController::class, 'getDatosIniciales']);
Route::post('parametrizacion/tesoreria/terceros/documento', [TercerosController::class, 'getDocumento']);
Route::post('parametrizacion/tesoreria/terceros/busqueda', [TercerosController::class, 'getBusqueda']);
Route::post('parametrizacion/tesoreria/terceros/excel', [TercerosController::class, 'excel']);
Route::post('parametrizacion/tesoreria/terceros/datos', [TercerosController::class, 'getDatos']);
Route::post('parametrizacion/tesoreria/terceros/guardar', [TercerosController::class, 'guardar']);
Route::post('parametrizacion/tesoreria/terceros/actualizar', [TercerosController::class, 'actualizar']);

//Cuentas bancarias
Route::get('parametrizacion/tesoreria/cuentas-bancarias/buscar', [CuentasBancariasController::class, 'buscar']);
Route::get('parametrizacion/tesoreria/cuentas-bancarias/crear', [CuentasBancariasController::class, 'crear']);
Route::get('parametrizacion/tesoreria/cuentas-bancarias/ver/{codigo}', [CuentasBancariasController::class, 'ver']);
Route::get('parametrizacion/tesoreria/cuentas-bancarias/editar/{codigo}', [CuentasBancariasController::class, 'editar']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/busqueda', [CuentasBancariasController::class, 'getBusqueda']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/datos', [CuentasBancariasController::class, 'getDatos']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/cuentas-contables', [CuentasBancariasController::class, 'getCuentasContables']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/bancos', [CuentasBancariasController::class, 'getBancos']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/eliminar', [CuentasBancariasController::class, 'eliminar']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/guardar', [CuentasBancariasController::class, 'guardar']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/actualizar', [CuentasBancariasController::class, 'actualizar']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/estado', [CuentasBancariasController::class, 'cambiarEstado']);
Route::post('parametrizacion/tesoreria/cuentas-bancarias/excel', [CuentasBancariasController::class, 'excel']);

//Medios de pago
Route::get('parametrizacion/tesoreria/medios-pago/buscar', [MediosPagoController::class, 'buscar']);
Route::get('parametrizacion/tesoreria/medios-pago/crear', [MediosPagoController::class, 'crear']);
Route::get('parametrizacion/tesoreria/medios-pago/ver/{codigo}', [MediosPagoController::class, 'ver']);
Route::get('parametrizacion/tesoreria/medios-pago/editar/{codigo}', [MediosPagoController::class, 'editar']);
Route::post('parametrizacion/tesoreria/medios-pago/busqueda', [MediosPagoController::class, 'getBusqueda']);
Route::post('parametrizacion/tesoreria/medios-pago/datos', [MediosPagoController::class, 'getDatos']);
Route::post('parametrizacion/tesoreria/medios-pago/cuentas-contables', [MediosPagoController::class, 'getCuentasContables']);
Route::post('parametrizacion/tesoreria/medios-pago/datos-iniciales', [MediosPagoController::class, 'getDatosIniciales']);
Route::post('parametrizacion/tesoreria/medios-pago/terceros', [MediosPagoController::class, 'getTerceros']);
Route::post('parametrizacion/tesoreria/medios-pago/guardar', [MediosPagoController::class, 'guardar']);
Route::post('parametrizacion/tesoreria/medios-pago/actualizar', [MediosPagoController::class, 'actualizar']);
Route::post('parametrizacion/tesoreria/medios-pago/estado', [MediosPagoController::class, 'cambiarEstado']);
Route::post('parametrizacion/tesoreria/medios-pago/excel', [MediosPagoController::class, 'excel']);
