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

        $sqlClase = "SELECT * from actipo where niveluno = '0' and estado = 'S'";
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
        
        $sqlr = "SELECT * FROM actipo WHERE niveluno = '$grupo' AND niveldos = '$clase' and estado = 'S' ";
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

        $sqlActivos = "SELECT DET.placa, DET.nombre, CAB.fechareg, DET.fechacom, DET.fechact, DET.clasificacion, DET.grupo, DET.tipo,  FROM acticrearact_det AS DET INNER JOIN acticrearact AS CAB ON CAB.codigo = DET.codigo WHERE DET.estado='S' $filtroFechas $filtroPlacas $filtroGrupo $filtroGrupo $filtroTipo ORDER BY DET.codigo ASC";
        $resActivos = mysqli_query($linkbd, $sqlActivos);
        while ($rowActivos = mysqli_fetch_row($resActivos) ) {
            
            var_dump($rowActivos);
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();