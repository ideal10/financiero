<?php
    /* Recursos */

    //Catalogo de cuentas
    $router->setRoute("contabilidad/recursos/catalogo-cuentas/buscar/","Contabilidad/Recursos/CatalogoCuentas/buscar");
    $router->setRoute("contabilidad/recursos/catalogo-cuentas/crear/","Contabilidad/Recursos/CatalogoCuentas/crear");
    $router->setRoute("contabilidad/recursos/catalogo-cuentas/ver/","Contabilidad/Recursos/CatalogoCuentas/ver");


    /* Procesos */

    $router->setRoute("contabilidad/procesos/radicar-destino/crear/", "Contabilidad/Procesos/RadicarDestino/crear");
    $router->setRoute("contabilidad/procesos/radicar-destino/buscar/", "Contabilidad/Procesos/RadicarDestino/buscar");
    $router->setRoute("contabilidad/procesos/radicar-destino/ver/", "Contabilidad/Procesos/RadicarDestino/ver");

    //Comprobante
    $router->setRoute("contabilidad/procesos/comprobantes/buscar/","Contabilidad/Procesos/Comprobante/buscar");
    $router->setRoute("contabilidad/procesos/comprobantes/crear/","Contabilidad/Procesos/Comprobante/crear");

    //Cierre de resultados
    $router->setRoute("contabilidad/procesos/cierre-resultados/","Contabilidad/Procesos/CierreResultados/crear");

    //Cierre de costos
    $router->setRoute("contabilidad/procesos/cierre-costos/","Contabilidad/Procesos/CierreCostos/crear");

    //Cierre predial y bomberil
    $router->setRoute("contabilidad/procesos/cierre-predial/","Contabilidad/Procesos/CierrePredial/crear");

    //Conciliacion bancaria
    $router->setRoute("contabilidad/procesos/conciliacion-bancaria/","Contabilidad/Procesos/ConciliacionBancaria/conciliar");

    /* Reportes */
    $router->setRoute("contabilidad/reportes/auxiliares/menu/","Contabilidad/Reportes/AuxiliaresMenu/menu");
    $router->setRoute("contabilidad/reportes/balance-prueba/","Contabilidad/Reportes/BalancePrueba/reporte");
    $router->setRoute("contabilidad/reportes/auxiliar-cuenta/","Contabilidad/Reportes/AuxiliarCuenta/reporte");
    $router->setRoute("contabilidad/reportes/auxiliar-tercero/","Contabilidad/Reportes/AuxiliarTercero/reporte");
    $router->setRoute("contabilidad/reportes/auxiliar-cuenta-tercero/","Contabilidad/Reportes/AuxiliarCuentaTercero/reporte");
    $router->setRoute("contabilidad/reportes/auxiliar-tercero-cuenta/","Contabilidad/Reportes/AuxiliarTerceroCuenta/reporte");
    $router->setRoute("contabilidad/reportes/movimientos-periodo/","Contabilidad/Reportes/MovimientosPeriodo/reporte");
    $router->setRoute("contabilidad/reportes/auxiliar-cuentas/","Contabilidad/Reportes/AuxiliarCuentas/reporte");
    $router->setRoute("contabilidad/reportes/balance-prueba-terceros/","Contabilidad/Reportes/BalancePruebaTerceros/reporte");
    $router->setRoute("contabilidad/reportes/informe-conciliacion/","Contabilidad/Reportes/InformeConciliacion/reporte");
    $router->setRoute("contabilidad/reportes/libros-oficiales/menu/","Contabilidad/Reportes/LibrosOficiales/menu");
    $router->setRoute("contabilidad/reportes/libro-mayor/","Contabilidad/Reportes/LibroMayor/reporte");
    $router->setRoute("contabilidad/reportes/libro-diario/","Contabilidad/Reportes/LibroDiario/reporte");
    $router->setRoute("contabilidad/reportes/estados-financieros/menu/","Contabilidad/Reportes/EstadosFinancieros/menu");
    $router->setRoute("contabilidad/reportes/estados-financieros/situacion-financiera/","Contabilidad/Reportes/EstadosFinancieros/situacionFinanciera");
    $router->setRoute("contabilidad/reportes/estados-financieros/resultados/","Contabilidad/Reportes/EstadosFinancieros/resultados");

    /* Herramientas */
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/menu/","Contabilidad/Herramientas/EstadoComprobantes/EstadoComprobantesMenu/menu");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/estructura/","Contabilidad/Herramientas/EstadoComprobantes/EstadoComprobantesMenu/estructura");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparacion/","Contabilidad/Herramientas/EstadoComprobantes/EstadoComprobantesMenu/comparacion");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/trazabilidad/","Contabilidad/Herramientas/EstadoComprobantes/EstadoComprobantesMenu/trazabilidad");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/liquidaciones-sin-recaudo/reporte/","Contabilidad/Herramientas/EstadoComprobantes/LiquidacionesSinRecaudo/liquidacionSinRecaudo"); 

    $router->setRoute("contabilidad/herramientas/estado-comprobantes/reporte-predial-recibo-caja/reporte/","Contabilidad/Herramientas/EstadoComprobantes/ReportePredialReciboCaja/reportePredialReciboCaja");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesDescuadrados/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados-centro-costo/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesDescuadradosCentroCosto/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinContabilizacion/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales/","Contabilidad/Herramientas/EstadoComprobantes/RazonabilidadSaldosFinales/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-incompletos/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesIncompletos/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-completos/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesCompletos/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-sin-cuenta/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinCuenta/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-anulados/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesAnulados/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinUtilizar/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/cuentas-no-auxiliares/","Contabilidad/Herramientas/EstadoComprobantes/CuentasNoAuxiliares/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/cuentas-no-existentes/","Contabilidad/Herramientas/EstadoComprobantes/CuentasNoExistentes/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/cabeceras-repetidas/","Contabilidad/Herramientas/EstadoComprobantes/CabecerasRepetidas/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comprobantes-negativos/","Contabilidad/Herramientas/EstadoComprobantes/ComprobantesNegativos/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/variaciones-relativas/","Contabilidad/Herramientas/EstadoComprobantes/VariacionesRelativas/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso/","Contabilidad/Herramientas/EstadoComprobantes/CompararBancoEgreso/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina/","Contabilidad/Herramientas/EstadoComprobantes/CompararBancoEgresoNomina/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-traslados-bancarios/","Contabilidad/Herramientas/EstadoComprobantes/CompararTesoreriaContabilidad/trasladosBancarios");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-recaudo-terceros/","Contabilidad/Herramientas/EstadoComprobantes/CompararTesoreriaContabilidad/recaudoTerceros");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-otros-egresos/","Contabilidad/Herramientas/EstadoComprobantes/CompararTesoreriaContabilidad/otrosEgresos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-ingresos-internos/","Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidad/ingresosInternos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-recaudo-por-clasificar/","Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidad/recaudoPorClasificar");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-recaudo-transferencias/","Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidad/recaudoTransferencias");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-otros-recaudos/","Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidad/otrosRecaudos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-retenciones-ica/","Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidad/retencionesIca");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-recibos-caja/","Contabilidad/Herramientas/EstadoComprobantes/CompararRecibosCajaContabilidad/recibosCaja");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-recaudo-servicios-publicos/","Contabilidad/Herramientas/EstadoComprobantes/CompararRecibosCajaContabilidad/serviciosPublicos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos-internos/","Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidad/liquidacionIngresosInternos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-recaudo-transferencia/","Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidad/liquidacionRecaudoTransferencia");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-hasta-2025/","Contabilidad/Herramientas/EstadoComprobantes/CompararNominaContabilidad/liquidacionNomina");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-2026/","Contabilidad/Herramientas/EstadoComprobantes/CompararNominaContabilidad/liquidacionNomina2026");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-egreso-nomina-2026/","Contabilidad/Herramientas/EstadoComprobantes/CompararNominaContabilidad/egresoNomina2026");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-retenciones/","Contabilidad/Herramientas/EstadoComprobantes/CompararRetencionesContabilidad/reporte");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos/","Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigen/liquidacionIngresos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos-recibos/","Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigen/liquidacionIngresosRecibos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-obligacion-egresos/","Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigen/obligacionEgresos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-egresos-obligacion/","Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigen/egresosObligacion");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos-hasta-2025/","Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigen/nominaEgresosHasta2025");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos/","Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigen/nominaEgresos");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/trazabilidad-radicados/","Contabilidad/Herramientas/EstadoComprobantes/TrazabilidadAlmacen/radicados");
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/trazabilidad-entradas-almacen/","Contabilidad/Herramientas/EstadoComprobantes/TrazabilidadAlmacen/entradas");

    $router->setRoute("contabilidad/herramientas/nivel-cuentas/","Contabilidad/Herramientas/NivelCuentas/editar");

    /* Reflejar documentos */
    $router->setRoute("contabilidad/herramientas/reflejar/egreso-nomina/buscar/","Contabilidad/Herramientas/Reflejar/EgresoNomina/EgresoNomina/buscar");
    $router->setRoute("contabilidad/herramientas/reflejar/egreso-nomina/ver/","Contabilidad/Herramientas/Reflejar/EgresoNomina/EgresoNomina/ver");

    $router->setRoute("contabilidad/herramientas/reflejar/aprobar-nomina/buscar/","Contabilidad/Herramientas/Reflejar/AprobarNomina/AprobarNomina/buscar");
    $router->setRoute("contabilidad/herramientas/reflejar/aprobar-nomina/ver/","Contabilidad/Herramientas/Reflejar/AprobarNomina/AprobarNomina/ver");

    $router->setRoute("contabilidad/herramientas/reflejar/traslados-bancarios/ver/","Contabilidad/Herramientas/Reflejar/ReflejarTrasladosBancarios/ver");
    $router->setRoute("contabilidad/herramientas/reflejar/recibo-caja/ver/","Contabilidad/Herramientas/Reflejar/ReflejarReciboCaja/ver");

    $router->setRoute("contabilidad/herramientas/liquidacion-ingresos-internos/buscar/","Tesoreria/Recaudos/Liquidaciones/buscarReflejar");
    $router->setRoute("contabilidad/herramientas/liquidacion-ingresos-internos/ver/","Tesoreria/Recaudos/Liquidaciones/verReflejar");
    
    $router->setRoute("contabilidad/herramientas/liquidacion-transferencia/buscar/","Tesoreria/Recaudos/Liquidaciones/buscarTransferenciaReflejar");
    $router->setRoute("contabilidad/herramientas/liquidacion-transferencia/ver/","Tesoreria/Recaudos/Liquidaciones/verTransferenciaReflejar");

    $router->setRoute("contabilidad/herramientas/comprobante-ingresos-internos/buscar/","Tesoreria/Recaudos/Recaudos/buscarReflejar");
    $router->setRoute("contabilidad/herramientas/comprobante-ingresos-internos/ver/","Tesoreria/Recaudos/Recaudos/verReflejar");

    $router->setRoute("contabilidad/herramientas/comprobante-transferencia/buscar/","Tesoreria/Recaudos/Recaudos/buscarTransferenciaReflejar");
    $router->setRoute("contabilidad/herramientas/comprobante-transferencia/ver/","Tesoreria/Recaudos/Recaudos/verTransferenciaReflejar");

    $router->setRoute("contabilidad/herramientas/pago-recaudo-terceros/buscar/","Tesoreria/Pagos/PagoTerceros/PagoTerceros/buscarReflejar");
    $router->setRoute("contabilidad/herramientas/pago-recaudo-terceros/ver/","Tesoreria/Pagos/PagoTerceros/PagoTerceros/verReflejar");
    
    $router->setRoute("contabilidad/herramientas/reflejar/menu/", "Contabilidad/Herramientas/Reflejar/MenuReflejar/menu");
?>
