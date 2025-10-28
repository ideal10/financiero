<?php

class RecaudoAnticipoModel extends Mysql {
    private $corteActual;
    private $versionTarifas;

    function __construct(){
        parent::__construct();
        $this->corteActual = $this->getCorteActual();
        $this->versionTarifas = $this->getMaxVersionTarifas();
    }

    public function getCorteActual() {
        $sql = "SELECT numero_corte FROM srvcortes WHERE estado = 'S'";
        $row = $this->select($sql);
        $corteActual = $row['numero_corte'] == null ? 0 : $row['numero_corte'];
        return $corteActual;
    }

    public function getMaxVersionTarifas() {
        $sql = "SELECT MAX(version) AS version FROM srvcargo_fijo";
        $row = $this->select($sql);
        return $row['version'];
    }

    public function getUsuariosSinDeuda(array $paramsSearch, int $limitePagina, int $paginaActual) {
        $limit = $inicio = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($paramsSearch["searchUsuario"])) $searchUsuario = " AND cliente.cod_usuario LIKE '$paramsSearch[searchUsuario]%'";

        if (!empty($paramsSearch["searchTercero"])) $searchTercero = " AND tercero.cedulanit LIKE '$paramsSearch[searchTercero]%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$paramsSearch[searchTercero]%'";

        if (!empty($paramsSearch["searchDireccion"])) $searchDireccion = " AND direccion.direccion LIKE '%$paramsSearch[searchDireccion]%'";

        $sqlUsuarios = "
            SELECT
                cliente.id,
                cliente.cod_usuario,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre,
                tercero.cedulanit,
                direccion.direccion
            FROM
                srvclientes cliente
            INNER JOIN
                srvcortes_detalle corte_det 
            ON
                cliente.id = corte_det.id_cliente AND id_corte = $this->corteActual
            INNER JOIN
                terceros tercero
            ON
                cliente.id_tercero = tercero.id_tercero
            INNER JOIN
                srvdireccion_cliente direccion
            ON
                cliente.id = direccion.id_cliente
            WHERE
                cliente.estado = 'S'
                AND corte_det.estado_pago = 'P'
                $searchUsuario
                $searchTercero
                $searchDireccion
            ORDER BY
                cliente.id ASC
            $limit
        ";
        $row = $this->select_all($sqlUsuarios);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                srvclientes cliente
            INNER JOIN
                srvcortes_detalle corte_det 
            ON
                cliente.id = corte_det.id_cliente AND id_corte = $this->corteActual
            INNER JOIN
                terceros tercero
            ON
                cliente.id_tercero = tercero.id_tercero
            INNER JOIN
                srvdireccion_cliente direccion
            ON
                cliente.id = direccion.id_cliente
            WHERE
                cliente.estado = 'S'
                AND corte_det.estado_pago = 'P'
                $searchUsuario
                $searchTercero
                $searchDireccion
            ORDER BY
                cliente.id ASC
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPages = intval($totalRegistros > 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return array("data"=>$row,"total"=>$totalPages);
    }

    public function getEstratoUsuario($clienteId) {
        $sqlUsuario = "SELECT id_estrato FROM srvclientes WHERE id = $clienteId";
    }

    public function getTarifaUsuario($clienteId) {

    }
}