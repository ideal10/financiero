<?php
    class PlanIndicativoModel extends Mysql{
        private $intConsecutivo;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $sql = "SELECT * FROM plan_indicativo_cab WHERE pdt_id = {$arrData['plan']}";
            $request = $this->select_all($sql);

            if(empty($request)){
                $sql = "INSERT INTO plan_indicativo_cab (pdt_id,sector,programa,estado) VALUES(?,?,?,?)";
                $arrIndicadores = $arrData['indicadores'];
                $arrLineas = $arrData['lineas'];
    
                $request = $this->insert($sql,[
                    $arrData['plan'],
                    $arrIndicadores[0]['sector'],
                    $arrIndicadores[0]['programa'],
                    $arrData['estado']
                ]);
    
                if($request > 0){
                    $this->insertLineas($request,$arrLineas);
                    $this->insertIndicadores($request,$arrIndicadores);
                }
            }else{
                $request = "existe";
            }

            return $request;
        }

        public function updateDatos($id,$arrData){
            $this->intConsecutivo = $id;
            $sql = "SELECT * FROM plan_indicativo_cab WHERE pdt_id = {$arrData['plan']} AND id != $this->intConsecutivo";
            $request = $this->select_all($sql);

            if(empty($request)){
                $sql = "UPDATE plan_indicativo_cab SET  pdt_id=?,sector=?,programa=?,estado=? WHERE id = $this->intConsecutivo";
                $arrIndicadores = $arrData['indicadores'];
                $arrLineas = $arrData['lineas'];
    
                $request = $this->update($sql,[
                    $arrData['plan'],
                    $arrIndicadores[0]['sector'],
                    $arrIndicadores[0]['programa'],
                    $arrData['estado']
                ]);
    
                if($request > 0){
                    $this->insertLineas($request,$arrLineas);
                    $this->insertIndicadores($request,$arrIndicadores);
                }
            }else{
                $request = "existe";
            }

            return $request;

        }

        private function insertLineas($id,$arrData){
            $this->delete("DELETE FROM plan_indicativo_det_lineas WHERE plan_id = $id");
            $sql = "INSERT INTO plan_indicativo_det_lineas (plan_id ,linea_id) VALUES(?,?)";
            foreach ($arrData as $data) { $this->insert($sql,[ $id, $data]); }
        }

        private function insertIndicadores($id,$arrData){
            $this->delete("DELETE FROM plan_indicativo_det_indicadores WHERE plan_id = $id");
            $this->delete("DELETE FROM plan_indicativo_det_metas WHERE plan_id = $id");

            foreach ($arrData as $data) {
                $metas = $data['metas'];

                $sql = "INSERT INTO plan_indicativo_det_indicadores (codigo,nombre,tipo,plan_id,unidad) VALUES(?,?,?,?,?)";
                $this->insert($sql,[ $data['codigo'], $data['nombre'], $data['tipo'],  $id, $data['unidad']]);

                foreach ($metas as $meta) {
                    $sql = "INSERT INTO plan_indicativo_det_metas (codigo,nombre,cantidad,unidad,cuatrenio,indicador,plan_id) VALUES(?,?,?,?,?,?,?)";
                    $this->insert($sql,[ 
                        $meta['codigo'], 
                        $meta['nombre'], 
                        $meta['cantidad'],
                        $meta['unidad'],  
                        json_encode($meta['cuatrenio'],JSON_UNESCAPED_UNICODE),
                        $data['codigo'],
                        $id
                    ]);
                }
            }
        }

        public function selectDatos($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM plan_indicativo_cab WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT linea_id FROM plan_indicativo_det_lineas WHERE plan_id = $this->intConsecutivo";
                $lineas = $this->select_all($sql);
                $arrLineas = [];
                foreach ($lineas as $linea) { $arrLineas[] = $linea['linea_id'];}

                $sql = "SELECT * FROM plan_indicativo_det_indicadores WHERE plan_id = $this->intConsecutivo";
                $arrIndicadores = $this->select_all($sql);

                foreach ($arrIndicadores as &$indicador) {
                    $sql = "SELECT * FROM plan_indicativo_det_metas WHERE indicador = '{$indicador['codigo']}' AND plan_id = $this->intConsecutivo";
                    $metas = $this->select_all($sql);

                    foreach ($metas as &$meta) { $meta['cuatrenio'] = json_decode($meta['cuatrenio'],true);}
                    $indicador['metas'] = $metas;
                    $indicador['sector'] = $request['sector'];
                    $indicador['programa'] = $request['programa'];
                    $indicador['meta'] = [
                        "tipo"=>$indicador['tipo'],
                        "indicador"=>$indicador['codigo'],
                        "codigo"=>"",
                        "nombre"=>$indicador['nombre'],
                        "cantidad"=>0,
                        "unidad"=>$indicador['unidad'],
                    ];
                }
                $request['lineas']=$arrLineas;
                $request['indicadores']=$arrIndicadores;
            }
            return $request;
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSeccion,$intVigencia,$strNombre){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT id,
            de.id_seccion_presupuestal as codigo,
            de.id_unidad_ejecutora as  codigo_seccion,
            de.aesgpriet,
            de.vigencia,
            de.nombre,
            sec.nombre as seccion,
            de.estado
            FROM pptoseccion_presupuestal de
            INNER JOIN pptouniejecu sec ON sec.id_cc = de.id_unidad_ejecutora
            WHERE de.id_unidad_ejecutora LIKE '$strSeccion%' AND de.nombre LIKE '$strNombre%' 
            AND de.id_seccion_presupuestal LIKE '$intCodigo%' AND de.vigencia LIKE '$intVigencia%'
            ORDER BY de.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total 
            FROM pptoseccion_presupuestal de
            INNER JOIN pptouniejecu sec ON sec.id_cc = de.id_unidad_ejecutora
            WHERE de.id_unidad_ejecutora LIKE '$strSeccion%' AND de.nombre LIKE '$strNombre%' 
            AND de.id_seccion_presupuestal LIKE '$intCodigo%' AND de.vigencia LIKE '$intVigencia%'";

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

        public function selectProgramas(){
            $sql = "SELECT codigo, nombre,codigo_subprograma,nombre_subprograma FROM ccpetprogramas WHERE version = (SELECT MAX(version) FROM ccpetprogramas)";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectLineasEstrategicas($id){
            $sql = "SELECT id,nombre FROM plan_eje_estrategico WHERE pdt_id = $id AND estado = 'S'";
            return $this->select_all($sql);
        }

        public function selectPlanes() {
            $sql = "SELECT P.id, 
            P.nombre_pdt as nombre,
            PG.vigencia_inicial,
            CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo, P.id 
            FROM plan_pdt AS P 
            INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id 
            WHERE P.estado = 'S' ORDER BY P.id";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
