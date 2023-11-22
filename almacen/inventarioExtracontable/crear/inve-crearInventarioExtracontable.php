<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");
	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../conversor.php';
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIniciales") {

        $terceros = [];
        $articulos = [];
        $dependencias = [];

        $sqlTercero = "SELECT nombre1, nombre2, apellido1, apellido2, cedulanit, razonsocial, tipodoc FROM terceros WHERE estado = 'S'";
        $resTercero = mysqli_query($linkbd, $sqlTercero);
        while ($rowTerceros = mysqli_fetch_row($resTercero)) {
            
            $temporal = array();

            if ($rowTerceros[6] == "31") {

                $nombre = $rowTerceros[5];
            }
            else {

                $nombre = $rowTerceros[0] . " " . $rowTerceros[1] . " " . $rowTerceros[2] . " " . $rowTerceros[3];
            }

            array_push($temporal, $rowTerceros[4]);
            array_push($temporal, $nombre);
            array_push($terceros, $temporal);
        }

        $sqlArticulos = "SELECT codigo, grupoinven, nombre FROM almarticulos WHERE estado = 'S'";
        $resArticulos = mysqli_query($linkbd, $sqlArticulos);
        while ($rowArticulos = mysqli_fetch_row($resArticulos)) {
            
            $datosTemp = [];
            $codArticulo = $nombre = $unidad = "";

            $codArticulo = $rowArticulos[1].$rowArticulos[0];
            $nombre = $rowArticulos[2];

            $sqlUnidad = "SELECT unidad FROM almarticulos_det WHERE articulo = $codArticulo";
            $resUnidad = mysqli_query($linkbd, $sqlUnidad);
            $rowUnidad = mysqli_fetch_row($resUnidad);

            if ($rowUnidad[0] != null && $rowUnidad != "") {
                $unidad = $rowUnidad[0];
            }
            else {
                $unidad = "";
            }

            $datosTemp[] = $codArticulo;
            $datosTemp[] = $nombre;
            $datosTemp[] = $unidad;
            array_push($articulos, $datosTemp);
        }
        
        $sqlDependencia = "SELECT codarea, nombrearea FROM planacareas WHERE estado = 'S'";
        $resDependencia = mysqli_query($linkbd, $sqlDependencia);
        while ($rowDependencia = mysqli_fetch_row($resDependencia)) {
            
            array_push($dependencias, $rowDependencia);
        }

        $out['dependencias'] = $dependencias;
        $out['terceros'] = $terceros;
        $out['articulos'] = $articulos;
    }

    if ($action == "guardar") {

        $tipoMov = $consecutivo = $fecha = $motivo = $ciudad = $lugar = $tercero = $descripcion = $usuario = "";
        $total = 0;
        $listadoArticulos = [];

        $tipoMov = (isset($_POST['movimiento'])) ? $_POST['movimiento'] : 0;
        $consecutivo = isset($_POST['consecutivo']);
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();