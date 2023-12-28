<?php

    require_once '../../comun.inc';
    require '../../funciones.inc';
 
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $maxVersion = ultimaVersionIngresosCCPET();

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if($action == 'show'){

        $cuentasIngresosSeleccionadas = [];
        $accounts = [];

        $vigencia = $_POST['vigencia'];

        $sqlrAccounts = "SELECT codigo, nombre, tipo, nivel FROM cuentasingresosccpet WHERE version = $maxVersion";
        $respAccounts = mysqli_query($linkbd, $sqlrAccounts);
        while($rowAccounts = mysqli_fetch_row($respAccounts)){
            array_push($accounts, $rowAccounts);
        }

        $sqlrSel = "SELECT codigo, nombre, tipo, nivel FROM cuentasingresosccpetseleccionadas";
        $respSel = mysqli_query($linkbd, $sqlrSel);
        while($rowSel = mysqli_fetch_row($respSel)){
            array_push($cuentasIngresosSeleccionadas, $rowSel);
        }

        $out['cuentasIngresosSeleccionadas'] = $cuentasIngresosSeleccionadas;
        $out['accounts'] = $accounts;

    }

    if($action == 'guardarRubros'){

        $user = $_SESSION['nickusu'];

        $sql = "DELETE FROM cuentasingresosccpetseleccionadas";
        $res = mysqli_query($linkbd, $sql);

        for($x = 0; $x < count($_POST["detallesAd"]); $x++){
            $rubro = '';
            $nombre = '';
            $tipo = '';

            $rubro = $_POST["detallesAd"][$x][0];
            $nombre = $_POST["detallesAd"][$x][1];
            $tipo = $_POST["detallesAd"][$x][2];
            $nivel = $_POST["detallesAd"][$x][3];

            $sql = "INSERT INTO cuentasingresosccpetseleccionadas(codigo, nombre, tipo, nivel, user) VALUES ('$rubro', '$nombre','$tipo', '$nivel', '$user')";
            $res = mysqli_query($linkbd, $sql);
        }

        $out['insertaBien'] = true;

    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();