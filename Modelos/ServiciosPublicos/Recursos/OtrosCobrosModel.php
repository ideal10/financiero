<?php

class OtrosCobrosModel extends Mysql {
    private $id;
    private $nombreCobro;
    private $valorCobro;
    private $codigoServicio;
    private $conceptoContable;
    private $cuentaPresupuestal;
    private $fuentePresupuestal;
    private $cpc;
    private $estado;

    public function __construct(){
        parent::__construct();
    }

    public function cuentasPresupuestales(int $dependencia) {
        $sql = "
            SELECT 
                cuenta.codigo, 
                cuenta.nombre, 
                clasificador.clasificadores AS clasificador
            FROM 
                cuentasingresosccpetseleccionadas cuenta
            LEFT JOIN 
                ccpetprogramarclasificadores clasificador ON cuenta.codigo = clasificador.cuenta
            WHERE
                cuenta.dependencia = $dependencia
            ORDER BY cuenta.codigo ASC
        ";
        $row = $this->select_all($sql);
        return $row;
    }

    public function insertOtroCobro(array $params) {
        $sql = "
            INSERT INTO
                srv_otros_cobros (
                    nombre,
                    valor_cobro,
                    servicio_id,
                    concepto_contable,
                    cuenta_presupuestal,
                    fuente,
                    cpc,
                    estado    
                )
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $this->nombreCobro = $params['nombre'];
        $this->valorCobro = $params['valor_cobro'];
        $this->codigoServicio = $params['servicio'];
        $this->conceptoContable = $params['concepto_contable'];
        $this->cuentaPresupuestal = $params['cuenta_presupuestal'];
        $this->fuentePresupuestal = $params['fuente'];
        $this->cpc = $params['cpc'];
        $this->estado = $params['estado'];

        $requestId = $this->insert($sql, [
            $this->nombreCobro,
            $this->valorCobro,
            $this->codigoServicio,
            $this->conceptoContable,
            $this->cuentaPresupuestal,
            $this->fuentePresupuestal,
            $this->cpc,
            $this->estado
        ]);

        return $requestId;
    }

    public function getAllOtrosCobros(array $filtros, int $limitePagina, int $paginaActual) {
        $limit = $inicio = $filtroBusqueda = $filtroServicio = $filtroEstado = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($filtros["filtroBusqueda"])) $filtroBusqueda = " AND (CONCAT(otros_cobros.id, ' ', otros_cobros.nombre) LIKE '%$filtros[filtroBusqueda]%')";
        if (!empty($filtros["filtroServicio"])) $filtroServicio = " AND servicio.id = $filtros[filtroServicio] ";
        if (!empty($filtros["filtroEstado"])) $filtroEstado = " AND otros_cobros.estado = '$filtros[filtroEstado]' ";


        $sql = "
            SELECT
                otros_cobros.id,
                otros_cobros.nombre,
                otros_cobros.valor_cobro,
                servicio.nombre AS nombre_servicio,
                otros_cobros.estado
            FROM
                srv_otros_cobros AS otros_cobros
            INNER JOIN
                srvservicios AS servicio ON otros_cobros.servicio_id = servicio.id
            WHERE
                otros_cobros.id > 0
                $filtroBusqueda
                $filtroServicio
                $filtroEstado
            ORDER BY
                otros_cobros.id ASC
            $limit
        ";
        
        $row = $this->select_all($sql);

        foreach ($row as $key => $otroCobro) {
            $row[$key]["check_estado"] = $otroCobro['estado'] == "A" ? true : false;
        }

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                srv_otros_cobros AS otros_cobros
            INNER JOIN
                srvservicios AS servicio ON otros_cobros.servicio_id = servicio.id
            WHERE
                otros_cobros.id > 0
                $filtroBusqueda
                $filtroServicio
                $filtroEstado
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return ["data"=>$row,"total"=>$totalPages];
    }

    public function updateEstadoOtroCobro(int $id, string $estado) {
        $sql = "
            UPDATE
                srv_otros_cobros
            SET
                estado = ?
            WHERE
                id = $id
        ";

        $requestRow = $this->update($sql, ["$estado"]);
        return $requestRow;
    }

    public function getOtroCobroById(int $id) {
        $sql = "
            SELECT
                otro_cobro.nombre,
                otro_cobro.valor_cobro,
                otro_cobro.servicio_id,
                otro_cobro.estado,
                otro_cobro.concepto_contable,
                otro_cobro.cuenta_presupuestal,
                cuenta_ingresos.nombre AS nombre_cuenta_presupuestal,
                otro_cobro.fuente,
                fuente.nombre AS nombre_fuente,
                otro_cobro.cpc,
                cpc.titulo AS nombre_cpc
            FROM
                srv_otros_cobros AS otro_cobro
            JOIN
                cuentasingresosccpetseleccionadas AS cuenta_ingresos ON otro_cobro.cuenta_presupuestal = cuenta_ingresos.codigo
            JOIN
                ccpet_fuentes_cuipo AS fuente ON otro_cobro.fuente = fuente.codigo_fuente
            LEFT JOIN
                ccpetservicios AS cpc ON otro_cobro.cpc = cpc.grupo
            WHERE
                otro_cobro.id = $id
        ";
        $row = $this->select($sql);
        return $row;
    }

    public function updateOtroCobro(array $params) {
        $this->id = $params['codigo'];
        $this->nombreCobro = $params['nombre'];
        $this->valorCobro = $params['valor_cobro'];
        $this->codigoServicio = $params['servicio'];
        $this->conceptoContable = $params['concepto_contable'];
        $this->cuentaPresupuestal = $params['cuenta_presupuestal'];
        $this->fuentePresupuestal = $params['fuente'];
        $this->cpc = $params['cpc'];
        $this->estado = $params['estado'];

        $sql = "
            UPDATE
                srv_otros_cobros
            SET
                nombre = ?,
                valor_cobro = ?,
                servicio_id = ?,
                concepto_contable = ?,
                cuenta_presupuestal = ?,
                fuente = ?,
                cpc = ?,
                estado = ?
            WHERE
                id = $this->id
        ";

        $request = $this->update($sql, [
            $this->nombreCobro,
            $this->valorCobro,
            $this->codigoServicio,
            $this->conceptoContable,
            $this->cuentaPresupuestal,
            $this->fuentePresupuestal,
            $this->cpc,
            $this->estado
        ]);

        return $request;
    }
}