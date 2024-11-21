<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    
    class resultadoModel extends Mysql {
        public function getIndicadoresResultado() {
            $sql = "SELECT id, codigo_indicador, nombre_indicador, unidad_medida, fuente, dato_numerico, vigencia_mes, pnd, transformacion FROM plan_catalogo_indicadores_resultado ORDER BY id";
            $data = $this->select_all($sql);
            
            return $data;
        }

        public function getEjesEstrategicos() {
            $sql = "SELECT id, nombre FROM plan_eje_estrategico WHERE estado = 'S'";
            $data = $this->select_all($sql);
            return $data;
        }

        public function insertIndicador(int $indicadorId, float $cuatrienio) {
            $sql = "INSERT INTO plan_indicador_resultado (codigo_indicador_id, meta_cuatrienio, estado) VALUES (?, ?, ?)";
            $data = [$indicadorId, $cuatrienio, "S"];
            $result = $this->insert($sql, $data);
            return $result;
        }

        public function insertIndicadorEjes(int $indicadorResultadoId, array $ejes) {
            $sql = "INSERT INTO plan_indicador_resultado_det (indicador_id, eje_estrategico_id) VALUES (?, ?)";

            foreach ($ejes as $eje) {
                $data = [$indicadorResultadoId, $eje["id"]];
                $this->insert($sql, $data);
            }

            return true;
        }
    }
?>