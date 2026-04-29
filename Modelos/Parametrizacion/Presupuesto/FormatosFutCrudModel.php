<?php
    class FormatosFutCrudModel extends Mysql{
        private $id;
        private $data;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data,$crud){
            $this->data = $data;

            if($crud == "codigos"){
                $request = $this->select("SELECT * FROM ptto_codigos_fut WHERE codigo = '{$data['codigo']}'");
                if(empty($request)){
                    $sql = "INSERT INTO ptto_codigos_fut(codigo,nombre) VALUES(?,?)";
                    $request = $this->insert($sql,[$data['codigo'],$data['nombre']]);
                }else{
                    $request = "existe";
                }

            }else if($crud=="fuentes"){
                
                $request = $this->select("SELECT * FROM ptto_fuentes_fut WHERE codigo = '{$data['codigo']}'");
                if(empty($request)){
                     $sql = "INSERT INTO ptto_fuentes_fut(codigo,nombre) VALUES(?,?)";
                    $this->id = $this->insert($sql,[$data['codigo'],$data['nombre']]);
                    $request = $this->id;
                    $this->insertDatosDetalle($crud);
                }else{
                    $request = "existe";
                }
            }

            return $request;
        }

        public function insertDatosDetalle($crud){
            if($crud=="fuentes"){
                $detalle = $this->data['detalle'];
                $this->delete("DELETE FROM ptto_fuentes_fut_det WHERE fuente_id = ?",[$this->id]);
                
                foreach ($detalle as $det) {
                    $sql = "INSERT INTO ptto_fuentes_fut_det(cuipo,fuente_id) VALUES(?,?)";
                    $this->insert($sql,[$det['id'],$this->id]);
                }
            }
        }

        public function updateDatos(array $data,$crud){
            $this->data = $data;
            $this->id = $data['consecutivo'];
            if($crud=="codigos"){
                $request = $this->select("SELECT * FROM ptto_codigos_fut WHERE id != $this->id AND codigo = ?",[$data['codigo']]);
                if(empty($request)){
                    $sql = "UPDATE ptto_codigos_fut SET codigo=?,nombre=? WHERE id = ?";
                    $request = $this->update($sql,[$data['codigo'],$data['nombre'],$this->id]);
                }else{
                    $request = "existe";
                }
            }else if($crud == "fuentes"){
                $sql = "SELECT * FROM ptto_fuentes_fut WHERE id != $this->id AND codigo = ?";
                $request = $this->select($sql,[$data['codigo']]);

                if(empty($request)){
                    $sql = "UPDATE ptto_fuentes_fut SET codigo=?,nombre=? WHERE id = ?";
                    $request = $this->update($sql,[$data['codigo'],$data['nombre'],$this->id]);
                    $this->insertDatosDetalle($crud);
                }else{
                    $request = "existe";
                }
            }

            return $request;
        }

        public function selectDato($id,$crud){
            if($crud=="codigos"){
                $sql = "SELECT * FROM ptto_codigos_fut WHERE id = ?";
                $request = $this->select($sql,[$id]);
            }else if($crud=="fuentes"){
                $sql = "SELECT * FROM ptto_fuentes_fut WHERE id = ?";
                $request = $this->select($sql,[$id]);

                if(!empty($request)){
                    $sql = "SELECT f.id,f.codigo_fuente as codigo,f.nombre 
                    FROM ptto_fuentes_fut_det det
                    INNER JOIN ccpet_fuentes_cuipo f ON f.id = det.cuipo 
                    WHERE det.fuente_id =?";
                    $request['detalle'] = $this->select_all($sql,[$id]);
                }
            }

            return $request;
        }

        public function selectDatos($data,$crud){
            $strBuscar = $data['buscar'];
            $intPagina = $data['pagina'];
            $intPaginas = $data['paginas'];

            $limit ="";
            $intInicio = ($intPagina-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($crud=="codigos"){
                $sql = "SELECT * FROM ptto_codigos_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' 
                ORDER BY id DESC $limit";

                $sqlTotal = "SELECT count(*) as total 
                FROM ptto_codigos_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' ";
            }else if($crud=="fuentes"){
                $sql = "SELECT * FROM ptto_fuentes_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' 
                ORDER BY id DESC $limit";

                $sqlTotal = "SELECT count(*) as total 
                FROM ptto_fuentes_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' ";
            }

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

        public function selectFuentes(){
            $sql = "SELECT * FROM ptto_fuentes_fut";
            return $this->select_all($sql);
        }
    }
?>
