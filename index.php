<?php
	require_once 'comun.inc';
	$url = !empty($_GET['url']) ? $_GET['url'] : 'auth/login';
    require_once "./Librerias/core/Autoload.php";
    require_once "./Librerias/core/Helpers.php";
    require_once "./Librerias/core/Router.php";
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
?>
