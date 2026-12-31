<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";

$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");

$data = [];
$sqlr = "SELECT * FROM estado_cuentas";
$result = mysqli_query($linkbd, $sqlr);
while($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
    $datos = json_decode($row[2]);
    echo $row[0]."-".$datos->codigo_catastro. "-". str_replace($datos->documento, "-","")."-".str_replace($datos->nombre_propietario, "-","")."-".str_replace($datos->direccion, "-","")."-".$datos->totales->liquidacion."<br>";
    //echo $row[0]." - ".$datos->codigo_catastro . " - ". $datos->documento." - ".$datos->nombre_propietario." - ".$datos->direccion." - ".$datos->liquidacion."<br>";
}

mysqli_close($linkbd);
