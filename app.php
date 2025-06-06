<?php
    $url = $_GET['url'];
    require_once "./Librerias/core/Autoload.php";
    require_once "./Librerias/core/Helpers.php";
    require_once "./Librerias/core/Router.php";
    require_once "./PHPExcel/Classes/PHPExcel.php";
    require_once "./tcpdf/tcpdf.php";
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    $router->dispatch();
?>
