<?php
    class ModulosModel extends Mysql{
        private $strNombre;
        private $strDescripcion;
        private $intOrden;
        private $intEstado;
        private $strImagen;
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
            $sql = "SELECT * FROM modulos
            WHERE id LIKE '$intCodigo%' AND nombre LIKE '$strBuscar%'
            ORDER BY id DESC $limit";

            $sqlTotal = "SELECT count(*) as total FROM modulos
            WHERE id LIKE '$intCodigo%' AND nombre LIKE '$strBuscar%'";

            $request = $this->select_all($sql);

            foreach ($request as &$data) {
                $data['url'] = \App\Storage::uploads()->urlIfExists("assets/img/".$data['img']) ?? media()."/img/".$data['img'];
            }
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
            $sql = "SELECT * FROM modulos WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if($request['img'] ==""){ $request['img'] = "imagen_defecto.png";}
            $request['url'] = \App\Storage::uploads()->urlIfExists("assets/img/".$request['img']) ?? media()."/img/".$request['img'];
            return $request;
        }
        public function insertDatos($strNombre,$strDescripcion,$intOrden,$intEstado,$strImagen){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->strImagen = $strImagen;
            $sql = "SELECT * FROM modulos WHERE nombre = '$this->strNombre'";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "INSERT INTO modulos(nombre,orden,estado,descripcion,img) VALUES(?,?,?,?,?)";
                $request = $this->insert($sql,[$this->strNombre,$this->intOrden, $this->intEstado,$this->strDescripcion,$this->strImagen]);
                $this->update("UPDATE modulos SET id_modulo =? WHERE id = $request",[$request]);
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function updateDatos($intConsecutivo,$strNombre,$strDescripcion,$intOrden,$intEstado,$strImagen){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->strImagen = $strImagen;
            $this->intConsecutivo = $intConsecutivo;

            $sql = "SELECT * FROM modulos WHERE nombre = '$this->strNombre' AND id != $this->intConsecutivo";
            $request = $this->select($sql); 
            if(empty($request)){
                $sql = "UPDATE modulos SET nombre =?,orden=?,estado=?,descripcion=?,img=? WHERE id = $this->intConsecutivo";
                $arrData = [$this->strNombre,$this->intOrden,$this->intEstado,$this->strDescripcion,$this->strImagen];
                if($strImagen == ""){
                    $sql = "UPDATE modulos SET nombre =?,orden=?,estado=?,descripcion=? WHERE id = $this->intConsecutivo";
                    $arrData = [$this->strNombre,$this->intOrden,$this->intEstado,$this->strDescripcion];
                }
                $request = $this->update($sql,$arrData);
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "DELETE FROM modulos WHERE id = $this->intConsecutivo";
            $request = $this->delete($sql);
            return $request;
        }
    }
?>