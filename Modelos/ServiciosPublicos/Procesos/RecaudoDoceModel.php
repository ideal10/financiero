<?php

class RecaudoDoceModel extends Mysql {
   
    function __construct(){
        parent::__construct();
    }

    public function getEstadoFactura($numeroFactura) {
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

    public function getDataCliente($clienteId) {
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

    public function getValorFactura($numeroFactura) {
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

    public function getCuentaCaja() {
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

    public function updateEstadoFactura($numeroFactura, $estado) {
        $sql = "
            UPDATE srvcortes_detalle
            SET estado_pago = ?
            WHERE numero_facturacion = $numeroFactura
        ";
        $row = $this->update($sql, [$estado]);
        return $row;
    }
}