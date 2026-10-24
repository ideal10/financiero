<?php
    class BodegaModel extends Mysql {
        public function __construct(){
            parent::__construct();
        }
        
        public function selectAllCentroCostos() {
            $sql = "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S' ORDER BY id_cc";
            $row = $this->select_all($sql);
            return $row;
        }

        public function insertBodega($params) {
            $sql = "INSERT INTO alm_bodega (id, nombre, cc_id) VALUES (?, ?, ?)";
            $arrData = [$params["id"], $params["nombre"], $params["cc_id"]];
            $request = $this->insert($sql, $arrData);
            return $request;
        }

        public function selectBodegaEdit($id) {
            $sql = "SELECT id, nombre, cc_id FROM alm_bodega WHERE id = $id";
            $row = $this->select($sql);
            return $row;
        }

        public function updateBodega($params) {
            $sql = "UPDATE alm_bodega SET nombre = ?, cc_id = ? WHERE id = $params[id]";
            $arrData = [$params["nombre"], $params["cc_id"]];
            $request = $this->update($sql, $arrData);
            return $request;
        }

        public function selectAllBodegas() {
            $sql = "SELECT bodega.id, bodega.nombre, cc.nombre as centro_costos
            FROM alm_bodega AS bodega
            INNER JOIN centrocosto AS cc ON bodega.cc_id = cc.id_cc
            ORDER BY bodega.id";
            $row = $this->select_all($sql);
            return $row;
        }
    }
?>