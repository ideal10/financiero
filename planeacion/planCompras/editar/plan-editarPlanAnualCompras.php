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
        $request = mysqli_query($linkbd,$sql)->fetch_assoc();
        if(!empty($request)){
            $duracion = explode('/',$request['duracionest']);
            $request['modalidades'] =mysqli_fetch_all(mysqli_query($linkbd,'SELECT * FROM contramodalidad'),MYSQLI_ASSOC);
            $request['duracionest'] = array('dias'=>$duracion[0],'meses'=>$duracion[1]);
            
            $arrResponse = array("status"=>true,"msg"=>"Datos traidos","data"=>$request);
            print_r($request);
            
        }else{
            $arrResponse = array("status"=>false,"msg"=>"Error de datos");
        }
        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
    }
    die();
?>