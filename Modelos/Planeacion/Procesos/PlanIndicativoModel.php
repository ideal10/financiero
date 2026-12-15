<?php
    class PlanIndicativoModel extends Mysql{
        private $intConsecutivo;

        public function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $arrIndicadores = $arrData['indicadores'];
            $sector = $arrIndicadores[0]['sector'];
            $programa = $arrIndicadores[0]['programa'];

            $sql = "SELECT * FROM plan_indicativo_cab 
            WHERE pdt_id = {$arrData['plan']} AND sector = '{$sector}' AND programa = '{$programa}' AND estado = 'S'";
            $request = $this->select_all($sql);

            if(empty($request)){
                $sql = "INSERT INTO plan_indicativo_cab (pdt_id,sector,programa,estado) VALUES(?,?,?,?)";
                
                $arrLineas = $arrData['lineas'];
    
                $request = $this->insert($sql,[
                    $arrData['plan'],
                    $sector,
                    $programa,
                    $arrData['estado']
                ]);
    
                if($request > 0){
                    $this->intConsecutivo = $request;
                    $this->insertLineas($arrLineas);
                    $this->insertIndicadores($arrIndicadores);
                }
            }else{
                $request = "existe";
            }

            return $request;
        }

        public function updateDatos($id,$arrData){
            $this->intConsecutivo = $id;
            $arrIndicadores = $arrData['indicadores'];
            $sector = $arrIndicadores[0]['sector'];
            $programa = $arrIndicadores[0]['programa'];

            $sql = "SELECT * FROM plan_indicativo_cab WHERE 
            pdt_id = {$arrData['plan']} AND id != $this->intConsecutivo 
            AND sector = '{$sector}' AND programa = '{$programa}' AND estado = 'S'";
            $request = $this->select_all($sql);

            if(empty($request)){
                $sql = "UPDATE plan_indicativo_cab SET  pdt_id=?,sector=?,programa=?,estado=? WHERE id = $this->intConsecutivo";
                
                $arrLineas = $arrData['lineas'];
    
                $request = $this->update($sql,[
                    $arrData['plan'],
                    $sector,
                    $programa,
                    $arrData['estado']
                ]);
    
                if($request > 0){
                    $this->insertLineas($arrLineas);
                    $this->insertIndicadores($arrIndicadores);
                }
            }else{
                $request = "existe";
            }

            return $request;

        }

        private function insertLineas($arrData){
            $this->delete("DELETE FROM plan_indicativo_det_lineas WHERE plan_id = $this->intConsecutivo");
            $sql = "INSERT INTO plan_indicativo_det_lineas (plan_id ,linea_id) VALUES(?,?)";
            foreach ($arrData as $data) { $this->insert($sql,[ $this->intConsecutivo, $data]); }
        }

        private function insertIndicadores($arrData){
            $this->delete("DELETE FROM plan_indicativo_det_indicadores WHERE plan_id = $this->intConsecutivo");
            $this->delete("DELETE FROM plan_indicativo_det_metas WHERE plan_id = $this->intConsecutivo");

            foreach ($arrData as $data) {
                $metas = $data['metas'];

                $sql = "INSERT INTO plan_indicativo_det_indicadores (codigo,nombre,tipo,plan_id,unidad) VALUES(?,?,?,?,?)";
                $this->insert($sql,[ $data['codigo'], $data['nombre'], $data['tipo'],  $this->intConsecutivo, $data['unidad']]);

                foreach ($metas as $meta) {
                    $sql = "INSERT INTO plan_indicativo_det_metas (codigo,nombre,cantidad,unidad,cuatrenio,indicador,plan_id,tipo_linea,linea_base,tendencia) VALUES(?,?,?,?,?,?,?,?,?,?)";
                    $this->insert($sql,[ 
                        $meta['codigo'], 
                        $meta['nombre'], 
                        $meta['cantidad'],
                        $meta['unidad'],  
                        json_encode($meta['cuatrenio'],JSON_UNESCAPED_UNICODE),
                        $data['codigo'],
                        $this->intConsecutivo,
                        $meta['tipo_linea'],
                        $meta['linea_base'],
                        $meta['tendencia'],
                    ]);
                }
            }
        }

        public function selectDatos($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT cab.*,
            concat(cab.programa,pro.codigo_subprograma) as subprograma,
            pg.vigencia_inicial
            FROM plan_indicativo_cab cab
            INNER JOIN plan_pdt pdt ON pdt.id = cab.pdt_id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            WHERE cab.id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT linea_id FROM plan_indicativo_det_lineas WHERE plan_id = $this->intConsecutivo";
                $lineas = $this->select_all($sql);
                $arrLineas = [];
                $arrCuatrenio = [];
                foreach ($lineas as $linea) { $arrLineas[] = $linea['linea_id'];}

                for ($i=$request['vigencia_inicial']; $i < $request['vigencia_inicial']+4 ; $i++) {  
                    array_push($arrCuatrenio, [ "periodo"=>$i, "cantidad"=>0, "observaciones"=>"" ] ); 
                }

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
                        "linea_base"=>0,
                        "tipo_linea"=>"",
                        "tendencia"=>"",
                        "nombre"=>$indicador['nombre'],
                        "cantidad"=>0,
                        "unidad"=>$indicador['unidad'],
                        "cuatrenio"=>$arrCuatrenio
                    ];
                }
                $request['lineas']=$arrLineas;
                $request['cuatrenio'] = $arrCuatrenio;
                $request['indicadores']=$arrIndicadores;
            }
            return $request;
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSector,$strPrograma,$strSubprograma,$strNombre){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT 
            cab.id,
            cab.sector,
            cab.programa,
            concat(cab.programa,pro.codigo_subprograma) as subprograma,  
            pdt.nombre_pdt as nombre_plan,
            pro.nombre as nombre_programa,
            pro.nombre_subprograma,
            se.nombre as nombre_sector,
            cab.estado
            FROM plan_indicativo_cab cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            WHERE cab.id LIKE '$intCodigo%' AND (cab.sector LIKE '$strSector%' OR se.nombre LIKE '$strSector%')
            AND (cab.programa LIKE '$strPrograma%' OR pro.nombre_subprograma LIKE '$strPrograma%') 
            AND (concat(cab.programa,pro.codigo_subprograma) LIKE '$strSubprograma%' OR pro.nombre_subprograma LIKE '$strSubprograma%') 
            AND pdt.nombre_pdt LIKE '$strNombre%'
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_indicativo_cab cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            WHERE cab.id LIKE '$intCodigo%' AND (cab.sector LIKE '$strSector%' OR se.nombre LIKE '$strSector%')
            AND (cab.programa LIKE '$strPrograma%' OR pro.nombre_subprograma LIKE '$strPrograma%') 
            AND (concat(cab.programa,pro.codigo_subprograma) LIKE '$strSubprograma%' OR pro.nombre_subprograma LIKE '$strSubprograma%') 
            AND pdt.nombre_pdt LIKE '$strNombre%'";

            $request = $this->select_all($sql);

            foreach ($request as &$data) {
                $sql = "SELECT li.nombre
                FROM plan_indicativo_det_lineas cab 
                INNER JOIN plan_eje_estrategico li ON cab.linea_id = li.id
                WHERE cab.plan_id = {$data['id']}";
                $lineas = $this->select_all($sql);

                $sql = "SELECT * FROM plan_indicativo_det_indicadores cab WHERE plan_id = {$data['id']}";
                $indicadores = $this->select_all($sql);

                $arrLineas = [];
                foreach ($lineas as $linea) { $arrLineas[] = $linea['nombre'];}
                $data['lineas'] = implode(", ",$arrLineas);

                $arrIndicadores = [];
                foreach ($indicadores as $indicador) { 
                    if($indicador['tipo'] == "Indicador"){
                        $nombre = getPaginacionIndicadores(1,1,"",$indicador['codigo'])['data'][0]['nombre'];
                    }else{
                        $nombre = getPaginacionProductos(1,1,"",$indicador['codigo'])['data'][0]['nombre'];
                    }
                    $arrIndicadores[] = formatCodigo($indicador['codigo'],[2,2,3,2])."-".$nombre;

                }
                $data['indicadores'] = implode(", ",$arrIndicadores);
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
