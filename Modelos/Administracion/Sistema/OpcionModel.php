<?php
    class OpcionModel extends Mysql{
        private $strNombre;
        private $strRuta;
        private $strComando;
        private $intOrden;
        private $intEstado;
        private $intModulo;
        private $intMenu;
        private $intSeccion;
        private $intConsecutivo;
        public function __construct(){
            parent::__construct();
        }
        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar,$selectModulo, $selectMenu){
            $limit = $searchModulo = $searchMenu = "";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if ($selectModulo != "") {
                $searchModulo = " AND op.modulo = $selectModulo ";
            }

            if ($selectMenu != "") {
                $searchMenu = " AND op.niv_opcion = $selectMenu ";
            }

            $sql = "SELECT
            cab.nombre as modulo,
            menu.nombre as menu,
            seccion.nom_opcion as seccion,
            op.nom_opcion  as nombre,
            op.ruta_opcion as ruta,
            op.orden,
            op.estado,
            op.id_opcion as id,
            op.comando
            FROM opciones op
            INNER JOIN modulos cab ON cab.id_modulo = op.modulo
            LEFT JOIN niveles menu ON menu.id_modulo = cab.id_modulo AND menu.id_nivel = op.niv_opcion
            LEFT JOIN opciones seccion ON seccion.id_opcion = op.orden_sub_menu
            WHERE op.id_opcion LIKE '$intCodigo%' 
            AND (cab.nombre LIKE '$strBuscar%' OR menu.nombre LIKE '$strBuscar%' 
            OR seccion.nom_opcion LIKE '$strBuscar%' OR op.nom_opcion LIKE '$strBuscar%'
            OR op.ruta_opcion LIKE '$strBuscar%') AND op.tipo = 1
            $searchModulo $searchMenu
            ORDER BY op.id_opcion DESC $limit";

            $sqlTotal = "SELECT count(*) as total 
            FROM opciones op
            INNER JOIN modulos cab ON cab.id_modulo = op.modulo
            LEFT JOIN niveles menu ON menu.id_modulo = cab.id_modulo AND menu.id_nivel = op.niv_opcion
            LEFT JOIN opciones seccion ON seccion.id_opcion = op.orden_sub_menu
            WHERE op.id_opcion LIKE '$intCodigo%' 
            AND (cab.nombre LIKE '$strBuscar%' OR menu.nombre LIKE '$strBuscar%' 
            OR seccion.nom_opcion LIKE '$strBuscar%' OR op.nom_opcion LIKE '$strBuscar%'
            OR op.ruta_opcion LIKE '$strBuscar%') AND op.tipo = 1
            $searchModulo $searchMenu";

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
            $sql = "SELECT * FROM opciones WHERE id_opcion = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }
        public function selectModulos(){
            $sql = "SELECT id_modulo as id, nombre FROM modulos WHERE estado = 1 ORDER BY id_modulo ASC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectMenus(){
            $sql = "SELECT id_nivel as id, nombre,id_modulo FROM niveles WHERE estado = 1 ORDER BY id_nivel ASC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectSecciones(){
            $sql = "SELECT id_opcion as id, nom_opcion as nombre,menu_principal as menu_id FROM opciones WHERE estado = 1 AND tipo = 2 ORDER BY nom_opcion";
            $request = $this->select_all($sql);
            return $request;
        }
        public function insertDatos($strNombre,$intOrden,$intEstado,$intModulo,$intMenu,$intSeccion,$strRuta,$strComando){
            $this->strNombre = $strNombre;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->intModulo = $intModulo;
            $this->intMenu = $intMenu;
            $this->intSeccion = $intSeccion;
            $this->strRuta = $strRuta;
            $this->strComando = $strComando;
            
            $sql = "INSERT INTO opciones(nom_opcion,orden,estado,modulo,niv_opcion,orden_sub_menu,ruta_opcion,comando) VALUES(?,?,?,?,?,?,?,?)";
            $request = $this->insert($sql,[
                    $this->strNombre,
                    $this->intOrden, 
                    $this->intEstado,
                    $this->intModulo,
                    $this->intMenu,
                    $this->intSeccion,
                    $this->strRuta,
                    $this->strComando
                ]
            );
            return $request;
        }
        public function updateDatos($intConsecutivo,$strNombre,$intOrden,$intEstado,$intModulo,$intMenu,$intSeccion,$strRuta,$strComando){
            $this->strNombre = $strNombre;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->intModulo = $intModulo;
            $this->intMenu = $intMenu;
            $this->intSeccion = $intSeccion;
            $this->strRuta = $strRuta;
            $this->intConsecutivo = $intConsecutivo;
            $this->strComando = $strComando;

            $sql = "UPDATE opciones SET nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,orden_sub_menu=?,ruta_opcion=?,comando=?
            WHERE id_opcion = $this->intConsecutivo";
            $arrData = [
                $this->strNombre,
                $this->intOrden, 
                $this->intEstado,
                $this->intModulo,
                $this->intMenu,
                $this->intSeccion,
                $this->strRuta,
                $this->strComando
            ];
            $request = $this->update($sql,$arrData);
            return $request;
        }
        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "DELETE FROM modulos_secciones WHERE id = $this->intConsecutivo";
            $request = $this->delete($sql);
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT id_opcion as id FROM opciones WHERE tipo = 1";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>