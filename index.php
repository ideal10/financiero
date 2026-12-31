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

    // A path of the AMS bridge that has no api/*.php script: AMS reads JSON, not the
    // login page the front controller would send it to.
    if (str_starts_with((string) ($_GET['url'] ?? ''), 'api/')) {
        require_once __DIR__ . '/vendor/autoload.php';
        \App\Http\AmsAnswer::failure(\App\Http\AmsAnswer::ENDPOINT_MISSING)->send();
    }

	require_once 'comun.inc';
	$url = !empty($_GET['url']) ? $_GET['url'] : 'auth/login';
    require_once "./Librerias/core/Autoload.php";
    require_once "./Librerias/core/Helpers.php";
    \App\Http\Kernel::handleLegacyUrl($url);
?>
