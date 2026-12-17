<?php
/**
 * RETIRED: Tesorería > Cambio de banco > Modificar banco egreso (ver) now
 * lives at tesoreria/cambio-banco/egresos/ver/{egreso}
 * (app/Http/Controllers/Tesoreria/Pagos/CambioBancoEgresoController.php, Modules\Tesoreria\CambioBanco).
 * This page only forwards old links and bookmarks there: ?idegre= (or
 * ?idcta=) is the disbursement. See docs/es/cambio-banco-egresos.md.
 */
$disbursement = (int) ($_GET['idegre'] ?? $_GET['idcta'] ?? 0);
header('Location: tesoreria/cambio-banco/egresos/'.($disbursement > 0 ? 'ver/'.$disbursement : 'buscar'));
exit;
