<?php
    class FirmasModel extends Mysql{
        private $strNombre;
        private $strDescripcion;
        private $intOrden;
        private $intEstado;
        private $strImagen;
        private $intConsecutivo;

        function __construct(){
            parent::__construct();
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $sql = "SELECT id_rol as id,
            nom_rol as nombre,
            est_rol as estado, 
            desc_rol as descripcion 
            FROM roles
            WHERE id_rol LIKE '$intCodigo%' AND nom_rol LIKE '$strBuscar%'
            ORDER BY id_rol DESC $limit";

            $sqlTotal = "SELECT count(*) as total FROM roles
            WHERE id_rol LIKE '$intCodigo%' AND nom_rol LIKE '$strBuscar%'";

            $request = $this->select_all($sql);

            $totalRecords = $this->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
            return $arrResponse;
        }

        public function selectDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT id_rol as id,
            nom_rol as nombre,
            est_rol as estado, 
            desc_rol as descripcion  
            FROM roles WHERE id_rol = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }

        public function insertDatos($strNombre,$strDescripcion,$intEstado){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intEstado = $intEstado;
            $sql = "SELECT * FROM roles WHERE nom_rol = '$this->strNombre'";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "INSERT INTO roles(nom_rol,desc_rol,est_rol) VALUES(?,?,?)";
                $request = $this->insert($sql,[$this->strNombre,$this->strDescripcion,$this->intEstado]);
            }else{
                $request = "existe";
            }
            return $request;
        }

        public function updateDatos($intConsecutivo,$strNombre,$strDescripcion,$intEstado){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intEstado = $intEstado;
            $this->intConsecutivo = $intConsecutivo;

            $sql = "SELECT * FROM roles WHERE nom_rol = '$this->strNombre' AND id_rol != $this->intConsecutivo";
            $request = $this->select($sql); 
            if(empty($request)){
                $sql = "UPDATE roles SET nom_rol =?,desc_rol=?,est_rol=? WHERE id_rol = $this->intConsecutivo";
                $arrData = [$this->strNombre,$this->strDescripcion,$this->intEstado];
                $request = $this->update($sql,$arrData);
            }else{
                $request = "existe";
            }
            return $request;
        }

        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "DELETE FROM roles WHERE id_rol = $this->intConsecutivo";
            $request = $this->delete($sql);
            $this->delete("DELETE FROM usuarios WHERE id_rol = $this->intConsecutivo");
            return $request;
        }

        public function selectModulos(){
            $sql = "SELECT id_modulo as id, nombre FROM modulos WHERE estado = 1 ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }

    }
?>