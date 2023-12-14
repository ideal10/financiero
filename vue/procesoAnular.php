<?php 
    require '../comun.inc';
    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");


    header("Content-type: application/json");
    echo json_encode($out);
    die();
?>
