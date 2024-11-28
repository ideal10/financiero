<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    
    class productoModel extends Mysql {
        private $cedula;
        private $vigencia;

        function __construct(){
            parent::__construct();
            $this->cedula = $_SESSION["cedulausu"];
            $this->vigencia = getVigenciaUsuario($this->cedula);
        }

        public function planesDesarrolloTerritorial() {
            $sql_periodos = "SELECT id AS periodoId FROM para_periodos_gobierno WHERE vigencia_inicial <= '$this->vigencia' AND vigencia_final >= '$this->vigencia' AND estado = 'S'";
            $result = $this->select($sql_periodos);

            $sql = "SELECT id, nombre_pdt FROM plan_pdt WHERE periodo_gobierno_id = $result[periodoId] AND estado = 'S'";
            $data = $this->select_all($sql);
            return $data;
        }

        public function getCatalogoIndicadoresProductos() {
            $sql = "SELECT id, 
            codigo_indicador, 
            indicador_producto AS nombre_indicador, 
            unidad_medida, 
            cod_producto, 
            producto AS nombre_producto, 
            indicador_principal 
            FROM ccpetproductos
            ORDER BY id";
            $data = $this->select_all($sql);
            return $data;
        }

        public function getEjesEstrategicos() {
            $sql = "SELECT id, nombre FROM plan_eje_estrategico WHERE estado = 'S'";
            $data = $this->select_all($sql);
            return $data;
        }

        public function funcionarios() {
            $sql = "SELECT
            T.id_tercero AS tercero_id,
            PT.cedulanit,
            CONCAT(T.nombre1, ' ', T.nombre2, ' ', T.apellido1, ' ', T.apellido2) AS nombre,
            UPPER(PC.nombrecargo) AS nombre_cargo
            FROM planestructura_terceros AS PT
            INNER JOIN planaccargos AS PC
            ON PT.codcargo = PC.codcargo
            INNER JOIN terceros AS T
            ON PT.cedulanit = T.cedulanit
            WHERE PT.estado = 'S'";
            $data = $this->select_all($sql);
            foreach ($data as $key => $d) {
                $data[$key]["nombre"] = preg_replace("/\s+/", " ", trim($d["nombre"]));
            }
            return $data;
        }

        public function indicadoresResultado() {
            $sql = "SELECT PIR.id,
            CIR.codigo_indicador,
            CIR.nombre_indicador
            FROM plan_indicador_resultado AS PIR
            INNER JOIN plan_catalogo_indicadores_resultado AS CIR
            ON PIR.codigo_resultado_id = CIR.id
            WHERE PIR.estado = 'S'
            ORDER BY PIR.id";
            $data = $this->select_all($sql);
            return $data;
        }

        public function insertIndicador(array $data) {
            $sql = "INSERT INTO plan_indicador_producto (pdt_id, codigo_producto_id, nombre, meta_anual, meta_cuatrienio, linea_base, indicador_resultado_id, tercero_id, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $result = $this->insert($sql, $data);

            return $result;
        }

        public function insertIndicadorEjes(int $id, array $ejes) {
            $sql = "INSERT INTO plan_indicador_producto_det (indicador_producto_id, eje_estrategico_id) VALUES (?, ?)";
            foreach ($ejes as $eje) {
                $data = [$id, $eje["id"]];
                $this->insert($sql, $data);
            }
            return true;
        }

        public function searchConsecs() {
            $sql = "SELECT id FROM plan_indicador_producto WHERE estado = 'S'";
            $data = $this->select_all($sql);
            return $data;
        }

        public function getIndicadorProducto(int $id) {
            $sql = "SELECT 
            pip.pdt_id,
            pip.codigo_producto_id,
            p.codigo_indicador, 
            p.indicador_producto AS nombre_indicador, 
            p.unidad_medida,
            pip.nombre AS nombre_personalizado,
            pip.meta_anual,
            pip.meta_cuatrienio,
            pip.linea_base,
            pip.indicador_resultado_id,
            pip.tercero_id,
            t.cedulanit,
            CONCAT(t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2) AS funcionario
            FROM plan_indicador_producto AS pip
            INNER JOIN terceros AS t
            ON pip.tercero_id = t.id_tercero
            INNER JOIN ccpetproductos AS p
            ON pip.codigo_producto_id = p.id
            WHERE pip.id = $id";
            $data = $this->select($sql);
            return $data;
        }

        public function getEjesIndicador(int $id) {
            $sql = "SELECT PIP.eje_estrategico_id AS id, PEE.nombre 
            FROM plan_indicador_producto_det AS PIP 
            INNER JOIN plan_eje_estrategico AS PEE 
            ON PIP.eje_estrategico_id = PEE.id 
            WHERE PIP.indicador_producto_id = $id";
            $data = $this->select_all($sql);
            return $data;
        }

        public function updateIndicadorProducto(int $id, array $data) {
            $sql = "UPDATE plan_indicador_producto SET pdt_id = ?, codigo_producto_id = ?, nombre = ?, meta_anual = ?, meta_cuatrienio = ?, linea_base = ?, indicador_resultado_id = ?, tercero_id = ? WHERE id = $id";
            $resp = $this->update($sql, $data);
        }

        public function updateEjes(int $id, array $ejes) {
            $sql = "DELETE FROM plan_indicador_producto_det WHERE indicador_id = $id";
            $this->delete($sql);

            $sql = "INSERT INTO plan_indicador_producto_det (indicador_id, eje_estrategico_id) VALUES (?, ?)";
            foreach ($ejes as $eje) {
                $data = [$id, $eje["id"]];
                $this->insert($sql, $data);
            }
            return true;
        }

        public function getDataSearch() {
            $sql = "SELECT
            PIP.id,
            PDT.nombre_pdt,
            CP.codigo_indicador,
            CP.indicador_producto AS nombre_indicador,
            PIP.nombre AS nombre_personalizado,
            PIP.meta_anual,
            PIP.meta_cuatrienio,
            CP.unidad_medida
            FROM plan_indicador_producto AS PIP
            INNER JOIN ccpetproductos AS CP
            ON PIP.codigo_producto_id = CP.id
            INNER JOIN plan_pdt AS PDT
            ON PIP.pdt_id = PDT.id
            ORDER BY PIP.id";
            $data = $this->select_all($sql);
            return $data;
        }
    }
?>