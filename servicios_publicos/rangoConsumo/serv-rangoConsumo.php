<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if ($action == "rangos") {
        
        $tiposConsumo = [];

        $sqlTipoConsumos = "SELECT id, consumo, rango_inicial, rango_final FROM srv_rango_consumo ORDER BY id ASC";
        $resTipoConsumos = mysqli_query($linkbd, $sqlTipoConsumos);
        while ($rowTipoConsumos = $resTipoConsumos instanceof \mysqli_result ? mysqli_fetch_row($resTipoConsumos) : null) {
            
            array_push($tiposConsumo, $rowTipoConsumos);
        }

        $out['tiposConsumo'] = $tiposConsumo;
    }

    if ($action == "guardar") {
        
        $id = 1;

        for ($i=0; $i < count((array) $_POST['rangoInicial']) ; $i++) { 
            
            $rangoInicial = $_POST['rangoInicial'][$i];
            $rangoFinal = $_POST['rangoFinal'][$i];

            $sql = "UPDATE srv_rango_consumo SET rango_inicial = '$rangoInicial', rango_final = '$rangoFinal' WHERE id = $id";
            mysqli_query($linkbd, $sql);
            
            $id++;
        }

        $out['insertaBien'] = true;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();