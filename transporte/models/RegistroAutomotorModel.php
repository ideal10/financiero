<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class RegistroAutomotorModel extends Mysql{
        public function getAllClases() {
            $sql_clases = "SELECT id, nombre FROM trans_caracterizacion_clase WHERE estado = 'S' ORDER BY id ASC";
            $row_clases = $this->select_all($sql_clases);
            return $row_clases;
        }
    }
?>
