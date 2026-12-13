<?php
    class GeneralesModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }
        public function insertData($data){
            $sql = "SELECT * FROM admfiscales WHERE vigencia = {$data[0]}";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "INSERT INTO admfiscales(vigencia,uvt,salario,bfsol,btransporte,balimentacion,alimentacion,transporte,indiceinca,icbf,sena,iti,cajas,esap)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $request = $this->insert($sql,$data);
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function updateData($intConsecutivo,$data){
            $sql = "SELECT * FROM admfiscales WHERE vigencia = {$data[0]} AND id != $intConsecutivo";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "UPDATE admfiscales SET vigencia=?,uvt=?,salario=?,bfsol=?,btransporte=?,balimentacion=?,alimentacion=?,transporte=?,
                indiceinca=?,icbf=?,sena=?,iti=?,cajas=?,esap=? WHERE id = $intConsecutivo";
                $request = $this->update($sql,$data);
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function selectSearch(string $intPaginas,string $intPaginaNow,string $strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $sql = "SELECT * FROM admfiscales WHERE vigencia like '$strBuscar%' ORDER BY id DESC $limit";
            $sqlTotal = "SELECT count(*) as total FROM admfiscales WHERE vigencia like '$strBuscar%' ORDER BY id DESC $limit";
            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];
            if(!empty($request)){
                foreach ($request as &$det) {
                    $det['nombre_arl'] = getNombreTercero($det['indiceinca']);
                    $det['nombre_sena'] = getNombreTercero($det['sena']);
                    $det['nombre_ins'] = getNombreTercero($det['iti']);
                    $det['nombre_ccf'] = getNombreTercero($det['cajas']);
                    $det['nombre_esap'] = getNombreTercero($det['esap']);
                    $det['nombre_icbf'] = getNombreTercero($det['icbf']);
                }
            }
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
        public function selectEdit($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM admfiscales WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            $request['nombre_arl'] = getNombreTercero($request['indiceinca']);
            $request['nombre_sena'] = getNombreTercero($request['sena']);
            $request['nombre_ins'] = getNombreTercero($request['iti']);
            $request['nombre_ccf'] = getNombreTercero($request['cajas']);
            $request['nombre_esap'] = getNombreTercero($request['esap']);
            $request['nombre_icbf'] = getNombreTercero($request['icbf']);
            return $request;
        }
    }
?>
