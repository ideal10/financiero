e<?php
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

        $clases = array();

        $sqlClase = "SELECT * FROM actipo WHERE niveluno = '0' AND estado = 'S'";
		$resClase = mysqli_query($linkbd,$sqlClase);
        while ($rowClase = mysqli_fetch_row($resClase)) {
            
            array_push($clases, $rowClase);
        }

        $out['clases'] = $clases;
    }

    if ($action == 'buscarGrupos') {

        $grupos = array();

        $clase = $_GET['clase'];

        $sqlr = "SELECT * FROM actipo WHERE niveluno='$clase' AND estado = 'S' ";
        $resp = mysqli_query($linkbd,$sqlr);
        while ($row = mysqli_fetch_row($resp)) {
            
            array_push($grupos, $row);
        }

        $out['grupos'] = $grupos;
    }

    if ($action == "buscarTipos") {

        $clase = $_GET['clase'];
        $grupo = $_GET['grupo'];
        $tipos = array();
        
        $sqlr = "SELECT * FROM actipo WHERE niveluno = '$grupo' AND niveldos = '$clase' AND estado = 'S' ";
		$resp = mysqli_query($linkbd,$sqlr);
        while ($row = mysqli_fetch_row($resp)) {
            
            array_push($tipos, $row);
        }

        $out['tipos'] = $tipos;
    }

    if ($action == "buscarActivos") {

        //filtros

        //fecha de creacion documento
        if ($_POST['fechaIni'] != "" && $_POST['fechaFin'] != "") {

            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaIni'], $f);
			$fechaIni = $f[3]."-".$f[2]."-".$f[1];

            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaFin'], $f);
			$fechaFin = $f[3]."-".$f[2]."-".$f[1];

            $filtroFechas = "AND CAB.fechareg BETWEEN '$fechaIni' AND '$fechaFin' ";
        }
        else {
            $filtroFechas = "";
        }

        //placas

        if ($_POST['placaIni'] != "" && $_POST['placaFin']) {

            $filtroPlacas = "AND DET.placa BETWEEN '$_POST[placaIni]' AND '$_POST[placaFin]' ";
        }
        else {
            $filtroPlacas = "";
        }

        //clase, grupo y tipo

        if ($_POST['clase'] != "") {

            $filtroClase = "AND DET.clasificacion = '$_POST[clase]' ";
        }
        else {
            $filtroClase = "";
        }

        if ($_POST['grupo'] != "") {

            $filtroGrupo = "AND DET.grupo = '$_POST[grupo]' ";
        }
        else {
            $filtroGrupo = "";
        }

        if ($_POST['tipo'] != "") {

            $filtroTipo = "AND DET.tipo = '$_POST[tipo]' ";
        }
        else {
            $filtroTipo = "";
        }

        $activos = array();

        $sqlActivos = "SELECT DET.placa, DET.nombre, CAB.fechareg, DET.fechacom, DET.fechact, DET.clasificacion, DET.grupo, DET.tipo FROM acticrearact_det AS DET INNER JOIN acticrearact AS CAB ON CAB.codigo = DET.codigo WHERE DET.estado='S' $filtroFechas $filtroPlacas $filtroGrupo $filtroGrupo $filtroTipo ORDER BY DET.codigo ASC";
        $resActivos = mysqli_query($linkbd, $sqlActivos);
        while ($rowActivos = mysqli_fetch_row($resActivos) ) {
            
            $datosActi = array();

            $fechaRegistro = date("d/m/Y", strtotime($rowActivos[2]));
            $fechaCompra = date("d/m/Y", strtotime($rowActivos[3]));
            $fechaActivacion = date("d/m/Y", strtotime($rowActivos[4]));

            $sqlClase = "SELECT nombre FROM actipo WHERE codigo = '$rowActivos[5]' AND niveluno = '0' AND estado = 'S'";
            $rowClase = mysqli_fetch_row(mysqli_query($linkbd, $sqlClase));

            $clase = $rowActivos[5] . " - " . $rowClase[0];

            $sqlGrupo = "SELECT nombre FROM actipo WHERE codigo = '$rowActivos[6]' AND niveluno='$rowActivos[5]' AND estado = 'S'";
            $rowGrupo = mysqli_fetch_row(mysqli_query($linkbd, $sqlGrupo));

            $grupo = $rowActivos[6] . " - " . $rowGrupo[0];

            $sqlTipo = "SELECT nombre FROM actipo WHERE codigo = '$rowActivos[7]' AND niveluno = '$rowActivos[6]' AND niveldos = '$rowActivos[5]' AND estado = 'S'";
            $rowTipo = mysqli_fetch_row(mysqli_query($linkbd, $sqlTipo));

            $tipo = $rowActivos[7] . " - " . $rowTipo[0];

            array_push($datosActi, $rowActivos[0]); //placa
            array_push($datosActi, $rowActivos[1]); //nombre
            array_push($datosActi, $fechaRegistro); 
            array_push($datosActi, $fechaCompra); 
            array_push($datosActi, $fechaActivacion); 
            array_push($datosActi, $clase); 
            array_push($datosActi, $grupo); 
            array_push($datosActi, $tipo); 

            array_push($activos, $datosActi);
        }

        $out['activos'] = $activos;

    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();