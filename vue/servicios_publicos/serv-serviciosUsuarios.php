<?php
    require_once '../../comun.inc';
    require '../../funciones.inc';
    require 'funcionesSP.inc.php';

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if($action == 'show')
    {
        $queryClientes = "SELECT id FROM srvclientes WHERE estado = 'S'";
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();