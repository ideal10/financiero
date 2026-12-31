<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Routing;

use App\Foundation\Application;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Controller;
use App\Http\Kernel;
use App\Http\Routing\Fallback;
use Illuminate\Routing\RedirectController;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Holds the router (routes/ plus the fallback) to what the legacy router did
 * with every known URL: tests/fixtures/routing/legacy-resolution.php was
 * recorded from Librerias/core/Router.php before it was removed (the named
 * routes, every controller method as an automatic URL, the menu options and
 * the URLs written in assets/js). Nothing is dispatched.
 *
 * Where a URL reaches a controller now and did before, the class, the method,
 * the arguments (the old `$params` comma string, now one argument per URL
 * segment) and the menu option left in `$_SESSION['permisos']` must be the
 * same. Every other difference must be one of the quirks the Laravel-style
 * router fixed on purpose (see differenceCategory()); an unexplained one fails.
 */
final class RoutingTest extends TestCase
{
    /**
     * Helper classes that lived in Controladores/ but are not controllers: the
     * legacy router instantiated them for a URL naming them and failed with a
     * fatal error. URLs recorded as `class-missing` (a file declaring another
     * class, so `new` failed) are skipped for the same reason.
     */
    /**
     * Menu options whose path changed (the option opens another page, or its
     * legacy page was deleted): their screens run under the new path.
     */
    private const array RENAMED_OPTIONS = [
        'ccp-gestioncdp' => 'presupuesto/procesos/cdp/menu',
        'ccp-visualizarclasificadorpresupuestal' => 'presupuesto/herramientas/clasificadores/menu',
        'cont-auxiliarescontabilidad' => 'contabilidad/reportes/auxiliares/menu',
        'cont-balancepruebanicsp' => 'contabilidad/reportes/balance-prueba',
        'cont-buscaconciliacion' => 'contabilidad/reportes/informe-conciliacion',
        'cont-cierrecostos' => 'contabilidad/procesos/cierre-costos',
        'cont-cierrepredial' => 'contabilidad/procesos/cierre-predial',
        'cont-cierreresultados' => 'contabilidad/procesos/cierre-resultados',
        'cont-conciliacionNuevo' => 'contabilidad/procesos/conciliacion-bancaria',
        'cont-contraloriadpto' => 'informes/contabilidad/informes-contraloria',
        'cont-estadocomprobantes' => 'contabilidad/herramientas/estado-comprobantes/menu',
        'cont-gestioninformecgr' => 'informes/contabilidad/saldos-movimientos-chip',
        'cont-gestioninformecgr.php' => 'informes/contabilidad/saldos-movimientos-chip',
        'cont-importacuentas' => 'informes/contabilidad/saldos-movimientos-chip/importar-cuentas',
        'cont-librosoficiales' => 'contabilidad/reportes/libros-oficiales/menu',
        'cont-nivelcuentas' => 'contabilidad/herramientas/nivel-cuentas',
        'cont-parametrosexogena' => 'informes/contabilidad/informacion-exogena',
        'cont-programacioncontable' => 'parametrizacion/contabilidad/programacion-contable/menu',
        'gestion-humana/procesos/contratos/menu' => 'gestion-humana/procesos/contratos/contratos-laborales/buscar',
        'parametrizacion/presupuesto/parametros/menu' => 'parametrizacion/presupuesto/parametros/rubro',
        'planeacion/procesos/certificado-proyecto/buscar' => 'planeacion/procesos/certificado-proyecto/crear',
        'planeacion/procesos/solicitud-proyecto/buscar' => 'planeacion/procesos/solicitud-proyecto/crear',
        'plan-acradicacionbuscar' => 'mipg/procesos/atencion-ciudadano/buscar',
        'plan-creaSolicitudCdp' => 'presupuesto/procesos/solicitud-cdp/crear',
        'plan-informacionbuscar' => 'mipg/procesos/publicaciones/buscar',
        'teso-certificados' => 'tesoreria/herramientas/certificados-retencion/crear',
        'teso-formatoexogena' => 'informes/contabilidad/exogena-tesoreria/documento-origen',
        'teso-gestionexogena' => 'informes/contabilidad/exogena-tesoreria',
        'teso-notificacion-embargo-crear' => 'tesoreria/herramientas/embargos/crear',
        'teso-relacionCuentasBancariosFuentesCCPET' => 'tesoreria/herramientas/fuentes-bancos',
        'teso-informestesoreria' => 'tesoreria/informes/tesoreria',
        'teso-ingresoBienesServicios' => 'tesoreria/recaudos/bienes-servicios/crear',
        'teso-liquidabienesservicios' => 'tesoreria/liquidaciones/bienes-servicios/crear',
        'teso-menuIngresos' => 'tesoreria/ingresos/menu',
        'teso-modificabancos' => 'tesoreria/cambio-banco/menu',
        'teso-parametrosteso' => 'parametrizacion/tesoreria/parametros',
        'teso-recibocaja' => 'tesoreria/recaudos/recibos-caja/crear',
        'teso-sinidentificar' => 'tesoreria/recaudos/por-clasificar/crear',
        'teso-traslados' => 'tesoreria/traslados/bancos/crear',
        'tesoreria/ingresos/otros-recaudos/buscar' => 'tesoreria/ingresos/otros-recaudos/crear',
        'tesoreria/liquidaciones/ingresos-internos/buscar' => 'tesoreria/liquidaciones/ingresos-internos/crear',
        'tesoreria/liquidaciones/transferencia/buscar' => 'tesoreria/liquidaciones/transferencia/crear',
        'tesoreria/pagos/obligaciones/buscar' => 'tesoreria/pagos/obligaciones/crear',
        'tesoreria/pagos/terceros/buscar' => 'tesoreria/pagos/terceros/crear',
        'tesoreria/recaudos/ingresos-internos/buscar' => 'tesoreria/recaudos/ingresos-internos/crear',
        'tesoreria/recaudos/transferencia/buscar' => 'tesoreria/recaudos/transferencia/crear',
        'tesoreria/traslados/consignaciones/buscar' => 'tesoreria/traslados/consignaciones/crear',
    ];

    private const array NOT_CONTROLLERS = [
        'Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasFiltro.php',
        'Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasOrdenar.php',
        'Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasReporte.php',
        'Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasUtiles.php',
    ];

    /**
     * URL de páginas legacy borradas que ahora redirigen a la ruta de la
     * pantalla reescrita: URL => destino. La opción del menú conserva la URL
     * vieja y llega por la redirección, como plan-creaSolicitudCdp.
     */
    private const array MOVED = [
        'parametrizacion/presupuesto/parametros/menu' => 'parametrizacion/presupuesto/parametros/rubro',
        'parametrizacion/presupuesto/parametros/menu/' => 'parametrizacion/presupuesto/parametros/rubro',
        'Parametrizacion/Presupuesto/Parametros/menu' => 'parametrizacion/presupuesto/parametros/rubro',
        'PARAMETRIZACION/PRESUPUESTO/PARAMETROS/MENU' => 'parametrizacion/presupuesto/parametros/rubro',
        'ccpet-reporteContratos' => 'contratacion/reportes/contratos/buscar',
        'informes/contratacion/contratos' => 'contratacion/reportes/contratos/buscar',
        'ccp-capturapresupuestoinicial' => 'presupuesto/procesos/presupuesto-inicial/menu',
        'ccp-ejecucionpresupuestal-vue' => 'presupuesto/reportes/ejecuciones/gastos-general',
        'ccp-ejecucionpresupuestal-inv' => 'presupuesto/reportes/ejecuciones/inversion',
        'ccp-ejecucionpresupuestalcuipo' => 'presupuesto/reportes/ejecuciones/cuipo',
        'ccp-ejecuPresuIngresos' => 'presupuesto/reportes/ejecuciones/ingresos-general',
        'ccp-ejecuPresuGastos' => 'presupuesto/reportes/ejecuciones/gastos-cpc',
        'ccp-reporteFuentesRecursos' => 'presupuesto/reportes/ejecuciones/fuentes',
        'ccp-saldoscuentasejecucion' => 'presupuesto/reportes/ejecuciones/valor-rp-rubros',
        'ccp-reportepac' => 'presupuesto/reportes/ejecuciones/pac',
        'ccp-saldosrp' => 'presupuesto/reportes/otros/saldos-rp',
        'ccp-ejecuPresuIngresosGraf' => 'presupuesto/reportes/graficos/tablero?pestana=ingresos',
        'ccp-ejecucionpresupuestal-inv-graf' => 'presupuesto/reportes/graficos/tablero?pestana=gastos',
        'ccp-adicion' => 'presupuesto/procesos/modificacion-programacion-presupuestal/crear',
        'ccp-adicion.php' => 'presupuesto/procesos/modificacion-programacion-presupuestal/crear',
        'ccp-reduccion-vue' => 'presupuesto/procesos/modificacion-programacion-presupuestal/crear',
        'ccp-traslados-vue' => 'presupuesto/procesos/modificacion-programacion-presupuestal/crear',
    ];

    /**
     * Controladores borrados con sus pantallas: todas sus URL llegan a la que las reemplazó.
     */
    private const array REPLACED = [
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Validar\\ValidarController' => 'gestion-humana/procesos/nomina/planilla/buscar',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Retroactivos\\RetroactivosController' => 'gestion-humana/procesos/nomina/pagos/crear?tipo=retroactivo',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Contratos\\ContratosMenuController' => 'gestion-humana/procesos/contratos/contratos-laborales/buscar',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Contratos\\ContratosNovedades\\ContratosNovedadesController' => 'gestion-humana/procesos/contratos/contratos-laborales/buscar',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Contratos\\MotivosRetiro\\MotivosRetiroController' => 'gestion-humana/procesos/contratos/contratos-laborales/buscar',
    ];

    /**
     * Pantallas reescritas en un controlador nuevo: la URL llega ahora a la
     * clase y al método nuevos, con la misma opción de menú y los mismos
     * argumentos. Clase::método antes => Clase::método ahora.
     */
    private const array REWRITTEN = [
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Solicitud\\SolicitudController::buscar' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Solicitudes\\SolicitudesController::buscar',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Solicitud\\SolicitudController::crear' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Solicitudes\\SolicitudesController::crear',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Solicitud\\SolicitudController::ver' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Solicitudes\\SolicitudesController::ver',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Aprobar\\AprobarController::buscar' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Aprobaciones\\AprobacionesController::buscar',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Aprobar\\AprobarController::crear' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Aprobaciones\\AprobacionesController::crear',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Aprobar\\AprobarController::ver' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Aprobaciones\\AprobacionesController::ver',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Liquidacion\\LiquidacionController::buscarplanilla' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Planillas\\PlanillasController::buscar',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Liquidacion\\LiquidacionController::crearplanilla' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Planillas\\PlanillasController::crear',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Liquidacion\\LiquidacionController::verplanilla' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Planillas\\PlanillasController::ver',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Liquidacion\\LiquidacionController::buscar' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Pagos\\PagosController::buscar',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Liquidacion\\LiquidacionController::crear' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Pagos\\PagosController::crear',
        'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Liquidacion\\LiquidacionController::ver' => 'App\\Http\\Controllers\\GestionHumana\\Procesos\\Nomina\\Pagos\\PagosController::ver',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\RegistroPresupuestalController::crearnomina' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\RegistroPresupuestal\\RpNominaController::crear',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\Cdp\\CdpNomina\\CdpNominaController::crear' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\Cdp\\CdpNominaController::crear',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativoController::crear' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativo\\ActoAdministrativoController::crear',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativoController::ver' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativo\\ActoAdministrativoController::ver',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativoController::buscar' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativo\\ActoAdministrativoController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionesController::crear' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionPresupuestal\\ModificacionPresupuestalController::crear',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionesController::buscar' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionPresupuestal\\ModificacionPresupuestalController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionesController::pdf' => ['App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionPresupuestal\\ModificacionPresupuestalController::pdf', 'App\\Http\\Controllers\\Planeacion\\Procesos\\ModificacionProyectoController::pdf'],
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionesController::excel' => ['App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionPresupuestal\\ModificacionPresupuestalController::excel', 'App\\Http\\Controllers\\Planeacion\\Procesos\\ModificacionProyectoController::excel'],
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativoController::crearacto' => 'App\\Http\\Controllers\\Planeacion\\Procesos\\ActoAdministrativoController::crear',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativoController::veracto' => 'App\\Http\\Controllers\\Planeacion\\Procesos\\ActoAdministrativoController::ver',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ActoAdministrativoController::buscaracto' => 'App\\Http\\Controllers\\Planeacion\\Procesos\\ActoAdministrativoController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionesController::crearmodificacion' => 'App\\Http\\Controllers\\Planeacion\\Procesos\\ModificacionProyectoController::crear',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\ModificacionesController::buscarmodificacion' => 'App\\Http\\Controllers\\Planeacion\\Procesos\\ModificacionProyectoController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\CrearRubrosController::crear' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\CreacionRubros\\CreacionRubrosController::crear',
        'App\\Http\\Controllers\\Presupuesto\\Herramientas\\SeleccionCuentasGastosController::buscar' => 'App\\Http\\Controllers\\Presupuesto\\Herramientas\\SeleccionCuentas\\SeleccionCuentasGastosController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Herramientas\\SeleccionCuentasIngresosController::buscar' => 'App\\Http\\Controllers\\Presupuesto\\Herramientas\\SeleccionCuentas\\SeleccionCuentasIngresosController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\IngresosInicialController::buscar' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\PresupuestoInicial\\IngresosInicialController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\GastosInicialController::buscar' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\PresupuestoInicial\\GastosInicialController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Procesos\\InversionInicialController::buscar' => 'App\\Http\\Controllers\\Presupuesto\\Procesos\\PresupuestoInicial\\InversionInicialController::buscar',
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Detalle\\AuxiliarController::gastos' => 'App\\Http\\Controllers\\Presupuesto\\Reportes\\Detalle\\AuxiliarGastosController::reporte',
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Detalle\\AuxiliarController::ingresos' => 'App\\Http\\Controllers\\Presupuesto\\Reportes\\Detalle\\AuxiliarIngresosController::reporte',
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Ejecuciones\\EjecucionGastosPttoController::reporte' => 'App\\Http\\Controllers\\Presupuesto\\Reportes\\Ejecuciones\\EjecucionGastosDependenciaController::reporte',
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Ejecuciones\\EjecucionIngresosPttoController::reporte' => 'App\\Http\\Controllers\\Presupuesto\\Reportes\\Ejecuciones\\EjecucionIngresosDependenciaController::reporte',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::buscartransferencia' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoTransferenciaController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::creartransferencia' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoTransferenciaController::crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::vertransferencia' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoTransferenciaController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::exceltransferencia' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoTransferenciaController::excel',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::pdf' => ['App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoTransferenciaController::pdf', 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoIngresosInternosController::pdf'],
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoIngresosInternosController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::crear' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoIngresosInternosController::crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudoIngresosInternosController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::buscarreflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarRecaudoIngresosInternosController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::verreflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarRecaudoIngresosInternosController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::buscartransferenciareflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarRecaudoTransferenciaController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::vertransferenciareflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarRecaudoTransferenciaController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::buscartransferencia' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionTransferenciaController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::creartransferencia' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionTransferenciaController::crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::vertransferencia' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionTransferenciaController::ver',
        // La ruta del PDF era de las dos liquidaciones; cada una tiene ahora su controlador.
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionOtrosTributosController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::crear' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionOtrosTributosController::crear',
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionOtrosTributosController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::pdf' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionOtrosTributosController::pdf',
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::facturapdf' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionOtrosTributosController::facturapdf',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::pdf' => ['App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionTransferenciaController::pdf', 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionIngresosInternosController::pdf'],
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionIngresosInternosController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::crear' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionIngresosInternosController::crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionIngresosInternosController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::buscarreflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarLiquidacionIngresosInternosController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::verreflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarLiquidacionIngresosInternosController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::buscartransferenciareflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarLiquidacionTransferenciaController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::vertransferenciareflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarLiquidacionTransferenciaController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\PagoTerceros\\PagoTercerosController::buscarreflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarPagoTercerosController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\PagoTerceros\\PagoTercerosController::verreflejar' => 'App\\Http\\Controllers\\Contabilidad\\Herramientas\\Reflejar\\ReflejarPagoTercerosController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\Obligaciones\\ObligacionesController::crear' => 'App\\Http\\Controllers\\Tesoreria\\Pagos\\ObligacionesController::crear',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\Obligaciones\\ObligacionesController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Pagos\\ObligacionesController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\Obligaciones\\ObligacionesController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Pagos\\ObligacionesController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\Obligaciones\\ObligacionesController::pdf' => 'App\\Http\\Controllers\\Tesoreria\\Pagos\\ObligacionesController::pdf',
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Otros\\ConsolidadoCdpController::reporte' => 'App\\Http\\Controllers\\Presupuesto\\Reportes\\Otros\\ConsolidadoCdpController::reporte',
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Otros\\ConsolidadoRpController::reporte' => 'App\\Http\\Controllers\\Presupuesto\\Reportes\\Otros\\ConsolidadoRpController::reporte',
        'App\\Http\\Controllers\\Contabilidad\\Reportes\\MovimientosPeriodoController::reporte' => 'App\\Http\\Controllers\\Contabilidad\\Reportes\\MovimientosPeriodoController::reporte',
        // El mismo controlador: antes sin ruta propia (URL automática), ahora en routes/tesoreria.php.
        'App\\Http\\Controllers\\Tesoreria\\Traslados\\ConsignacionesController::crear' => 'App\\Http\\Controllers\\Tesoreria\\Traslados\\ConsignacionesController::crear',
        'App\\Http\\Controllers\\Tesoreria\\Traslados\\ConsignacionesController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Traslados\\ConsignacionesController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Traslados\\ConsignacionesController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Traslados\\ConsignacionesController::ver',
        // Cambio de banco: un solo controlador para todos los documentos (ver ADDED_ARGUMENT).
        'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoMenuController::menu' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::menu',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\CambioBancoEgresoController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\CambioBancoEgresoController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\CambioBancoEgresoNominaController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\CambioBancoEgresoNominaController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoReciboController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoReciboController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoRecaudoTransferenciaController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoRecaudoTransferenciaController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::ver',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoIngresoInternoController::buscar' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::buscar',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoIngresoInternoController::ver' => 'App\\Http\\Controllers\\Tesoreria\\Herramientas\\CambioBancoController::ver',
        'App\\Http\\Controllers\\Parametrizacion\\Contabilidad\\EstadosFinancierosController::situacionfinanciera' => 'App\\Http\\Controllers\\Parametrizacion\\Contabilidad\\EstadosFinancierosController::ver',
        'App\\Http\\Controllers\\Parametrizacion\\Contabilidad\\EstadosFinancierosController::resultados' => 'App\\Http\\Controllers\\Parametrizacion\\Contabilidad\\EstadosFinancierosController::ver',
    ];

    /**
     * De las pantallas reescritas, las que ahora reciben de primero la parte de
     * la ruta que las distingue: clase o clase::método antes => ese argumento.
     */
    private const array ADDED_ARGUMENT = [
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\CambioBancoEgresoController' => 'egresos',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\CambioBancoEgresoNominaController' => 'egresos-nomina',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoReciboController' => 'recibos-caja',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoRecaudoTransferenciaController' => 'recaudos-transferencia',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\CambioBancoIngresoInternoController' => 'ingresos-internos',
        'App\\Http\\Controllers\\Parametrizacion\\Contabilidad\\EstadosFinancierosController::situacionfinanciera' => 'situacion-financiera',
        'App\\Http\\Controllers\\Parametrizacion\\Contabilidad\\EstadosFinancierosController::resultados' => 'resultados',
    ];

    /**
     * Pantallas reescritas que ahora corren con otra opción de menú, porque
     * la legacy usaba la de otra pantalla: Clase::método antes => opción
     * ahora. El auxiliar de ingresos tomaba los permisos del de gastos; la
     * ejecución de gastos por dependencia, los de la ejecución de ingresos; el
     * reporte de compromisos, los del de disponibilidades; los movimientos por
     * periodo, los de los estados financieros.
     */
    private const array REWRITTEN_OPTIONS = [
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Detalle\\AuxiliarController::ingresos' => 'presupuesto/reportes/auxiliar/ingresos',
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Ejecuciones\\EjecucionGastosPttoController::reporte' => 'presupuesto/reportes/ejecuciones/gastos',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::buscartransferencia' => 'tesoreria/recaudos/transferencia/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::creartransferencia' => 'tesoreria/recaudos/transferencia/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::vertransferencia' => 'tesoreria/recaudos/transferencia/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::exceltransferencia' => 'tesoreria/recaudos/transferencia/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::pdf' => ['tesoreria/recaudos/transferencia/crear', 'tesoreria/recaudos/ingresos-internos/crear'],
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::buscar' => 'tesoreria/recaudos/ingresos-internos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::crear' => 'tesoreria/recaudos/ingresos-internos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\RecaudosController::ver' => 'tesoreria/recaudos/ingresos-internos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::buscartransferencia' => 'tesoreria/liquidaciones/transferencia/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::creartransferencia' => 'tesoreria/liquidaciones/transferencia/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::vertransferencia' => 'tesoreria/liquidaciones/transferencia/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::buscar' => 'tesoreria/liquidaciones/ingresos-internos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::crear' => 'tesoreria/liquidaciones/ingresos-internos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::ver' => 'tesoreria/liquidaciones/ingresos-internos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Recaudos\\LiquidacionesController::pdf' => ['tesoreria/liquidaciones/transferencia/crear', 'tesoreria/liquidaciones/ingresos-internos/crear'],
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::buscar' => 'tesoreria/ingresos/otros-recaudos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::crear' => 'tesoreria/ingresos/otros-recaudos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::ver' => 'tesoreria/ingresos/otros-recaudos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::pdf' => 'tesoreria/ingresos/otros-recaudos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Ingresos\\OtrosRecaudosController::facturapdf' => 'tesoreria/ingresos/otros-recaudos/crear',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\Obligaciones\\ObligacionesController::crear' => 'tesoreria/pagos/obligaciones/crear',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\Obligaciones\\ObligacionesController::buscar' => 'tesoreria/pagos/obligaciones/crear',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\Obligaciones\\ObligacionesController::ver' => 'tesoreria/pagos/obligaciones/crear',
        'App\\Http\\Controllers\\Tesoreria\\Pagos\\Obligaciones\\ObligacionesController::pdf' => 'tesoreria/pagos/obligaciones/crear',
        'App\\Http\\Controllers\\Presupuesto\\Reportes\\Otros\\ConsolidadoRpController::reporte' => 'presupuesto/reportes/otros/consolidado-rp',
        'App\\Http\\Controllers\\Contabilidad\\Reportes\\MovimientosPeriodoController::reporte' => 'contabilidad/reportes/auxiliares/menu',
        // La revisa el controlador, sin el middleware `menu:` (PantallaNominaController).
        'App\\Http\\Controllers\\Parametrizacion\\Contabilidad\\EstadosFinancierosController::situacionfinanciera' => [null],
        'App\\Http\\Controllers\\Parametrizacion\\Contabilidad\\EstadosFinancierosController::resultados' => [null],
    ];

    #[RunInSeparateProcess]
    public function test_every_recorded_url_resolves_as_before_or_differs_by_a_fixed_quirk(): void
    {
        $root = dirname(__DIR__, 4);
        chdir($root);
        require_once $root.'/Librerias/core/Autoload.php';
        if (! defined('BASE_URL')) {
            define('BASE_URL', $root);
        }

        $fixture = require $root.'/tests/fixtures/routing/legacy-resolution.php';
        $permissions = [];
        foreach ($fixture['permissions'] as $key) {
            $permissions[$key] = ['ruta' => $key];
        }

        $app = Application::configure($root);
        $router = $app->make('router');
        $fallback = $app->make(Fallback::class);
        $unexplained = [];
        $categories = [];

        foreach ($fixture['urls'] as $url => $expected) {
            $url = (string) $url;
            if ($expected['outcome'] === 'class-missing'
                || (isset($expected['file']) && in_array($expected['file'], self::NOT_CONTROLLERS, true))) {
                continue;
            }

            $actual = $this->resolve($router, $fallback, $url, $permissions);
            $before = $this->comparable($expected);
            if ($actual === $before) {
                continue;
            }
            // The same action, now under the controller's menu option where the
            // old prefix match found none (and kept the previous request's).
            if ($before['outcome'] === 'controller' && $before['permisos'] === null && $actual['outcome'] === 'controller'
                && array_diff_key($actual, ['permisos' => 0]) === array_diff_key($before, ['permisos' => 0])) {
                $categories['menu option named where none resolved'] = ($categories['menu option named where none resolved'] ?? 0) + 1;

                continue;
            }
            $withoutSlash = str_ends_with($url, '/') ? $this->resolve($router, $fallback, rtrim($url, '/'), $permissions) : null;
            $category = $this->differenceCategory($url, $before, $actual, $withoutSlash);
            if ($category === null) {
                $unexplained[$url] = ['before' => $before, 'now' => $actual];

                continue;
            }
            $categories[$category] = ($categories[$category] ?? 0) + 1;
        }

        if (getenv('ROUTING_REPORT')) {
            file_put_contents((string) getenv('ROUTING_REPORT'), json_encode(['categories' => $categories, 'unexplained' => $unexplained], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
        $this->assertSame([], array_slice($unexplained, 0, 25, true), count($unexplained).' URLs resolve differently for no known reason');
    }

    /**
     * Why a URL resolves differently now, or null when no fixed quirk
     * explains it.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $now
     * @param  array<string, mixed>|null  $withoutSlash  how the URL resolves without its trailing slash
     */
    private function differenceCategory(string $url, array $before, array $now, ?array $withoutSlash): ?string
    {
        $wentHome = $now['outcome'] === 'home';
        $sameTarget = $now['outcome'] === 'controller' && $before['outcome'] === 'controller'
            && $now['class'] === $before['class'] && $now['method'] === $before['method'];

        $viaFallback = $before['outcome'] === 'controller' && $before['named']
            && $now['outcome'] === 'controller' && ! $now['named'] && $now['class'] === $before['class']
            && ($before['permisos'] === null || in_array($now['permisos'], [$before['permisos'], self::RENAMED_OPTIONS[$before['permisos']] ?? null], true));

        $rewritten = $before['outcome'] === 'controller' && $now['outcome'] === 'controller'
            && in_array($now['class'].'::'.$now['method'], (array) (self::REWRITTEN[$before['class'].'::'.$before['method']] ?? []), true)
            && array_map(strtolower(...), $now['args']) === [...(array) (self::ADDED_ARGUMENT[$before['class'].'::'.$before['method']] ?? self::ADDED_ARGUMENT[$before['class']] ?? []), ...$before['args']]
            && (in_array($now['permisos'], (array) (self::REWRITTEN_OPTIONS[$before['class'].'::'.$before['method']] ?? $before['permisos']), true) || $before['permisos'] === null);

        return match (true) {
            // Una página legacy borrada redirige a su pantalla reescrita (ver MOVED).
            $now['outcome'] === 'redirect' && (self::MOVED[$url] ?? null) === $now['redirect'] => 'legacy page redirects to its rewritten screen',
            $now['outcome'] === 'redirect' && $before['outcome'] === 'controller' && (self::REPLACED[$before['class']] ?? null) === $now['redirect'] => 'deleted screens redirect to the one that replaced them',
            // Una pantalla reescrita en un controlador nuevo (ver REWRITTEN); si antes
            // no resolvía opción de menú, ahora nombra la del controlador.
            $rewritten => 'screen rewritten in a new controller',
            // `…/crear/` with a trailing slash resolved apart from `…/crear`.
            $withoutSlash !== null && $now === $withoutSlash => 'trailing slash is ignored',
            // The same action under the renamed path of its menu option.
            $sameTarget && $now['args'] === $before['args'] && $now['named'] === $before['named']
                && (self::RENAMED_OPTIONS[$before['permisos'] ?? ''] ?? null) === $now['permisos'] => 'menu option renamed',
            // A parameter in capitals, with a comma or equal to 0 did not match.
            $before['outcome'] === 'home' && $now['outcome'] === 'controller' && $now['named'] => 'parameter now matches',
            // A missing method redirected to `<method>.php` or showed error 3;
            // a base/Illuminate/private method was callable from the fallback;
            // the class name stood in for a missing method.
            $wentHome && in_array($before['outcome'], ['error3', 'redirect-php'], true) => 'missing method goes home',
            $wentHome && $before['outcome'] === 'controller' && ! $before['named'] => 'method not callable from a URL goes home',
            // Extra segments after a route's parameters were dropped silently;
            // now the route does not match. Where the path names the
            // controller, the fallback serves it: the same action (menu
            // option from the controller's middleware), or the method the
            // segment names (`auditoria/pdf` ran index('pdf')).
            $viaFallback && $now['method'] === $before['method'] && $now['args'] === $before['args'] => 'extra segments reach the same action',
            $viaFallback && $now['method'] === strtolower((string) ($before['args'][0] ?? '')) && $now['args'] === array_slice($before['args'], 1) => 'extra segment names the method',
            $wentHome && in_array($before['outcome'], ['controller', 'redirect'], true) && ($before['named'] ?? true) => 'extra segments go home',
            // Routes to controllers that do not exist (error 2).
            $wentHome && $before['outcome'] === 'error2' => 'route to a missing controller removed',
            // Helper classes with no controller base were instantiated.
            $wentHome && $before['outcome'] === 'constructor' => 'non-controller class goes home',
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function comparable(array $entry): array
    {
        return match ($entry['outcome']) {
            'controller' => [
                'outcome' => 'controller',
                'class' => self::classOf($entry['file']),
                'method' => strtolower($entry['method']),
                'args' => is_array($entry['params']) || $entry['params'] === '' ? [] : explode(',', $entry['params']),
                'permisos' => $entry['permisos'],
                'named' => ! str_ends_with($entry['permission_route'], '//'),
            ],
            'redirect', 'redirect-php' => ['outcome' => $entry['outcome'], 'redirect' => $entry['redirect']],
            'constructor' => ['outcome' => 'constructor'],
            default => ['outcome' => $entry['outcome']],
        };
    }

    /**
     * @param  array<string, array{ruta: string}>  $permissions
     * @return array<string, mixed>
     */
    private function resolve(Router $router, Fallback $fallback, string $url, array $permissions): array
    {
        $request = Kernel::request($url);
        $route = $router->getRoutes()->match($request);

        if ($route->isFallback) {
            $target = $fallback->resolve($url);
            if ($target === null) {
                return ['outcome' => is_static_asset_path($url) ? 'asset404' : 'home'];
            }
            [$class, $method, $args] = $target;
        } else {
            $action = $route->getAction('uses');
            if (is_string($action) && str_starts_with(ltrim($action, '\\'), RedirectController::class)) {
                return ['outcome' => 'redirect', 'redirect' => $route->defaults['destination']];
            }
            if ($action === LogoutController::class) {
                return ['outcome' => 'constructor'];
            }
            [$class, $method] = explode('@', $action);
            $route->bind($request);
            $args = array_map('strval', array_values($route->parametersWithoutNulls()));
        }

        if (! is_subclass_of($class, Controller::class)) {
            return ['outcome' => 'constructor'];
        }

        return [
            'outcome' => 'controller',
            'class' => $class,
            'method' => strtolower($method),
            'args' => $args,
            'permisos' => $this->menuOption($route, $class, $method),
            'named' => ! $route->isFallback,
        ];
    }

    /**
     * The menu option the request runs under: the controller's `menu:`
     * middleware for the method (it runs after the route's), else the route's.
     * Read from the source, so no legacy constructor runs.
     */
    private function menuOption(Route $route, string $class, string $method): ?string
    {
        for ($current = $class; is_subclass_of($current, Controller::class); $current = get_parent_class($current)) {
            $source = (string) file_get_contents((string) (new \ReflectionClass($current))->getFileName());
            preg_match_all('/\$this->middleware\(\'menu:([^\']+)\'\)(?:->only\(\[([^\]]*)\]\))?;/', $source, $matches, PREG_SET_ORDER);
            if ($matches === []) {
                continue;
            }
            $option = null;
            foreach ($matches as $match) {
                $only = isset($match[2]) ? array_map(fn (string $m) => strtolower(trim($m, " '")), explode(',', $match[2])) : null;
                if ($only === null || in_array(strtolower($method), $only, true)) {
                    $option = $match[1];
                }
            }
            if ($option !== null) {
                return $option;
            }

            break;
        }
        foreach ($route->middleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'menu:')) {
                return substr($middleware, 5);
            }
        }

        return null;
    }

    private static function classOf(string $legacyFile): string
    {
        $relative = substr($legacyFile, strlen('Controladores/'), -4);

        return 'App\\Http\\Controllers\\'.str_replace('/', '\\', $relative).'Controller';
    }
}
