<?php 
require '../comun.inc';
$linkbd = conectar_v7();

$out = array('error' => false);

$action = "show";

if(isset($_GET['action'])){
	$action = $_GET['action'];
}

if($action == 'show'){
    $sql = "SELECT codigo, nombre, tipo FROM cuentasingresosccpet WHERE municipio=1";
    $res=mysqli_query($linkbd,$sql);
    $ingresos = array();
    $valorPorCuenta = array();
    while($row=mysqli_fetch_row($res))
    {
        $sql_cuenta = "SELECT valor_total FROM ccpetinicialingresos WHERE cuenta = '$row[0]'";
        $res_cuenta = mysqli_query($linkbd, $sql_cuenta);
        $row_cuneta = mysqli_fetch_row($res_cuenta);
        $valorPorCuenta[$row[0]] = $row_cuneta[0];

        array_push($ingresos, $row);
    }
    $out['ingresos'] = $ingresos;
    $out['valorPorCuenta'] = $valorPorCuenta;
}

if($action == 'search'){
    $keyword = $_POST['keyword'];
    $sql = "SELECT * FROM cuentasingresosccpet_cab WHERE concat_ws(' ', nombre) LIKE '%$keyword%'";
    $res = mysqli_query($linkbd, $sql);
    $ingresosBuscados = array();

    while ($row = mysqli_fetch_row($res)) {
        array_push($ingresosBuscados, $row);
    }

    $out['ingresosBuscados'] = $ingresosBuscados;
}

if($action == 'buscarClasificadores'){
    $cuenta = $_GET['cuentaIngreso'];
    $sql = "SELECT clasificadores FROM ccpetprogramarclasificadores WHERE cuenta = '$cuenta'";
    $res = mysqli_query($linkbd, $sql);
    $clasificadores = array();

    while ($row = mysqli_fetch_row($res)) {
        array_push($clasificadores, $row);
    }

    $out['clasificadores'] = $clasificadores;
}

if($action=='cuin'){ 
    $sql_count = "SELECT count(id) FROM ccpet_cuin WHERE version=(SELECT MAX(version) FROM ccpet_cuin)";
    $res_count = mysqli_query($linkbd,$sql_count);
    $row_count = mysqli_fetch_row($res_count);

    $sql="SELECT * FROM ccpet_cuin WHERE version=(SELECT MAX(version) FROM ccpet_cuin) LIMIT 0, 1000";
    $res=mysqli_query($linkbd,$sql);
    $codigos = array();

    while($row=mysqli_fetch_row($res))
    {
        array_push($codigos, $row);
    }

    $out['codigos'] = $codigos;
    $out['codigos_count'] = $row_count[0];
    
}

if($action=='guardarCuin'){ 

    //var_dump($_POST);
    

    $sql = "DELETE FROM ccpetinicialingresos WHERE cuenta = '".$_POST['cuentaPresupuestal']."'";
    mysqli_query($linkbd, $sql);

    $sql = "DELETE FROM ccpetinicialingresoscuin WHERE cuenta = '".$_POST['cuentaPresupuestal']."'";
    mysqli_query($linkbd, $sql);

    if($_POST['valorTotal'] > 0){
        $sql="INSERT INTO  ccpetinicialingresos (cuenta, valor_total) VALUES ('".$_POST['cuentaPresupuestal']."', '".$_POST['valorTotal']."')";
        if(mysqli_query($linkbd, $sql)){
            //var_dump($_POST['cuentasCuin']);
            for($x = 0; $x < count($_POST['cuentasCuin']); $x++){

                $cuentas_separadas = explode(",", $_POST['cuentasCuin'][$x]);
                //var_dump($cuentas_separadas);
                
                //echo $x;
                //echo $_POST['cuentasCuin'][$x];
                $sql = "INSERT INTO  ccpetinicialingresoscuin (cuenta, cuin, valor) VALUES ('".$_POST['cuentaPresupuestal']."', '".$cuentas_separadas[13]."', '".$cuentas_separadas[15]."')";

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
    }else{
        $out['insertaBien'] = true; 
    }
    

    /*$sql="SELECT * FROM ccpet_cuin WHERE version=(SELECT MAX(version) FROM ccpet_cuin) LIMIT 0, 1000";
    $res=mysqli_query($linkbd,$sql);
    $codigos = array();

    while($row=mysqli_fetch_row($res))
    {
        array_push($codigos, $row);
    }

    $out['codigos'] = $codigos;
    $out['codigos_count'] = $row_count[0];*/
    
}

if($action == "searchCuentaAgr"){
    $cuentaAgr = $_GET['cuentaAgr'];
    $sql = "SELECT cuin, valor FROM ccpetinicialingresoscuin WHERE cuenta = '$cuentaAgr'";
    $res = mysqli_query($linkbd,$sql);
    $codigos = array();
    $codigosEliminar = array();
    $valorTotal = 0;

    while($row = mysqli_fetch_row($res))
    {
        $sql_cuin = "SELECT * FROM ccpet_cuin WHERE codigo_cuin = '$row[0]'";
        $res_cuin = mysqli_query($linkbd, $sql_cuin);
        $row_cuin = mysqli_fetch_row($res_cuin);

        array_push($codigosEliminar, $row_cuin);

        array_push($row_cuin, $row[1]);

        array_push($codigos, $row_cuin);

        $valorTotal += $row[1];
    }
    $out['codigos'] = $codigos;
    $out['codigosEliminar'] = $codigosEliminar;
    $out['valorTotal'] = $valorTotal;
}

header("Content-type: application/json");
echo json_encode($out);
die();