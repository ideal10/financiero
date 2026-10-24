<?php
    class UnidadModel extends Mysql {
        public function __construct(){
            parent::__construct();
        }

        public function insertUnidad($params) {
            $sql = "INSERT INTO alm_unidad (nombre, sigla) VALUES (?, ?)";
            $arrData = [$params["nombre"], $params["sigla"]];
            $request = $this->insert($sql, $arrData);
            return $request;
        }

        public function selectUnidadView($id) {
            $sql = "SELECT id, nombre, sigla FROM alm_unidad WHERE id = $id";
            $row = $this->select($sql);
            return $row;
        }

        public function updateUnidad($params) {
            $sql = "UPDATE alm_unidad SET nombre = ?, sigla = ? WHERE id = $params[id]";
            $arr_data = [$params["nombre"], $params["sigla"]];
            $request = $this->update($sql, $arr_data);
            return $request;
        }

        public function selectAllUnidades() {
            $sql = "SELECT id, nombre, sigla FROM alm_unidad ORDER BY id";
            $row = $this->select_all($sql);
            return $row;
        }

        public function existUnidad($id) {
            $sql = "SELECT COUNT(*) AS total_row FROM alm_articulo WHERE unidad_id = $id";
            $row = $this->select($sql);
            $status = $row["total_row"] == 0 ? false : true;
            return $status;
        }

        public function deleteUnidad($id) {
            $sql = "DELETE FROM alm_unidad WHERE id = $id";
            $request = $this->delete($sql);
            return $request;
        }
    }
?>