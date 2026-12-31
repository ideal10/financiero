<?php
require_once __DIR__.'/../vendor/autoload.php';
App\Http\LoginRequired::check();

require '../comun.inc';
require '../funciones.inc';

$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");

$maxVersion = ultimaVersionGastosCCPET();

$out = ['error' => false];
$action = "show";
$codigo = "";

if(isset($_GET['codigo'])){
	$codigo = $_GET['codigo'];
}

if(isset($_GET['action'])){
	$action = $_GET['action'];
}

if($action=='buscarCuenta'){ 

    $cuenta=$_GET['cuenta'];
    $sql="SELECT codigo, nombre FROM cuentasccpet WHERE version='$maxVersion' AND codigo LIKE '$cuenta%'";
    $res=mysqli_query($linkbd,$sql);
    $cuentas = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($cuentas, $row);
    }

    $sql_C="SELECT clasificadores FROM ccpetprogramarclasificadoresgastos WHERE cuenta = '$cuenta'";
    $res_C = mysqli_query($linkbd,$sql_C);
    $clasificadores = [];

    while($row_C=$res_C instanceof \mysqli_result ? mysqli_fetch_row($res_C) : null)
    {
        array_push($clasificadores, $row_C);
    }

    $out['cuentas'] = $cuentas;
    $out['clasificadores'] = $clasificadores;
}

if($action=='buscarClasificadores'){ 

    $cuenta=$_GET['cuentaC'];
    $sql="SELECT clasificadores FROM ccpetprogramarclasificadoresgastos WHERE cuenta = '$cuenta'";
    $res=mysqli_query($linkbd,$sql);
    $row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

    $clasificadores_separados = explode(",", $row[0]);
    $nomClasi = [];

    for($i = 0; $i < count($clasificadores_separados); $i++)
    {
        $sql_c = "SELECT nombre FROM ccpetclasificadores WHERE id = '$clasificadores_separados[$i]'";
        $res_c = mysqli_query($linkbd, $sql_c);
        $row_c = $res_c instanceof \mysqli_result ? mysqli_fetch_row($res_c) : null;
        $nomClasi[] = $row_c[0];
    }
    $cadena = implode(" - ", $nomClasi);
    $out['nomClasi'] = $cadena; 
}

if($codigo != ""){
    $sql="SELECT * FROM cuentasccpet WHERE version='$maxVersion' AND padre='$codigo' ";
    $res=mysqli_query($linkbd,$sql);
    $codigos = [];
    $nomClasi = [];
    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        $sql_cP = "SELECT clasificadores FROM ccpetprogramarclasificadoresgastos WHERE cuenta = '$row[1]'";
        $res_cP = mysqli_query($linkbd,$sql_cP);
        $row_cP = $res_cP instanceof \mysqli_result ? mysqli_fetch_row($res_cP) : null;

        $clasificadores_separados = explode(",", $row_cP[0]);
        
        $nomClasi_concat = [];
        $cadena = '';
        for($i = 0; $i < count($clasificadores_separados); $i++)
        {
            $sql_c = "SELECT nombre FROM ccpetclasificadores WHERE id = '$clasificadores_separados[$i]'";
            $res_c = mysqli_query($linkbd, $sql_c);
            $row_c = $res_c instanceof \mysqli_result ? mysqli_fetch_row($res_c) : null;
            $nomClasi_concat[] = $row_c[0];
        }

        $cadena = implode(" - ", $nomClasi_concat);
        $nomClasi[$row[1]] = $cadena;

        array_push($codigos, $row);
    }
    $out['nomClasi'] = $nomClasi;
	$out['codigos'] = $codigos;
} 

if($action=='guardarClasificadores'){ 
    $clasificadores=$_POST['clasificadores'];
    $cuentas=$_POST['cuentas'];
    $cuentas_separadas = explode(",", $cuentas);
    for($i = 0; $i < count($cuentas_separadas); $i++)
    {
        $sql="DELETE FROM ccpetprogramarclasificadoresgastos WHERE cuenta = '$cuentas_separadas[$i]'";
        mysqli_query($linkbd,$sql);
        $sql="INSERT INTO  ccpetprogramarclasificadoresgastos (cuenta, clasificadores) VALUES ('$cuentas_separadas[$i]', '$clasificadores')";
        if(mysqli_query($linkbd,$sql))
        {
            $out['insertaBien'] = true; 
        }
        else
        {
            $out['insertaBien'] = false; 
        }
    }
}

if($action=='buscarNombreClasificadores'){ 
    $clasificador=$_GET['codigoC'];
    $clasificadores_separados = explode(",", $clasificador);
    $nomClasi = [];

    for($i = 0; $i < count($clasificadores_separados); $i++)
    {
        $sql_c = "SELECT nombre FROM ccpetclasificadores WHERE id = '$clasificadores_separados[$i]'";
        $res_c = mysqli_query($linkbd, $sql_c);
        $row_c = $res_c instanceof \mysqli_result ? mysqli_fetch_row($res_c) : null;
        $nomClasi[] = $row_c[0];
    }
    $cadena = implode(" - ", $nomClasi);
    $out['nomClasi'] = $cadena; 
}

if($action=='list_clasi'){ 
    $sql = "SELECT * FROM ccpetclasificadores ORDER BY id ASC LIMIT 3";
    $res = mysqli_query($linkbd, $sql);
    $list_clasi = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($list_clasi, $row);
    }

	$out['list_clasi'] = $list_clasi;
}

if($action == "traeDatosCodigo"){
    $code=$_POST['code'];
    $sql="SELECT * FROM cuentasccpet WHERE version='$maxVersion' AND codigo = '$code'";
    $res=mysqli_query($linkbd,$sql);
    $codes = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($codes, $row);
    }

	$out['codes'] = $codes;
}

if($action == "traeDatosCodigoPadre"){ 
    $code = $_POST['codepadre'];
    $sql="SELECT * FROM cuentasccpet WHERE version='$maxVersion' AND padre = '$code' LIMIT 1";
    $res=mysqli_query($linkbd,$sql);
    $codespadre = [];

    while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
    {
        array_push($codespadre, $row);
    }

	$out['codespadre'] = $codespadre;
}

header("Content-type: application/json");
echo json_encode($out);
die();