<?php
    class InveGrupoModel extends Mysql {
        function __construct(){
            parent::__construct();
        }
        
        public function selectAllConceptosContables($modulo, $tipo) {
            $sql = "SELECT codigo, nombre FROM conceptoscontables WHERE modulo = $modulo AND tipo = '$tipo' ORDER BY codigo";
            $row = $this->select_all($sql);
            return $row;
        }

        public function insertGrupo($params) {
            $sql = "INSERT INTO alm_grupo (codigo, nombre, concepto_cont_cod) VALUES (?, ?, ?)";
            $arrData = [$params["codigo"], $params["nombre"], $params["concepto_cont_cod"]];
            $request = $this->insert($sql, $arrData);
            return $request;
        }

        public function selectGrupoEdit($id) {
            $sql = "SELECT id, codigo, nombre, concepto_cont_cod FROM alm_grupo WHERE id = $id";
            $row = $this->select($sql);
            return $row;
        }

        public function updateGrupo($params) {
            $sql = "UPDATE alm_grupo SET nombre = ?, concepto_cont_cod = ? WHERE id = $params[id]";
            $arrData = [$params["nombre"], $params["concepto_cont_cod"]];
            $request = $this->update($sql, $arrData);
            return $request;
        }

        public function selectAllGrupo() {
            $sql = "SELECT grupo.id, grupo.codigo, grupo.nombre, concepto.nombre as nombre_concepto 
            FROM alm_grupo AS grupo
            INNER JOIN conceptoscontables AS concepto ON grupo.concepto_cont_cod = concepto.codigo AND concepto.modulo = 5 AND concepto.tipo = 'AE'
            ORDER BY grupo.codigo";
            $row = $this->select_all($sql);
            return $row;
        }
    }
?>