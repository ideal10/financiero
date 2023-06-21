<?php
    require_once 'comun.inc';
    require 'funciones.inc';
    session_start();

    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8"); 
    
    $corteId = 1;

    $sqlCorteDetalle = "SELECT numero_facturacion FROM srvcortes_detalle WHERE id_corte = $corteId LIMIT 1";
    $resCorteDetalle = mysqli_query($linkbd, $sqlCorteDetalle);
    while ($rowCorteDetalle = mysqli_fetch_assoc($resCorteDetalle)) {
        $numeroFactura = $rowCorteDetalle['numero_facturacion'];

        $sqlDetalleFacturacion = "SELECT id_cliente, id_servicio, id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE numero_facturacion = $numeroFactura AND tipo_movimiento = '101' ORDER BY id_servicio, id_tipo_cobro ASC";
        $resDetalleFacturacion = mysqli_query($linkbd, $sqlDetalleFacturacion);
        while ($rowDetalleFacturacion = mysqli_fetch_assoc($resDetalleFacturacion)) {
            
            var_dump($rowDetalleFacturacion . "<br>");        
        }
    }
?>