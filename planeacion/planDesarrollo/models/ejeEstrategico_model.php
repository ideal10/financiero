<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    
    class ejeModel extends Mysql {
        public function insertEje(array $data) {
            $sql = "INSERT INTO plan_eje_estrategico (nombre, descripcion, prioridad, color_representativo, estado) VALUES (?, ?, ?, ?, ?)";
            $resp = $this->insert($sql, $data);
            return $resp;
        }

        public function getConsecutivos() {
            $sql = "SELECT id FROM plan_eje_estrategico";
            $data = $this->select_all($sql);
            return $data;
        }

        public function getEje(int $id) {
            $sql = "SELECT nombre, descripcion, prioridad, color_representativo FROM plan_eje_estrategico WHERE id = $id";
            $data = $this->select($sql);
            return $data;
        }

        public function updateEje(array $data, int $id) {
            $sql = "UPDATE plan_eje_estrategico SET nombre = ?, descripcion = ?, prioridad = ?, color_representativo = ? WHERE id = $id";
            $resp = $this->update($sql, $data);
            return $resp;
        }

        public function getSearchEje() {
            $sql = "SELECT id, nombre, descripcion, prioridad, color_representativo FROM plan_eje_estrategico WHERE estado = 'S' ORDER BY id";
            $data = $this->select_all($sql);
            return $data;
        }

        public function changeStatus(int $id) {
            $sql = "UPDATE plan_eje_estrategico SET estado = ? WHERE id = $id";
            $resp = $this->update($sql, ["N"]);
            return $resp;
        }
    }
?>