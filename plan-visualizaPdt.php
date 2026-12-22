<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$destino = $id > 0
    ? "parametrizacion/planeacion/plan-desarrollo/ver/{$id}"
    : "parametrizacion/planeacion/plan-desarrollo/buscar";
header("Location: {$destino}");
exit;
