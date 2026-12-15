<?php
require_once BASE_URL.'/Librerias/core/Helpers.php';

/**
    * Retorna el listado de facturas vencidas desde una factura inicial
    * @param int clienteId - El id del cliente ubicado en la tabla srvclientes
    * @param int facturaInicial - La factura desde que se va empezar a buscar las facturas vencidas, normalmente se inicia desde la factura pendiente de pago
    * @return array Array con los datos de la factura inicial y las facturas vencidas y pendientes de pago encontradas
*/
function getFacturasPendientePago($clienteId, $facturaInicial) {
    $con = getConexion();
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
    $facturasFiltradas = is_array($facturas) ? array_filter($facturas, fn($item) => $item['estado_pago'] != 'N') : [];

    return $facturasFiltradas;
}

/**
 * Obtiene la lista completa de los servicios almacenados en la base de datos
 * @return array Devuelve un objeto con los campos seleccionados de la tabla 
 */
function getServicios() {
    $con = getConexion();
    $sqlServicios = "SELECT id, nombre, unidad_medida, cc, seccion_presupuestal AS dependencia FROM srvservicios WHERE estado = 'S'";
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
    $con = getConexion();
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

/**
 * Obtiene todas los estratos activos desde la base de datos.
 *
 * Esta función realiza una consulta a la tabla `srvestratos` para recuperar
 * todas los estratos cuyo estado sea 'S' (activo). 
 * Devuelve un arreglo asociativo con los campos:
 * - `id`: Identificador del estrato (`id_estrato`).
 * - `nombre`: Nombre de la estrato (`nombre_estrato`).
 *
 * @return array Retorna un arreglo de estratos activos con sus respectivos id y nombre.
*/
function selectAllEstratos() {
    $con = getConexion();
    $sqlEstratos = "
        SELECT
            id,
            descripcion AS nombre
        FROM
            srvestratos
        WHERE
            estado = 'S'
    ";
    $resultEstratos = $con->select_all($sqlEstratos);
    return $resultEstratos;
}

/**
 * Obtiene todas las clases activas desde la base de datos.
 *
 * Esta función realiza una consulta a la tabla `srv_clases` para recuperar
 * todas las clases cuyo estado sea 'S' (activo). 
 * Devuelve un arreglo asociativo con los campos:
 * - `id`: Identificador de la clase (`id_clase`).
 * - `nombre`: Nombre de la clase (`nombre_clase`).
 *
 * @return array Retorna un arreglo de estratos activos con sus respectivos id y nombre.
*/
function selectAllClasesUso() {
    $con = getConexion();
    $sqlClases = "
        SELECT
            id_clase AS id,
            nombre_clase AS nombre
        FROM
            srv_clases
        WHERE
            estado = 'S'
    ";
    $resultClases = $con->select_all($sqlClases);
    return $resultClases;
}

/**
 * Obtiene todas los barrios activos desde la base de datos.
 *
 * Esta función realiza una consulta a la tabla `srvbarrios` para recuperar
 * todas los barrios cuyo estado sea 'S' (activo). 
 * Devuelve un arreglo asociativo con los campos:
 * - `id`: Identificador del barrio (`id_barrio`).
 * - `nombre`: Nombre de la barrio (`nombre_barrio`).
 *
 * @return array Retorna un arreglo de barrios activos con sus respectivos id y nombre.
*/
function selectAllBarrios() {
    $con = getConexion();
    $sqlBarrios = "
        SELECT
            id,
            nombre
        FROM
            srvbarrios
        WHERE
            estado = 'S'
    ";
    $resultBarrios = $con->select_all($sqlBarrios);
    return $resultBarrios;
}

/**
 * Obtiene todas las rutas activas desde la base de datos.
 *
 * Esta función realiza una consulta a la tabla `srvrutas` para recuperar
 * todas las rutas cuyo estado sea 'S' (activo). 
 * Devuelve un arreglo asociativo con los campos:
 * - `id`: Identificador de la ruta (`id_ruta`).
 * - `nombre`: Nombre de la ruta (`nombre_ruta`).
 *
 * @return array Retorna un arreglo de rutas activos con sus respectivos id y nombre.
*/
function selectAllRutas() {
    $con = getConexion();
    $sqlRutas = "
        SELECT
            id,
            nombre
        FROM
            srvrutas
        WHERE
            estado = 'S'
        ORDER BY
            id ASC
    ";
    $resultRutas = $con->select_all($sqlRutas);
    return $resultRutas;
}

/**
 * Obtiene una lista paginada de registros de la tabla `terceros` según un término de búsqueda.
 *
 * Calcula el número total de páginas y retorna los resultados correspondientes
 * a la página actual junto con la cantidad total de páginas disponibles.
 *
 * @param string $campoBusqueda Texto utilizado para filtrar los registros por cédula/NIT o nombre/razón social.
 * @param int    $limitePagina  Cantidad de registros a mostrar por página.
 * @param int    $paginaActual  Número de página actual (1 en adelante).
 *
 * @return array {
 *     @type array $data  Lista de registros obtenidos según el filtro y la paginación.
 *     @type int   $total Número total de páginas calculadas según la cantidad total de registros.
 * }
 */
function getAllTercerosPaginacion($campoBusqueda, $limitePagina, $paginaActual) {
    $con = getConexion();
    $limit = $inicio = "";

    $inicio = ($paginaActual - 1) * $limitePagina;

    if (!empty($limitePagina)) {
        $limit = "LIMIT $inicio, $limitePagina";
    }

    $sqlTerceros = "SELECT *,CASE WHEN razonsocial IS NULL OR razonsocial = ''
    THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
    ELSE razonsocial END AS nombre
    FROM terceros WHERE cedulanit LIKE '$campoBusqueda%'
    OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE '%$campoBusqueda%' $limit";
    $row = $con->select_all($sqlTerceros);
    
    $sqlTotal = "SELECT COUNT(*) AS total
    FROM terceros WHERE cedulanit LIKE '$campoBusqueda%'
    OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE '%$campoBusqueda%'";
    $totalRegistros = $con->select($sqlTotal)["total"];
    $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
    $totalPages = $totalPages == 0 ? 1 : $totalPages;

    return ["data"=>$row,"total"=>$totalPages];
}

function getAllClientesPaginacion($campoBusqueda, $limitePagina, $paginaActual) {
    $con = getConexion();
    $limit = $filtroBusqueda = "";


    $inicio = ($paginaActual - 1) * $limitePagina;

    if (!empty($limitePagina)) {
        $limit = "LIMIT $inicio, $limitePagina";
    }

    if (!empty($campoBusqueda)) {
        $filtroBusqueda = " AND cliente.cod_usuario LIKE '%$campoBusqueda%' OR tercero.cedulanit LIKE '$campoBusqueda%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$campoBusqueda%'";
    }

    $sqlClientes = "
        SELECT
            cliente.id,
            cliente.cod_usuario,
            cliente.cod_catastral,
            direccion.direccion,
            CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_usuario,
            tercero.cedulanit AS documento
        FROM
            srvclientes cliente
        INNER JOIN
            terceros tercero ON tercero.id_tercero = cliente.id_tercero
        INNER JOIN 
            srvdireccion_cliente direccion ON direccion.id_cliente = cliente.id
        WHERE
            cliente.estado = 'S'
            $filtroBusqueda
        ORDER BY cliente.id ASC
        $limit
    ";
    $rowClientes = $con->select_all($sqlClientes);

    $sqlTotal = "
        SELECT
            COUNT(*) AS total
        FROM
            srvclientes cliente
        INNER JOIN
            terceros tercero ON tercero.id_tercero = cliente.id_tercero
        INNER JOIN 
            srvdireccion_cliente direccion ON direccion.id_cliente = cliente.id
        WHERE 
            cliente.estado = 'S'
            $filtroBusqueda
    ";
    $totalRegistros = $con->select($sqlTotal)["total"];
    $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
    $totalPages = $totalPages == 0 ? 1 : $totalPages;

    return ["data"=>$rowClientes,"total"=>$totalPages];
}

/**
 * Obtiene todas las cuentas bancarias activas desde la base de datos.
 * @return array Retorna un arreglo de cuentas activass con sus respectivos la cuenta contable, documento de banco, cuenta bancaria, tipo cuenta y nombre del banco
*/
function getCuentasBanco() {
    $con = getConexion();
    $sqlBancos = "
        SELECT 
            B.cuenta AS cuenta_contable,
            B.tercero AS documento_tercero,
            B.ncuentaban AS cuenta_bancaria,
            B.tipo AS tipo_cuenta,
            T.razonsocial AS nombre_banco 
        FROM 
            tesobancosctas B 
        JOIN 
            terceros T 
            ON B.tercero = T.cedulanit 
        WHERE 
            B.estado = 'S'
    ";
    $row = $con->select_all($sqlBancos);
    return $row;
}

/**
 * Obtiene los periodos de corte liquidados desde la base de datos.
 *
 * Esta función establece el idioma de los nombres de los meses en español
 * y consulta la tabla `srvcortes` para obtener la información de los cortes
 * registrados. 
 *
 * Los resultados son devueltos en orden descendente por número de corte.
 */
function getPeriodosLiquidados() {
    $con = getConexion();
    $sql = "SET lc_time_names = 'es_ES'";
    $con->select($sql);

    $sqlCortes = "
        SELECT
            numero_corte, 
            UPPER(MONTHNAME(fecha_inicial)) AS mes_inicial, 
            UPPER(MONTHNAME(fecha_final)) AS mes_final, 
            YEAR(fecha_inicial) AS vigencia_inicial, 
            YEAR(fecha_final) AS vigencia_final
        FROM
            srvcortes
        ORDER BY
            numero_corte DESC
    ";
    $rowCortes = $con->select_all($sqlCortes);
    return $rowCortes;
}

/**
 * Calcula el promedio de consumo de los últimos 7 periodos de lectura por cliente.
 *
 * Esta función recibe el identificador de un periodo actual y calcula el promedio
 * de consumo para cada cliente tomando en cuenta las últimas siete lecturas
 * (el periodo actual y los seis anteriores). 
 *
 * La información se obtiene de la tabla `srvlectura`, filtrando únicamente
 * los registros correspondientes al servicio con `id_servicio = 1`.
 *
 * @param int $periodoId Identificador del periodo actual a partir del cual se calcularán las últimas siete lecturas.
 * @return array Retorna un arreglo asociativo con el promedio de consumo por cliente.  
 */
function getCalculaPromedioUltimas7Lecturas(int $periodoId) {
    $con = getConexion();
    $periodoInicial = $periodoId - 6;
    $periodoFinal = $periodoId;
    $sqlLectura = "
        SELECT
            id_cliente,
            ROUND(AVG(consumo)) AS promedio_consumo
        FROM
            srvlectura
        WHERE
            id_servicio = 1
            AND corte BETWEEN $periodoInicial AND $periodoFinal
        GROUP BY
            id_cliente
    ";
    $rowPromedios = $con->select_all($sqlLectura);
    return $rowPromedios;
}