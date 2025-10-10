<?php

class OrdenEntregaRutaModel extends Mysql {
    function __construct(){
        parent::__construct();
    }

    public function getUsuariosPorRuta(int $rutaId) {
        $sqlUsuarios = "
            SELECT
                cliente.id,
                cliente.cod_usuario,
                cliente.cod_catastral,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero,
                direccion.direccion,
                cliente.codigo_ruta AS secuencia_ruta
            FROM
                srvclientes cliente
            INNER JOIN
                terceros tercero ON cliente.id_tercero = tercero.id_tercero
            INNER JOIN
                srvdireccion_cliente direccion ON cliente.id = direccion.id_cliente
            WHERE
                cliente.id_ruta = $rutaId
                AND cliente.estado = 'S'
            ORDER BY
                cliente.codigo_ruta
        ";
        $resultUsuarios = $this->select_all($sqlUsuarios);
        return $resultUsuarios;
    }
}