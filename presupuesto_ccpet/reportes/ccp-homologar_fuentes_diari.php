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

    $maxVersion = ultimaVersionIngresosCCPET();

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }



    if($action == 'show'){

        $rubrosInicial = [];
        $fuentesUsadas = [];
        $fuentes = [];

        $vigencia = $_POST['vigencia'];

        $sqlrFuentes = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo";
        $respFuentes = mysqli_query($linkbd, $sqlrFuentes);
        while($rowFuentes = $respFuentes instanceof \mysqli_result ? mysqli_fetch_row($respFuentes) : null){
            array_push($fuentes, $rowFuentes);
        }

        $sqlrRps = "SELECT fuente FROM ccpetrp_detalle WHERE vigencia = '$vigencia' AND fuente != '' GROUP BY fuente";
        $respRps = mysqli_query($linkbd, $sqlrRps);
        while($rowRps = $respRps instanceof \mysqli_result ? mysqli_fetch_row($respRps) : null){
            array_push($fuentesUsadas, $rowRps[0]);
        }

        $sqlrFuenteHomologar = "SELECT fuente_cuipo, fuente_diari FROM ccpet_homologarfuentesdiari";
        $respFuenteHomologar = mysqli_query($linkbd, $sqlrFuenteHomologar);
        while($rowFuenteHomologar = $respFuenteHomologar instanceof \mysqli_result ? mysqli_fetch_row($respFuenteHomologar) : null){
            $selFuenteHomologar[$rowFuenteHomologar[0]] = $rowFuenteHomologar[1];
        }

        $out['fuentesUsadas'] = $fuentesUsadas;
        $out['fuentes'] = $fuentes;
        $out['selFuenteHomologar'] = $selFuenteHomologar;

    }

    if($action == 'cargarFuentesDiari'){

        $fuentesDiari = [];
        $sqlr = "SELECT * FROM ccpet_fuentes_diari ORDER BY id ASC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($fuentesDiari, $row);
        }

        $out['fuentesdiari'] = $fuentesDiari;

    }



    if($action == 'filtrarFuentesDiari'){

        $keywordFuenteDiari=$_POST['keywordFuenteDiari'];

        $fuentesdiari = [];

        $sqlr = "SELECT * FROM ccpet_fuentes_diari WHERE concat_ws(' ', fuente) LIKE '%$keywordFuenteDiari%' ORDER BY id ASC";//echo $sqlr;
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($fuentesdiari, $row);
        }

        $out['fuentesdiari'] = $fuentesdiari;
    }


    if($action == 'guardarFuentesDiari'){
        $user = $_SESSION['nickusu'];

        $sqlrVaciar = "TRUNCATE TABLE ccpet_homologarfuentesdiari";
        mysqli_query($linkbd, $sqlrVaciar);

        $tam = count((array) $_POST["fuentesdiari"]);

        for($x = 0; $x < $tam; $x++){

            $sqlrInsert = "INSERT INTO ccpet_homologarfuentesdiari(fuente_cuipo, fuente_diari) VALUES ('".trim($_POST["fuentes"][$x])."', '".trim($_POST["fuentesdiari"][$x])."')";
            mysqli_query($linkbd, $sqlrInsert);

        }
        $out['insertaBien'] = true;
    }


    header("Content-type: application/json");
    echo json_encode($out);
    die();
