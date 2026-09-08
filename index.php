<?php
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ERROR);

    ini_set('log_errors', '1');

    $logDir = __DIR__ . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
        file_put_contents($logDir . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\n");
    }

    ini_set('error_log', $logDir . DIRECTORY_SEPARATOR . 'php_errors.log');

	require_once 'comun.inc';
	$url = !empty($_GET['url']) ? $_GET['url'] : 'auth/login';
    require_once "./Librerias/core/Autoload.php";
    require_once "./Librerias/core/Helpers.php";
    require_once "./Librerias/core/Router.php";

    
?>
