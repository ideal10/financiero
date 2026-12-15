<?php

class RutasModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    /**
        * Inserta una nueva ruta en la tabla srv_tipo_observacion.
        * @param string $nombreRuta el nombre de la ruta
        * @param string $estado de la ruta puede ser "S" o "N"
        * @return int ID autoincremental del registro insertado.
    */
    public function insertRuta($nombreRuta, $estado) {
        $sqlInsertRuta = "
            INSERT INTO srvrutas
                (nombre, estado)
            VALUES
                (?, ?)
        ";

        $values = [
            "$nombreRuta",
            "$estado"
        ];

        $requestId = $this->insert($sqlInsertRuta, $values);
        return $requestId;
    }

    /**
        * Obtiene la lista de todas las rutas desde la tabla `srvrutas` aplicando búsqueda y paginación.
        * @param string $search Término de búsqueda opcional. Si se pasa, se filtra por código o descripción.
        * @param int $limitePagina  Cantidad máxima de registros por página. Si es null o vacío, no se limita.
        * @param int $paginaActual  Número de página actual (para calcular el desplazamiento en la paginación).
        * @return array asociativo con:
        *     - `data`: lista de registros encontrados.
        *     - `total`: número total de páginas calculadas en base a `$limitePagina`.
    */
    public function getAllRutas($search, $limitePagina, $paginaActual) {
        $limit = $inicio = $filtro = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($search)) {
            $filtro = " AND (CONCAT(id, ' ', nombre) LIKE '%$search%')";
        }

        $sqlRutas = "
            SELECT
                id,
                nombre AS nombre_ruta,
                estado
            FROM 
                srvrutas
            WHERE
                id >= 0
                $filtro
            ORDER BY
                id ASC
            $limit
        ";
        $resultRutas = $this->select_all($sqlRutas);

        foreach ($resultRutas as &$ruta) {
            $ruta['check_estado'] = $ruta['estado'] == 'S' ? true : false;
        }

        $sqlTotal = "SELECT COUNT(*) AS total_row FROM srvrutas WHERE id >= 0 $filtro";
        $totalRegistros = $this->select($sqlTotal)["total_row"];

        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        return ["data"=>$resultRutas,"total"=>$totalPaginas];
    }

    /**
        * Actualiza el estado de una ruta en la tabla `srvrutas`.
        * @param string $id  Código único que identifica el tipo de observación.
        * @param string $estado  Nuevo valor para el campo `estado` (por ejemplo: 'S', 'N').
        * @return int Retorna el número de filas afectadas, 
    */
    public function actualizaEstadoRuta($id, $estado) {
        $updateEstado = "
            UPDATE 
                srvrutas
            SET
                estado = ?
            WHERE
                id = $id
        ";

        $requestEstado = $this->update($updateEstado, ["$estado"]);
        return $requestEstado;
    }

     /**
        * Obtiene lista de la ruta por el id en la tabla `srvrutas`.
        * @param int $id  Id unico en la tabla
        * @return array retorna array con datos encontrados
    */
    public function getRutaById($id) {
        $sqlRuta = "
            SELECT 
                nombre,
                estado
            FROM
                srvrutas
            WHERE
                id = $id
        ";
        $resultRuta = $this->select($sqlRuta);
        return $resultRuta;
    }

    /**
        * Actualiza los datos de la ruta en la tabla 'srv_tipo_observacion'
        * @param int $id codigo de identificación unico
        * @param string $nombre a cambiar de la ruta
        * @return int la cantidad de registros afectados
    */
    public function updateRutaById($id, $nombre) {
        $sqlUpdateRuta = "
            UPDATE
                srvrutas
            SET
                nombre = ?
            WHERE
                id = $id
        ";
        $requestUpdateRuta = $this->update($sqlUpdateRuta, ["$nombre"]);
        return $requestUpdateRuta;
    }
}