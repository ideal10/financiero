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

        $nomClasificacion = '';
        $detalles = [];
        $consecutivo = $_POST['consecutivo'];

        $sqlr = "SELECT nombre FROM teso_clasificacion WHERE id = $consecutivo ";
        $res = mysqli_query($linkbd, $sqlr);
        $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
        $nomClasificacion = $row[0];
    

        $out['nomClasificacion'] = $nomClasificacion;
    }


    if($action == 'guardarClasificador'){

        $consecutivo = $_POST['consecutivo'];
        $nomClasificacion = $_POST['nomClasificacion'];

        $sqlr = "UPDATE teso_clasificacion SET nombre = '".$nomClasificacion."' WHERE id = $consecutivo";
        mysqli_query($linkbd, $sqlr);

        $out['insertaBien'] = true;
        

    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();