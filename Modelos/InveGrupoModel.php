<?php
    class InveGrupoModel extends Mysql {
        function __construct(){
            parent::__construct();
        }
        
        public function selectAllConceptosContables($modulo, $tipo) {
            $sql = "SELECT codigo, nombre FROM conceptoscontables WHERE modulo = $modulo AND tipo = '$tipo' ORDER BY CAST(codigo AS INT)";
            $row = $this->select_all($sql);
            return $row;
        }

        public function insertGrupo($params) {
            $sql = "INSERT INTO alm_grupo (codigo, nombre, concepto_entrada, concepto_salida) VALUES (?, ?, ?, ?)";
            $arrData = [$params["codigo"], $params["nombre"], $params["concepto_entrada"], $params["concepto_salida"]];
            $request = $this->insert($sql, $arrData);
            return $request;
        }

        public function selectGrupoEdit($id) {
            $sql = "SELECT id, codigo, nombre, concepto_entrada, concepto_salida FROM alm_grupo WHERE id = $id";
            $row = $this->select($sql);
            return $row;
        }

        public function updateGrupo($params) {
            $sql = "UPDATE alm_grupo SET nombre = ?, concepto_entrada = ?, concepto_salida = ? WHERE id = $params[id]";
            $arrData = [$params["nombre"], $params["concepto_entrada"], $params["concepto_salida"]];
            $request = $this->update($sql, $arrData);
            return $request;
        }

        public function getNameConcepto($codigo, $modulo, $tipo) {
            $sql = "SELECT nombre FROM conceptoscontables WHERE codigo = '$codigo' AND modulo = '$modulo' AND tipo = '$tipo'";
            $row = $this->select($sql);
            $nombreConcepto = $row["nombre"] != "" ? $row["nombre"] : "Concepto no encontrado";
            return $nombreConcepto;
        }

        public function selectAllGrupo() {
            $sql = "SELECT id, codigo, nombre, concepto_entrada, concepto_salida FROM alm_grupo ORDER BY id ASC";
            $row = $this->select_all($sql);

            foreach ($row as $key => $grupo) {
                $row[$key]["nombre_concepto_entrada"] = $this->getNameConcepto($grupo["concepto_entrada"], 5, 'AE');
                $row[$key]["nombre_concepto_salida"] = $this->getNameConcepto($grupo["concepto_salida"], 5, 'AT');
            }

            return $row;
        }

        public function existGrupo($grupo) {
            $sql = "SELECT COUNT(*) AS total_row FROM alm_articulo WHERE grupo = '$grupo'";
            $row = $this->select($sql);
            $status = $row["total_row"] == 0 ? false : true;
            return $status;
        }

        public function deleteGrupo($id) {
            $sql = "DELETE FROM alm_grupo WHERE id = $id";
            $request = $this->delete($sql);
            return $request;
        }
    }
?>