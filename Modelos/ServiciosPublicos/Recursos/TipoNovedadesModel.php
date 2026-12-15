<?php

class TipoNovedadesModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    /**
        * Verifica si ya existe un código de observación en la tabla `srv_tipo_observacion`.
        * @param string $codigo Código de observación a validar.
        * @return bool Retorna true si el código ya existe, false en caso contrario.
    */
    public function existeCodigoObservacion(string $codigo): bool {
        $sql = "
            SELECT COUNT(*) as total 
            FROM srv_tipo_observacion 
            WHERE codigo_observacion = $codigo
            LIMIT 1
        ";
        
        $result = $this->select($sql);

        return ($result && $result['total'] > 0);
    }

    /**
        * Inserta un nuevo tipo de observación en la tabla srv_tipo_observacion.
        * @param array {
        *   codigo: string,
        *   descripcion: string,
        *   afecta_facturacion: string,
        *   estado: string,
        *   estado_medidor: int
        * } $parametros Datos de la observación a insertar.
        * @return int ID autoincremental del registro insertado.
    */
    public function insertTipoNovedad(array $parametros) {
        $insertTipoNovedad = "
            INSERT INTO srv_tipo_observacion 
                (codigo_observacion, descripcion, afecta_facturacion, estado, estado_medidor) 
            VALUES 
                (?, ?, ?, ?, ?)
        ";

        $values = [
            $parametros['codigo'],
            $parametros['descripcion'],
            $parametros['afecta_facturacion'],
            $parametros['estado'],
            $parametros['estado_medidor']
        ];

        $requestId = $this->insert($insertTipoNovedad, $values);
        return $requestId;
    }

    /**
        * Inserta el detalle de un nuevo tipo de obsevacion en la tabla srv_observacion_det
        * @param string $codigo Código de observacion que relaciona con la cabecera
        * @param array<int, array{
        *     id: int,
        *     check_aplica_cargo_fijo: bool,
        *     check_aplica_consumo: bool,
        *     check_edita_consumo: bool,
        *     lectura_consumo: int
        * }> $parametros Lista de parámetros para cada servicio relacionado.
        *  @return bool True si todos los registros fueron insertados correctamente, False si alguno falló.
     */
    public function insertDetalleNovedad(string $codigo, array $parametros) {
        $insertDetalleNovedad = "
            INSERT INTO srv_observacion_det
                (codigo_observacion, id_servicio, cargo_fijo, consumo, cambia_consumo, lectura_consumo, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";

        foreach ($parametros as $parametro) {
            $values = [
                $codigo,
                $parametro['id'],
                $parametro['check_aplica_cargo_fijo'] == true ? 'S' : 'N',
                $parametro['check_aplica_consumo'] == true ? 'S' : 'N',
                $parametro['check_edita_consumo'] == true ? 'S' : 'N',
                $parametro['lectura_consumo'],
                'S'
            ];

            $result = $this->insert($insertDetalleNovedad, $values);

            if (!$result) {
                return false;
            }
        }

        return true; 
    }

    /**
        * Obtiene la lista de tipos de novedades desde la tabla `srv_tipo_observacion` aplicando búsqueda y paginación.
        * @param string $search Término de búsqueda opcional. Si se pasa, se filtra por código o descripción.
        * @param int $limitePagina  Cantidad máxima de registros por página. Si es null o vacío, no se limita.
        * @param int $paginaActual  Número de página actual (para calcular el desplazamiento en la paginación).
        * @return array asociativo con:
        *     - `data`: lista de registros encontrados.
        *     - `total`: número total de páginas calculadas en base a `$limitePagina`.
    */
    public function getTipoNovedades($search, $limitePagina, $paginaActual) {
        $limit = $inicio = $filtro = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($search)) {
            $filtro = " AND (CONCAT(codigo_observacion, ' ', descripcion) LIKE '%$search%')";
        }

        $sqlTipoNovedades = "
            SELECT
                id,
                codigo_observacion AS codigo,
                descripcion,
                afecta_facturacion,
                estado,
                estado_medidor
            FROM 
                srv_tipo_observacion
            WHERE
                codigo_observacion >= 0
                $filtro
            ORDER BY
                CAST(codigo_observacion AS UNSIGNED) ASC
            $limit
        ";
        $rowTipoNovedades = $this->select_all($sqlTipoNovedades);

        foreach ($rowTipoNovedades as &$novedad) {
            $novedad['check_estado'] = $novedad['estado'] == 'S' ? true : false;
        }

        $sqlTotal = "SELECT COUNT(*) AS total_row FROM srv_tipo_observacion WHERE codigo_observacion >= 0 $filtro";
        $totalRegistros = $this->select($sqlTotal)["total_row"];

        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        return ["data"=>$rowTipoNovedades,"total"=>$totalPaginas];
    }


    /**
        * Actualiza el estado de un tipo de novedad en la tabla `srv_tipo_observacion`.
        * @param string $codigo  Código único que identifica el tipo de observación.
        * @param string $estado  Nuevo valor para el campo `estado` (por ejemplo: 'S', 'N').
        * @return int Retorna el número de filas afectadas, 
    */
    public function actualizaEstadoTipoNovedad($codigo, $estado) {
        $updateEstado = "
            UPDATE 
                srv_tipo_observacion
            SET
                estado = ?
            WHERE
                codigo_observacion = $codigo
        ";

        $requestEstado = $this->update($updateEstado, ["$estado"]);
        return $requestEstado;
    }

    /**
        * Obtiene lista del tipo de novedad por el id en la tabla `srv_tipo_observacion`.
        * @param int $id  Id unico en la tabla
        * @return array retorna array con datos de cabecera 
    */
    public function getTipoNovedadById(int $id) {
        $sqlTipoNovedad = "
            SELECT 
                codigo_observacion AS codigo,
                descripcion,
                afecta_facturacion,
                estado,
                estado_medidor
            FROM
                srv_tipo_observacion
            WHERE
                id = $id
        ";
        $resultTipoObservacion = $this->select($sqlTipoNovedad);
        return $resultTipoObservacion;
    }

    /**
        * Obtiene el detalle del tipo de novedad por el codigo en la tabla `srv_observacion_det`.
        * @param string $codigo de relacion entre la tabla cabecera y el detalle
        * @return array retorna array asociativo con lista de registros encontrados.
    */
    public function getDetalleNovedadByCodigo(string $codigo) {
        $sqlDetalleNovedad = "
            SELECT
                novedad.id_servicio AS id,
                servicio.nombre,
                servicio.unidad_medida,
                novedad.cargo_fijo AS check_aplica_cargo_fijo,
                novedad.consumo AS check_aplica_consumo,
                novedad.cambia_consumo AS check_edita_consumo,
                novedad.lectura_consumo
            FROM
                srv_observacion_det novedad
            INNER JOIN
                srvservicios servicio
            ON
                novedad.id_servicio = servicio.id
            WHERE
                novedad.codigo_observacion = $codigo
                AND novedad.estado = 'S'
        ";
        $resultDetalleNovedad = $this->select_all($sqlDetalleNovedad);

        foreach ($resultDetalleNovedad as &$detalle) {
            $detalle['check_aplica_cargo_fijo'] = $detalle['check_aplica_cargo_fijo'] == 'S' ? true : false;
            $detalle['check_aplica_consumo'] = $detalle['check_aplica_consumo'] == 'S' ? true : false;
            $detalle['check_edita_consumo'] = $detalle['check_edita_consumo'] == 'S' ? true : false;
        }

        return $resultDetalleNovedad;
    }

    /**
        * Actualiza el codigo de tipo de obsevacion en la tabla 'srv_tipo_observacion'
        * @param array<int, array{
        *     codigo: string,
        *     descripcion: string,
        *     afecta_facturacion: bool,
        *     estado_medidor: int
        * }> $parametros Lista de parámetros para la cabacera
        * @return int la cantidad de registros afectados
    */
    public function updateTipoNovedadByCodigo(array $params) {
        $codigo = $params['codigo'];
        
        $values = [
            $params['descripcion'],
            $params['afecta_facturacion'] == true ? "S" : "N",
            $params['estado_medidor']
        ];

        $updateTipoNovedad = "
            UPDATE
                srv_tipo_observacion
            SET
                descripcion = ?,
                afecta_facturacion = ?,
                estado_medidor = ?
            WHERE
                codigo_observacion = $codigo
        ";

        $resultUpdate = $this->update($updateTipoNovedad, $values);

        return $resultUpdate;
    }

    /**
        * Cambia a estado 'N' todos los registros que encuentre en la tabla 'srv_observacion_det' 
        * @param string $codigo de relación entre cabecera y detalle
        * @return int la cantidad de registros afectados
    */
    public function desactivaDetalleNovedad($codigo) {
        $updateEstado = "
            UPDATE
                srv_observacion_det
            SET
                estado = ?
            WHERE
                codigo_observacion = $codigo
        ";

        $resultUpdate = $this->update($updateEstado, ["N"]);
        return $resultUpdate;
    }
}