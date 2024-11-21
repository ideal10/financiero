<?php
require "comun.inc";

$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");

$data = [];
$sqlr = "SELECT * FROM estado_cuentas";
$result = mysqli_query($linkbd, $sqlr);
while($row = mysqli_fetch_array($result)) {
    array_push($data, $row[0]);
    array_push($data, json_decode($row[1]));
}

var_dump($data);

mysqli_close($linkbd);
