<?php

    require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if($action == 'show') {
        

    }

    if ($action == 'listadoRecaudos') {

        $fechaCierre = $_POST['fechaCierre'];

        $sqlRecaudoFactura = "SELECT consecutivo, concepto, valor_pago, tipo_pago FROM srvrecibo_caja WHERE fecha = '$fechaCierre'";
        $resRecaudoFactura = mysqli_query($linkbd, $sqlRecaudoFactura);
        while (mysqli_fetch_assoc($resRecaudoFactura)) {
            
            
        }
    }
    
    if ($action == 'guardar') {
       

    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();