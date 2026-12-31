<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require '../../comun.inc';
    require '../../funciones.inc';

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = ['error' => false];

    $maxVersion = ultimaVersionGastosCCPET();

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if($action == 'saldoCuentaCcpet'){
        
    }