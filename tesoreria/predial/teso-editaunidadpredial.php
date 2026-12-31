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

        $tiposDeUnidad = [];
        $detalles = [];

        $sqlr = "SELECT * FROM teso_tipos_unidad";
        $res = mysqli_query($linkbd, $sqlr);
        while ($res && ($row = mysqli_fetch_row($res))){
            array_push($tiposDeUnidad, $row);
        }


        $out['tiposDeUnidad'] = $tiposDeUnidad;

        $sqlrD = "SELECT id_tipo_unidad, vigencia, valor FROM teso_unidades_predial ";
        $resD = mysqli_query($linkbd, $sqlrD);
        while ($resD && ($rowD = mysqli_fetch_row($resD))){
            array_push($detalles, $rowD);
        }

        $out['detalles'] = $detalles;
    }

    /* if($action == 'validarVigencia'){
        $existeVig = false;
        $vigencia = $_GET['vigencia'];
        $sqlr = "SELECT COUNT(*) FROM teso_unidades_predial WHERE vigencia = '$vigencia'";
        $res = mysqli_query($linkbd, $sqlr);
        $row = $res ? mysqli_fetch_row($res) : null;

        if($row[0] > 0){
            $existeVig = true;
        }

        $out['existeVigencia'] = $existeVig;
    }
    */
    if($action == 'guardarUnidad'){
       
        $user = $_SESSION['nickusu'];

        $vigencia = $_POST['vigencia'];

        $sqlr = "DELETE FROM teso_unidades_predial";
        mysqli_query($linkbd, $sqlr);

        for($x = 0; $x < count((array) $_POST["detallesC"]); $x++){

            $id_tipo_unidad = '';
            $vigencia = '';
            $valor = 0;
            
            
            $id_tipo_unidad = $_POST["detallesC"][$x][0];
            $vigencia = $_POST["detallesC"][$x][1];
            $valor = $_POST["detallesC"][$x][2];

            $sqlrD = "INSERT INTO teso_unidades_predial(id_tipo_unidad, vigencia, valor, user) VALUES ('".$id_tipo_unidad."', '".$vigencia."', '".$valor."', '".$user."')";
            mysqli_query($linkbd, $sqlrD);
        }
        $out['insertaBien'] = true;
        

    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();