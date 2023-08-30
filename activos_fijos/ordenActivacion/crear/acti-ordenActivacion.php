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

        $sqlClase = "SELECT codigo, nombre FROM actipo WHERE niveluno = '0' AND estado = 'S'";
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
        while ($rowCentroCosto = mysqli_fetch_row($resCentroCosto)) {
           
            array_push($centroCostos, $rowCentroCosto);
        }

        $out['centroCostos'] = $centroCostos;

        $disposiciones = array();

        $sqlDisposicion = "SELECT id, nombre FROM acti_disposicionactivos WHERE estado = 'S' ";
        $resDisposicion = mysqli_query($linkbd, $sqlDisposicion);
        while ($rowDisposicion = mysqli_fetch_row($resDisposicion)) {

            array_push($disposiciones, $rowDisposicion);	 	 
        }	 	

        $out['disposiciones'] = $disposiciones;

        $sqlOrden = "SELECT MAX(codigo+1) FROM acticrearact";
        $rowOrden = mysqli_fetch_row(mysqli_query($linkbd, $sqlOrden));

        $out['codigoOrden'] = $rowOrden[0];
    }

    if ($action == 'armarPlaca') {

        $clasificacion = $_GET['placa'];

        $sqlPlaca = "SELECT MAX(SUBSTR(placa, 7, 4) * 1) FROM acticrearact_det WHERE SUBSTR(placa, 1, 6) LIKE '$clasificacion%' AND tipo_mov = '101' ORDER BY placa ASC";
        $rowPlaca = mysqli_fetch_row(mysqli_query($linkbd, $sqlPlaca));

        $orden = $rowPlaca[0] + 1;
        $orden = $clasificacion.substr("0000".$orden, -4);

        $out['placa'] = $orden;
    }

    if ($action == 'guardar') {

        //guarda primero en modulo y luego hace contabilidad

        $direccion = "../../../informacion/proyectos/temp/";
        $codigoOrden = $_POST['orden'];
        $origen = $_POST['origen'];
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fechaRegistro"], $f);
        $fechaRegistro = $f[3]."-".$f[2]."-".$f[1];

        for ($i=0; $i < count($_POST['activosGuardar']); $i++) { 
            
            $placa = $_POST['activosGuardar'][$i][0];
            $nombre = $_POST['activosGuardar'][$i][1];
            $clase = $_POST['activosGuardar'][$i][2];
            $grupo = $_POST['activosGuardar'][$i][3];
            $tipo = $_POST['activosGuardar'][$i][4];
            $prototipo = $_POST['activosGuardar'][$i][5];
            $dependencia = $_POST['activosGuardar'][$i][6];
            $ubicacion = $_POST['activosGuardar'][$i][7];
            $centroCosto = $_POST['activosGuardar'][$i][8];
            $disposicion = $_POST['activosGuardar'][$i][9];
            $valor = $_POST['activosGuardar'][$i][10];
            $referencia = $_POST['activosGuardar'][$i][11];
            $modelo = $_POST['activosGuardar'][$i][12];
            $serial = $_POST['activosGuardar'][$i][13];
            $estadoActivo = $_POST['activosGuardar'][$i][14];
            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["activosGuardar"][15], $f);
            $fechaCompra = $f[3]."-".$f[2]."-".$f[1];
            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["activosGuardar"][16], $f);
            $fechaActivacion =  $f[3]."-".$f[2]."-".$f[1];
            $unidadMedida = $_POST['activosGuardar'][$i][17];

            if ($_POST['activosGuardar'][$i][18] == true) {
                $bloque = 1;
            }
            else {
                $bloque = 0;
            }

            $numeroMeses = $_POST['activosGuardar'][$i][19];

            $fotoNombre = $_FILES['activosGuardar']['name'][$i][0];
            $fichaNombre = $_FILES['activosGuardar']['name'][$i][1];
            $fotoTmp = $_FILES['activosGuardar']['tmp_name'][0][0];
            $fichaTmp = $_FILES['activosGuardar']['tmp_name'][0][1];

            //subida de foto
            if ($fotoNombre != "") {
                $targetFile1 = $direccion.basename($fotoNombre);
                move_uploaded_file($fotoTmp, $targetFile1);
            }
            
            //subida ficha
            if ($fichaNombre != "") {
                $targetFile2 = $direccion.basename($fichaNombre);
                move_uploaded_file($fotoTmp, $targetFile1);
            }

            $sqlActivosDet = "INSERT INTO acticrearact_det (codigo, placa, nombre, clasificacion, grupo, tipo, prototipo, area, ubicacion, cc, )";
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();