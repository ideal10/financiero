<?php
/**
 * RETIRED: Tesorería > Cambio de banco > Modificar banco recibo de caja
 * (editar) now lives at tesoreria/cambio-banco/recibos-caja/ver/{recibo}
 * (app/Http/Controllers/Tesoreria/Recaudos/CambioBancoReciboController.php,
 * Modules\Tesoreria\CambioBanco). This page only forwards old links and bookmarks
 * there: ?id= is the receipt. See docs/es/cambio-banco-recibos-caja.md.
 */
$receipt = (int) ($_GET['id'] ?? 0);
header('Location: tesoreria/cambio-banco/recibos-caja/'.($receipt > 0 ? 'ver/'.$receipt : 'buscar'));
exit;
