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
            $intVigencia = explode("-",$strFecha)[0];

            $sql = "SELECT * FROM plan_inscripcion_proyectos WHERE banco_proyecto_id = $intBpin AND vigencia = $intVigencia AND estado = 'S'";
            $request = $this->select_all($sql);

            if(empty($request)){
                $sql = "INSERT INTO plan_inscripcion_proyectos(banco_proyecto_id,vigencia,fecha,valor) VALUES(?,?,?,?)";
                $data = [ $intBpin, $intVigencia, $strFecha, $intValor];
                $request = $this->insert($sql,$data);
                if($request > 0){
                    $sql = "UPDATE plan_banco_proyectos SET inscrito=? WHERE id = $intBpin";
                    $this->update($sql,[1]);
                }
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
            $intVigencia = explode("-",$strFecha)[0];

            $sql = "SELECT * FROM plan_inscripcion_proyectos WHERE id != $id AND banco_proyecto_id = $intBpin AND vigencia = $intVigencia AND estado = 'S'";
            $request = $this->select_all($sql);

            if(empty($request)){
                $sql = "UPDATE plan_inscripcion_proyectos SET banco_proyecto_id=?,vigencia=?,fecha=?,valor=? WHERE id = $this->intConsecutivo";
                $data = [ $intBpin, $intVigencia, $strFecha, $intValor];
                $request = $this->update($sql,$data);
                if($request > 0){
                    $sql = "UPDATE plan_banco_proyectos SET inscrito=? WHERE id = $intBpin";
                    $this->update($sql,[1]);
                }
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
            cer.estado as estado_inscripcion,
            cab.estado_proyecto,
            cer.vigencia,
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
                $bpin = $data['bpin'];
                $vigencia = $data['vigencia'];
                $sql = "SELECT * FROM contrasolicitudproyecto WHERE codproyecto = '$bpin' AND estado = 'CE' AND vigencia='$vigencia'";
                $arrCertificado = $this->select($sql);
                if(!empty($arrCertificado)){ $data['estado_inscripcion'] = "A"; }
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
            $sql = "SELECT cab.id as id_certificado,cab.fecha,cab.valor,ban.bpin,cab.estado,cab.vigencia 
            FROM plan_inscripcion_proyectos cab
            INNER JOIN plan_banco_proyectos ban ON cab.banco_proyecto_id = ban.id
            WHERE cab.id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $bpin = $request['bpin'];
                $vigencia = $request['vigencia'];
                

                $arrProyecto = getPaginacionBancoProyectos(1,1,"","",$bpin,1)['data'][0];
                $arrProyecto['estado_inscripcion'] = $request['estado'];
                $arrProyecto['fecha'] = $request['fecha'];
                $arrProyecto['valor'] = $request['valor'];
                $arrProyecto['id_certificado'] = $request['id_certificado'];

                $sql = "SELECT * FROM contrasolicitudproyecto WHERE codproyecto = '$bpin' AND estado = 'CE' AND vigencia='$vigencia'";
                $arrCertificado = $this->select($sql);
                if(!empty($arrCertificado)){ $arrProyecto['estado_inscripcion'] = "A"; }
                $request = $arrProyecto;
            }
            return $request;
        }

        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE plan_inscripcion_proyectos SET estado=? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,["N"]);
            return $request;
        }
    }
?>
