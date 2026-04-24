<?php
    class FormatosFutCrudModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function insertCodigo(array $data){
            $sql = "INSERT INTO ptto_codigos_fut(codigo,nombre) VALUES(?,?)";
            $request = $this->insert($sql,[$data['codigo'],$data['nombre']]);
            return $request;
        }

        public function updateCodigo(array $data){
            $sql = "UPDATE ptto_codigos_fut SET codigo=?,nombre=? WHERE id = ?";
            $request = $this->update($sql,[$data['codigo'],$data['nombre'],$data['consecutivo']]);
            return $request;
        }

        public function selectCodigo($id){
            $sql = "SELECT * FROM ptto_codigos_fut WHERE id = ?";
            $request = $this->select($sql,[$id]);
            return $request;
        }

        public function selectCodigos($data){
            $strBuscar = $data['buscar'];
            $intPagina = $data['pagina'];
            $intPaginas = $data['paginas'];

            $limit ="";
            $intInicio = ($intPagina-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT * FROM ptto_codigos_fut 
            WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' 
            ORDER BY id DESC $limit";

            $sqlTotal = "SELECT count(*) as total 
            FROM ptto_codigos_fut 
            WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' ";

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            $startPage = max(1, $intPagina - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }

            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
            return $arrResponse;
        }
    }
?>
