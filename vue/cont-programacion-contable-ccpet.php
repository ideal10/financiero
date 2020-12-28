<?php 
require '../comun.inc';
$linkbd = conectar_v7();

$out = array('error' => false);

$action = "show";

if(isset($_GET['action'])){
	$action = $_GET['action'];
}

if($action == 'show'){
    $vigencia = $_GET['vigencia'];
    $unidadEjecutora = $_GET['unidadEjecutora'];
    $medioPago = $_GET['medioPago'];
    $sql = "SELECT codigo, nombre, tipo FROM cuentasccpet WHERE municipio=1 AND codigo NOT LIKE '%2.3%'";
    $res=mysqli_query($linkbd,$sql);
    $gastos = array();
    $valorPorCuenta = array();

    while($row=mysqli_fetch_row($res))
    {
        $sql_cuenta = "SELECT (concepto_cont) FROM ccpetcuentas_concepto_contable WHERE estado='S' AND cuenta_p LIKE '%$row[0]%'";
        $res_cuenta = mysqli_query($linkbd, $sql_cuenta);
        $row_cuenta = mysqli_fetch_row($res_cuenta);
        $valorPorCuenta[$row[0]] = $row_cuenta[0];

        array_push($gastos, $row);
    }
    $out['gastos'] = $gastos;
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
    $cuenta_tipo = substr($cuenta, 0, 3);
    $cuenta_tipo2 = substr($cuenta,0, 5);
    $cuenta_tipo3 = substr($cuenta,0, 8);
    $tipo="";
    if ($cuenta_tipo=='2.2') {
        $tipo='SD';
    }
    elseif ($cuenta_tipo2=='2.1.5') {
        $tipo='GO';
    }
    elseif ($cuenta_tipo3=='2.1.1.01') {
        $tipo='F';
    }
    elseif ($cuenta_tipo3=='2.1.1.02') {
        $tipo='FT';
    }
    else{
        $tipo='GF';
    }

    $sql = "SELECT codigo, nombre, tipo FROM conceptoscontables WHERE tipo = '$tipo'";
    $res = mysqli_query($linkbd, $sql); //echo $sql;
    $codigosDet = array();


    while ($row = mysqli_fetch_row($res)) {
        array_push($codigosDet, $row);
    }

    $out['codigo'] = $codigosDet;
    
}

if($action=='bienesTransportables'){
    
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




if($action=='searchFuente'){ 
    $tipoCuenta = $_GET['tipoCuenta'];
    $cuentaTipo1 = substr($tipoCuenta,0, 3);
    $cuentaTipo2 = substr($tipoCuenta,0, 5);
    $cuentaTipo3 = substr($tipoCuenta,0, 8);
    $tipo2="";
    if ($cuentaTipo1=='2.2') {
        $tipo2="SD";
    }
    elseif ($cuentaTipo2=='2.1.5') {
        $tipo2="GO";
    }
    elseif ($cuentaTipo3=='2.1.1.01') {
        $tipo2="F";
    }
    elseif ($cuentaTipo3=='2.1.1.02') {
        $tipo2="FT";
    }
    else{
        $tipo2="GF";
    }

    $keywordFuente=$_POST['keywordFuente'];
   	// $sql="SELECT * FROM ccpet_cuin WHERE (nit like '%$keyword%' || nombre like '%$keyword%') AND version=(SELECT MAX(version) FROM ccpet_cuin )";
    $sql="SELECT * FROM conceptoscontables WHERE nombre LIKE '%$keywordFuente%' AND tipo = '$tipo2' ";
    $res=mysqli_query($linkbd,$sql);//echo $sql;
    $codigosDet = array();

	while($row=mysqli_fetch_row($res))
    {
        array_push($codigosDet, $row);
    }

	$out['codigos'] = $codigosDet;
}


if($action=='guardarValorSolo'){

    $sqlr = "UPDATE ccpetcuentas_concepto_contable SET estado = 'N' WHERE cuenta_p='".$_POST['cuentaPresupuestal']."'";
    mysqli_query($linkbd, $sqlr);//echo $sqlr;

    $now = date("Y-m-d H:i:s");

    $sql = "INSERT INTO ccpetcuentas_concepto_contable (cuenta_p, concepto_cont, tipo, estado, fecha) VALUE ('".$_POST['cuentaPresupuestal']."', '".$_POST['conceptoContable']."', '".$_POST['tipo']."', 'S', '".$now."')";
    if(mysqli_query($linkbd, $sql))
    {
        $out['insertaBien'] = true; 
    }
    
    
}

//Creación de función de guardado -En desarrollo-
if($action=='guardarTotal'){ 

    $conceptoContable = [];

    for ($i = 0; $i <= count($_POST['conceptoContable']); $i++)
    {
        $conceptoContable[$i] = preg_split('/(,)/', $_POST['conceptoContable'][$i]);
    }

    if(is_array($conceptoContable))
    {
        for ($i = 0; $i <= count($conceptoContable); $i++) {
            if(is_array($conceptoContable[$i]))
            {
                $cuentaTipoA = substr($conceptoContable[$i][0], 0, 3);
                $cuentaTipoB = substr($conceptoContable[$i][0], 0, 5);
                $cuentaTipoC = substr($conceptoContable[$i][0], 0, 8);

                $tipoCuentaPresupuestal;

                if ($cuentaTipoA=='2.2') {
                    $tipoCuentaPresupuestal="SD";
                }
                elseif ($cuentaTipoB=='2.1.5') {
                    $tipoCuentaPresupuestal="GO";
                }
                elseif ($cuentaTipoC=='2.1.1.01') {
                    $tipoCuentaPresupuestal="F";
                }
                elseif ($cuentaTipoC=='2.1.1.02') {
                    $tipoCuentaPresupuestal="FT";
                }
                else{
                    $tipoCuentaPresupuestal="GF";
                }

                if ($conceptoContable[$i][1] != null && $conceptoContable[$i][1] != ""){
                    $sqlr = "SELECT concepto_cont FROM ccpetcuentas_concepto_contable WHERE cuenta_p='".$conceptoContable[$i][0]."' AND tipo='".$tipoCuentaPresupuestal."' AND estado='S'";
                    $res = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_row($res);

                    if($row[0] != $conceptoContable[$i][1] && $conceptoContable[$i][2] == 'C')
                    {
                        $sqlr = "UPDATE ccpetcuentas_concepto_contable SET estado = 'N' WHERE cuenta_p='".$conceptoContable[$i][0]."' AND tipo = '$tipoCuentaPresupuestal'";
                        mysqli_query($linkbd, $sqlr);
            
                        $now = date("Y-m-d H:i:s"); 
            
                        $sql = "INSERT INTO ccpetcuentas_concepto_contable (cuenta_p, concepto_cont, tipo, estado, fecha) VALUE ('".$conceptoContable[$i][0]."', '".$conceptoContable[$i][1]."', '".$tipoCuentaPresupuestal."', 'S', '".$now."')";
                        if(mysqli_query($linkbd, $sql))
                        {
                            $out['insertaBien'] = 0;
                        } 
                        else
                        {
                            $out['insertaBien'] = -1;
                        }
                    }
                }
            }
            else
            {
                $out['insertaBien'] = 2;
            }
        }
    }
    else
    {
        $out['insertaBien'] = 1;
    }
}



header("Content-type: application/json");
echo json_encode($out);
die();