<?php
    class MenuModel extends Mysql{
        private $strNombre;
        private $strDescripcion;
        private $intOrden;
        private $intEstado;
        private $intModulo;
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
            $sql = "SELECT cab.nombre as modulo,menu.*, menu.id_nivel as id
            FROM niveles as menu
            INNER JOIN modulos cab ON cab.id_modulo = menu.id_modulo
            WHERE menu.id_nivel LIKE '$intCodigo%' AND (cab.nombre LIKE '$strBuscar%' OR menu.nombre LIKE '$strBuscar%')
            ORDER BY menu.id_nivel DESC $limit";

            $sqlTotal = "SELECT count(*) as total 
            FROM niveles as menu
            INNER JOIN modulos cab ON cab.id = menu.id_modulo
            WHERE menu.id_nivel LIKE '$intCodigo%' AND (cab.nombre LIKE '$strBuscar%' OR menu.nombre LIKE '$strBuscar%')";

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
            $sql = "SELECT * FROM niveles WHERE id_nivel = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }
        public function selectModulos(){
            $sql = "SELECT id_modulo as id, nombre FROM modulos WHERE estado = 1 ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }
        public function insertDatos($strNombre,$intOrden,$intEstado,$intModulo){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->intModulo = $intModulo;
            
            $sql = "INSERT INTO niveles(nombre,orden,estado,id_modulo) VALUES(?,?,?,?)";
            $request = $this->insert($sql,[$this->strNombre,$this->intOrden, $this->intEstado,$this->intModulo]);
            $this->update("UPDATE niveles SET id_modulo = ? WHERE id_nivel = $request",[$request]);
            return $request;
        }
        public function updateDatos($intConsecutivo,$strNombre,$intOrden,$intEstado,$intModulo){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->intModulo = $intModulo;
            $this->intConsecutivo = $intConsecutivo;

            $sql = "UPDATE niveles SET nombre =?,orden=?,estado=?,id_modulo=? WHERE id = $this->intConsecutivo";
            $arrData = [$this->strNombre,$this->intOrden,$this->intEstado,$this->intModulo];
            $request = $this->update($sql,$arrData);
            return $request;
        }
        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "DELETE FROM niveles WHERE id = $this->intConsecutivo";
            $request = $this->delete($sql);
            return $request;
        }
    }
?>