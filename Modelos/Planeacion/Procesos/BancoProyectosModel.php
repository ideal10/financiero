<?php
    class BancoProyectosModel extends Mysql{
        private $intConsecutivo;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $arrRubros = $arrData['rubros'];
            $intPlan = intval($arrData['plan']);
            $strSector = strClean($arrData['sector']);
            $strPrograma = strClean($arrData['programa']);
            $strSubprograma = strClean($arrData['subprograma']);
            $strEstado = strClean($arrData['estado']);
            $strSeccion = strClean($arrData['seccion']);
            $strDependencia = strClean($arrData['dependencia']);
            $strEstadoProyecto = strClean($arrData['estado_proyecto']);
            $strBpin = strClean($arrData['bpin']);
            $strObjeto = strClean($arrData['objeto']);
            $strFecha = strClean($arrData['fecha_registro']);

            foreach ($arrRubros as $rubro) {
                $sql = "INSERT INTO plan_banco_proyectos(pdt_id,sector,programa,subprograma,indicador,bpin,fuente,
                seccion,dependencia,objeto,estado_proyecto,estado,fecha_registro,valor) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $data = [
                    $intPlan,
                    $strSector,
                    $strPrograma,
                    $strSubprograma,
                    $rubro['indicador'],
                    $strBpin,
                    $rubro['codigo'],
                    $strSeccion,
                    $strDependencia,
                    $strObjeto,
                    $strEstadoProyecto,
                    $strEstado,
                    $strFecha,
                    $rubro['valor'],
                ];
                $request = $this->insert($sql,$data);
            }

            return $request;
        }

        public function updateDatos($id,$arrData){
            $this->intConsecutivo = $id;
            $sql = "SELECT * FROM plan_indicativo_cab WHERE pdt_id = {$arrData['plan']} AND id != $this->intConsecutivo AND estado = 'S'";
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
                    $this->insertLineas($arrLineas);
                    $this->insertIndicadores($arrIndicadores);
                }
            }else{
                $request = "existe";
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
            $sql = "SELECT cab.bpin,
            cab.seccion,
            cab.dependencia,
            cab.estado_proyecto,
            cab.estado,
            cab.fecha_registro,
            cab.fecha_actualizacion,
            cab.objeto,
            cab.pdt_id as plan,
            cab.sector,
            cab.programa,
            cab.subprograma,
            pro.nombre as nombre_programa,
            pro.nombre_subprograma,
            se.nombre as nombre_sector
            FROM plan_banco_proyectos cab
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            WHERE cab.id = $this->intConsecutivo
            GROUP BY cab.bpin";

            $request = $this->select($sql);
            if(!empty($request)){
                $version = getVersionFuentesCcpet();
                $strBpin = $request['bpin'];
                $intPlan = $request['plan'];
                $strPrograma = $request['programa'];
                $strSubprograma = $request['subprograma'];
                $arrIndicadores = $this->selectIndicadores($strPrograma);
                $arrRubros = [];
                foreach ($arrIndicadores as &$indicador) {
                    $sql = "SELECT cab.fuente as codigo,f.nombre,cab.valor 
                    FROM plan_banco_proyectos cab
                    INNER JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = cab.fuente
                    WHERE cab.bpin = '$strBpin' AND f.version = $version AND cab.pdt_id = $intPlan";

                    $arrFuentes = $this->select_all($sql);
                    $total = 0;
                    
                    foreach ($arrFuentes as $fuente) { 
                        $total+=$fuente['valor']; 
                        array_push($arrRubros,[
                            "codigo"=>$fuente['codigo'],
                            "nombre"=>$fuente['nombre'],
                            "codigo_indicador"=>$indicador['codigo'],
                            "nombre_indicador"=>$indicador['nombre'],
                            "valor"=>$fuente['valor'],
                            "rubro"=>formatCodigo($strSubprograma,[2,2,3,3],".")
                        ]);
                    }
                    
                    $indicador['fuentes'] = $arrFuentes;
                    $indicador['valor_total'] = $total;
                }
                
                $request['indicadores'] = $arrIndicadores;
                $request['rubros']= $arrRubros;
                unset($indicador);
            }
            return $request;
        }

        public function selectIndicadores(string $programa){
            $sql = "SELECT * FROM plan_indicativo_det_indicadores WHERE SUBSTRING(codigo,1,4) = '$programa'";
            $request = $this->select_all($sql);

            foreach ($request as &$indicador) {
                $sql = "SELECT * FROM plan_indicativo_det_metas WHERE indicador = '{$indicador['codigo']}' AND plan_id = $id";
                $metas = $this->select_all($sql);

                foreach ($metas as &$meta) { $meta['cuatrenio'] = json_decode($meta['cuatrenio'],true);}
                $indicador['metas'] = $metas;
                $indicador['sector'] = $e['sector'];
                $indicador['programa'] = $e['programa'];
                $indicador['fuentes'] = [];
                $indicador['fuente'] = ["codigo"=>"","nombre"=>"","valor"=>0];
                $indicador['valor_total'] = 0;

                if($indicador['tipo']=="Indicador"){
                    $indicador['producto'] = substr($indicador['codigo'],0,7);
                }
            }
            unset($indicador);
            return $request;
        }

        public function selectPlanes(){
            $sql = "SELECT cab.*,
            CONCAT(cab.programa,pro.codigo_subprograma) as subprograma,
            CONCAT(p.nombre_pdt,' ',PG.vigencia_inicial, ' - ', PG.vigencia_final) as nombre,
            pg.vigencia_inicial,
            pg.vigencia_final,
            pro.nombre as nombre_programa,
            pro.nombre_subprograma,
            sec.nombre as nombre_sector
            FROM plan_indicativo_cab cab
            INNER JOIN ccpetsectores sec ON cab.sector = sec.codigo
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN plan_pdt p ON cab.pdt_id = p.id 
            INNER JOIN para_periodos_gobierno pg ON p.periodo_gobierno_id = pg.id 
            WHERE cab.estado = 'S'";
            $request = $this->select_all($sql);
            if(!empty($request)){
                foreach ($request as &$e) {
                    $id = $e['id'];
                    $sql = "SELECT li.linea_id, pe.nombre 
                    FROM plan_indicativo_det_lineas li
                    INNER JOIN plan_eje_estrategico pe ON li.linea_id = pe.id 
                    WHERE plan_id = $id";

                    $arrLineas = $this->select_all($sql);

                    $sql = "SELECT * FROM plan_indicativo_det_indicadores WHERE plan_id = $id";
                    $arrIndicadores = $this->select_all($sql);

                    foreach ($arrIndicadores as &$indicador) {
                        $sql = "SELECT * FROM plan_indicativo_det_metas WHERE indicador = '{$indicador['codigo']}' AND plan_id = $id";
                        $metas = $this->select_all($sql);

                        foreach ($metas as &$meta) { $meta['cuatrenio'] = json_decode($meta['cuatrenio'],true);}
                        $indicador['metas'] = $metas;
                        $indicador['sector'] = $e['sector'];
                        $indicador['programa'] = $e['programa'];
                        $indicador['fuente'] = ["codigo"=>"","nombre"=>"","valor"=>0,"valor_formato"=>"$0"];
                        $indicador['bpin'] ="";
                        $indicador['rubro'] ="";

                        if($indicador['tipo']=="Indicador"){
                            $indicador['producto'] = substr($indicador['codigo'],0,7);
                        }
                    }
                    $e['lineas']=$arrLineas;
                    $e['indicadores']=$arrIndicadores;
                }

            }
            return $request;
        }

        public function selectConsecutivos(){
            $sql = "SELECT id FROM plan_banco_proyectos GROUP BY bpin ORDER BY id asc";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectConsecutivo(){
            $sql = "SELECT id FROM plan_banco_proyectos GROUP BY bpin ORDER BY id DESC";
            $request = $this->select($sql);
            return $request['id'];
        }
    }
?>
