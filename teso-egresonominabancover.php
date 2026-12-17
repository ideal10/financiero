<?php
/**
 * RETIRED: Tesorería > Cambio de banco > Modificar banco egreso nómina (ver)
 * now lives at tesoreria/cambio-banco/egresos-nomina/ver/{egreso}
 * (app/Http/Controllers/Tesoreria/Pagos/CambioBancoEgresoNominaController.php,
 * Modules\Tesoreria\CambioBanco). This page only forwards old links and bookmarks
 * there: ?idegre= (or ?idcta=) is the payroll disbursement. See
 * docs/es/cambio-banco-egresos.md.
 */
$disbursement = (int) ($_GET['idegre'] ?? $_GET['idcta'] ?? 0);
header('Location: tesoreria/cambio-banco/egresos-nomina/'.($disbursement > 0 ? 'ver/'.$disbursement : 'buscar'));
exit;
