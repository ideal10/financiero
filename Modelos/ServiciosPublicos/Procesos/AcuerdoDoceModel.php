<?php

class AcuerdoDoceModel extends Mysql
{
    private string $fechaAcuerdo;
    private int $numeroFactura;
    private int $documento;
    private int $clienteId;
    private float $valorFactura;
    private float $valorAbono;
    private float $valorAcuerdo;
    private int $numeroCuotas;
    private float $valorCuota;
    private string $medioPago;
    private int $cuentaIngreso;
    private int $tipoComprobante = 39;
    private string $motivoAcuerdo;

    public function __construct()
    {
        parent::__construct();
    }

    public function getMesFactura(int $factura) 
    {
        $sqlCorte = "SELECT UPPER(MONTHNAME(fecha_final)) AS mes FROM srvcortes_detalle AS cd INNER JOIN srvcortes AS c ON cd.id_corte = c.numero_corte WHERE cd.numero_facturacion = $factura";
        $mes = $this->select($sqlCorte);
        return $mes;
    }

    public function getCuentaCaja()
    {
        $sql = "SELECT cuentacaja FROM tesoparametros";
        $result = $this->select($sql);
        return $result['cuentacaja'] != null ? $result['cuentacaja'] : "";
    }

    /**
     * Saves the payment agreement and its type 39 voucher (through VoucherStore, for
     * $strUsuario); a refused voucher rolls the agreement back and its message is returned.
     */
    public function saveAcuerdo(array $formAcuerdo, string $strUsuario = "") 
    {
        try {
            $this->fechaAcuerdo = (string) $formAcuerdo['busqueda']['fechaAcuerdo'];
            $this->numeroFactura = (int) $formAcuerdo['busqueda']['numeroFactura'];
            $this->documento = (int) $formAcuerdo['suscriptor']['documento'];
            $this->clienteId = (int) $formAcuerdo['suscriptor']['cliente_id'];
            $this->valorFactura = (float) $formAcuerdo['liquidacion']['valorFactura'];
            $this->valorAbono = (float) $formAcuerdo['liquidacion']['valorAbono'];
            $this->valorAcuerdo = (float) ($this->valorFactura - $this->valorAbono);
            $this->numeroCuotas = (int) $formAcuerdo['liquidacion']['numeroCuotas'];
            $this->valorCuota = (float) $formAcuerdo['liquidacion']['valorCuota'];
            $this->medioPago = (string) $formAcuerdo['liquidacion']['medioPago'];
            $this->cuentaIngreso = $this->medioPago == 'banco' ? (int) $formAcuerdo['liquidacion']['banco'] : (int) $this->getCuentaCaja();
            $this->motivoAcuerdo = (string) $formAcuerdo['soporte']['motivo'];

            $this->beginTransaction();
            
            $sqlAcuerdo = "INSERT INTO srvacuerdos_pago (id_cliente, numero_factura, tipo_movimiento, fecha, cuotas_inicial, valor_inicial, valor_abono, valor_acuerdo, estado, medio_pago, cuenta, motivo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $requestId = $this->insert($sqlAcuerdo, [
                $this->clienteId,
                $this->numeroFactura,
                202,
                $this->fechaAcuerdo,
                $this->numeroCuotas,
                $this->valorFactura,
                $this->valorAbono,
                $this->valorAcuerdo,
                'S',
                $this->medioPago,
                $this->cuentaIngreso,
                $this->motivoAcuerdo
            ]);

            $listadoCuentasAcuerdo = getConceptoDet('01', 10, 'AP', '02');
            $cuentaAcuerdo = $listadoCuentasAcuerdo[0]['cuenta'];
            $listadoCuentasServicio = getConceptoDet('01', 10, 'SS', '02', "", "", false, "debito");
            $cuentaServicio = $listadoCuentasServicio[0]['cuenta'];
            $tercero = (string) $this->documento;

            $lineas = [
                /* Reclasificar cuenta 13 de facturacion a cuenta 13 de acuerdo de pago */
                \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaServicio, $tercero, '02', "Reclasificacion a cuenta de acuerdo", 0.0, $this->valorFactura),
                \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaAcuerdo, $tercero, '02', "Reclasificacion a cuenta de acuerdo", $this->valorFactura, 0.0),
                /* Ingreso de abono a la cuenta de banco o caja */
                \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaAcuerdo, $tercero, '02', "Abono de acuerdo de pago", 0.0, $this->valorAbono),
                \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $this->cuentaIngreso, $tercero, '02', "Abono de acuerdo de pago", $this->valorAbono, 0.0),
            ];

            $sqlFactura = "UPDATE srvcortes_detalle SET estado_pago = ? WHERE numero_facturacion = $this->numeroFactura";
            $this->update($sqlFactura, ["A"]);

            /* The type 39 voucher goes through VoucherStore last: a refusal (InvalidVoucherWrite) rolls the agreement back. */
            $con = \App\Database::mysqli();
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->create(
                $this->tipoComprobante,
                (int) $requestId,
                $this->fechaAcuerdo,
                "Acuerdo de pago de la factura $this->numeroFactura",
                $lineas,
                \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
            );

            $this->commit();
            return ["status" => true, "msg" => "Acuerdo de pago realizado con exito", "id" => $requestId];

        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }

    public function getAllAcuerdosPago(array $filtrosBusqueda, int $limitePagina, int $paginaActual)
    {
        $limit = "";
        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        $filtroCodigoUsuario = $filtrosBusqueda['codigoUsuario'] != "" ? " AND cliente.cod_usuario LIKE '$filtrosBusqueda[codigoUsuario]%' " : "";
        $filtroTercero = $filtrosBusqueda['tercero'] != "" ? " AND tercero.cedulanit LIKE '%$filtrosBusqueda[tercero]%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$filtrosBusqueda[tercero]%' " : "";
        $filtroNumeroFactura = $filtrosBusqueda['numeroFactura'] != "" ? " AND acuerdo.numero_factura = $filtrosBusqueda[numeroFactura] " : "";
        $filtroConsecutivo = $filtrosBusqueda['consecutivo'] != "" ? " AND acuerdo.id = $filtrosBusqueda[consecutivo] " : "";
        $filtroEstado = $filtrosBusqueda['estado'] != "" ? " AND acuerdo.estado = '$filtrosBusqueda[estado]'" : "";

        $sqlAcuerdo = "
            SELECT
                acuerdo.id,
                acuerdo.fecha,
                acuerdo.numero_factura,
                cliente.cod_usuario,
                tercero.cedulanit,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre,
                acuerdo.valor_abono,
                acuerdo.cuotas_inicial,
                acuerdo.cuotas_pagadas,
                acuerdo.estado
            FROM
                srvacuerdos_pago AS acuerdo
            INNER JOIN 
                srvclientes cliente ON cliente.id = acuerdo.id_cliente
            INNER JOIN 
                terceros tercero ON tercero.id_tercero = cliente.id_tercero
            WHERE
                acuerdo.id > 0
                $filtroCodigoUsuario $filtroTercero $filtroNumeroFactura $filtroConsecutivo $filtroEstado
            ORDER BY 
                acuerdo.id DESC
            $limit
        ";
        $row = $this->select_all($sqlAcuerdo);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                srvacuerdos_pago AS acuerdo
            INNER JOIN 
                srvclientes cliente ON cliente.id = acuerdo.id_cliente
            INNER JOIN 
                terceros tercero ON tercero.id_tercero = cliente.id_tercero
            WHERE
                acuerdo.id > 0
                $filtroCodigoUsuario $filtroTercero $filtroNumeroFactura $filtroConsecutivo $filtroEstado
            ORDER BY 
                acuerdo.id DESC
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }
        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);

        return ["data" => $row, "start_page" => $paginaActual, "limit_page" => $limitePaginas, "total_pages" => $totalPaginas];
    }

    /**
     * Annuls the agreement and its type 39 voucher (header and lines, through VoucherStore,
     * for $strUsuario); a refused annulment rolls the agreement back.
     */
    public function anulaAcuerdo(int $consecutivo, int $numeroFactura, string $strUsuario = "")
    {
        try {
            $this->beginTransaction();
            
            $sqlAcuerdo = "UPDATE srvacuerdos_pago SET estado = ? WHERE id = $consecutivo";
            $this->update($sqlAcuerdo, ["N"]);
            
            $sqlFactura = "UPDATE srvcortes_detalle SET estado_pago = ? WHERE numero_facturacion = $numeroFactura";
            $this->update($sqlFactura, ["S"]);

            $con = \App\Database::mysqli();
            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->tipoComprobante, $consecutivo);
            if ((new \Modules\Contabilidad\Comprobante\ComprobanteReader($con))->activeHeaderExists($voucherKey)) {
                (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->annul($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario));
            }

            $this->commit();
            return ["status" => true, "msg" => "Factura anulada con exito"];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }

    public function getAcuerdoById(int $consecutivo)
    {
        $sqlAcuerdo = "
            SELECT
                acuerdo.id,
                acuerdo.fecha,
                acuerdo.numero_factura,
                cliente.cod_usuario,
                tercero.cedulanit,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre,
                direccion.direccion,
                acuerdo.valor_inicial,
                acuerdo.valor_abono,
                acuerdo.valor_acuerdo,
                acuerdo.cuotas_inicial,
                acuerdo.cuotas_pagadas,
                acuerdo.medio_pago,
                acuerdo.cuenta,
                acuerdo.estado,
                acuerdo.motivo
            FROM
                srvacuerdos_pago AS acuerdo
            INNER JOIN 
                srvclientes cliente ON cliente.id = acuerdo.id_cliente
            INNER JOIN 
                terceros tercero ON tercero.id_tercero = cliente.id_tercero
            INNER JOIN
                srvdireccion_cliente direccion ON cliente.id = direccion.id_cliente
            WHERE
                acuerdo.id = $consecutivo
        ";
        $rowAcuerdo = $this->select($sqlAcuerdo);

        return $rowAcuerdo;
    }
}
