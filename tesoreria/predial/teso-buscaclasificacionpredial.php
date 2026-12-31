<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();

    require_once '../../comun.inc';
    require '../../funciones.inc';
 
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
    
    if($action == 'show'){

        $vigencias = [];

        $sqlr = "SELECT vigencia FROM teso_clasificacion_predios GROUP BY vigencia ORDER BY vigencia DESC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($vigencias, $row);
        }

        $out['vigencias'] = $vigencias;

    }

    if($action == 'buscarVig'){

        $vigencias = [];
        $vigencia = $_GET['vigencia'];

        $sqlr = "SELECT vigencia FROM teso_clasificacion_predios WHERE vigencia LIKE '%$vigencia%' GROUP BY vigencia ORDER BY vigencia DESC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($vigencias, $row);
        }

        $out['vigencias'] = $vigencias;
        
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();