e<?php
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

        $origenes = array();

        $i = 01;

        $sqlDestinoCompra = "SELECT nombre FROM almdestinocompra WHERE codigo NOT IN ('00','01') ORDER BY codigo";
        $resDestinoCompra = mysqli_query($linkbd,$sqlDestinoCompra);
        while ($rowDestinoCompra = mysqli_fetch_row($resDestinoCompra)) {

            $temporal = array();

            array_push($temporal, $i);
            array_push($temporal, $rowDestinoCompra[0]);
            array_push($origenes, $temporal);

            $i++;
        }

        $sqlOrigenes = "SELECT nombre FROM actiorigenes WHERE estado = 'S'";
        $resOrigenes = mysqli_query($linkbd, $sqlOrigenes);
        while ($rowOrigenes = mysqli_fetch_row($resOrigenes)) {
            
            $temporal = array();

            array_push($temporal, $i);
            array_push($temporal, $rowOrigenes[0]);
            array_push($origenes, $temporal);

            $i++;
        }

        $out['origenes'] = $origenes;

        $clases = array();

        $sqlClase = "SELECT * FROM actipo WHERE niveluno = '0' AND estado = 'S'";
		$resClase = mysqli_query($linkbd,$sqlClase);
        while ($rowClase = mysqli_fetch_row($resClase)) {
            
            array_push($clases, $rowClase);
        }

        $out['clases'] = $clases;


        $prototipos = array();

        $sqlPrototipo = "SELECT id, nombre FROM acti_prototipo WHERE estado = 'S'";
        $resPrototipo = mysqli_query($linkbd, $sqlPrototipo);
        while ($rowPrototipo = mysqli_fetch_row($resPrototipo)) {
            
            array_push($prototipos, $rowPrototipo);
        }

        $out['prototipos'] = $prototipos;

        $dependencias = array();

        $sqlDependencia = "SELECT codarea, nombrearea FROM planacareas WHERE estado = 'S'";
        $resDependencia = mysqli_query($linkbd, $sqlDependencia);
        while ($rowDependencia = mysqli_fetch_row($resDependencia)) {
            
            array_push($dependencias, $rowDependencia);
        }

        $out['dependencias'] = $dependencias;

        $ubicaciones = array();
        
        $sqlUbicaciones = "SELECT id_cc, nombre FROM actiubicacion WHERE estado = 'S'";
        $resUbicaciones = mysqli_query($linkbd, $sqlUbicaciones);
        while ($rowUbicaciones = mysqli_fetch_row($resUbicaciones)){
            
            array_push($ubicaciones, $rowUbicaciones);
        }

        $out['ubicaciones'] = $ubicaciones;

        $centroCostos = array();

        $sqlCentroCosto = "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S'";
        $resCentroCosto = mysqli_query($linkbd, $sqlCentroCosto);
        while ($row =mysqli_fetch_row($res)){
            if($row[0]==$_POST['cc']){
                echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
            }else{
                echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
            }
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();