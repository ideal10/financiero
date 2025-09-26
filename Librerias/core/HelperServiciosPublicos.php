<?php
require_once BASE_URL.'/Librerias/core/Helpers.php';

/**
    * Retorna el listado de facturas vencidas desde una factura inicial
    * @param int clienteId - El id del cliente ubicado en la tabla srvclientes
    * @param int facturaInicial - La factura desde que se va empezar a buscar las facturas vencidas, normalmente se inicia desde la factura pendiente de pago
    * @return array Array con los datos de la factura inicial y las facturas vencidas y pendientes de pago encontradas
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

/**
 * Obtiene la lista completa de los servicios almacenados en la base de datos
 * @return array Devuelve un objeto con los campos seleccionados de la tabla 
 */
function getServicios() {
    $con = new Mysql();
    $sqlServicios = "SELECT id, nombre, unidad_medida FROM srvservicios WHERE estado = 'S'";
    $resultServicios = $con->select_all($sqlServicios);
    return $resultServicios;
}

/**
 * Obtiene todas las ubicaciones activas desde la base de datos.
 *
 * Esta función realiza una consulta a la tabla `srv_ubicacion` para recuperar
 * todas las ubicaciones cuyo estado sea 'S' (activo). 
 * Devuelve un arreglo asociativo con los campos:
 * - `id`: Identificador de la ubicación (`id_ubicacion`).
 * - `nombre`: Nombre de la ubicación (`nombre_ubicacion`).
 *
 * @return array Retorna un arreglo de ubicaciones activas con sus respectivos id y nombre.
*/
function selectAllUbicaciones() {
    $con = new Mysql();
    $sqlUbicacion = "
        SELECT
            id_ubicacion AS id,
            nombre_ubicacion AS nombre
        FROM
            srv_ubicacion
        WHERE
            estado = 'S'
    ";
    $resultUbicaciones = $con->select_all($sqlUbicacion);
    return $resultUbicaciones;
}