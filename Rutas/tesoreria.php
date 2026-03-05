<?php
/* Ingresos */
$router->setRoute("tesoreria/ingresos/otros-recaudos/crear/", "Tesoreria/Ingresos/OtrosRecaudos/crear");
$router->setRoute("tesoreria/ingresos/otros-recaudos/buscar/", "Tesoreria/Ingresos/OtrosRecaudos/buscar");
$router->setRoute("tesoreria/ingresos/otros-recaudos/ver/", "Tesoreria/Ingresos/OtrosRecaudos/ver");

/* Pagos */

//Pagos de nómina
$router->setRoute("tesoreria/pagos/nomina/menu/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/menu");
$router->setRoute("tesoreria/pagos/nomina/empleados/crear/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/crearEmpleados");
$router->setRoute("tesoreria/pagos/nomina/planilla/crear/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/crearPlanilla");
$router->setRoute("tesoreria/pagos/nomina/descuentos/crear/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/crearDescuentos");

$router->setRoute("tesoreria/pagos/nomina/empleados/ver/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/verEmpleados");
$router->setRoute("tesoreria/pagos/nomina/planilla/ver/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/verPlanilla");
$router->setRoute("tesoreria/pagos/nomina/descuentos/ver/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/verDescuentos");

$router->setRoute("tesoreria/pagos/nomina/empleados/buscar/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/buscarEmpleados");
$router->setRoute("tesoreria/pagos/nomina/planilla/buscar/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/buscarPlanilla");
$router->setRoute("tesoreria/pagos/nomina/descuentos/buscar/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/buscarDescuentos");

$router->setRoute("tesoreria/pagos/nomina/empleados/pdf/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/pdf");
$router->setRoute("tesoreria/pagos/nomina/planilla/pdf/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/pdf");
$router->setRoute("tesoreria/pagos/nomina/descuentos/pdf/", "Tesoreria/Pagos/EgresoNomina/EgresoNomina/pdf");

/* ICA */

//Retenciones
$router->setRoute("tesoreria/ica/buscar/", "Tesoreria/Ica/Retenciones/buscar");
$router->setRoute("tesoreria/ica/crear/", "Tesoreria/Ica/Retenciones/crear");
$router->setRoute("gtesoreria/ica/ver/", "Tesoreria/Ica/Retenciones/ver");
$router->setRoute("tesoreria/ica/retenciones/pdf/", "Tesoreria/Ica/Retenciones/Retenciones/pdf");

/* Traslados */

$router->setRoute("tesoreria/traslados/consignaciones/crear/", "Tesoreria/Traslados/Consignaciones/crear");
$router->setRoute("tesoreria/traslados/consignaciones/buscar/", "Tesoreria/Traslados/Consignaciones/buscar");
$router->setRoute("tesoreria/traslados/consignaciones/ver/", "Tesoreria/Traslados/Consignaciones/ver");
