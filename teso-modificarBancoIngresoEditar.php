<?php
/**
 * RETIRED: Tesorería > Cambio de banco > Modificar banco ingresos internos
 * (editar) now lives at tesoreria/cambio-banco/ingresos-internos/ver/{recibo}
 * (app/Http/Controllers/Tesoreria/Recaudos/CambioBancoIngresoInternoController.php,
 * Modules\Tesoreria\CambioBanco). This page only forwards old links and bookmarks
 * there: ?id= is the receipt. See docs/es/cambio-banco-ingresos-internos.md.
 */
$receipt = (int) ($_GET['id'] ?? 0);
header('Location: tesoreria/cambio-banco/ingresos-internos/'.($receipt > 0 ? 'ver/'.$receipt : 'buscar'));
exit;
