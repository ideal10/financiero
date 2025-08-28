<?php

class ParametrosModel extends Mysql {
    function __construct(){
        parent::__construct();
    }

    public function selectParametros() {
        $sql = "SELECT rango_consumo, periodo_facturado, aplica_interes, porcentaje, porcentaje_acuerdo_pago FROM srvparametros WHERE id = 1";
        $row = $this->select($sql);
        return $row;
    }

    public function deleteParametro() {
        $sql = "DELETE FROM srvparametros WHERE id = 1";
        $this->delete($sql);
    }

    public function insertParametros($data) {
        $params = [
            $data['id'], 
            $data['rango_consumo'],
            $data['periodo_facturacion'],
            $data['check_cobro_interes'] == true ? "S" : "N",
            $data['porcentaje_interes'],
            $data['porcentaje_acuerdo']
        ];

        $this->deleteParametro();
        
        $sql = "INSERT INTO srvparametros 
        (id, rango_consumo, periodo_facturado, aplica_interes, porcentaje, porcentaje_acuerdo_pago)
        VALUES (?, ?, ?, ?, ?, ?)";
        $request = $this->insert($sql, $params);
        return $request;
    }
}