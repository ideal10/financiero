<?php

class RecaudoDoceModel extends Mysql
{

    public function __construct()
    {
        parent::__construct();
    }

    public function getEstadoFactura($numeroFactura)
    {
        $sql = "
            SELECT
                estado_pago,
                id_cliente
            FROM
                srvcortes_detalle
            WHERE
                numero_facturacion = $numeroFactura
        ";
        $row = $this->select($sql);
        return $row;
    }

    public function getDataCliente($clienteId)
    {
        $sqlCliente = "
            SELECT
                cliente.id,
                cliente.cod_usuario,
                cliente.id_tercero,
                direccion.direccion
            FROM
                srvclientes AS cliente
            INNER JOIN
                srvdireccion_cliente AS direccion ON cliente.id = direccion.id_cliente
            WHERE
                cliente.id = $clienteId
        ";
        $rowCliente = $this->select($sqlCliente);

        $sqlTercero = "
            SELECT 
                cedulanit,
                CASE WHEN razonsocial IS NULL OR razonsocial = '' THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2) ELSE razonsocial END AS nombre
            FROM 
                terceros 
            WHERE 
                id_tercero = $rowCliente[id_tercero]
        ";
        $rowTercero = $this->select($sqlTercero);

        $rowCliente['documento_tercero'] = $rowTercero['cedulanit'];
        $rowCliente['nombre_tercero'] = $rowTercero['nombre'];

        return $rowCliente;
    }

    public function getValorFactura($numeroFactura)
    {
        $sql = "
            SELECT  
                (SUM(credito) - SUM(debito)) AS valor_total
            FROM
                srvdetalles_facturacion
            WHERE
                numero_facturacion = $numeroFactura
                AND tipo_movimiento = 101
        ";
        $row = $this->select($sql);
        return round($row['valor_total'], 2);
    }

    public function getCuentaCaja()
    {
        $sql = "
            SELECT cuentacaja
            FROM tesoparametros
        ";
        $result = $this->select($sql);
        return $result['cuentacaja'] != null ? $result['cuentacaja'] : "";
    }

    public function insertReciboCaja(array $datos)
    {
        $sqlInsert = "
            INSERT INTO srvrecibo_caja (numero_factura, id_cliente, tipo_pago, numero_cuenta, concepto, fecha, valor_pago, usuario, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $resultId = $this->insert($sqlInsert, [
            $datos['numero_factura'],
            $datos['cliente_id'],
            $datos['medio_pago'],
            $datos['numero_cuenta'],
            $datos['concepto'],
            $datos['fecha'],
            $datos['valor_pago'],
            $_SESSION['nickusu'],
            'S'
        ]);

        return $resultId;
    }

    public function updateEstadoFactura($numeroFactura, $estado)
    {
        $sql = "
            UPDATE srvcortes_detalle
            SET estado_pago = ?
            WHERE numero_facturacion = $numeroFactura
        ";
        $row = $this->update($sql, [$estado]);
        return $row;
    }

    public function getAllRecaudosFacturas(array $filtrosBusqueda, int $limitePagina, int $paginaActual)
    {
        $limit = "";
        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        $filtroCodigoUsuario = $filtrosBusqueda['codigoUsuario'] != "" ? " AND cliente.cod_usuario LIKE '$filtrosBusqueda[codigoUsuario]%' " : "";
        $filtroTercero = $filtrosBusqueda['tercero'] != "" ? " AND tercero.cedulanit LIKE '%$filtrosBusqueda[tercero]%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$filtrosBusqueda[tercero]%' " : "";
        $filtroNumeroFactura = $filtrosBusqueda['numeroFactura'] != "" ? " AND recaudo.numero_factura = $filtrosBusqueda[numeroFactura] " : "";
        $filtroConsecutivo = $filtrosBusqueda['consecutivoRecaudo'] != "" ? " AND recaudo.consecutivo = $filtrosBusqueda[consecutivoRecaudo] " : "";
        $filtroEstado = $filtrosBusqueda['estadoFactura'] != "" ? " AND recaudo.estado = '$filtrosBusqueda[estadoFactura]'" : "";

        $sql = "
            SELECT recaudo.consecutivo, recaudo.fecha, recaudo.numero_factura, recaudo.valor_pago, recaudo.estado, cliente.cod_usuario, tercero.cedulanit, CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre
            FROM srvrecibo_caja recaudo
            INNER JOIN srvclientes cliente ON cliente.id = recaudo.id_cliente
            INNER JOIN terceros tercero ON tercero.id_tercero = cliente.id_tercero
            WHERE recaudo.consecutivo > 0 $filtroCodigoUsuario $filtroTercero $filtroNumeroFactura $filtroConsecutivo $filtroEstado
            ORDER BY recaudo.consecutivo DESC
            $limit
        ";
        $row = $this->select_all($sql);


        $sqlTotal = "
            SELECT COUNT(*) AS total
            FROM srvrecibo_caja recaudo
            INNER JOIN srvclientes cliente ON cliente.id = recaudo.id_cliente
            INNER JOIN terceros tercero ON tercero.id_tercero = cliente.id_tercero
            WHERE recaudo.consecutivo > 0 $filtroCodigoUsuario $filtroTercero $filtroNumeroFactura $filtroConsecutivo $filtroEstado
            ORDER BY recaudo.consecutivo DESC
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

    public function getDatosRecaudoByConsecutivo(int $consecutivo)
    {
        $sql = "
            SELECT recaudo.consecutivo, recaudo.fecha, recaudo.numero_factura, recaudo.valor_pago, recaudo.estado, recaudo.concepto, recaudo.tipo_pago AS medio_pago, recaudo.numero_cuenta, cliente.cod_usuario, direccion.direccion, tercero.cedulanit, CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre
            FROM srvrecibo_caja recaudo
            INNER JOIN srvclientes cliente ON cliente.id = recaudo.id_cliente
            INNER JOIN srvdireccion_cliente direccion ON recaudo.id_cliente = direccion.id_cliente 
            INNER JOIN terceros tercero ON tercero.id_tercero = cliente.id_tercero
            WHERE recaudo.consecutivo = $consecutivo
        ";
        $result = $this->select($sql);

        if ($result['medio_pago'] == 'caja') {
            $result['numero_cuenta'] = "";
        }

        return $result;
    }

    /**
     * Annuls the receipt and its type 30 voucher (header and lines, through VoucherStore,
     * for $strUsuario); a refused annulment rolls the receipt back.
     */
    public function updateAnularRecaudo($consecutivo, $numeroFactura, string $strUsuario = "") {
        try {
            $this->beginTransaction();
            
            $sqlRecaudo = "UPDATE srvrecibo_caja SET estado = ? WHERE consecutivo = $consecutivo";
            $this->update($sqlRecaudo, ["N"]);

            $sqlFactura = "UPDATE srvcortes_detalle SET estado_pago = ? WHERE numero_facturacion = $numeroFactura";
            $this->update($sqlFactura, ["S"]);

            $con = \App\Database::mysqli();
            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(30, (int) $consecutivo);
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
}
