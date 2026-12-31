<?php

use App\Http\Controllers\Presupuesto\Herramientas\CertificadoContratosTerceroController;
use App\Http\Controllers\Presupuesto\Herramientas\ClasificadorCpcController;
use App\Http\Controllers\Presupuesto\Herramientas\ClasificadoresGastosController;
use App\Http\Controllers\Presupuesto\Herramientas\ClasificadoresIngresosController;
use App\Http\Controllers\Presupuesto\Herramientas\ClasificadoresMenuController;
use App\Http\Controllers\Presupuesto\Herramientas\DistribucionConpesController;
use App\Http\Controllers\Presupuesto\Herramientas\ReversionRubrosController;
use App\Http\Controllers\Presupuesto\Herramientas\RevisionRecaudoController;
use App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentas\SeleccionCuentasGastosController;
use App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentas\SeleccionCuentasIngresosController;
use App\Http\Controllers\Presupuesto\Procesos\ActoAdministrativo\ActoAdministrativoController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpBasicoController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpMenuController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpNominaController;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpSolicitudController;
use App\Http\Controllers\Presupuesto\Procesos\ConstitucionCierre\CuentasPorPagarController;
use App\Http\Controllers\Presupuesto\Procesos\ConstitucionCierre\ReservasApropiacionController;
use App\Http\Controllers\Presupuesto\Procesos\CreacionRubros\CreacionRubrosController;
use App\Http\Controllers\Presupuesto\Procesos\ModificacionPresupuestal\ModificacionPresupuestalController;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\DiferenciaFuentesController;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\GastosInicialController;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\IngresosInicialController;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\InversionInicialController;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\LiquidacionPresupuestoController;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\PresupuestoInicialController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroContrato\RegistroContratoController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestal\RpBasicoController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestal\RpController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestal\RpNominaController;
use App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestalController;
use App\Http\Controllers\Presupuesto\Procesos\SolicitudCdp\SolicitudCdpController;
use App\Http\Controllers\Presupuesto\Reportes\Detalle\AuxiliarComprobantesController;
use App\Http\Controllers\Presupuesto\Reportes\Detalle\AuxiliarGastosController;
use App\Http\Controllers\Presupuesto\Reportes\Detalle\AuxiliarIngresosController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionCuipoController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionGastosCpcController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionGastosDependenciaController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionGastosGeneralController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionIngresosDependenciaController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionIngresosGeneralController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\EjecucionInversionController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\ReporteFuentesController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\ReportePacController;
use App\Http\Controllers\Presupuesto\Reportes\Ejecuciones\ValorRpRubrosController;
use App\Http\Controllers\Presupuesto\Reportes\Graficos\TableroPresupuestalController;
use App\Http\Controllers\Presupuesto\Reportes\Otros\ConsolidadoCdpController;
use App\Http\Controllers\Presupuesto\Reportes\Otros\ConsolidadoRpController;
use App\Http\Controllers\Presupuesto\Reportes\Otros\SaldosRpController;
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
Route::post('presupuesto/procesos/cdp/saldos-rubros', [CdpController::class, 'getSaldosRubros']);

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
Route::post('presupuesto/procesos/cdp/basico/rubros', [CdpBasicoController::class, 'getRubros']);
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
Route::get('presupuesto/procesos/cdp/nomina/crear', [CdpNominaController::class, 'crear']);
Route::post('presupuesto/procesos/cdp/nomina/solicitudes', [CdpNominaController::class, 'getSolicitudes']);
Route::post('presupuesto/procesos/cdp/nomina/solicitud', [CdpNominaController::class, 'getSolicitud']);
Route::post('presupuesto/procesos/cdp/nomina/otros-rubros', [CdpNominaController::class, 'getOtrosRubros']);
Route::post('presupuesto/procesos/cdp/nomina/guardar', [CdpNominaController::class, 'guardar']);

//Rp
Route::any('presupuesto/procesos/registro-presupuestal/menu', [RegistroPresupuestalController::class, 'menu']);

// RP de nómina
Route::get('presupuesto/procesos/registro-presupuestal/nomina-crear', [RpNominaController::class, 'crear']);
Route::post('presupuesto/procesos/registro-presupuestal/nomina/cdps', [RpNominaController::class, 'getCdps']);
Route::post('presupuesto/procesos/registro-presupuestal/nomina/cdp', [RpNominaController::class, 'getCdp']);
Route::post('presupuesto/procesos/registro-presupuestal/nomina/guardar', [RpNominaController::class, 'guardar']);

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
Route::post('presupuesto/procesos/registro-presupuestal/guardar', [RpController::class, 'guardar']);

// Solicitud de CDP
Route::get('presupuesto/procesos/solicitud-cdp/crear', [SolicitudCdpController::class, 'crear']);
Route::get('presupuesto/procesos/solicitud-cdp/buscar', [SolicitudCdpController::class, 'buscar']);
Route::get('presupuesto/procesos/solicitud-cdp/ver/{consecutivo}', [SolicitudCdpController::class, 'ver']);
Route::post('presupuesto/procesos/solicitud-cdp/datos-iniciales', [SolicitudCdpController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/solicitud-cdp/tipos-gasto', [SolicitudCdpController::class, 'getTiposGasto']);
Route::post('presupuesto/procesos/solicitud-cdp/cuentas', [SolicitudCdpController::class, 'getCuentas']);
Route::post('presupuesto/procesos/solicitud-cdp/cpc', [SolicitudCdpController::class, 'getCpc']);
Route::post('presupuesto/procesos/solicitud-cdp/rubros', [SolicitudCdpController::class, 'getRubros']);
Route::post('presupuesto/procesos/solicitud-cdp/certificados', [SolicitudCdpController::class, 'getCertificados']);
Route::post('presupuesto/procesos/solicitud-cdp/certificados-paa', [SolicitudCdpController::class, 'getCertificadosPaa']);
Route::post('presupuesto/procesos/solicitud-cdp/rubros-certificados', [SolicitudCdpController::class, 'getRubrosCertificados']);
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
Route::post('presupuesto/procesos/registro-contrato/excel', [RegistroContratoController::class, 'excel']);
Route::post('presupuesto/procesos/registro-contrato/anular', [RegistroContratoController::class, 'anular']);
Route::post('presupuesto/procesos/registro-contrato/datos', [RegistroContratoController::class, 'getDatos']);
Route::post('presupuesto/procesos/registro-contrato/eliminar-archivo', [RegistroContratoController::class, 'eliminarArchivo']);
Route::post('presupuesto/procesos/registro-contrato/restaurar-archivo', [RegistroContratoController::class, 'restaurarArchivo']);
Route::post('presupuesto/procesos/registro-contrato/pdf', [RegistroContratoController::class, 'pdf']);
Route::post('presupuesto/procesos/registro-contrato/minuta', [RegistroContratoController::class, 'minuta']);
Route::post('presupuesto/procesos/registro-contrato/acta-inicio', [RegistroContratoController::class, 'actaInicio']);

//Captura presupuesto inicial
// Las URL legacy redirigen; ccp-capturapresupuestoinicial sigue siendo la opción del menú (los permisos)
Route::redirect('ccp-capturapresupuestoinicial', 'presupuesto/procesos/presupuesto-inicial/menu');
Route::redirect('cpp-diferenciaFuentes', 'presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/buscar');
Route::redirect('cpp-informeCapturaIngresos', 'presupuesto/procesos/presupuesto-inicial/liquidacion/ver');
Route::redirect('ccp-informeCapturaGastos', 'presupuesto/procesos/presupuesto-inicial/liquidacion/ver');
Route::get('presupuesto/procesos/presupuesto-inicial/menu', [PresupuestoInicialController::class, 'menu']);
Route::post('presupuesto/procesos/presupuesto-inicial/resumen', [PresupuestoInicialController::class, 'getResumen']);
// Diferencia entre fuentes de financiamiento
Route::get('presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/buscar', [DiferenciaFuentesController::class, 'buscar']);
Route::get('presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/pdf', [DiferenciaFuentesController::class, 'pdf']);
Route::get('presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/excel', [DiferenciaFuentesController::class, 'excel']);
// Liquidación del presupuesto inicial
Route::get('presupuesto/procesos/presupuesto-inicial/liquidacion/ver', [LiquidacionPresupuestoController::class, 'ver']);
Route::post('presupuesto/procesos/presupuesto-inicial/liquidacion/datos', [LiquidacionPresupuestoController::class, 'getDatos']);
Route::post('presupuesto/procesos/presupuesto-inicial/liquidacion/finalizar', [LiquidacionPresupuestoController::class, 'finalizar']);
Route::post('presupuesto/procesos/presupuesto-inicial/liquidacion/reabrir', [LiquidacionPresupuestoController::class, 'reabrir']);
Route::get('presupuesto/procesos/presupuesto-inicial/liquidacion/pdf', [LiquidacionPresupuestoController::class, 'pdf']);
Route::get('presupuesto/procesos/presupuesto-inicial/liquidacion/excel', [LiquidacionPresupuestoController::class, 'excel']);

// Constitución del cierre presupuestal: cuentas por pagar y reservas de apropiación, con las mismas acciones
foreach (['cuentas-por-pagar' => CuentasPorPagarController::class, 'reservas-apropiacion' => ReservasApropiacionController::class] as $constitucion => $controlador) {
    $ruta = 'presupuesto/procesos/constitucion-cierre/'.$constitucion.'/';
    Route::get($ruta.'crear', [$controlador, 'crear']);
    Route::get($ruta.'buscar', [$controlador, 'buscar']);
    Route::get($ruta.'ver/{id}', [$controlador, 'ver']);
    Route::get($ruta.'pdf', [$controlador, 'pdf']);
    Route::get($ruta.'excel', [$controlador, 'excel']);
    Route::post($ruta.'saldos', [$controlador, 'getSaldos']);
    Route::post($ruta.'busqueda', [$controlador, 'getBusqueda']);
    Route::post($ruta.'datos', [$controlador, 'getDatos']);
    Route::post($ruta.'guardar', [$controlador, 'guardar']);
    Route::post($ruta.'anular', [$controlador, 'anular']);
}

Route::get('presupuesto/procesos/captura-presupuesto-inicial-ingresos/buscar', [IngresosInicialController::class, 'buscar']);
Route::get('presupuesto/procesos/captura-presupuesto-inicial-ingresos/pdf', [IngresosInicialController::class, 'pdf']);
Route::get('presupuesto/procesos/captura-presupuesto-inicial-ingresos/excel', [IngresosInicialController::class, 'excel']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-ingresos/datos', [IngresosInicialController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-ingresos/cuentas', [IngresosInicialController::class, 'getCuentas']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-ingresos/fuentes', [IngresosInicialController::class, 'getFuentes']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-ingresos/atributos', [IngresosInicialController::class, 'getAtributos']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-ingresos/terceros', [IngresosInicialController::class, 'getTerceros']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-ingresos/guardar', [IngresosInicialController::class, 'guardar']);
Route::get('presupuesto/procesos/captura-presupuesto-inicial-gastos/buscar', [GastosInicialController::class, 'buscar']);
Route::get('presupuesto/procesos/captura-presupuesto-inicial-gastos/pdf', [GastosInicialController::class, 'pdf']);
Route::get('presupuesto/procesos/captura-presupuesto-inicial-gastos/excel', [GastosInicialController::class, 'excel']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-gastos/datos', [GastosInicialController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-gastos/cuentas', [GastosInicialController::class, 'getCuentas']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-gastos/fuentes', [GastosInicialController::class, 'getFuentes']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-gastos/guardar', [GastosInicialController::class, 'guardar']);
Route::get('presupuesto/procesos/captura-presupuesto-inicial-inversion/buscar', [InversionInicialController::class, 'buscar']);
Route::get('presupuesto/procesos/captura-presupuesto-inicial-inversion/pdf', [InversionInicialController::class, 'pdf']);
Route::get('presupuesto/procesos/captura-presupuesto-inicial-inversion/excel', [InversionInicialController::class, 'excel']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-inversion/datos', [InversionInicialController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-inversion/rubros', [InversionInicialController::class, 'getRubros']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-inversion/presupuesto', [InversionInicialController::class, 'getPresupuesto']);
Route::post('presupuesto/procesos/captura-presupuesto-inicial-inversion/guardar', [InversionInicialController::class, 'guardar']);

//Acto administrativo
Route::get('presupuesto/procesos/acto-administrativo/crear', [ActoAdministrativoController::class, 'crear']);
Route::get('presupuesto/procesos/acto-administrativo/buscar', [ActoAdministrativoController::class, 'buscar']);
Route::get('presupuesto/procesos/acto-administrativo/ver/{consecutivo?}', [ActoAdministrativoController::class, 'ver']);
Route::get('presupuesto/procesos/acto-administrativo/pdf/{id}', [ActoAdministrativoController::class, 'pdf']);
Route::post('presupuesto/procesos/acto-administrativo/datos', [ActoAdministrativoController::class, 'getDatos']);
Route::post('presupuesto/procesos/acto-administrativo/guardar', [ActoAdministrativoController::class, 'guardar']);
Route::post('presupuesto/procesos/acto-administrativo/actualizar', [ActoAdministrativoController::class, 'actualizar']);
Route::post('presupuesto/procesos/acto-administrativo/anular', [ActoAdministrativoController::class, 'anular']);
Route::post('presupuesto/procesos/acto-administrativo/quitar-finalizado', [ActoAdministrativoController::class, 'quitarFinalizado']);
Route::post('presupuesto/procesos/acto-administrativo/busqueda', [ActoAdministrativoController::class, 'getBusqueda']);
Route::post('presupuesto/procesos/acto-administrativo/excel', [ActoAdministrativoController::class, 'excel']);
Route::post('presupuesto/procesos/acto-administrativo/listado-pdf', [ActoAdministrativoController::class, 'listadoPdf']);

//Modificaciones
// Las páginas legacy de adición, reducción y traslado CCPET se borraron: sus
// enlaces (los botones de ccp-visualiza*) abren la modificación presupuestal.
Route::redirect('ccp-adicion', 'presupuesto/procesos/modificacion-programacion-presupuestal/crear');
Route::redirect('ccp-reduccion-vue', 'presupuesto/procesos/modificacion-programacion-presupuestal/crear');
Route::redirect('ccp-traslados-vue', 'presupuesto/procesos/modificacion-programacion-presupuestal/crear');
Route::redirect('ccp-buscarAdicion', 'presupuesto/procesos/modificacion-programacion-presupuestal/buscar');
Route::redirect('ccp-buscarReduccion-vue', 'presupuesto/procesos/modificacion-programacion-presupuestal/buscar');
Route::redirect('ccp-buscarTraslados-vue', 'presupuesto/procesos/modificacion-programacion-presupuestal/buscar');
Route::get('presupuesto/procesos/modificacion-programacion-presupuestal/crear/{tipo?}/{acto?}/{legacy?}', [ModificacionPresupuestalController::class, 'crear']);
Route::get('presupuesto/procesos/modificacion-programacion-presupuestal/buscar/{tipo?}/{acto?}/{legacy?}', [ModificacionPresupuestalController::class, 'buscar']);
Route::get('presupuesto/procesos/modificacion-programacion-presupuestal/ver/{tipo}/{acto}', [ModificacionPresupuestalController::class, 'ver']);
Route::get('presupuesto/procesos/modificacion-programacion-presupuestal/pdf/{tipo}/{acto}/{legacy?}', [ModificacionPresupuestalController::class, 'pdf']);
Route::get('presupuesto/procesos/modificacion-programacion-presupuestal/excel/{tipo}/{acto}/{legacy?}', [ModificacionPresupuestalController::class, 'excel']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/datos', [ModificacionPresupuestalController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/actos', [ModificacionPresupuestalController::class, 'getActos']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/detalle', [ModificacionPresupuestalController::class, 'getDetalle']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/rubros', [ModificacionPresupuestalController::class, 'getRubros']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/guardar', [ModificacionPresupuestalController::class, 'guardar']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/reabrir', [ModificacionPresupuestalController::class, 'reabrir']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/busqueda', [ModificacionPresupuestalController::class, 'getBusqueda']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/listado-excel', [ModificacionPresupuestalController::class, 'listadoExcel']);
Route::post('presupuesto/procesos/modificacion-programacion-presupuestal/listado-pdf', [ModificacionPresupuestalController::class, 'listadoPdf']);

//Creación de rubros
Route::get('presupuesto/procesos/creacion-rubros/crear', [CreacionRubrosController::class, 'crear']);
Route::post('presupuesto/procesos/creacion-rubros/datos', [CreacionRubrosController::class, 'getDatosIniciales']);
Route::post('presupuesto/procesos/creacion-rubros/existentes', [CreacionRubrosController::class, 'getExistentes']);
Route::post('presupuesto/procesos/creacion-rubros/catalogo', [CreacionRubrosController::class, 'getCatalogo']);
Route::post('presupuesto/procesos/creacion-rubros/guardar', [CreacionRubrosController::class, 'guardar']);

/* Herramientas */

// Catálogo de cuentas de ingresos para uso de la entidad
Route::get('presupuesto/herramientas/seleccion-cuentas-ingresos/buscar', [SeleccionCuentasIngresosController::class, 'buscar']);
Route::get('presupuesto/herramientas/seleccion-cuentas-ingresos/excel', [SeleccionCuentasIngresosController::class, 'excel']);
Route::post('presupuesto/herramientas/seleccion-cuentas-ingresos/datos', [SeleccionCuentasIngresosController::class, 'getDatosIniciales']);
Route::post('presupuesto/herramientas/seleccion-cuentas-ingresos/cuentas', [SeleccionCuentasIngresosController::class, 'getCuentas']);
Route::post('presupuesto/herramientas/seleccion-cuentas-ingresos/auxiliares', [SeleccionCuentasIngresosController::class, 'getAuxiliares']);
Route::post('presupuesto/herramientas/seleccion-cuentas-ingresos/cpc', [SeleccionCuentasIngresosController::class, 'getCpc']);
Route::post('presupuesto/herramientas/seleccion-cuentas-ingresos/marcar', [SeleccionCuentasIngresosController::class, 'marcar']);
Route::post('presupuesto/herramientas/seleccion-cuentas-ingresos/guardar-auxiliares', [SeleccionCuentasIngresosController::class, 'guardarAuxiliares']);

// Catálogo de cuentas de gastos para uso de la entidad
Route::get('presupuesto/herramientas/seleccion-cuentas-gastos/buscar', [SeleccionCuentasGastosController::class, 'buscar']);
Route::get('presupuesto/herramientas/seleccion-cuentas-gastos/excel', [SeleccionCuentasGastosController::class, 'excel']);
Route::post('presupuesto/herramientas/seleccion-cuentas-gastos/datos', [SeleccionCuentasGastosController::class, 'getDatosIniciales']);
Route::post('presupuesto/herramientas/seleccion-cuentas-gastos/cuentas', [SeleccionCuentasGastosController::class, 'getCuentas']);
Route::post('presupuesto/herramientas/seleccion-cuentas-gastos/auxiliares', [SeleccionCuentasGastosController::class, 'getAuxiliares']);
Route::post('presupuesto/herramientas/seleccion-cuentas-gastos/cpc', [SeleccionCuentasGastosController::class, 'getCpc']);
Route::post('presupuesto/herramientas/seleccion-cuentas-gastos/marcar', [SeleccionCuentasGastosController::class, 'marcar']);
Route::post('presupuesto/herramientas/seleccion-cuentas-gastos/guardar-auxiliares', [SeleccionCuentasGastosController::class, 'guardarAuxiliares']);

// Distribución CONPES
Route::get('presupuesto/herramientas/distribucion-conpes/crear', [DistribucionConpesController::class, 'crear']);
Route::get('presupuesto/herramientas/distribucion-conpes/buscar', [DistribucionConpesController::class, 'buscar']);
Route::get('presupuesto/herramientas/distribucion-conpes/ver/{numero}', [DistribucionConpesController::class, 'ver']);
Route::post('presupuesto/herramientas/distribucion-conpes/datos-iniciales', [DistribucionConpesController::class, 'getDatosIniciales']);
Route::post('presupuesto/herramientas/distribucion-conpes/terceros', [DistribucionConpesController::class, 'getTerceros']);
Route::post('presupuesto/herramientas/distribucion-conpes/guardar', [DistribucionConpesController::class, 'guardar']);
Route::post('presupuesto/herramientas/distribucion-conpes/actualizar', [DistribucionConpesController::class, 'actualizar']);
Route::post('presupuesto/herramientas/distribucion-conpes/anular', [DistribucionConpesController::class, 'anular']);
Route::post('presupuesto/herramientas/distribucion-conpes/busqueda', [DistribucionConpesController::class, 'getBusqueda']);
Route::post('presupuesto/herramientas/distribucion-conpes/excel', [DistribucionConpesController::class, 'excel']);
Route::post('presupuesto/herramientas/distribucion-conpes/datos', [DistribucionConpesController::class, 'getDatos']);
Route::post('presupuesto/herramientas/distribucion-conpes/pdf', [DistribucionConpesController::class, 'pdf']);

//Reversion rubros
Route::any('presupuesto/herramientas/reversion-rubros/crear', [ReversionRubrosController::class, 'crear']);
Route::any('presupuesto/herramientas/reversion-rubros/buscar', [ReversionRubrosController::class, 'buscar']);
Route::any('presupuesto/herramientas/reversion-rubros/ver/{identificador?}', [ReversionRubrosController::class, 'ver']);

//Clasificadores presupuestales: el menú
Route::any('presupuesto/herramientas/clasificadores/menu', [ClasificadoresMenuController::class, 'menu']);

//Bienes transportables y servicios: consulta de los catálogos del CPC
Route::get('presupuesto/herramientas/{catalogo}/buscar', [ClasificadorCpcController::class, 'buscar'])->whereIn('catalogo', ['bienes-transportables', 'servicios']);
Route::post('presupuesto/herramientas/{catalogo}/busqueda', [ClasificadorCpcController::class, 'getBusqueda'])->whereIn('catalogo', ['bienes-transportables', 'servicios']);

//Clasificadores de ingresos
Route::get('presupuesto/herramientas/clasificadores-ingresos/crear', [ClasificadoresIngresosController::class, 'crear']);
Route::get('presupuesto/herramientas/clasificadores-ingresos/buscar', [ClasificadoresIngresosController::class, 'buscar']);
Route::get('presupuesto/herramientas/clasificadores-ingresos/ver/{identificador}', [ClasificadoresIngresosController::class, 'ver']);
Route::post('presupuesto/herramientas/clasificadores-ingresos/rubros', [ClasificadoresIngresosController::class, 'getRubros']);
Route::post('presupuesto/herramientas/clasificadores-ingresos/guardar', [ClasificadoresIngresosController::class, 'guardar']);
Route::post('presupuesto/herramientas/clasificadores-ingresos/actualizar', [ClasificadoresIngresosController::class, 'actualizar']);
Route::post('presupuesto/herramientas/clasificadores-ingresos/anular', [ClasificadoresIngresosController::class, 'anular']);
Route::post('presupuesto/herramientas/clasificadores-ingresos/busqueda', [ClasificadoresIngresosController::class, 'getBusqueda']);
Route::post('presupuesto/herramientas/clasificadores-ingresos/datos', [ClasificadoresIngresosController::class, 'getDatos']);

//Clasificadores de gastos
Route::get('presupuesto/herramientas/clasificadores-gastos/crear', [ClasificadoresGastosController::class, 'crear']);
Route::get('presupuesto/herramientas/clasificadores-gastos/buscar', [ClasificadoresGastosController::class, 'buscar']);
Route::get('presupuesto/herramientas/clasificadores-gastos/ver/{identificador}', [ClasificadoresGastosController::class, 'ver']);
Route::post('presupuesto/herramientas/clasificadores-gastos/rubros', [ClasificadoresGastosController::class, 'getRubros']);
Route::post('presupuesto/herramientas/clasificadores-gastos/guardar', [ClasificadoresGastosController::class, 'guardar']);
Route::post('presupuesto/herramientas/clasificadores-gastos/actualizar', [ClasificadoresGastosController::class, 'actualizar']);
Route::post('presupuesto/herramientas/clasificadores-gastos/anular', [ClasificadoresGastosController::class, 'anular']);
Route::post('presupuesto/herramientas/clasificadores-gastos/busqueda', [ClasificadoresGastosController::class, 'getBusqueda']);
Route::post('presupuesto/herramientas/clasificadores-gastos/datos', [ClasificadoresGastosController::class, 'getDatos']);

/* Reportes */

//Ejecuciones presupuestales
// Ejecución presupuestal de gastos - General; la URL legacy (la opción del menú) redirige
Route::redirect('ccp-ejecucionpresupuestal-vue', 'presupuesto/reportes/ejecuciones/gastos-general');
Route::get('presupuesto/reportes/ejecuciones/gastos-general', [EjecucionGastosGeneralController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/gastos-general/opciones', [EjecucionGastosGeneralController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/gastos-general/fuentes', [EjecucionGastosGeneralController::class, 'getFuentes']);
Route::post('presupuesto/reportes/ejecuciones/gastos-general/datos', [EjecucionGastosGeneralController::class, 'getDatos']);
Route::get('presupuesto/reportes/ejecuciones/gastos-general/pdf', [EjecucionGastosGeneralController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/gastos-general/excel', [EjecucionGastosGeneralController::class, 'excel']);
Route::redirect('ccp-ejecucionpresupuestal-inv', 'presupuesto/reportes/ejecuciones/inversion');
Route::get('presupuesto/reportes/ejecuciones/inversion', [EjecucionInversionController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/inversion/opciones', [EjecucionInversionController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/inversion/fuentes', [EjecucionInversionController::class, 'getFuentes']);
Route::post('presupuesto/reportes/ejecuciones/inversion/datos', [EjecucionInversionController::class, 'getDatos']);
Route::get('presupuesto/reportes/ejecuciones/inversion/pdf', [EjecucionInversionController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/inversion/excel', [EjecucionInversionController::class, 'excel']);

// La ejecución CUIPO de inversión, por cuenta CCPET y CPC. Reemplaza ccp-ejecucionpresupuestalcuipo, que sigue siendo la opción del menú.
Route::redirect('ccp-ejecucionpresupuestalcuipo', 'presupuesto/reportes/ejecuciones/cuipo');
Route::get('presupuesto/reportes/ejecuciones/cuipo', [EjecucionCuipoController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/cuipo/opciones', [EjecucionCuipoController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/cuipo/fuentes', [EjecucionCuipoController::class, 'getFuentes']);
Route::post('presupuesto/reportes/ejecuciones/cuipo/datos', [EjecucionCuipoController::class, 'getDatos']);
Route::get('presupuesto/reportes/ejecuciones/cuipo/pdf', [EjecucionCuipoController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/cuipo/excel', [EjecucionCuipoController::class, 'excel']);
// Ejecución presupuestal de ingresos; la URL legacy (la opción del menú "Ejecución de ingresos Ant") redirige
Route::redirect('ccp-ejecuPresuIngresos', 'presupuesto/reportes/ejecuciones/ingresos-general');
Route::get('presupuesto/reportes/ejecuciones/ingresos-general', [EjecucionIngresosGeneralController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/ingresos-general/opciones', [EjecucionIngresosGeneralController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/ingresos-general/fuentes', [EjecucionIngresosGeneralController::class, 'getFuentes']);
Route::post('presupuesto/reportes/ejecuciones/ingresos-general/datos', [EjecucionIngresosGeneralController::class, 'getDatos']);
Route::get('presupuesto/reportes/ejecuciones/ingresos-general/pdf', [EjecucionIngresosGeneralController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/ingresos-general/excel', [EjecucionIngresosGeneralController::class, 'excel']);
// Ejecución presupuestal de gastos por CPC; la URL legacy (la opción del menú "Ejecución de gastos - CPC - Funcionamiento") redirige
Route::redirect('ccp-ejecuPresuGastos', 'presupuesto/reportes/ejecuciones/gastos-cpc');
Route::get('presupuesto/reportes/ejecuciones/gastos-cpc', [EjecucionGastosCpcController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/gastos-cpc/opciones', [EjecucionGastosCpcController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/gastos-cpc/fuentes', [EjecucionGastosCpcController::class, 'getFuentes']);
Route::post('presupuesto/reportes/ejecuciones/gastos-cpc/datos', [EjecucionGastosCpcController::class, 'getDatos']);
Route::get('presupuesto/reportes/ejecuciones/gastos-cpc/pdf', [EjecucionGastosCpcController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/gastos-cpc/excel', [EjecucionGastosCpcController::class, 'excel']);
Route::get('presupuesto/reportes/ejecuciones/gastos', [EjecucionGastosDependenciaController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/gastos/opciones', [EjecucionGastosDependenciaController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/gastos/fuentes', [EjecucionGastosDependenciaController::class, 'getFuentes']);
Route::post('presupuesto/reportes/ejecuciones/gastos/datos', [EjecucionGastosDependenciaController::class, 'getDatos']);
Route::post('presupuesto/reportes/ejecuciones/gastos/graficas', [EjecucionGastosDependenciaController::class, 'getGraficas']);
Route::get('presupuesto/reportes/ejecuciones/gastos/pdf', [EjecucionGastosDependenciaController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/gastos/excel', [EjecucionGastosDependenciaController::class, 'excel']);
Route::get('presupuesto/reportes/ejecuciones/ingresos', [EjecucionIngresosDependenciaController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/ingresos/opciones', [EjecucionIngresosDependenciaController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/ingresos/fuentes', [EjecucionIngresosDependenciaController::class, 'getFuentes']);
Route::post('presupuesto/reportes/ejecuciones/ingresos/datos', [EjecucionIngresosDependenciaController::class, 'getDatos']);
Route::post('presupuesto/reportes/ejecuciones/ingresos/graficas', [EjecucionIngresosDependenciaController::class, 'getGraficas']);
Route::get('presupuesto/reportes/ejecuciones/ingresos/pdf', [EjecucionIngresosDependenciaController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/ingresos/excel', [EjecucionIngresosDependenciaController::class, 'excel']);

Route::get('ccp-auxiliarGastosCuenta', [AuxiliarGastosController::class, 'legado']);
Route::get('presupuesto/reportes/auxiliar/gastos', [AuxiliarGastosController::class, 'reporte']);
Route::post('presupuesto/reportes/auxiliar/gastos/opciones', [AuxiliarGastosController::class, 'getOpciones']);
Route::post('presupuesto/reportes/auxiliar/gastos/rubros', [AuxiliarGastosController::class, 'getRubros']);
Route::post('presupuesto/reportes/auxiliar/gastos/datos', [AuxiliarGastosController::class, 'getDatos']);
Route::get('presupuesto/reportes/auxiliar/gastos/pdf', [AuxiliarGastosController::class, 'pdf']);
Route::get('presupuesto/reportes/auxiliar/gastos/excel', [AuxiliarGastosController::class, 'excel']);
Route::get('presupuesto/reportes/auxiliar/ingresos', [AuxiliarIngresosController::class, 'reporte']);
Route::post('presupuesto/reportes/auxiliar/ingresos/opciones', [AuxiliarIngresosController::class, 'getOpciones']);
Route::post('presupuesto/reportes/auxiliar/ingresos/rubros', [AuxiliarIngresosController::class, 'getRubros']);
Route::post('presupuesto/reportes/auxiliar/ingresos/datos', [AuxiliarIngresosController::class, 'getDatos']);
Route::get('presupuesto/reportes/auxiliar/ingresos/pdf', [AuxiliarIngresosController::class, 'pdf']);
Route::get('presupuesto/reportes/auxiliar/ingresos/excel', [AuxiliarIngresosController::class, 'excel']);
Route::get('ccp-auxiliarporcomprobante', [AuxiliarComprobantesController::class, 'legado']);
Route::get('presupuesto/reportes/auxiliar/comprobantes', [AuxiliarComprobantesController::class, 'reporte']);
Route::post('presupuesto/reportes/auxiliar/comprobantes/datos', [AuxiliarComprobantesController::class, 'getDatos']);
Route::get('presupuesto/reportes/auxiliar/comprobantes/pdf', [AuxiliarComprobantesController::class, 'pdf']);
Route::get('presupuesto/reportes/auxiliar/comprobantes/excel', [AuxiliarComprobantesController::class, 'excel']);

// Reporte PAC; la URL legacy (la opción del menú) redirige
Route::redirect('ccp-reportepac', 'presupuesto/reportes/ejecuciones/pac');
Route::get('presupuesto/reportes/ejecuciones/pac', [ReportePacController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/pac/opciones', [ReportePacController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/pac/datos', [ReportePacController::class, 'getDatos']);
Route::get('presupuesto/reportes/ejecuciones/pac/pdf', [ReportePacController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/pac/excel', [ReportePacController::class, 'excel']);

// Reporte por fuente de recursos; la URL legacy (la opción del menú) redirige
Route::redirect('ccp-reporteFuentesRecursos', 'presupuesto/reportes/ejecuciones/fuentes');
Route::get('presupuesto/reportes/ejecuciones/fuentes', [ReporteFuentesController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/fuentes/opciones', [ReporteFuentesController::class, 'getOpciones']);
Route::post('presupuesto/reportes/ejecuciones/fuentes/datos', [ReporteFuentesController::class, 'getDatos']);
Route::get('presupuesto/reportes/ejecuciones/fuentes/pdf', [ReporteFuentesController::class, 'pdf']);
Route::get('presupuesto/reportes/ejecuciones/fuentes/excel', [ReporteFuentesController::class, 'excel']);

// Tablero presupuestal; las dos opciones de Graficos redirigen, cada una a su pestaña
Route::redirect('ccp-ejecuPresuIngresosGraf', 'presupuesto/reportes/graficos/tablero?pestana=ingresos');
Route::redirect('ccp-ejecucionpresupuestal-inv-graf', 'presupuesto/reportes/graficos/tablero?pestana=gastos');
Route::get('presupuesto/reportes/graficos/tablero', [TableroPresupuestalController::class, 'tablero']);
Route::post('presupuesto/reportes/graficos/tablero/opciones', [TableroPresupuestalController::class, 'getOpciones']);
Route::post('presupuesto/reportes/graficos/tablero/datos', [TableroPresupuestalController::class, 'getDatos']);
Route::post('presupuesto/reportes/graficos/tablero/historico', [TableroPresupuestalController::class, 'getHistorico']);

// Valor de RP por rubros; la URL legacy (la opción del menú) redirige
Route::redirect('ccp-saldoscuentasejecucion', 'presupuesto/reportes/ejecuciones/valor-rp-rubros');
Route::get('presupuesto/reportes/ejecuciones/valor-rp-rubros', [ValorRpRubrosController::class, 'reporte']);
Route::post('presupuesto/reportes/ejecuciones/valor-rp-rubros/datos', [ValorRpRubrosController::class, 'getDatos']);
Route::get('presupuesto/reportes/ejecuciones/valor-rp-rubros/excel', [ValorRpRubrosController::class, 'excel']);

//Otros reportes
Route::get('presupuesto/reportes/otros/consolidado-rp', [ConsolidadoRpController::class, 'reporte']);
Route::post('presupuesto/reportes/otros/consolidado-rp/opciones', [ConsolidadoRpController::class, 'getOpciones']);
Route::post('presupuesto/reportes/otros/consolidado-rp/datos', [ConsolidadoRpController::class, 'getDatos']);
Route::get('presupuesto/reportes/otros/consolidado-rp/pdf', [ConsolidadoRpController::class, 'pdf']);
Route::get('presupuesto/reportes/otros/consolidado-rp/excel', [ConsolidadoRpController::class, 'excel']);
Route::get('presupuesto/reportes/otros/consolidado-cdp', [ConsolidadoCdpController::class, 'reporte']);
Route::post('presupuesto/reportes/otros/consolidado-cdp/opciones', [ConsolidadoCdpController::class, 'getOpciones']);
Route::post('presupuesto/reportes/otros/consolidado-cdp/datos', [ConsolidadoCdpController::class, 'getDatos']);
Route::get('presupuesto/reportes/otros/consolidado-cdp/pdf', [ConsolidadoCdpController::class, 'pdf']);
Route::get('presupuesto/reportes/otros/consolidado-cdp/excel', [ConsolidadoCdpController::class, 'excel']);
// Los saldos de los RP. Reemplaza ccp-saldosrp
Route::redirect('ccp-saldosrp', 'presupuesto/reportes/otros/saldos-rp');
Route::get('presupuesto/reportes/otros/saldos-rp', [SaldosRpController::class, 'reporte']);
Route::post('presupuesto/reportes/otros/saldos-rp/datos', [SaldosRpController::class, 'getDatos']);
Route::get('presupuesto/reportes/otros/saldos-rp/excel', [SaldosRpController::class, 'excel']);

//comparar Nomina - CDP - RP - Egresos

//Certificados de contratos por tercero
Route::get('presupuesto/herramientas/certificado-contratos-tercero/buscar', [CertificadoContratosTerceroController::class, 'buscar']);
Route::post('presupuesto/herramientas/certificado-contratos-tercero/getReporte', [CertificadoContratosTerceroController::class, 'getReporte']);
Route::post('presupuesto/herramientas/certificado-contratos-tercero/getTerceros', [CertificadoContratosTerceroController::class, 'getTerceros']);
Route::post('presupuesto/herramientas/certificado-contratos-tercero/guardarFunciones', [CertificadoContratosTerceroController::class, 'guardarFunciones']);
Route::post('presupuesto/herramientas/certificado-contratos-tercero/pdf', [CertificadoContratosTerceroController::class, 'pdf']);

// Presupuesto > Herramientas > Revisión recaudo vs presupuesto
Route::get('presupuesto/herramientas/revision-recaudo/ver', [RevisionRecaudoController::class, 'ver']);
Route::post('presupuesto/herramientas/revision-recaudo/getReporte', [RevisionRecaudoController::class, 'getReporte']);
Route::post('presupuesto/herramientas/revision-recaudo/excel', [RevisionRecaudoController::class, 'excel']);
