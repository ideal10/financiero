<?php
require_once 'comun.inc';
require 'funciones.inc';
session_start();
ini_set('max_execution_time',99999999);
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8"); 

$sqlInicial = "SELECT * FROM srv_temporal LIMIT 30";
$resInicial = mysqli_query($linkbd, $sqlInicial);
while ($rowInicial = mysqli_fetch_row($resInicial)) {

    $srvCliente = "SELECT id FROM srvclientes WHERE cod_usuario = $rowInicial[0]";
    $rowCliente = mysqli_fetch_row(mysqli_query($linkbd, $srvCliente));

    if ($rowCliente[0] != "") {
        $srvfacturas = "UPDATE srvfacturas SET deuda_anterior = $rowInicial[2], interes = interes + $rowInicial[3] WHERE cliente = $rowCliente[0] AND id_servicio = $rowInicial[1]";
        mysqli_query($linkbd, $srvfacturas);
    
        $srvdetalles8 = "UPDATE srvdetalles_facturacion SET credito = $rowInicial[2] WHERE id_cliente = $rowCliente[0] AND id_servicio = $rowInicial[1] AND id_tipo_cobro = 8";
        mysqli_query($linkbd, $srvdetalles8);
    
        $srvdetalles10 = "UPDATE srvdetalles_facturacion SET credito = credito + $rowInicial[2] WHERE id_cliente = $rowCliente[0] AND id_servicio = $rowInicial[1] AND id_tipo_cobro = 10";
        mysqli_query($linkbd, $srvdetalles10);
    }
}

echo "Actualizado2";
?>