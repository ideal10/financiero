<?php
require_once 'comun.inc';
require 'funciones.inc';
session_start();
ini_set('max_execution_time',99999999);
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8"); 

$sqlRecaudos = "SELECT cod_usuario FROM srv_recaudo_factura WHERE estado = 'ACTIVO' ORDER BY codigo_recaudo ASC";
$resRecaudos = mysqli_query($linkbd, $sqlRecaudos);
while ($rowRecaudos = mysqli_fetch_row($resRecaudos)) {
    
    $queryClear1 = "DELETE FROM srv_temporal WHERE cod_usuario = '$rowRecaudos[0]'";
    mysqli_query($linkbd, $queryClear1);
}    

$sqlAcuerdos = "SELECT cod_usuario FROM srv_acuerdo_cab WHERE estado_acuerdo = 'Activo' ORDER BY codigo_acuerdo ASC";
$resAcuerdos = mysqli_query($linkbd, $sqlAcuerdos);
while ($rowAcuerdos = mysqli_fetch_row($resAcuerdos)) {
    
    $queryClear2 = "DELETE FROM srv_temporal WHERE cod_usuario = '$rowAcuerdos[0]'";
    mysqli_query($linkbd, $queryClear2);
}

echo "Actualizado";
?>