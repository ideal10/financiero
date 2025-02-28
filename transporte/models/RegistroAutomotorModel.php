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

        public function getAllMarcas() {
            $sql_marcas = "SELECT id, nombre FROM trans_caracterizacion_marca WHERE estado = 'S' ORDER BY id ASC";
            $row_marcas = $this->select_all($sql_marcas);
            return $row_marcas;
        }

        public function getAllLineas($marcaId) {
            $sql_lineas = "SELECT id, nombre FROM trans_caracterizacion_linea WHERE estado = 'S' AND marca_id = $marcaId ORDER BY id ASC";
            $row_lineas = $this->select_all($sql_lineas);
            return $row_lineas;
        }

        public function getAllCombustibles() {
            $sql_combustibles = "SELECT id, nombre FROM trans_caracterizacion_combustible WHERE estado = 'S' ORDER BY id ASC";
            $row_combustibles = $this->select_all($sql_combustibles);
            return $row_combustibles;
        }

        public function getAllColores() {
            $sql_colores = "SELECT id, nombre FROM trans_caracterizacion_color WHERE estado = 'S' ORDER BY id ASC";
            $row_colores = $this->select_all($sql_colores);
            return $row_colores;
        }

        public function getAllCilindrajes() {
            $sql_cilindrajes = "SELECT id, nombre FROM trans_caracterizacion_cilindraje WHERE estado = 'S' ORDER BY id ASC";
            $row_cilindrajes = $this->select_all($sql_cilindrajes);
            return $row_cilindrajes;
        }

        public function getAllCapacidadCargas() {
            $sql_capacidad = "SELECT id, nombre FROM trans_caracterizacion_capacidad WHERE estado = 'S' ORDER BY id ASC";
            $row_capacidad = $this->select_all($sql_capacidad);
            return $row_capacidad;
        }

        public function getAllOcupantes() {
            $sql_ocupantes = "SELECT id, nombre FROM trans_caracterizacion_ocupantes WHERE estado = 'S' ORDER BY id ASC";
            $row_ocupantes = $this->select_all($sql_ocupantes);
            return $row_ocupantes;
        }

        public function getAllPotencias() {
            $sql_potencias = "SELECT id, nombre FROM trans_caracterizacion_potencia WHERE estado = 'S' ORDER BY id ASC";
            $row_potencias = $this->select_all($sql_potencias);
            return $row_potencias;
        }

        public function getAllTipoPublicos() {
            $sql_publicos = "SELECT id, nombre FROM trans_caracterizacion_publico WHERE estado = 'S' ORDER BY id ASC";
            $row_publicos = $this->select_all($sql_publicos);
            return $row_publicos;
        }

        public function getAllCarrocerias() {
            $sql_carrocerias = "SELECT id, nombre FROM trans_caracterizacion_carroceria WHERE estado = 'S' ORDER BY id ASC";
            $row_carrocerias = $this->select_all($sql_carrocerias);
            return $row_carrocerias;
        }

        public function getAllServicios() {
            $sql_servicios = "SELECT id, nombre FROM trans_caracterizacion_servicio WHERE estado = 'S' ORDER BY id ASC";
            $row_servicios = $this->select_all($sql_servicios);
            return $row_servicios;
        }
    }
?>
