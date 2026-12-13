<?php

class SeccionesPresupuestalesModel extends Mysql {
    private $id;
    private $codigo;
    private $nombre;
    private $tipoEntidad;
    private $estado;

    public function __construct(){
        parent::__construct();
    }

    public function existeCodigoCuipo(string $codigo, int $id = 0) {
        $filtro = "";
        if ($id > 0) {
            $filtro = " AND id <> $id";
        }
        $sql = "
            SELECT
                COUNT(*) AS total_row
            FROM
                pptouniejecu
            WHERE
                id_cc = $codigo
                $filtro
        ";
        $row = $this->select($sql);

        return (int) $row['total_row'];
    }

     /**
     * Registra un nueva una sección presupuestal en la base de datos.
     *
     * @param array $params Datos de la sección presupuestal a registrar.
     * @return int ID de la sección insertada.
     */
    public function insertSeccionPresupuestal(array $params) {
        $this->codigo = $params['codigo'];
        $this->nombre = $params['nombre'];
        $this->tipoEntidad = $params['tipo_entidad'];
        $this->estado = $params['estado'];

        $sql = "
            INSERT INTO pptouniejecu (
                id_cc,
                nombre,
                estado,
                entidad
            ) VALUES (
                ?, ?, ?, ?
            )
        ";

        $this->id = $this->insert($sql, [
            $this->codigo,
            $this->nombre,
            $this->estado,
            $this->tipoEntidad
        ]);

        return $this->id;
    }

    public function getAllSeccionesPresupuestales($filtroBusqueda, $limitePagina, $paginaActual) {
        $limit = $inicio = $filtro = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($filtroBusqueda)) {
            $filtro = " WHERE (CONCAT(id, ' ', nombre, ' ', id_cc) LIKE '%$filtroBusqueda%')";
        }

        $sql = "
            SELECT
                id,
                id_cc AS codigo_cuipo,
                nombre,
                estado,
                entidad
            FROM
                pptouniejecu
            $filtro
            ORDER BY
                id ASC
            $limit
        ";
        $row = $this->select_all($sql);

        $sqlTotal = "SELECT COUNT(*) AS total_row FROM pptouniejecu $filtro";
        $totalRegistros = $this->select($sqlTotal)["total_row"];

        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        return ["data"=>$row,"total"=>$totalPaginas];
    }

    public function getSeccionPresupuestalById(int $id) {
        $sql = "
            SELECT
                id,
                id_cc AS codigo_cuipo,
                nombre,
                estado,
                entidad
            FROM
                pptouniejecu
            WHERE
                id = $id
        ";
        $row = $this->select($sql);
        return $row;
    }

    /**
     * Actualiza una sección presupuestal en la base de datos.
     *
     * @param int $id llave primaria de sección presupuestal
     * @param array $params Datos de la sección presupuestal a actualizar.
     * @return int retorna cantidad de registros modificados
     */
    public function updateSeccionPresupuestal($id, $params) {
        $this->codigo = $params['codigo'];
        $this->nombre = $params['nombre'];
        $this->tipoEntidad = $params['tipo_entidad'];
        $this->estado = $params['estado'];

        $sql = "
            UPDATE
                pptouniejecu
            SET
                id_cc = ?,
                nombre = ?, 
                estado = ?,
                entidad = ?
            WHERE
                id = $id
        ";

        $row = $this->update($sql, [
            $this->codigo,
            $this->nombre,
            $this->estado,
            $this->tipoEntidad
        ]);

        return $row;
    }
}