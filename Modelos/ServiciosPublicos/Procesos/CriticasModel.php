<?php

class CriticasModel extends Mysql {
    private $corteActual;
    private $corteProximo;
    private $consumoElevado = 33;

    public function __construct(){
        parent::__construct();
        $this->corteActual = $this->selectCorteActual();
        $this->corteProximo = $this->corteActual + 1;
    }

    public function selectCorteActual() {
        $sql = "SELECT numero_corte FROM srvcortes WHERE estado = 'S'";
        $row = $this->select($sql);
        $corteActual = $row['numero_corte'] == null ? 0 : $row['numero_corte'];
        return $corteActual;
    }

    public function getLecturasPorCritica($tipoCritica) {
        if ($tipoCritica == 1) {
            $criterio = " AND lectura.consumo < 0";
        } else if ($tipoCritica == 2) {
            $criterio = " AND lectura.consumo > 32";
        }

        $sqlLecturas = "
            SELECT
                cliente.id,
                cliente.cod_usuario,
                direccion.direccion,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE razonsocial END AS nombre,
                ruta.nombre AS nombre_ruta,
                cliente.codigo_ruta AS secuencia_ruta,
                lectura.lectura_medidor AS lectura_actual,
                lectura.consumo AS consumo_actual
            FROM
                srvlectura lectura
            INNER JOIN
                srvclientes cliente
            ON
                lectura.id_cliente = cliente.id
            INNER JOIN
                srvdireccion_cliente direccion
            ON
                cliente.id = direccion.id_cliente
            INNER JOIN
                terceros tercero
            ON
                cliente.id_tercero = tercero.id_tercero
            INNER JOIN
                srvrutas ruta
            ON
                cliente.id_ruta = ruta.id
            WHERE
                lectura.corte = $this->corteProximo
                AND lectura.id_servicio = 1
                $criterio
            ORDER BY 
                cliente.id_ruta ASC,
                CAST(cliente.codigo_ruta AS UNSIGNED) ASC,
                cliente.id ASC
        ";
        $rowLecturas = $this->select_all($sqlLecturas);
        
        foreach ($rowLecturas as $key => $lectura) {
            $lectura[$key]['nombre'] = preg_replace("/\s+/", " ", trim($lectura['nombre']));
        }

        return $rowLecturas;
    }
}