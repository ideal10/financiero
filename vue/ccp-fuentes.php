<?php
require_once __DIR__.'/../vendor/autoload.php';
App\Http\LoginRequired::check();

require '../comun.inc';
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");

$out = ['error' => false];
$codigo = "";

$action="show";

if(isset($_GET['action'])){
	$action=$_GET['action'];
}

if(isset($_GET['codigo'])){
	$codigo=$_GET['codigo'];
}



if($action=='show'){ 
    $sql="SELECT * FROM ccpet_fuentes_cuipo WHERE version=(SELECT MAX(version) FROM ccpet_fuentes_cuipo ) AND  LENGTH(codigo_fuente) > 6";
    $res=mysqli_query($linkbd,$sql);
    $codigos = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($codigos, $row);
    }

    $out['codigos'] = $codigos;
}

if($action=='search'){ 
    $keyword=$_POST['keyword'];
   	// $sql="SELECT * FROM ccpet_cuin WHERE (nit like '%$keyword%' || nombre like '%$keyword%') AND version=(SELECT MAX(version) FROM ccpet_cuin )";
	$sql="SELECT * FROM ccpet_fuentes_cuipo WHERE concat_ws(' ', codigo_fuente, nombre) LIKE '%$keyword%' AND version=(SELECT MAX(version) FROM ccpet_fuentes_cuipo )";
    $res=mysqli_query($linkbd,$sql);
    $codigos = [];

	while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($codigos, $row);
    }

	$out['codigos'] = $codigos;
}
//var_dump($out);
header("Content-type: application/json");
echo json_encode($out);
die();
