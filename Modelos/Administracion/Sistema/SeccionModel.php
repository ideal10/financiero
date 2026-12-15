<?php
    class SeccionModel extends Mysql{
        private $strNombre;
        private $strDescripcion;
        private $intOrden;
        private $intEstado;
        private $intModulo;
        private $intMenu;
        private $intConsecutivo;
        public function __construct(){
            parent::__construct();
        }
        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $sql = "SELECT cab.nombre as modulo,menu.nombre as menu,seccion.nom_opcion as nombre,seccion.id_opcion as id, seccion.orden, seccion.estado
            FROM opciones seccion
            INNER JOIN modulos cab ON cab.id_modulo = seccion.modulo
            INNER JOIN niveles menu ON menu.id_nivel = seccion.menu_principal AND menu.id_modulo = seccion.modulo
            WHERE seccion.id_opcion LIKE '$intCodigo%' 
            AND (cab.nombre LIKE '$strBuscar%' OR menu.nombre LIKE '$strBuscar%' OR seccion.nom_opcion LIKE '$strBuscar%') AND seccion.tipo = 2
            ORDER BY seccion.id_opcion DESC $limit";

            $sqlTotal = "SELECT count(*) as total 
            FROM opciones seccion
            INNER JOIN modulos cab ON cab.id_modulo = seccion.modulo
            INNER JOIN niveles menu ON menu.id_nivel = seccion.menu_principal AND menu.id_modulo = seccion.modulo
            WHERE seccion.id_opcion LIKE '$intCodigo%' 
            AND (cab.nombre LIKE '$strBuscar%' OR menu.nombre LIKE '$strBuscar%' OR seccion.nom_opcion LIKE '$strBuscar%') AND seccion.tipo = 2";

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }
        public function selectDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT id_opcion as id,nom_opcion as nombre,modulo as modulo_id,orden, menu_principal as menu_id,estado 
            FROM opciones 
            WHERE id_opcion = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }
        public function selectModulos(){
            $sql = "SELECT id_modulo as id, nombre FROM modulos WHERE estado = 1 ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectMenus(){
            $sql = "SELECT id_nivel as id, nombre,id_modulo FROM niveles WHERE estado = 1 ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }
        public function insertDatos($strNombre,$intOrden,$intEstado,$intModulo,$intMenu){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->intModulo = $intModulo;
            $this->intMenu = $intMenu;
            
            $sql = "INSERT INTO opciones(nom_opcion,orden,estado,modulo,menu_principal,tipo) VALUES(?,?,?,?,?,?)";
            $request = $this->insert($sql,[$this->strNombre,$this->intOrden, $this->intEstado,$this->intModulo,$this->intMenu,2]);
            return $request;
        }
        public function updateDatos($intConsecutivo,$strNombre,$intOrden,$intEstado,$intModulo,$intMenu){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->intModulo = $intModulo;
            $this->intMenu = $intMenu;
            $this->intConsecutivo = $intConsecutivo;

            $sql = "UPDATE opciones SET nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,tipo=? WHERE id = $this->intConsecutivo";
            $arrData = [$this->strNombre,$this->intOrden,$this->intEstado,$this->intModulo,$this->intMenu,2];
            $request = $this->update($sql,$arrData);
            return $request;
        }
        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "DELETE FROM opciones WHERE id_opcion = $this->intConsecutivo";
            $request = $this->delete($sql);
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT id_opcion as id FROM opciones WHERE tipo = 2";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>