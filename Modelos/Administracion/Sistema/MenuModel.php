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
            $sql = "SELECT cab.nombre as modulo,menu.* 
            FROM modulos_menu as menu
            INNER JOIN modulos cab ON cab.id = menu.modulo_id
            WHERE menu.id LIKE '$intCodigo%' AND (cab.nombre LIKE '$strBuscar%' OR menu.nombre LIKE '$strBuscar%')
            AND cab.estado = 1
            ORDER BY menu.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total 
            FROM modulos_menu as menu
            INNER JOIN modulos cab ON cab.id = menu.modulo_id
            WHERE menu.id LIKE '$intCodigo%' AND (cab.nombre LIKE '$strBuscar%' OR menu.nombre LIKE '$strBuscar%')
            AND cab.estado = 1";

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
            $sql = "SELECT * FROM modulos_menu WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if($request['img'] ==""){ $request['img'] = "imagen_defecto.png";}
            return $request;
        }
        public function selectModulos(){
            $sql = "SELECT * FROM modulos WHERE estado = 1 ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }
        public function insertDatos($strNombre,$intOrden,$intEstado,$intModulo){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->intModulo = $intModulo;
            
            $sql = "INSERT INTO modulos_menu(nombre,orden,estado,modulo_id) VALUES(?,?,?,?)";
            $request = $this->insert($sql,[$this->strNombre,$this->intOrden, $this->intEstado,$this->intModulo]);
            return $request;
        }
        public function updateDatos($intConsecutivo,$strNombre,$intOrden,$intEstado,$intModulo){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->intModulo = $intModulo;
            $this->intConsecutivo = $intConsecutivo;

            $sql = "UPDATE modulos_menu SET nombre =?,orden=?,estado=?,modulo_id=? WHERE id = $this->intConsecutivo";
            $arrData = [$this->strNombre,$this->intOrden,$this->intEstado,$this->intModulo];
            $request = $this->update($sql,$arrData);
            return $request;
        }
        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "DELETE FROM modulos_menu WHERE id = $this->intConsecutivo";
            $request = $this->delete($sql);
            return $request;
        }
    }
?>