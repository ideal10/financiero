<?php
    class AyudaModel extends Mysql{

        public function __construct(){
            parent::__construct("u657666394_privado","u657666394_ideal10pr",base64_decode("U29wb3J0ZWkxMHdlYio="));
            /* parent::__construct("privado","root"); */
        }

        public function insertDatos($data){
            $modulo = intval($data['modulo']);
            $titulo = ucfirst(strtolower(strClean(replaceChar($data['titulo']))));
            $ruta = str_replace(" ","-",$titulo);
            $ruta = str_replace(["?","¿","!","¡"],"",$ruta);
            $ruta = strtolower($ruta);
            $descripcion = strClean($data['descripcion']);

            $sql = "SELECT * FROM ayuda WHERE titulo =?";
            $request = $this->select($sql,[$titulo]);
            if(empty($request)){
                $sql = "INSERT INTO ayuda(titulo,modulo_id,descripcion,ruta) VALUES(?,?,?,?)";
                $request = $this->insert($sql,[$titulo,$modulo,$descripcion,$ruta]);
            }else{
                $request = "existe";
            }

            return $request;
        }

        public function updateDatos($id,$data){
            $modulo = intval($data['modulo']);
            $titulo = ucfirst(strtolower(strClean(replaceChar($data['titulo']))));
            $ruta = str_replace(" ","-",$titulo);
            $ruta = str_replace(["?","¿","!","¡"],"",$ruta);
            $ruta = strtolower($ruta);
            $descripcion = strClean($data['descripcion']);

            $sql = "SELECT * FROM ayuda WHERE titulo =? AND id != ?";
            $request = $this->select($sql,[$titulo,$id]);
            if(empty($request)){
                $sql = "UPDATE ayuda SET titulo=?,modulo_id=?,descripcion=?,ruta=? WHERE id = ?";
                $request = $this->update($sql,[$titulo,$modulo,$descripcion,$ruta,$id]);
            }else{
                $request = "existe";
            }

            return $request;
        }

        public function selectDato($id){
            $sql = "SELECT * FROM ayuda WHERE id =? OR ruta =?";
            $request = $this->select($sql,[$id,$id]);
            return $request;
        }

        public function deleteDato($id){
            $sql = "DELETE FROM ayuda WHERE id =?";
            $request = $this->delete($sql,[$id]);
            return $request;
        }

        public function selectBuscar($data){
            $intPaginaNow = $data['pagina_actual'];
            $intPaginas = $data['por_pagina'];
            $busqueda = $data['buscar'];

            $limit ="";
			$intInicio = ($intPaginaNow-1)*$intPaginas;
			if($intPaginas != 0){
				$limit = " LIMIT $intInicio,$intPaginas";
			}

            $modulos = implode(",",array_column($_SESSION['navegacion'],"id"));

			$sql = "SELECT 
            cab.id, 
            cab.titulo,
            cab.ruta,
            mo.nombre as modulo
			FROM ayuda cab
			LEFT JOIN modulos mo ON cab.modulo_id = mo.id_modulo
			WHERE mo.id_modulo IN ($modulos) 
            AND ( mo.nombre LIKE '$busqueda%' 
            OR cab.titulo LIKE '$busqueda%')
            ORDER BY cab.id DESC $limit";

			$sqlTotal = "SELECT count(*) total
			FROM ayuda cab
			LEFT JOIN modulos mo ON cab.modulo_id = mo.id_modulo
			WHERE mo.id_modulo IN ($modulos) 
            AND ( mo.nombre LIKE '$busqueda%' 
            OR cab.titulo LIKE '$busqueda%')";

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

        public function selectDatos(){
            
            $modulos = $_SESSION['navegacion'];
            foreach ($modulos as &$modulo) {
                $sql = "SELECT * FROM ayuda WHERE modulo_id = {$modulo['id']}";
                $detalle = $this->select_all($sql);
                foreach ($detalle as &$det) {
                    $det['enlace'] = URL."/principal/ayuda/".$det['ruta'];
                }
                $modulo['detalle'] = $detalle;
            }
            return $modulos;
        }
    }
?>
