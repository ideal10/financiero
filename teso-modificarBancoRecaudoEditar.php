<?php
/**
 * RETIRED: Tesorería > Cambio de banco > Modificar banco recaudo
 * transferencia (editar) now lives at
 * tesoreria/cambio-banco/recaudos-transferencia/ver/{recaudo}
 * (app/Http/Controllers/Tesoreria/Recaudos/CambioBancoRecaudoTransferenciaController.php,
 * Modules\Tesoreria\CambioBanco). This page only forwards old links and bookmarks
 * there: ?id= is the collection. See
 * docs/es/cambio-banco-recaudos-transferencia.md.
 */
$collection = (int) ($_GET['id'] ?? 0);
header('Location: tesoreria/cambio-banco/recaudos-transferencia/'.($collection > 0 ? 'ver/'.$collection : 'buscar'));
exit;
