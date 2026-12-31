<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

require "comun.inc";
require "funcionesSP.inc.php";
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8"); 



$totalIluminacion = 0;
	
$sqlEstratoUso = "SELECT uso FROM srvestratos WHERE id = '1'";
$resEstratoUso = mysqli_query($linkbd,$sqlEstratoUso);
$rowEstratoUso = $resEstratoUso ? mysqli_fetch_row($resEstratoUso) : null;

$sqlUsosDeSuelo = "SELECT porcentaje_alumbrado FROM srvusosdesuelo WHERE id = '$rowEstratoUso[0]'";
$resUsosDeSuelo = mysqli_query($linkbd,$sqlUsosDeSuelo);
$rowUsosDeSuelo = $resUsosDeSuelo ? mysqli_fetch_row($resUsosDeSuelo) : null;

$totalIluminacion = $rowUsosDeSuelo[0] / 100;
$totalIluminacion = $totalValorConsumo * $totalIluminacion;

echo $totalIluminacion;

?>