<?php

class UsuariosModel extends Mysql {
    function __construct(){
        parent::__construct();
    }

    public function getAsignacionServicios() {
        $sqlServicios = "
            SELECT 
                id, 
                nombre 
            FROM 
                srvservicios 
            WHERE 
                estado = 'S' 
            ORDER BY 
                id ASC
        ";
        $resultServicios = $this->select_all($sqlServicios);

        foreach ($resultServicios as &$servicio) {
            $servicio['clase_uso'] = "";
            $servicio['check_cargo_fijo'] = false;
            $servicio['check_consumo'] = false;
            $servicio['numero_medidor'] = "";
            $servicio['estado_medidor'] = "";
        }

        return $resultServicios;
    }
}