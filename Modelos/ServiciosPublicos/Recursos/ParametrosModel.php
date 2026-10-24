<?php

class ParametrosModel extends Mysql {
    public function __construct(){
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
        $this->deleteParametro();
        $params = array_values($data);
        $sql = "INSERT INTO srvparametros 
        (id, rango_consumo, periodo_facturado, aplica_interes, porcentaje, porcentaje_acuerdo_pago)
        VALUES (?, ?, ?, ?, ?, ?)";
        $request = $this->insert($sql, $params);
        return $request;
    }
}