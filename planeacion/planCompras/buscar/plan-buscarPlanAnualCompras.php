<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../conversor.php';
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $arrData = array();
    $strVigenciaActual = vigencia_usuarios($_SESSION['cedulausu']);
    $sql = "SELECT * FROM contraplancompras WHERE vigencia = '$strVigenciaActual' ORDER BY id DESC";
    $result= mysqli_query($linkbd,$sql);
    while ($row =mysqli_fetch_row($result)) {
        $arrRow = array();
        array_push($arrRow,$row[0]);
        array_push($arrRow,$row[4]);
        array_push($arrRow,$row[16]);
        array_push($arrRow,$row[5]);
        array_push($arrRow,$row[6]);
        array_push($arrRow,$row[7]);
        array_push($arrRow,$row[8]);
        array_push($arrRow,$row[9]);
        array_push($arrRow,$row[10]);
        array_push($arrRow,$row[11]);
        array_push($arrRow,$row[17]);
        array_push($arrData,$arrRow);
        
    }
    echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
    die();
?>