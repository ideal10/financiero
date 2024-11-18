<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    
    class planModel extends Mysql {
        public function getPeriodosGobierno() {
            $sql = "SELECT id, vigencia_inicial, vigencia_final FROM para_periodos_gobierno WHERE estado = 'S' ORDER BY id";
            $data = $this->select_all($sql);
            return $data;
        }

        public function getRepresentante() {
            $sql = "SELECT representante FROM configbasica";
            $data = $this->select($sql);
            return $data["representante"];
        }

        public function insertPdt($data) {
            $sql = "INSERT INTO plan_pdt (nombre_pdt, periodo_gobierno_id, nombre_mandatario, fecha_inicio, fecha_final, vision, objetivos, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $response = $this->insert($sql, $data);
            return $response;
        }

        public function getSearchPdt() {
            $sql = "SELECT P.nombre_pdt, P.nombre_mandatario, CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo, P.id FROM plan_pdt AS P INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id WHERE P.estado = 'S' ORDER BY P.id";
            $data = $this->select_all($sql);
            return $data;
        }

        public function getPdt(int $id) {
            $sql = "SELECT P.nombre_pdt, P.nombre_mandatario, CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo, P.fecha_inicio, P.fecha_final, P.vision, P.objetivos FROM plan_pdt AS P INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id WHERE P.id = $id";
            $data = $this->select($sql);
            return $data;
        }

        public function changeStatus(int $id) {
            $sql = "UPDATE plan_pdt SET estado = ? WHERE id = $id";
            $resp = $this->update($sql, ['N']);
            return $resp;
        }
    }
?>