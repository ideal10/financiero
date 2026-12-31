<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require_once 'comun.inc';
require 'funciones.inc';
require 'funcionesSP.inc.php';
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

/* Aquí van los códigos de usuario */
$codigosUsuarios = [
    
];

foreach ($codigosUsuarios as $codigo) {
    $sqlCliente = "SELECT id FROM srvclientes WHERE cod_usuario = '$codigo'";
    $rowCliente = ($legacyQueryResult = mysqli_query($linkbd, $sqlCliente)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $clienteId = $rowCliente['id'];

    $sqlCorteFactura = "SELECT numero_facturacion FROM srvcortes_detalle WHERE id_corte = 26 AND id_cliente = $clienteId";
    $rowCorteFactura = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteFactura)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $numeroFactura = $rowCorteFactura['numero_facturacion'];

    $sqlUpdate = "UPDATE srvfacturas SET venta_medidor = 97755 WHERE num_factura = $numeroFactura AND id_servicio = 1";
    mysqli_query($linkbd, $sqlUpdate);

    $sqlInsert = "
        INSERT INTO 
            srvdetalles_facturacion (
                corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, estado
            ) VALUES (
                26, $clienteId, $numeroFactura, 101, '2026-03-18', 1, 9, 97755, 0, 'S'
            )
    ";
    mysqli_query($linkbd, $sqlInsert);
}

echo "Otros cobros cargados con exito";
