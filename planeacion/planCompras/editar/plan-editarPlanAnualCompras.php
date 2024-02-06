<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';

    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
    if($_POST){
        $intId = intval($_POST['id']);
        $strVigenciaActual = vigencia_usuarios($_SESSION['cedulausu']);
        $sql = "SELECT * FROM contraplancompras WHERE vigencia = '$strVigenciaActual' AND id = $intId";
        $request = mysqli_query($linkbd,$sql);
        var_dump($request);
    }
    die();
?>