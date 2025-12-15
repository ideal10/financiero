<?php
    class InscripcionProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intBpin = intval($this->arrData['id']);
            $strFecha = strClean($this->arrData['fecha']);
            $intValor = $this->arrData['valor_proyecto'];
            $intVigencia = explode("/",$this->arrData['fecha_registro'])[2];

            $sql = "SELECT * FROM plan_inscripcion_proyectos WHERE banco_proyecto_id = $intBpin AND vigencia = $intVigencia";
            $request = $this->select_all($sql);

            if(empty($request)){
                $sql = "INSERT INTO plan_inscripcion_proyectos(banco_proyecto_id,vigencia,fecha,valor) VALUES(?,?,?,?)";
                $data = [ $intBpin, $intVigencia, $strFecha, $intValor];
                $request = $this->insert($sql,$data);
            }else{
                $request = "existe";
            }

            return $request;
        }

        public function updateDatos($id,$arrData){
            $this->arrData = $arrData;
            $this->intConsecutivo = $id;

            $intBpin = intval($this->arrData['id']);
            $strFecha = strClean($this->arrData['fecha']);
            $intValor = $this->arrData['valor_proyecto'];
            $intVigencia = explode("/",$this->arrData['fecha_registro'])[2];

            $sql = "SELECT * FROM plan_inscripcion_proyectos WHERE id != $id AND banco_proyecto_id = $intBpin AND vigencia = $intVigencia";
            $request = $this->select_all($sql);

            if(empty($request)){
                $sql = "UPDATE plan_inscripcion_proyectos SET banco_proyecto_id=?,vigencia=?,fecha=?,valor=? WHERE id = $this->intConsecutivo";
                $data = [ $intBpin, $intVigencia, $strFecha, $intValor];
                $request = $this->update($sql,$data);
            }else{
                $request = "existe";
            }
            return $request;
        }
        
        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSector,$strPrograma,$strBpin){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT 
            cer.id,
            cab.bpin,
            cab.sector,
            cab.objeto,
            cab.programa,
            cab.subprograma,  
            cer.valor,
            pdt.nombre_pdt as nombre_plan,
            pro.nombre as nombre_programa,
            se.nombre as nombre_sector,
            cab.estado,
            cab.estado_proyecto,
            DATE_FORMAT(cer.fecha,'%d/%m/%Y') as fecha,
            CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo
            FROM plan_inscripcion_proyectos cer
            INNER JOIN plan_banco_proyectos cab ON cab.id = cer.banco_proyecto_id
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            WHERE cer.id LIKE '$intCodigo%' AND (cab.sector LIKE '$strSector%' OR se.nombre LIKE '$strSector%')
            AND (cab.programa LIKE '$strPrograma%' OR pro.nombre LIKE '$strPrograma%')
            AND cab.bpin LIKE '$strBpin%'
            ORDER BY cer.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_inscripcion_proyectos cer
            INNER JOIN plan_banco_proyectos cab ON cab.id = cer.banco_proyecto_id
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            WHERE cer.id LIKE '$intCodigo%' AND (cab.sector LIKE '$strSector%' OR se.nombre LIKE '$strSector%')
            AND (cab.programa LIKE '$strPrograma%' OR pro.nombre LIKE '$strPrograma%')
            AND cab.bpin LIKE '$strBpin%'";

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
                    $arrIndicadores[] = $indicador['codigo']."-".$nombre;

                }
                $data['indicadores'] = implode(", ",$arrIndicadores);
            }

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

        public function selectDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT cab.id as id_certificado,cab.fecha,cab.valor,ban.bpin 
            FROM plan_inscripcion_proyectos cab
            INNER JOIN plan_banco_proyectos ban ON cab.banco_proyecto_id = ban.id
            WHERE cab.id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $arrProyecto = getPaginacionBancoProyectos(1,1,"","",$request['bpin'])['data'][0];
                $arrProyecto['fecha'] = $request['fecha'];
                $arrProyecto['valor'] = $request['valor'];
                $arrProyecto['id_certificado'] = $request['id_certificado'];
                $request = $arrProyecto;
            }
            return $request;
        }
    }
?>
