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

    public function getUsuariosSinDeuda(array $paramsSearch, string $limitePagina, int $paginaActual) {
        $limit = $inicio = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($paramsSearch["searchUsuario"])) $searchUsuario = " AND cliente.cod_usuario LIKE '$paramsSearch[searchUsuario]%'";

        if (!empty($paramsSearch["searchTercero"])) $searchTercero = " AND tercero.cedulanit LIKE '%$paramsSearch[searchTercero]%' OR REGEXP_REPLACE(CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial), '[[:space:]]+', ' ') LIKE '%$paramsSearch[searchTercero]%'";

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
                user,
                motivo
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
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
            "$_SESSION[usuario]",
            "$params[motivo]"
        ];

        $requestId = $this->insert($insertRecaudo, $values);
        return $requestId;
    }

    public function insertComprobanteCab(int $recaudoAnticipoId, string $fechaRecaudo, string $codigoUsuario) {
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
            "1"
        ];

        $request = $this->insert($insertCont, $values);
        return $request;
    }

    public function insertComprobanteDet(int $recaudoAnticipoId, array $params) {
        $insertCont = "
            INSERT INTO comprobante_det (
                id_comp,
                cuenta,
                tercero,
                centrocosto,
                detalle,
                valdebito,
                valcredito,
                estado,
                vigencia
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $cuentaPago = $params['medio_pago'] == 'caja' ? $this->getCuentaCaja() : $params['banco'];
        $centroCostos = $this->getCentroCostosServicio(1);
        $cuentaAnticipo = $this->getCuentaAnticipos("SA", 10, $centroCostos);
        $vigencia = date('Y', strtotime($params['fecha_recaudo']));

        $valuesDebito = [
            "$this->tipoComprobante $recaudoAnticipoId",
            "$cuentaPago",
            "$params[documento_tercero]",
            "$centroCostos",
            "Recaudo por anticipo",
            $params['total_abono'],
            0,
            1,
            "$vigencia"
        ];

        $valuesCredito = [
            "$this->tipoComprobante $recaudoAnticipoId",
            "$cuentaAnticipo",
            "$params[documento_tercero]",
            "$centroCostos",
            "Recaudo por anticipo",
            0,
            $params['total_abono'],
            1,
            "$vigencia"
        ];

        $this->insert($insertCont, $valuesDebito);
        $this->insert($insertCont, $valuesCredito);
        return true;
    }

    public function getCuentaCaja() {
        $sqlCuentaCaja = "SELECT cuentacaja FROM tesoparametros";
        $cuentaCaja = $this->select($sqlCuentaCaja)['cuentacaja'];
        return $cuentaCaja;
    }

    public function getCentroCostosServicio(int $servicioId) {
        $sql = "SELECT cc FROM srvservicios WHERE id = $servicioId";
        return $this->select($sql)['cc'];
    }

    public function getCuentaAnticipos(string $tipo, int $modulo, string $cc) {
        $sql = "SELECT cuenta FROM conceptoscontables_det WHERE tipo = '$tipo' AND modulo = '$modulo' AND cc = '$cc'";
        return $this->select($sql)['cuenta'];
    }

    public function getDataAnticipoPorId($recaudoAnticipoId) {
        $sqlAnticipo = "
            SELECT
                anticipo.fecha,
                cliente.cod_usuario,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre,
                tercero.cedulanit,
                direccion.direccion,
                anticipo.valor_mensual AS tarifa_mensual,
                anticipo.meses_abonados,
                anticipo.valor_total AS total_abono,
                anticipo.recaudo_en AS medio_pago,
                anticipo.cuenta_banco AS cuenta_pago,
                anticipo.anticipo_facturado,
                anticipo.motivo
            FROM
                srvrecaudo_anticipo anticipo
            INNER JOIN
                srvclientes cliente
            ON
                cliente.id = anticipo.id_cliente
            INNER JOIN
                terceros tercero
            ON
                tercero.id_tercero = cliente.id_tercero
            INNER JOIN
                srvdireccion_cliente direccion
            ON
                cliente.id = direccion.id_cliente
            WHERE
                anticipo.id = $recaudoAnticipoId
        ";
        $rowAnticipo = $this->select($sqlAnticipo);
        return $rowAnticipo;
    }

    public function getAllDataAnticipos(array $paramsSearch, string $limitePagina, int $paginaActual) {
        $limit = $inicio = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($paramsSearch["searchId"])) $searchId = " AND anticipo.id = '$paramsSearch[searchId]'";

        if (!empty($paramsSearch["searchUsuario"])) $searchUsuario = " AND cliente.cod_usuario LIKE '$paramsSearch[searchUsuario]%'";

        if (!empty($paramsSearch["searchTercero"])) $searchTercero = " AND tercero.cedulanit LIKE '$paramsSearch[searchTercero]%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$paramsSearch[searchTercero]%'";

        if (!empty($paramsSearch["searchEstado"])) $searchEstado = " AND anticipo.estado = '$paramsSearch[searchEstado]'";

        $sqlAnticipo = "
            SELECT
                anticipo.id,
                anticipo.fecha,
                cliente.cod_usuario,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre,
                anticipo.recaudo_en AS medio_pago,
                tercero.cedulanit,
                anticipo.meses_abonados,
                anticipo.valor_total AS total_abono,
                anticipo.anticipo_facturado,
                anticipo.estado
                
            FROM
                srvrecaudo_anticipo anticipo
            INNER JOIN
                srvclientes cliente
            ON
                cliente.id = anticipo.id_cliente
            INNER JOIN
                terceros tercero
            ON
                tercero.id_tercero = cliente.id_tercero
            WHERE
                anticipo.id > 0
                $searchId
                $searchUsuario
                $searchTercero
                $searchEstado
            ORDER BY
                anticipo.id DESC
            $limit
        ";
        $row = $this->select_all($sqlAnticipo);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                srvrecaudo_anticipo anticipo
            INNER JOIN
                srvclientes cliente
            ON
                cliente.id = anticipo.id_cliente
            INNER JOIN
                terceros tercero
            ON
                tercero.id_tercero = cliente.id_tercero
            WHERE
                anticipo.id > 0
                $searchId
                $searchUsuario
                $searchTercero
                $searchEstado
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPages = intval($totalRegistros > 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return array("data"=>$row,"total"=>$totalPages);
    }

    public function setEstadoAnticipo($id) {
        $updateEstado = "
            UPDATE
                srvrecaudo_anticipo
            SET
                estado = ?
            WHERE
                id = $id
        ";
        $row = $this->update($updateEstado, ['N']);
        return $row;
    }

    public function setEstadoComprobante($id) {
        $updateEstado = "
            UPDATE
                comprobante_cab
            SET
                estado = ?
            WHERE
                tipo_comp = '$this->tipoComprobante'
                AND numerotipo = '$id'
        ";
        $row = $this->update($updateEstado, ['0']);
        return $row;
    }
}