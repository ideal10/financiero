<?php
require_once BASE_URL.'/Librerias/core/Helpers.php';

/**
    * Retorna el listado de facturas vencidas desde una factura inicial
    * @param {int} clienteId - El id del cliente ubicado en la tabla srvclientes
    * @param {int} facturaInicial - La factura desde que se va empezar a buscar las facturas vencidas, normalmente se inicia desde la factura pendiente de pago
    * @returns {array} Array con los datos de la factura inicial y las facturas vencidas y pendientes de pago encontradas
    * @throws {Error} Si el formato de entrada es inválido.
*/
function getFacturasPendientePago($clienteId, $facturaInicial) {
    $con = new Mysql();
    $sql = "SELECT id_corte, numero_facturacion, estado_pago 
    FROM srvcortes_detalle 
    WHERE id_cliente = $clienteId
    AND numero_facturacion <= $facturaInicial 
    AND numero_facturacion > (
        SELECT COALESCE(
        (
            SELECT numero_facturacion
            FROM srvcortes_detalle
            WHERE id_cliente = $clienteId
            AND numero_facturacion <= $facturaInicial
            AND estado_pago NOT IN ('V', 'S', 'N')
            ORDER BY numero_facturacion DESC
            LIMIT 1),
        0) -- Si no encuentra ninguna, usa 0 para incluir todas
    )
    ORDER BY numero_facturacion DESC;";
    $facturas = $con->select_all($sql);

    //Elimino facturas con estado 'N'
    $facturasFiltradas = array_filter($facturas, function($item) {
        return $item['estado_pago'] != 'N';
    });

    return $facturasFiltradas;
}