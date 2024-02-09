<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../conversor.php';
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $arrData = array();
    $strVigenciaActual = vigencia_usuarios($_SESSION['cedulausu']);
    $sql = "SELECT *,DATE_FORMAT(fechaestinicio,'%d/%m/%Y') as fecha FROM contraplancompras WHERE vigencia = '$strVigenciaActual' ORDER BY id DESC";
    $request= mysqli_query($linkbd,$sql);
    $arrReplace = ['-',' ',''];
    while ($row =mysqli_fetch_row($request)) {
        $arrRow = array();
        $modalidad = mysqli_fetch_row(mysqli_query($linkbd,"SELECT modalidad FROM contramodalidad WHERE id='$row[8]'"))[0];
        $arrDuracion = explode("/",$row[7]);
        $arrDuracion[0] = intval($arrDuracion[0]);
        $arrDuracion[1] = intval($arrDuracion[1]);
        
        if($arrDuracion[0]>0)$duracion = $arrDuracion[0]." dias";
        if($arrDuracion[1]>0)$duracion = $arrDuracion[1]." meses";
        if($arrDuracion[1]>0 && $arrDuracion[0]>0)$duracion = $arrDuracion[0]." dias ".$arrDuracion[1]." meses";
        
        array_push($arrRow,$row[0]);
        array_push($arrRow,wordwrap(str_replace($arrReplace," ",$row[4]),8,"\n"));
        array_push($arrRow,wordwrap(str_replace($arrReplace," ",$row[16]),20,"\n"));
        array_push($arrRow,$row[5]);
        array_push($arrRow,$row[18]);
        array_push($arrRow,$duracion);
        array_push($arrRow,$modalidad);
        array_push($arrRow,str_replace($arrReplace,"\n",$row[9]));
        array_push($arrRow,$row[10]);
        array_push($arrRow,$row[11]);
        array_push($arrRow,$row[17]);
        array_push($arrData,$arrRow);
        
    }
    echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
    die();
?>