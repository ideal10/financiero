<?php

class RecaudoAnticipoModel extends Mysql {
    private $corteActual;
    private $versionTarifas;
    private $tipoComprobante;

    function __construct(){
        parent::__construct();
        $this->corteActual = $this->getCorteActual();
        $this->versionTarifas = $this->getMaxVersionTarifas();
        $this->tipoComprobante = 40;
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

    public function getEstratoUsuario(int $clienteId) {
        $sqlUsuario = "SELECT id_estrato FROM srvclientes WHERE id = $clienteId";
        $estratoId = $this->select($sqlUsuario)['id_estrato'];
        return $estratoId;
    }

    public function getTarifaCargoFijo(int $servicioId, int $estratoId) {
        $sqlCargoFijo = "
            SELECT 
                costo_unidad 
            FROM 
                srvcargo_fijo 
            WHERE 
                id_servicio = $servicioId 
                AND id_estrato = $estratoId 
                AND estado = 'S'
                AND version = $this->versionTarifas 
        ";
        $valorCargoFijo = $this->select($sqlCargoFijo)['costo_unidad'];
        return $valorCargoFijo;
    }

    public function getTarifaCostoEstandar(int $servicioId, int $estratoId) {
        $sqlCostoEstandar = "
            SELECT
                costo_unidad
            FROM
                srvcostos_estandar
            WHERE
                id_servicio = $servicioId
                AND id_estrato = $estratoId
                AND estado = 'S'
                AND version = $this->versionTarifas
        ";
        $valorCostoEstandar = $this->select($sqlCostoEstandar)['costo_unidad'];
        return $valorCostoEstandar;
    }

    public function insertRecaudoAnticipo(array $params) {
        $insertRecaudo = "
            INSERT INTO srvrecaudo_anticipo (
                id_cliente,
                tipo_movimiento,
                fecha,
                recaudo_en,
                cuenta_banco,
                meses_abonados,
                valor_mensual,
                valor_total,
                estado,
                user
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $cuentaPago = $params['medio_pago'] == 'caja' ? $this->getCuentaCaja() : $params['banco'];

        $values = [
            $params['cliente_id'],
            204,
            "$params[fecha_recaudo]",
            "$params[medio_pago]",
            "$cuentaPago",
            $params['meses_abonar'],
            $params['tarifa_mensual'],
            $params['total_abono'],
            "S",
            "$_SESSION[usuario]"
        ];

        $requestId = $this->insert($insertRecaudo, $values);
        return $requestId;
    }

    public function insertContabilidad($recaudoAnticipoId, $fechaRecaudo, $codigoUsuario) {
        $insertCont = "
            INSERT INTO comprobante_cab (
                numerotipo,
                tipo_comp,
                fecha,
                concepto,
                estado
            ) Values (
                ?, ?, ?, ?, ?
            )
        ";

        $values = [
            $recaudoAnticipoId,
            $this->tipoComprobante,
            "$fechaRecaudo",
            "Pago por anticipo del usuario $codigoUsuario",
            "S"
        ];
    }

    public function getCuentaCaja() {
        $sqlCuentaCaja = "SELECT cuentacaja FROM tesoparametros";
        $cuentaCaja = $this->select($sqlCuentaCaja)['cuentacaja'];
        return $cuentaCaja;
    }
}