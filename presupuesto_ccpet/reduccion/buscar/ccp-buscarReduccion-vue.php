<?php
    //$URL_BBDD = true;
	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    if (session_status() === PHP_SESSION_NONE) {
        //require_once '../../../vue/presupuesto_ccp/funcionesccp.inc.php';
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");


    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if($action == 'buscarReducciones'){

        /* $out['errorS'] = var_dump('envuarl'); */
        //echo "shola";
        $reducciones = [];

        $critFecha = '';
        $critNumAcuerdo = '';

        if($_POST['fechaInicial'] != '' && $_POST['fechaFinal'] != ''){
            $critFecha = " AND fecha BETWEEN '".$_POST['fechaInicial']."' AND '".$_POST['fechaFinal']."'";
        }

        if($_POST['numActo'] != ''){
            $critNumAcuerdo = " AND consecutivo = ".$_POST['numActo']."";
        }

        $sqlr = "SELECT * FROM ccpetacuerdos WHERE valorreduccion > 0 $critFecha $critNumAcuerdo";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($reducciones, $row);
        }
        $out['reducciones'] = $reducciones;
    }

   
    header("Content-type: application/json");
    echo json_encode($out);
    die();