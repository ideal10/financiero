<?php
    require_once "./Librerias/core/Helpers.php";
    require_once "./PHPExcel/Classes/PHPExcel.php";
    require_once "./tcpdf/tcpdf.php";
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $url = $_GET['url'];
    $arrUrl = explode("/",$url);
    $controller = $arrUrl[0];
    $method = $arrUrl[0];
    $params = "";

    if(!empty($arrUrl[1])){ //Comprobando si no está vacío el método
        if($arrUrl[1] != ""){
            $method = $arrUrl[1];
        }
    }

    if(!empty($arrUrl[2])){//Comprobando si no está vacío los parámetros
        if($arrUrl[2] != ""){
            for ($i=2; $i < count($arrUrl) ; $i++) { //Concatenando todos los parámetros
                $arrUrl[$i] = explode(".",$arrUrl[$i])[0];
                $params .= $arrUrl[$i].',';
            }
            $params =trim($params,',');//Eliminar el ultimo carácter
        }
    }
    require_once "./Librerias/Core/Autoload.php";
    require_once "./Librerias/Core/Load.php";


?>
