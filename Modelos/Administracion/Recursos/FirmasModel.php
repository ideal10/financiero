<?php
    class FirmasModel extends Mysql{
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
            $sql = "SELECT cab.id,
            cab.estado,
            cab.nombre,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            mo.nombre as modulo 
            FROM adm_firma cab
            INNER JOIN modulos mo ON mo.id_modulo = cab.modulo_id
            WHERE cab.id LIKE '$intCodigo%' AND (cab.nombre LIKE '$strBuscar%' OR mo.nombre LIKE '$strBuscar%')
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total FROM adm_firma cab
            INNER JOIN modulos mo ON mo.id_modulo = cab.modulo_id
            WHERE cab.id LIKE '$intCodigo%' AND (cab.nombre LIKE '$strBuscar%' OR mo.nombre LIKE '$strBuscar%')";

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
            $sql = "SELECT * FROM adm_firma WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT det.usuario as id, 
                det.cargo,
                u.nom_usu as nombre,
                u.cc_usu as documento,
                det.fecha_inicial,
                det.fecha_final,
                det.orden
                FROM adm_firma_det det 
                INNER JOIN usuarios u ON det.usuario = u.id_usu
                WHERE det.firma_id = $this->intConsecutivo";
                $request['detalle'] = $this->select_all($sql);
            }
            return $request;
        }

        public function insertDatos($data){
            
            $sql = "SELECT * FROM adm_firma WHERE nombre = '$data[nombre]' AND modulo_id = $data[modulo]";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "INSERT INTO adm_firma(nombre,modulo_id,estado,fecha) VALUES(?,?,?,?)";
                $request = $this->insert($sql,[
                    $data['nombre'],
                    $data['modulo'],
                    $data['estado'],
                    $data['fecha'],
                ]);

                if($request > 0){
                    $this->intConsecutivo = $request;
                    $this->insertDatosDet($data['detalle']);
                }
            }else{
                $request = "existe";
            }
            return $request;
        }

        private function insertDatosDet($data){
            $this->delete("DELETE FROM adm_firma_det WHERE firma_id = $this->intConsecutivo");
            foreach ($data as $e) {
                $sql = "INSERT INTO adm_firma_det(firma_id,usuario,cargo,fecha_inicial,fecha_final,orden) VALUES(?,?,?,?,?,?)";
                $this->insert($sql,[ 
                    $this->intConsecutivo, 
                    $e['id'], 
                    $e['cargo'] != "" ? $e['cargo'] : "", 
                    $e['fecha_inicial'], 
                    $e['fecha_final'],
                    $e['orden']
                ]);
            }
        }

        public function updateDatos($data){
            $this->intConsecutivo = $data['consecutivo'];
            $sql = "SELECT * FROM adm_firma WHERE nombre = '{$data['nombre']}' AND modulo_id = {$data['modulo']} AND  id != $this->intConsecutivo";
            $request = $this->select($sql); 
            if(empty($request)){
                $sql = "UPDATE adm_firma SET nombre =?,modulo_id=?,estado=?,fecha=? WHERE id = $this->intConsecutivo";
                $arrData = [
                    $data['nombre'],
                    $data['modulo'],
                    $data['estado'],
                    $data['fecha'],
                ];
                $request = $this->update($sql,$arrData);
                if($request > 0){
                    $this->insertDatosDet($data['detalle']);
                }
            }else{
                $request = "existe";
            }
            return $request;
        }

        public function selectModulos(){
            $sql = "SELECT id_modulo as id, nombre FROM modulos WHERE estado = 1 ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }

    }
?>