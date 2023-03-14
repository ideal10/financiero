<?php

use Illuminate\Support\Arr;

	require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../conversor.php';
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIniciales") {

        $seccionPresupuestal = array();

        $sqlr = "SELECT id_seccion_presupuestal, nombre FROM pptoseccion_presupuestal WHERE estado='S' ";
        $res = mysqli_query($linkbd, $sqlr);
        while ($row = mysqli_fetch_row($res)) {

            array_push($seccionPresupuestal, $row);
        }

        $vigenciaGasto = array();

        $sqlr = "SELECT codigo, nombre FROM ccpet_vigenciadelgasto ";
        $res = mysqli_query($linkbd, $sqlr);
        while ($row = mysqli_fetch_row($res)) {

            array_push($vigenciaGasto, $row);
        }

        $out['secPresupuestal'] = $seccionPresupuestal;
        $out['vigGasto'] = $vigenciaGasto;
    }

    if ($action == "datosFormulario") {

        $detalles = array();
        $maxVersion = ultimaVersionIngresosCCPET();

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET["fechaIni"], $fecha);
        $fechaIni = $fecha[3]."-".$fecha[2]."-".$fecha[1];

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET["fechaFin"], $fecha);
        $fechaFin = $fecha[3]."-".$fecha[2]."-".$fecha[1];

        $vigencia = $fecha[3];

        $secPresu = "";
        $medioPago = "";
        $vigGasto = "";

        if ($_GET['secPresu'] == '') {
            $secPresu = "%";
        }
        else {
            $secPresu = $_GET['secPresu'];
        }

        if ($_GET['medioPago'] == '') {
            $medioPago = "%";
        }
        else {
            $medioPago = $_GET['medioPago'];
        }

        if ($_GET['vigGasto'] == '') {
            $vigGasto = "%";
        }
        else {
            $vigGasto = $_GET['vigGasto'];
        }

        $sqlCuentasIngresos = "SELECT codigo, nombre, tipo FROM cuentasingresosccpet WHERE municipio=1 AND version='$maxVersion' ORDER BY id ASC";
        $resCuentasIngresos = mysqli_query($linkbd, $sqlCuentasIngresos);
        while ($rowCuentasIngresos = mysqli_fetch_row($resCuentasIngresos)) {
            
            $datos = array();
            $presuInicial = 0;
            $adiciones = 0;
            $reducciones = 0;
            $definitivo = 0;
            $superavit = 0;
            $reservas = 0;

            $sqlPresupuestoInicial = "SELECT SUM(valor) FROM ccpetinicialing WHERE cuenta LIKE '$rowCuentasIngresos[0]%' AND seccion_presupuestal LIKE '$secPresu' AND vigencia_gasto LIKE '$vigGasto' AND medio_pago LIKE '$medioPago' AND vigencia = '$vigencia'";
            $rowPresupuestoInicial = mysqli_fetch_row(mysqli_query($linkbd, $sqlPresupuestoInicial));

            $presuInicial = $rowPresupuestoInicial[0];


            $sqlAdiciones = "SELECT SUM(valor) FROM ccpet_adiciones WHERE cuenta LIKE '$rowCuentasIngresos[0]%' AND tipo_cuenta = 'I' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
            $rowAdiciones = mysqli_fetch_row(mysqli_query($linkbd, $sqlAdiciones));

            $adiciones = $rowAdiciones[0];

            $sqlReducciones = "SELECT SUM(valor) FROM ccpet_reducciones WHERE cuenta LIKE '$rowCuentasIngresos[0]%' AND tipo_cuenta = 'I' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
            $rowReducciones = mysqli_fetch_row(mysqli_query($linkbd, $sqlReducciones)); 

            $reducciones = $rowReducciones[0];

            $definitivo = $presuInicial + $adiciones - $reducciones;

            $sqlSuperavit = "SELECT SUM(tsad.valor) FROM tesosuperavit AS tsa, tesosuperavit_det AS tsad WHERE tsa.estado = 'S' AND tsa.id = tsad.id_tesosuperavit AND tsa.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND tsad.rubro LIKE '$rowCuentasIngresos[0]%'";
            $rowSuperavit = mysqli_fetch_row(mysqli_query($linkbd, $sqlSuperavit));

            $superavit = $rowSuperavit[0];

            $queryReservas = "SELECT SUM(tsad.valor) FROM tesoreservas AS tsa, tesoreservas_det AS tsad WHERE tsa.estado = 'S' AND tsa.id = tsad.id_reserva AND tsa.vigencia = $vigencia AND tsa.fecha BETWEEN  '$fechaIni' AND '$fechaFin' AND tsad.rubro LIKE '$rowCuentasIngresos[0]%'";
            $rowReservas = mysqli_fetch_row(mysqli_query($linkbd, $queryReservas));

            $reservas = $rowReservas[0];

            array_push($datos, $rowCuentasIngresos[0]); //Codigo cuenta
            array_push($datos, $rowCuentasIngresos[1]); //Nombre cuenta
            array_push($datos, $presuInicial); //Presupuesto Inicial
            array_push($datos, $adiciones); //Adiciones
            array_push($datos, $reducciones); //Reduccciones
            array_push($datos, $definitivo); //definitivo 
            array_push($datos, $superavit); //Superavit 
            array_push($datos, $reservas); //Reservas

            array_push($detalles, $datos);
        }

        $out['detalles'] = $detalles;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();