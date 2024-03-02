<?php

	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    require '../../../conversor.php';
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIni") {

        $activos = [];

        //Activos
        $sqlActivos = "SELECT placa, nombre, valor, referencia, modelo, serial, prototipo AS prototipoId, area AS dependenciaId, ubicacion AS ubicacionId, fechacom, fechact FROM acticrearact_det WHERE estado = 'S' ORDER BY codigo ASC";
        $resActivos = mysqli_query($linkbd, $sqlActivos);
        while ($rowActivos = mysqli_fetch_assoc($resActivos)) {
            
            $datosTemp = [];

            $sqlPrototipo = "SELECT nombre AS prototipo FROM acti_prototipo WHERE id = $rowActivos[prototipoId] AND estado = 'S'";
            $rowPrototipo = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlPrototipo));

            $sqlDependencia = "SELECT nombrearea AS dependencia FROM planacareas WHERE codarea = $rowActivos[dependenciaId] AND estado = 'S'";
            $rowDependencia = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlDependencia));

            $sqlUbicaciones = "SELECT nombre AS ubicacion FROM actiubicacion WHERE id_cc = $rowActivos[ubicacionId] AND estado = 'S'";
            $rowUbicaciones = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlUbicaciones));
            
            $datosTemp[] = $rowActivos['placa'];
            $datosTemp[] = $rowActivos['nombre'];
            $datosTemp[] = (string) $rowPrototipo['prototipo'];
            $datosTemp[] = (string) $rowDependencia['dependencia'];
            $datosTemp[] = (string) $rowUbicaciones['ubicacion'];
            $datosTemp[] = (string) $rowActivos['referencia'];
            $datosTemp[] = (string) $rowActivos['modelo'];
            $datosTemp[] = (string) $rowActivos['serial'];
            $datosTemp[] = $rowActivos['fechacom'];
            $datosTemp[] = $rowActivos['fechact'];
            $datosTemp[] = $rowActivos['valor'];
            array_push($activos, $datosTemp);
        }

        $out['activos'] = $activos;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();