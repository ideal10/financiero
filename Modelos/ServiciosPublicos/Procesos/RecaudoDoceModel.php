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
}