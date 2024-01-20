<?php

	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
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

        $modalidades = [];
        $productos = [];
        $clasificadoresB = [];
        $clasificadoresS = [];
        $fuentes = [];

        //Modalidad de selección
        $sqlModalidad = "SELECT id, modalidad FROM contramodalidad WHERE estado = 'S' ORDER BY id ASC";
        $resModalidad = mysqli_query($linkbd, $sqlModalidad);
        while ($rowModalidad = mysqli_fetch_row($resModalidad)) {
            
            array_push($modalidades, $rowModalidad);
        }

        $sqlProducto = "SELECT codigo, nombre FROM productospaa WHERE estado = 'S'";
        $resProducto = mysqli_query($linkbd, $sqlProducto);
        while ($rowProducto = mysqli_fetch_row($resProducto)) {
            
            array_push($productos, $rowProducto);
        }

        $sqlBienesTransportables = "SELECT grupo, nombre FROM ccpetbienestransportables WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 7";
        $resBienesTransportables = mysqli_query($linkbd, $sqlBienesTransportables);
        while ($rowBienesTransportables = mysqli_fetch_row($resBienesTransportables)) {
            
            array_push($clasificadoresB, $rowBienesTransportables);
        }

        $sqlServicios = "SELECT grupo, titulo FROM ccpetservicios WHERE version=(SELECT MAX(version) FROM ccpetservicios ) AND LENGTH(grupo) = 7";
        $resServicios = mysqli_query($linkbd, $sqlServicios);
        while ($rowServicios = mysqli_fetch_row($resServicios)) {
            
            array_push($clasificadoresS, $rowServicios);
        }

        $sqlFuente = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo WHERE version=(SELECT MAX(version) FROM ccpet_fuentes_cuipo )";
        $resFuente = mysqli_query($linkbd, $sqlFuente);
        while ($rowFuente = mysqli_fetch_row($resFuente)) {
            
            array_push($fuentes, $rowFuente);
        }

        $out['modalidades'] = $modalidades;
        $out['productos'] = $productos;
        $out['clasificadoresB'] = $clasificadoresB;
        $out['clasificadoresS'] = $clasificadoresS;
        $out['fuentes'] = $fuentes;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();