<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$destino = $id > 0
    ? "parametrizacion/planeacion/periodos-gobierno/ver/{$id}"
    : "parametrizacion/planeacion/periodos-gobierno/buscar";
header("Location: {$destino}");
exit;
