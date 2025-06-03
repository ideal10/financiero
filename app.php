<?php
    require_once "./Librerias/core/Helpers.php";
    require_once "./PHPExcel/Classes/PHPExcel.php";
    require_once "./tcpdf/tcpdf.php";
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $url = $_GET['url'];//Si la url está vacía, me devuelva al inicio
    $arrUrl = explode("/",$url); // Dividie o explota la url
    $controllerFile = "Controladores/";
    $controller = "";
    $method="";
    $params="";
    for ($i=0; $i < count($arrUrl); $i++) {
        $cont = str_replace(".php","",ucwords($arrUrl[$i])).".php";
        if(file_exists($controllerFile.$cont)){
            $controller = $cont;
            $method = isset($arrUrl[$i+1]) ? $arrUrl[$i+1] : $cont;
            $method = str_replace(".php","",$method);
            if(isset($arrUrl[$i+2])){
                $params = implode(",",array_slice($arrUrl,$i+2));
                $params = str_replace(".php","",$params);
            }
            $controllerFile = $controllerFile.$controller;
            break;
        }else{
            $controllerFile.=str_replace(".php","",$cont)."/";
        }
    }
    require_once "./Librerias/core/Autoload.php";
    require_once "./Librerias/core/Load.php";


?>
