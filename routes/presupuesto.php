<?php

use App\Http\Controllers\Presupuesto\Herramientas\ClasificadoresGastosController;
use App\Http\Controllers\Presupuesto\Herramientas\ClasificadoresIngresosController;
use App\Http\Controllers\Presupuesto\Herramientas\ReversionRubrosController;
use App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentasGastosController;
use App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentasIngresosController;
use App\Http\Controllers\Presupuesto\Procesos\ActoAdministrativoController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpBasicoController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpMenuController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpSolicitudController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpNomina\CdpNominaController;
use App\Http\Controllers\Presupuesto\Procesos\CrearRubrosController;
use App\Http\Controllers\Presupuesto\Procesos\GastosInicialController;
use App\Http\Controllers\Presupuesto\Procesos\IngresosInicialController;
use App\Http\Controllers\Presupuesto\Procesos\InversionInicialController;
use App\Http\Controllers\Presupuesto\Procesos\ModificacionesController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestal\RpBasicoController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestal\RpController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroContrato\RegistroContratoController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestalController;
use App\Http\Controllers\Presupuesto\Procesos\SolicitudCdp\SolicitudCdpController;
use App\Http\Controllers\Presupuesto\Reportes\Detalle\AuxiliarController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionGastosPttoController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionIngresosPttoController;
use App\Http\Controllers\Presupuesto\Reportes\Otros\ConsolidadoCdpController;
use App\Http\Controllers\Presupuesto\Reportes\Otros\ConsolidadoRpController;
use Illuminate\Support\Facades\Route;

/* Procesos */

//Gestion cdp
Route::get('presupuesto/procesos/cdp/menu', [CdpMenuController::class, 'menu']);

//Buscar cdp
Route::get('presupuesto/procesos/cdp/buscar', [CdpController::class, 'buscar']);
Route::post('presupuesto/procesos/cdp/busqueda', [CdpController::class, 'getBusqueda']);
Route::post('presupuesto/procesos/cdp/excel', [CdpController::class, 'excel']);
Route::post('presupuesto/procesos/cdp/pdf', [CdpController::class, 'pdf']);
Route::post('presupuesto/procesos/cdp/anular', [CdpController::class, 'anular']);

//Ver cdp
Route::get('presupuesto/procesos/cdp/ver/{consecutivo}', [CdpController::class, 'ver']);
Route::post('presupuesto/procesos/cdp/datos', [CdpController::class, 'getDatos']);
Route::post('presupuesto/procesos/cdp/guardar', [CdpController::class, 'guardar']);
Route::post('presupuesto/procesos/cdp/rubros', [CdpController::class, 'guardarRubros']);

//Cdp basico
Route::get('presupuesto/procesos/cdp/basico/crear', [CdpBasicoController::class, 'crear']);
Route::post('presupuesto/procesos/cdp/basico/datos-iniciales', [CdpBasicoController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/cdp/basico/consecutivo', [CdpBasicoController::class, 'getConsecutivo']);
Route::post('presupuesto/procesos/cdp/basico/cuentas', [CdpBasicoController::class, 'getCuentas']);
Route::post('presupuesto/procesos/cdp/basico/cuenta', [CdpBasicoController::class, 'getCuenta']);
Route::post('presupuesto/procesos/cdp/basico/fuentes', [CdpBasicoController::class, 'getFuentes']);
Route::post('presupuesto/procesos/cdp/basico/nombre', [CdpBasicoController::class, 'getNombre']);
Route::post('presupuesto/procesos/cdp/basico/listado', [CdpBasicoController::class, 'getListado']);
Route::post('presupuesto/procesos/cdp/basico/cpc', [CdpBasicoController::class, 'getCpc']);
Route::post('presupuesto/procesos/cdp/basico/saldo-rubro', [CdpBasicoController::class, 'getSaldoRubro']);
Route::post('presupuesto/procesos/cdp/basico/cdps-reversibles', [CdpBasicoController::class, 'getCdpsReversibles']);
Route::post('presupuesto/procesos/cdp/basico/cdp', [CdpBasicoController::class, 'getCdp']);
Route::post('presupuesto/procesos/cdp/basico/guardar', [CdpBasicoController::class, 'guardar']);
Route::post('presupuesto/procesos/cdp/basico/reversar', [CdpBasicoController::class, 'reversar']);

//Cdp desde solicitud
Route::get('presupuesto/procesos/cdp/solicitud/crear', [CdpSolicitudController::class, 'crear']);
Route::post('presupuesto/procesos/cdp/solicitud/datos-iniciales', [CdpSolicitudController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/cdp/solicitud/solicitudes', [CdpSolicitudController::class, 'getSolicitudes']);
Route::post('presupuesto/procesos/cdp/solicitud/solicitud', [CdpSolicitudController::class, 'getSolicitud']);
Route::post('presupuesto/procesos/cdp/solicitud/guardar', [CdpSolicitudController::class, 'guardar']);
Route::post('presupuesto/procesos/cdp/solicitud/reversar', [CdpSolicitudController::class, 'reversar']);
//Cdp nomina
Route::any('presupuesto/procesos/cdp/nomina/crear', [CdpNominaController::class, 'crear']);

//Rp
Route::any('presupuesto/procesos/registro-presupuestal/menu', [RegistroPresupuestalController::class, 'menu']);
Route::any('presupuesto/procesos/registro-presupuestal/nomina-crear', [RegistroPresupuestalController::class, 'crearNomina']);

// RP básico
Route::get('presupuesto/procesos/registro-presupuestal/basico/crear', [RpBasicoController::class, 'crear']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/datos-iniciales', [RpBasicoController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/cdps', [RpBasicoController::class, 'getCdps']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/cdp', [RpBasicoController::class, 'getCdp']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/contratos', [RpBasicoController::class, 'getContratos']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/terceros', [RpBasicoController::class, 'getTerceros']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/tercero', [RpBasicoController::class, 'getTercero']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/cpc', [RpBasicoController::class, 'getCpc']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/rps', [RpBasicoController::class, 'getRps']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/rp', [RpBasicoController::class, 'getRp']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/guardar', [RpBasicoController::class, 'guardar']);
Route::post('presupuesto/procesos/registro-presupuestal/basico/reversar', [RpBasicoController::class, 'reversar']);

// Buscar RP
Route::get('presupuesto/procesos/registro-presupuestal/buscar', [RpController::class, 'buscar']);
Route::post('presupuesto/procesos/registro-presupuestal/busqueda', [RpController::class, 'getBusqueda']);
Route::post('presupuesto/procesos/registro-presupuestal/excel', [RpController::class, 'excel']);
Route::post('presupuesto/procesos/registro-presupuestal/pdf', [RpController::class, 'pdf']);
Route::post('presupuesto/procesos/registro-presupuestal/anular', [RpController::class, 'anular']);

// Ver RP
Route::get('presupuesto/procesos/registro-presupuestal/ver/{consecutivo}', [RpController::class, 'ver']);
Route::post('presupuesto/procesos/registro-presupuestal/datos', [RpController::class, 'getDatos']);
Route::post('presupuesto/procesos/registro-presupuestal/supervisores', [RpController::class, 'getSupervisores']);
Route::post('presupuesto/procesos/registro-presupuestal/guardar', [RpController::class, 'guardar']);

// Solicitud de CDP
Route::get('presupuesto/procesos/solicitud-cdp/crear', [SolicitudCdpController::class, 'crear']);
Route::get('presupuesto/procesos/solicitud-cdp/buscar', [SolicitudCdpController::class, 'buscar']);
Route::get('presupuesto/procesos/solicitud-cdp/ver/{consecutivo}', [SolicitudCdpController::class, 'ver']);
Route::post('presupuesto/procesos/solicitud-cdp/datos-iniciales', [SolicitudCdpController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/solicitud-cdp/tipos-gasto', [SolicitudCdpController::class, 'getTiposGasto']);
Route::post('presupuesto/procesos/solicitud-cdp/cuentas', [SolicitudCdpController::class, 'getCuentas']);
Route::post('presupuesto/procesos/solicitud-cdp/cpc', [SolicitudCdpController::class, 'getCpc']);
Route::post('presupuesto/procesos/solicitud-cdp/fuentes', [SolicitudCdpController::class, 'getFuentes']);
Route::post('presupuesto/procesos/solicitud-cdp/saldo', [SolicitudCdpController::class, 'getSaldo']);
Route::post('presupuesto/procesos/solicitud-cdp/rubros-inversion', [SolicitudCdpController::class, 'getRubrosInversion']);
Route::post('presupuesto/procesos/solicitud-cdp/guardar', [SolicitudCdpController::class, 'guardar']);
Route::post('presupuesto/procesos/solicitud-cdp/busqueda', [SolicitudCdpController::class, 'getBusqueda']);
Route::post('presupuesto/procesos/solicitud-cdp/excel', [SolicitudCdpController::class, 'excel']);
Route::post('presupuesto/procesos/solicitud-cdp/datos', [SolicitudCdpController::class, 'getDatos']);
Route::post('presupuesto/procesos/solicitud-cdp/actualizar', [SolicitudCdpController::class, 'actualizar']);
Route::post('presupuesto/procesos/solicitud-cdp/anular', [SolicitudCdpController::class, 'anular']);

// Registro de contratos
Route::get('presupuesto/procesos/registro-contrato/crear', [RegistroContratoController::class, 'crear']);
Route::get('presupuesto/procesos/registro-contrato/buscar', [RegistroContratoController::class, 'buscar']);
Route::get('presupuesto/procesos/registro-contrato/editar/{id}', [RegistroContratoController::class, 'editar']);
Route::post('presupuesto/procesos/registro-contrato/datos-iniciales', [RegistroContratoController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/registro-contrato/cdps', [RegistroContratoController::class, 'getCdps']);
Route::post('presupuesto/procesos/registro-contrato/solicitud', [RegistroContratoController::class, 'getSolicitud']);
Route::post('presupuesto/procesos/registro-contrato/terceros', [RegistroContratoController::class, 'getTerceros']);
Route::post('presupuesto/procesos/registro-contrato/tercero', [RegistroContratoController::class, 'getTercero']);
Route::post('presupuesto/procesos/registro-contrato/principales', [RegistroContratoController::class, 'getPrincipales']);
Route::post('presupuesto/procesos/registro-contrato/articulos', [RegistroContratoController::class, 'getArticulos']);
Route::post('presupuesto/procesos/registro-contrato/plantilla-inventario', [RegistroContratoController::class, 'plantillaInventario']);
Route::post('presupuesto/procesos/registro-contrato/cargar-inventario', [RegistroContratoController::class, 'cargarInventario']);
Route::post('presupuesto/procesos/registro-contrato/guardar', [RegistroContratoController::class, 'guardar']);
Route::post('presupuesto/procesos/registro-contrato/actualizar', [RegistroContratoController::class, 'actualizar']);
Route::post('presupuesto/procesos/registro-contrato/busqueda', [RegistroContratoController::class, 'getBusqueda']);
Route::post('presupuesto/procesos/registro-contrato/anular', [RegistroContratoController::class, 'anular']);
Route::post('presupuesto/procesos/registro-contrato/datos', [RegistroContratoController::class, 'getDatos']);
Route::post('presupuesto/procesos/registro-contrato/eliminar-archivo', [RegistroContratoController::class, 'eliminarArchivo']);
Route::post('presupuesto/procesos/registro-contrato/restaurar-archivo', [RegistroContratoController::class, 'restaurarArchivo']);
Route::post('presupuesto/procesos/registro-contrato/pdf', [RegistroContratoController::class, 'pdf']);
Route::post('presupuesto/procesos/registro-contrato/minuta', [RegistroContratoController::class, 'minuta']);
Route::post('presupuesto/procesos/registro-contrato/acta-inicio', [RegistroContratoController::class, 'actaInicio']);

//Captura presupuesto inicial
Route::any('presupuesto/procesos/captura-presupuesto-inicial-ingresos/buscar', [IngresosInicialController::class, 'buscar']);
Route::any('presupuesto/procesos/captura-presupuesto-inicial-gastos/buscar', [GastosInicialController::class, 'buscar']);
Route::any('presupuesto/procesos/captura-presupuesto-inicial-inversion/buscar', [InversionInicialController::class, 'buscar']);

//Acto administrativo
Route::any('presupuesto/procesos/acto-administrativo/crear', [ActoAdministrativoController::class, 'crear']);
Route::any('presupuesto/procesos/acto-administrativo/ver/{consecutivo?}', [ActoAdministrativoController::class, 'ver']);
Route::any('presupuesto/procesos/acto-administrativo/buscar', [ActoAdministrativoController::class, 'buscar']);

//Modificaciones
Route::any('presupuesto/procesos/modificacion-programacion-presupuestal/crear/{modificacionUrl?}/{actoUrl?}/{tipoModificacionUrl?}', [ModificacionesController::class, 'crear']);
Route::any('presupuesto/procesos/modificacion-programacion-presupuestal/buscar/{modificacionUrl?}/{actoUrl?}/{tipoModificacionUrl?}', [ModificacionesController::class, 'buscar']);
Route::any('presupuesto/procesos/modificacion-programacion-presupuestal/pdf/{modificacionUrl?}/{actoUrl?}/{tipoModificacionUrl?}', [ModificacionesController::class, 'pdf'])->middleware('menu:presupuesto/procesos/modificacion-programacion-presupuestal/crear');
Route::any('presupuesto/procesos/modificacion-programacion-presupuestal/excel/{modificacionUrl?}/{actoUrl?}/{tipoModificacionUrl?}', [ModificacionesController::class, 'excel'])->middleware('menu:presupuesto/procesos/modificacion-programacion-presupuestal/crear');

//Creación de rubros
Route::any('presupuesto/procesos/creacion-rubros/crear', [CrearRubrosController::class, 'crear']);

/* Herramientas */

//Selecciona cuentas ingresos
Route::any('presupuesto/herramientas/seleccion-cuentas-ingresos/buscar', [SeleccionCuentasIngresosController::class, 'buscar']);

//Seleccion cuentas gastos
Route::any('presupuesto/herramientas/seleccion-cuentas-gastos/buscar', [SeleccionCuentasGastosController::class, 'buscar']);

//Reversion rubros
Route::any('presupuesto/herramientas/reversion-rubros/crear', [ReversionRubrosController::class, 'crear']);
Route::any('presupuesto/herramientas/reversion-rubros/buscar', [ReversionRubrosController::class, 'buscar']);
Route::any('presupuesto/herramientas/reversion-rubros/ver/{identificador?}', [ReversionRubrosController::class, 'ver']);

//Clasificacion Ingresos
Route::any('presupuesto/herramientas/clasificadores-ingresos/crear', [ClasificadoresIngresosController::class, 'crear']);
Route::any('presupuesto/herramientas/clasificadores-ingresos/buscar', [ClasificadoresIngresosController::class, 'buscar']);
Route::any('presupuesto/herramientas/clasificadores-ingresos/ver/{identificador?}', [ClasificadoresIngresosController::class, 'ver']);

//Clasificacion Gastos
Route::any('presupuesto/herramientas/clasificadores-gastos/crear', [ClasificadoresGastosController::class, 'crear']);
Route::any('presupuesto/herramientas/clasificadores-gastos/buscar', [ClasificadoresGastosController::class, 'buscar']);
Route::any('presupuesto/herramientas/clasificadores-gastos/ver/{identificador?}', [ClasificadoresGastosController::class, 'ver']);

/* Reportes */

//Ejecuciones presupuestales
Route::any('presupuesto/reportes/ejecuciones/gastos', [EjecucionGastosPttoController::class, 'reporte']);
Route::any('presupuesto/reportes/ejecuciones/excel', [EjecucionGastosPttoController::class, 'excel']);

Route::any('presupuesto/reportes/ejecuciones/ingresos', [EjecucionIngresosPttoController::class, 'reporte']);
Route::any('presupuesto/reportes/ejecuciones/ingresos-general-excel', [EjecucionIngresosPttoController::class, 'excel']);

Route::any('presupuesto/reportes/auxiliar/gastos', [AuxiliarController::class, 'gastos']);
Route::any('presupuesto/reportes/auxiliar/ingresos', [AuxiliarController::class, 'ingresos']);
Route::any('presupuesto/reportes/auxiliar/excel', [AuxiliarController::class, 'excel']);

//Otros reportes
Route::any('presupuesto/reportes/otros/consolidado-rp', [ConsolidadoRpController::class, 'reporte']);
Route::any('presupuesto/reportes/otros/consolidado-cdp', [ConsolidadoCdpController::class, 'reporte']);
Route::any('presupuesto/reportes/otros/consolidado-rp-excel', [ConsolidadoRpController::class, 'excel']);
Route::any('presupuesto/reportes/otros/consolidado-cdp-excel', [ConsolidadoCdpController::class, 'excel']);

//comparar Nomina - CDP - RP - Egresos
