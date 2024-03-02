<?php

	require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIniciales") {

        $sqlCodBarras = "SELECT codigo FROM codigosbarras WHERE tipo = '03' AND estado = 'S'";
        $rowCodBarras = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCodBarras));

        $out['codBarras'] = $rowCodBarras['codigo'];
    }

    if ($action == "buscaDatos") {
        $datos = [];
        $pagos = $_POST["pagos"];

        /* 
            $pagos[0][0] //consecutivo
            $pagos[0][0] //factura
            $pagos[0][0] //valorpago 
        */

        foreach ($pagos as $i => $pago) {
            $temp = [];
            
            $consecutivo = $pago[0];
            $numFactura = (int) $pago[1];
            $valorPago = (double) $pago[2];

            $sqlCortesDet = "SELECT id_cliente AS clienteId, estado_pago FROM srvcortes_detalle WHERE numero_facturacion = $numFactura";
            $rowCortesDet = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCortesDet));

            $sqlCliente = "SELECT cod_usuario AS codUsuario, id_tercero AS terceroId FROM srvclientes WHERE id = $rowCortesDet[clienteId]";
            $rowCliente = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCliente));

            $name = buscaNombreTerceroConId($rowCliente['terceroId']);
            $document = buscaDocumentoTerceroConId($rowCliente['terceroId']);

            $temp[] = $consecutivo;
            $temp[] = $numFactura;
            $temp[] = $rowCortesDet['clienteId'];
            $temp[] = $document;
            $temp[] = $rowCliente['codUsuario'];
            $temp[] = $name;
            $temp[] = $valorPago;
            $temp[] = $rowCortesDet['estado_pago'];
            array_push($datos, $temp);
        }

        $out['datos'] = $datos;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();