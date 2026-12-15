<?php

class UsuariosModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    /**
     * Obtiene el código de usuario más alto registrado y genera el siguiente código correlativo.
     *
     * @return string Código de usuario generado.
     */
    public function getCodigoUsuario() {
        $sqlCodigo = "SELECT MAX(cod_usuario) AS cod_usuario FROM srvclientes";
        $codigo = $this->select($sqlCodigo)['cod_usuario'];
        $longitud = strlen($codigo);
        $numero = intval($codigo, 10);
        $numero++;
        return str_pad($numero, $longitud, "0", STR_PAD_LEFT);
    }

    /**
     * Retorna la lista de servicios activos con campos adicionales inicializados para su asignación.
     *
     * @return array Lista de servicios disponibles.
     */
    public function getAsignacionServicios() {
        $sqlServicios = "
            SELECT 
                id, 
                nombre 
            FROM 
                srvservicios 
            WHERE 
                estado = 'S' 
            ORDER BY 
                id ASC
        ";
        $resultServicios = $this->select_all($sqlServicios);

        foreach ($resultServicios as &$servicio) {
            $servicio['clase_uso'] = "";
            $servicio['check_cargo_fijo'] = false;
            $servicio['check_consumo'] = false;
            $servicio['numero_medidor'] = "";
            $servicio['estado_medidor'] = "";
        }

        return $resultServicios;
    }

    /**
     * Verifica si existe un usuario con el código proporcionado.
     *
     * @param string $codigoUsuario Código del usuario a verificar.
     * @return int Cantidad de coincidencias encontradas (0 si no existe).
     */
    public function existeCodigoUsuario(string $codigoUsuario) {
        $sqlCliente = "
            SELECT
                COUNT(*) AS total
            FROM
                srvclientes
            WHERE
                cod_usuario = $codigoUsuario
        ";
        $resulCliente = $this->select($sqlCliente);
        return $resulCliente['total'];
    }

    /**
     * Registra un nuevo cliente en la base de datos.
     *
     * @param array $params Datos del cliente a registrar.
     * @return int ID del cliente insertado.
     */
    public function insertCliente(array $params) {
        $sqlCliente = "
            INSERT INTO srvclientes (
                id_tercero,
                cod_usuario,
                tipo_predial,
                cod_catastral,
                fecha_creacion,
                id_barrio,
                id_ruta,
                id_estrato,
                codigo_ruta,
                estado,
                hogar_comunitario,
                estado_servicio
            ) 
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $values = [
            $params['tercero'],
            "$params[codigo_usuario]",
            $params['tipo_predial'],
            "$params[codigo_catastral]",
            "$params[fecha_creacion]",
            $params['barrio'],
            $params['ruta'],
            $params['estrato'],
            "$params[secuencia_ruta]",
            "S",
            $params['hogar_comunitario'],
            "$params[estado_servicio]"
        ];

        $resquestId = $this->insert($sqlCliente, $values);
        return $resquestId;
    }

    /**
     * Asocia una dirección al cliente indicado.
     *
     * @param int $clienteId ID del cliente.
     * @param string $direccion Dirección a registrar.
     * @return mixed Resultado de la inserción.
     */
    public function insertDireccion(int $clienteId, string $direccion) {
        $sqlDireccion = "
            INSERT INTO srvdireccion_cliente (
                id_cliente,
                direccion
            )
            VALUES (
                ?, ?
            )
        ";

        $values = [
            $clienteId,
            "$direccion"
        ];

        $requestIdDireccion = $this->insert($sqlDireccion, $values);
        return $requestIdDireccion;
    }

    /**
     * Guarda los servicios asignados a un cliente.
     *
     * @param int $clienteId ID del cliente.
     * @param array $params Datos de los servicios asignados.
     * @return mixed Resultado de la operación.
     */
    public function insertServiciosAsignados(int $clienteId, array $params) {
        $sqlAsignaServicios = "
            INSERT INTO srvasignacion_servicio (
                id_clientes,        /* ClienteId */
                id_servicio,        /* ServicioId */
                id_estrato,         /* ClaseId */
                id_medidor,         /* Número medidor */
                tarifa_medidor,     /* Tarifa costo estandar o  costo variable */
                cargo_fijo,         /* Aplica cargo fijo */
                consumo,            /* Aplica consumo */
                estado_medidor,     /* Estado medidor */
                estado              /* Estado servicio */
            )
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        foreach ($params as $servicio) {
            $tipoTarifa = $this->getTipoTarifaServicio($servicio['id']);
            $checkCargoFijo = $servicio['check_cargo_fijo'] == true ? "S" : "N";
            $checkConsumo = $servicio['check_consumo'] == true ? "S" : "N";
            $values = [
                $clienteId,
                $servicio['id'],
                $servicio['clase_uso'],
                "$servicio[numero_medidor]",
                "$tipoTarifa",
                "$checkCargoFijo",
                "$checkConsumo",
                "$servicio[estado_medidor]",
                "S"
            ];
            
            $this->insert($sqlAsignaServicios, $values);
        }

        return true;
    }

    /**
     * Obtiene el tipo de tarifa asociado a un servicio.
     *
     * @param mixed $servicioId ID del servicio.
     * @return mixed Información de la tarifa.
     */
    public function getTipoTarifaServicio($servicioId) {
        $sqlServicio = "
            SELECT 
                tarifa_medidor
            FROM
                srvservicios
            WHERE
                id = $servicioId
        ";
        $tipoTarifa = $this->select($sqlServicio)['tarifa_medidor'];
        return $tipoTarifa;
    }

    /**
     * Obtiene los datos generales de un cliente.
     *
     * @param mixed $clienteId ID del cliente.
     * @return array Información del cliente.
     */
    public function getDataCliente($clienteId) {
        $sqlCliente = "
            SELECT
                cliente.cod_usuario,
                cliente.tipo_predial,
                cliente.cod_catastral,
                cliente.fecha_creacion,
                cliente.estado_servicio,
                cliente.id_estrato,
                cliente.id_barrio,
                barrio.nombre AS nombre_barrio,
                cliente.id_ruta,
                ruta.nombre AS nombre_ruta,
                cliente.codigo_ruta,
                cliente.hogar_comunitario,
                cliente.id_tercero,
                direccion.direccion
            FROM 
                srvclientes cliente
            INNER JOIN
                srvdireccion_cliente direccion
            ON
                cliente.id = direccion.id_cliente
            INNER JOIN
                srvbarrios barrio
            ON
                cliente.id_barrio = barrio.id
            INNER JOIN
                srvrutas ruta
            ON
                cliente.id_ruta = ruta.id
            WHERE
                cliente.id = $clienteId
        ";
        $resultCliente = $this->select($sqlCliente);

        $dataTercero = $this->getDataTercero($resultCliente['id_tercero']);

        $resultCliente['nombre_tercero'] = $dataTercero['nombre'];
        $resultCliente['documento_tercero'] = $dataTercero['cedulanit'];
        $resultCliente['direccion_tercero'] = $dataTercero['direccion'];
        $resultCliente['celular_tercero'] = $dataTercero['celular'];
        return $resultCliente;
    }

    /**
     * Obtiene los datos del tercero asociado a un cliente.
     *
     * @param mixed $terceroId ID del tercero.
     * @return array Información del tercero.
     */
    public function getDataTercero($terceroId) {
        $sqlTercero = "
            SELECT
                cedulanit,
                direccion,
                celular,
                CASE WHEN razonsocial IS NULL OR razonsocial = '' THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2) ELSE razonsocial END AS nombre
            FROM
                terceros
            WHERE
                id_tercero = $terceroId
        ";
        $resultTercero = $this->select($sqlTercero);
        return $resultTercero;
    }

    /**
     * Obtiene los servicios asignados a un cliente.
     *
     * @param mixed $clienteId ID del cliente.
     * @return array Lista de servicios asignados.
     */
    public function getDataAsignacionServicios($clienteId) {
        $sqlServiciosAsignados = "
            SELECT
                asigna_servicio.id_servicio AS id,
                servicio.nombre,
                asigna_servicio.id_estrato AS clase_uso,
                asigna_servicio.id_medidor AS numero_medidor,
                asigna_servicio.cargo_fijo AS check_cargo_fijo,
                asigna_servicio.consumo AS check_consumo,
                asigna_servicio.estado_medidor
            FROM
                srvasignacion_servicio asigna_servicio
            INNER JOIN
                srvservicios servicio
            ON
                asigna_servicio.id_servicio = servicio.id
            WHERE
                asigna_servicio.id_clientes = $clienteId
            ORDER BY
                asigna_servicio.id_servicio ASC
        ";
        $resultServiciosAsignados = $this->select_all($sqlServiciosAsignados);
        foreach ($resultServiciosAsignados as $key => $servicio) {
            $resultServiciosAsignados[$key]['check_cargo_fijo'] = $servicio['check_cargo_fijo'] == "S" ? true : false;
            $resultServiciosAsignados[$key]['check_consumo'] = $servicio['check_consumo'] == "S" ? true : false;
        }
        
        return $resultServiciosAsignados;
    }

    /**
     * Actualiza los datos generales de un cliente.
     *
     * @param int $clienteId ID del cliente.
     * @param array $params Datos actualizados.
     * @return mixed Resultado de la actualización.
     */
    public function updateCliente(int $clienteId, array $params) {
        $updateCliente = "
            UPDATE 
                srvclientes 
            SET 
                id_tercero = ?,
                cod_usuario = ?,
                tipo_predial = ?,
                cod_catastral = ?,
                fecha_creacion = ?,
                id_barrio = ?,
                id_ruta = ?,
                id_estrato = ?,
                codigo_ruta = ?,
                estado = ?,
                hogar_comunitario = ?,
                estado_servicio = ?
            WHERE 
                id = $clienteId
        ";

        $values = [
            $params['tercero'],
            "$params[codigo_usuario]",
            $params['tipo_predial'],
            "$params[codigo_catastral]",
            "$params[fecha_creacion]",
            $params['barrio'],
            $params['ruta'],
            $params['estrato'],
            "$params[secuencia_ruta]",
            "S",
            $params['hogar_comunitario'],
            "$params[estado_servicio]"
        ];

        $requestUpdateCliente = $this->update($updateCliente, $values);
        return $requestUpdateCliente;
    }

    /**
     * Actualiza la dirección asociada a un cliente.
     *
     * @param int $clienteId ID del cliente.
     * @param string $direccion Nueva dirección.
     * @return mixed Resultado de la actualización.
     */
    public function updateDireccion(int $clienteId, string $direccion) {
        $updateDireccion = "
            UPDATE
                srvdireccion_cliente
            SET
                direccion = ?
            WHERE
                id_cliente = $clienteId
        ";

        $requestUpdateDireccion = $this->update($updateDireccion, ["$direccion"]);
        return $requestUpdateDireccion;
    }

    /**
     * Actualiza los servicios asignados de un cliente.
     *
     * @param int $clienteId ID del cliente.
     * @param array $params Datos actualizados de servicios.
     * @return mixed Resultado de la actualización.
     */
    public function updateServiciosAsignados(int $clienteId, array $params) {
        foreach ($params as $servicio) {
            $updateAsignaServicios = "
                UPDATE
                    srvasignacion_servicio
                SET
                    id_estrato = ?,
                    id_medidor = ?,
                    tarifa_medidor = ?,
                    cargo_fijo = ?,
                    consumo = ?,
                    estado_medidor = ?,
                    estado = ?
                WHERE 
                    id_clientes = $clienteId 
                    AND id_servicio = $servicio[id]
            ";

            $tipoTarifa = $this->getTipoTarifaServicio($servicio['id']);
            $checkCargoFijo = $servicio['check_cargo_fijo'] == true ? "S" : "N";
            $checkConsumo = $servicio['check_consumo'] == true ? "S" : "N";

            $values = [
                $servicio['clase_uso'],
                "$servicio[numero_medidor]",
                "$tipoTarifa",
                "$checkCargoFijo",
                "$checkConsumo",
                "$servicio[estado_medidor]",
                "S"
            ];

            $this->update($updateAsignaServicios, $values);
        }

        return true;
    }

    /**
     * Obtiene una lista paginada de usuarios con filtros de búsqueda opcionales.
     *
     * @param array $paramsSearch Filtros de búsqueda.
     * @param int $limitePagina Límite de registros por página.
     * @param int $paginaActual Número de la página actual.
     * @return array Lista de usuarios y datos de paginación.
     */
    public function getAllUsuarios(array $paramsSearch, int $limitePagina, int $paginaActual) {
        $limit = $inicio = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($paramsSearch["searchUsuario"])) $searchUsuario = " AND cliente.cod_usuario LIKE '$paramsSearch[searchUsuario]%'";

        if (!empty($paramsSearch["searchTercero"])) $searchTercero = " AND tercero.cedulanit LIKE '$paramsSearch[searchTercero]%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$paramsSearch[searchTercero]%'";

        if (!empty($paramsSearch["searchDireccion"])) $searchDireccion = " AND direccion.direccion LIKE '%$paramsSearch[searchDireccion]%'";

        if (!empty($paramsSearch["searchEstrato"])) $searchEstrato = " AND estrato.id = $paramsSearch[searchEstrato]";

        if (!empty($paramsSearch["searchEstado"])) $searchEstado = " AND cliente.estado = '$paramsSearch[searchEstado]'";

        $sqlUsuarios = "
            SELECT
                cliente.id,
                DATE_FORMAT(cliente.fecha_creacion, '%d/%m/%Y') AS fecha_creacion,
                cliente.cod_usuario,
                cliente.cod_catastral,
                tercero.cedulanit AS documento_tercero,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero,
                direccion.direccion,
                estrato.descripcion AS nombre_estrato,
                ruta.nombre AS nombre_ruta,
                cliente.codigo_ruta AS secuencia_ruta,
                cliente.estado
            FROM
                srvclientes cliente
            INNER JOIN 
                terceros tercero ON cliente.id_tercero = tercero.id_tercero
            INNER JOIN
                srvdireccion_cliente direccion ON cliente.id = direccion.id_cliente
            INNER JOIN
                srvestratos estrato ON estrato.id = cliente.id_estrato
            INNER JOIN
                srvrutas ruta ON ruta.id = cliente.id_ruta
            WHERE
                cliente.id > 0
                $searchUsuario
                $searchTercero
                $searchDireccion
                $searchEstrato
                $searchEstado
            ORDER BY cliente.id ASC
            $limit
        ";
        $row = $this->select_all($sqlUsuarios);

        $sqlTotal = "
             SELECT
                COUNT(*) AS total
            FROM
                srvclientes cliente
            INNER JOIN 
                terceros tercero ON cliente.id_tercero = tercero.id_tercero
            INNER JOIN
                srvdireccion_cliente direccion ON cliente.id = direccion.id_cliente
            INNER JOIN
                srvestratos estrato ON estrato.id = cliente.id_estrato
            INNER JOIN
                srvrutas ruta ON ruta.id = cliente.id_ruta
            WHERE
                cliente.id > 0
                $searchUsuario
                $searchTercero
                $searchDireccion
                $searchEstrato
                $searchEstado
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return ["data"=>$row,"total"=>$totalPages];
    }

    /**
     * Verifica si el cliente tiene facturas pendientes o en estado inadecuado.
     *
     * @param int $clienteId ID del cliente.
     * @return mixed Estado de las facturas del usuario.
     */
    public function validaEstadoFacturaUsuario(int $clienteId) {
        $sqlCorteDet = "
            SELECT
                estado_pago
            FROM
                srvcortes_detalle
            WHERE
                id_cliente = $clienteId
                AND estado_pago != 'R'
            ORDER BY
                numero_facturacion DESC
            LIMIT 1
        ";
        $resultCorteDet = $this->select($sqlCorteDet);
        return $resultCorteDet['estado_pago'];
    }

    /**
     * Desactiva un cliente cambiando su estado en la base de datos.
     *
     * @param mixed $clienteId ID del cliente.
     * @return mixed Resultado de la desactivación.
     */
    public function desactivaUsuario($clienteId) {
        $updateEstado = "
            UPDATE
                srvclientes
            SET
                estado = ?
            WHERE
                id = $clienteId
        ";

        $request = $this->update($updateEstado, ["N"]);
        return $request;
    }
}