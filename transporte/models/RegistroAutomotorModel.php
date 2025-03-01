<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class RegistroAutomotorModel extends Mysql{
        public function getAllDepartamentos() {
            $sql_departamentos = "SELECT danedpto AS codigo, nombredpto AS nombre FROM danedpto ORDER BY id_dpto ASC";
            $row_departamentos = $this->select_all($sql_departamentos);
            return $row_departamentos;
        }

        public function getAllMunicipios() {
            $sql_municipios = "SELECT danedpto AS codigo_departamento, danemnpio AS codigo, nom_mnpio AS nombre FROM danemnpio ORDER BY id_mnpio ASC";
            $row_municipios = $this->select_all($sql_municipios);
            return $row_municipios;
        }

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

        public function getAllCilindrajes() {
            $sql_cilindrajes = "SELECT id, nombre FROM trans_caracterizacion_cilindraje WHERE estado = 'S' ORDER BY id ASC";
            $row_cilindrajes = $this->select_all($sql_cilindrajes);
            return $row_cilindrajes;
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
