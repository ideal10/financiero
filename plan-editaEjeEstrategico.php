<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$destino = $id > 0
    ? "parametrizacion/planeacion/lineas-estrategicas/ver/{$id}"
    : "parametrizacion/planeacion/lineas-estrategicas/buscar";
header("Location: {$destino}");
exit;
