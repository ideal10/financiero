<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    require_once '../../../funciones.inc';
    session_start();
    
    class legalizacionModel extends Mysql {
        public $modulo = 4;
        public $tipo = 'LE';

        /* Read data */
        public function get_obligaciones() {
            $sql = "SELECT orden.id_orden, 
            orden.tercero, 
            orden.conceptorden, 
            orden.valorpagar - orden.valorretenciones AS valor,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM tesoordenpago AS orden
            INNER JOIN terceros AS t
            ON orden.tercero = t.cedulanit
            WHERE orden.tipo_mov = '201'
            AND orden.estado != 'R'";   
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_conceptos_contables() {
            $sql = "SELECT codigo, nombre FROM conceptoscontables WHERE modulo = $this->modulo AND tipo = '$this->tipo' ORDER BY codigo";
            $data = $this->select_all($sql);
            return $data;
        }   

        public function get_cuenta_contable($codigo) {
            $sql = "SELECT cuenta FROM conceptoscontables_det WHERE codigo = '$codigo' AND modulo = $this->modulo AND tipo = '$this->tipo'";
            $data = $this->select($sql);
            return $data["cuenta"];
        }
        /* Create data */

        /* Update data */

        /* Delate data */
       
    }
?>