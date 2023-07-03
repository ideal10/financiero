<?php
require_once 'comun.inc';
require 'funciones.inc';
session_start();
ini_set('max_execution_time',99999999);
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8"); 

$sqlInicial = "SELECT cod_usuario, servicio_id, valor_capital, interes FROM srv_temporal";
$resInicial = mysqli_query($linkbd, $sqlInicial);
while ($rowInicial = mysqli_fetch_row($resInicial)) {
    
    $srvCliente = "SELECT id FROM srvclientes WHERE cod_usuario = $rowInicial[0]";
    $rowCliente = mysqli_fetch_row(mysqli_query($linkbd, $srvCliente));

    $srvfacturas = "UPDATE srvfacturas SET deuda_anterior = $rowInicial[2], interes = interes + $rowInicial[3] WHERE cliente = $rowCliente[0] AND id_servicio = $rowInicial[1]";
    echo $srvfacturas . "<br>";

    $srvdetalles8 = "UPDATE srvdetalles_facturacion SET credito = $rowInicial[2] WHERE id_cliente = $rowCliente[0] AND id_servicio = $rowInicial[1] AND id_tipo_cobro = 8";
    echo $srvdetalles8 . "<br>";

    $srvdetalles10 = "UPDATE srvdetalles_facturacion SET credito = credito + $rowInicial[2] WHERE id_cliente = $rowCliente[0] AND id_servicio = $rowInicial[1] AND id_tipo_cobro = 10";
    echo $srvdetalles10 . "<br>";
}

echo "Actualizado2";
?>