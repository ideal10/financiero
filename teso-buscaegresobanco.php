<?php
/**
 * RETIRED: Tesorería > Cambio de banco > Modificar banco egreso (buscar) now
 * lives at tesoreria/cambio-banco/egresos/buscar
 * (app/Http/Controllers/Tesoreria/Pagos/CambioBancoEgresoController.php, Modules\Tesoreria\CambioBanco).
 * This page only forwards old links and bookmarks there; ?idcta= (the
 * disbursement to mark) becomes ?egreso=. See docs/es/cambio-banco-egresos.md.
 */
$disbursement = (int) ($_GET['idcta'] ?? 0);
header('Location: tesoreria/cambio-banco/egresos/buscar'.($disbursement > 0 ? '?egreso='.$disbursement : ''));
exit;
