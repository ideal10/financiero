<?php
require_once __DIR__.'/../vendor/autoload.php';
App\Http\LoginRequired::check();

require '../comun.inc';
$linkbd = conectar_v7();

$out = ['error' => false];

$action = "show";

if(isset($_GET['action'])){
	$action = $_GET['action'];
}

if($action == 'show'){
    $sql = "SELECT id_cc, nombre FROM pptouniejecu WHERE estado='S'";
    $res=mysqli_query($linkbd,$sql);
    $unidades = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($unidades, $row);
    }

    $out['unidades'] = $unidades;
}

if($action=='searchUnidad'){

    $keywordUnidad = $_POST['keywordUnidad'];
    $sql="SELECT id_cc, nombre FROM pptouniejecu WHERE estado='S' AND nombre like '%$keywordUnidad%'";
    
    $res=mysqli_query($linkbd,$sql);
    $unidades = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($unidades, $row);
    }

	$out['unidades'] = $unidades;
}

header("Content-type: application/json");
echo json_encode($out);
die();