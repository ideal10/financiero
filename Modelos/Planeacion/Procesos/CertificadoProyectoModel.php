<?php
    class CertificadoProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;
        private $intVigencia;

        function __construct(){
            parent::__construct();
            $this->intVigencia = date_format(date_create("now"),"Y");
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intConsecutivo = intval($this->arrData['consecutivo']);
            $intPdt = intval($this->arrData['pdt']);
            $intValor = floatval($this->arrData['total']);
            $intSolicita = strClean($this->arrData['solicita']);
            $strObjeto = strclean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_solicitud']);
            $strFechaVencimiento = strClean($this->arrData['fecha_vencimiento']);

            $sql = "INSERT INTO plan_solicitud_proyectos_cab(pdt_id,objeto,total,fecha_solicitud,fecha_vencimiento,solicita) VALUES(?,?,?,?,?,?)";
            $data = [ $intPdt, $strObjeto, $intValor, $strFecha, $strFechaVencimiento,$intSolicita];
            $this->intConsecutivo = $this->insert($sql,$data);
            $this->insertDatosDet();

            return $this->intConsecutivo;
        }

        private function insertDatosDet(){
            $arrDetalle = $this->arrData['detalle'];
            $this->delete("DELETE FROM plan_solicitud_proyectos_det WHERE solicitud_id = $this->intConsecutivo");

            foreach ($arrDetalle as $det) {
                $sql = "INSERT INTO plan_solicitud_proyectos_det(solicitud_id,sector,programa,producto,valor) VALUES(?,?,?,?,?)";
                $data = [$this->intConsecutivo,$det['codigo_sector'],$det['codigo_programa'],$det['codigo_producto'],$det['valor']];
                $this->insert($sql,$data);
            }
        }

        public function updateDatos($id,$arrData){
            $this->arrData = $arrData;
            $this->intConsecutivo = $id;
            $intPdt = intval($this->arrData['pdt']);
            $intValor = floatval($this->arrData['total']);
            $intSolicita = strClean($this->arrData['solicita']);
            $strObjeto = strclean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_solicitud']);
            $strFechaVencimiento = strClean($this->arrData['fecha_vencimiento']);

            $sql = "UPDATE plan_solicitud_proyectos_cab SET pdt_id=?,objeto=?,total=?,fecha_solicitud=?,fecha_vencimiento=?,solicita=? 
            WHERE id = $this->intConsecutivo";

            $data = [ $intPdt, $strObjeto, $intValor, $strFecha, $strFechaVencimiento,$intSolicita];
            $request = $this->update($sql,$data);
            $this->insertDatosDet();
            return $request;
        }

        public function selectSolicitudes($intPaginas,$intPaginaNow,$strSearch){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT 
            cab.id,
            cab.objeto,
            DATE_FORMAT(cab.fecha_solicitud,'%d/%m/%Y') as fecha_solicitud,
            DATE_FORMAT(cab.fecha_vencimiento,'%d/%m/%Y') as fecha_vencimiento,
            cab.estado,
            ar.nombrearea as solicita,
            cab.total,
            se.nombre as nombre_sector,
            pro.nombre as nombre_programa,
            cab.pdt_id,
            cab.sector,
            cab.programa
            FROM plan_solicitud_proyectos_cab cab
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            WHERE (cab.id LIKE '$strSearch%' OR ar.nombrearea LIKE '$strSearch%' OR cab.objeto LIKE '$strSearch%')
            AND cab.estado = 'S'
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_solicitud_proyectos_cab cab
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            WHERE (cab.id LIKE '$strSearch%' OR ar.nombrearea LIKE '$strSearch%' OR cab.objeto LIKE '$strSearch%')
            AND cab.estado = 'S'
            ORDER BY cab.id DESC";

            $request = $this->select_all($sql);
            $version = getVersionFuentesCcpet();
            foreach ($request as &$cab) {
                $pdt = $cab['pdt_id'];
                $id = $cab['id'];
                $sector = $cab['sector'];
                $programa = $cab['programa'];

                $sql = "SELECT 
                det.producto as codigo_producto,
                ind.producto as nombre_producto,
                det.valor,
                det.sector,
                det.programa
                FROM plan_solicitud_proyectos_det det 
                INNER JOIN ccpetproductos ind ON det.producto = ind.cod_producto
                WHERE det.solicitud_id = $id GROUP BY det.producto";

                $arrDetalle = $this->select_all($sql);
                $arrProyectos = [];
                foreach ($arrDetalle as &$det) {

                    $producto = $det['codigo_producto'];
                    $sql = "SELECT det.indicador as codigo,
                    pro.indicador_producto as nombre,
                    pro.unidad_medida as unidad,
                    cab.id,
                    cab.bpin,
                    cab.objeto,
                    cab.seccion,
                    cab.dependencia
                    FROM plan_banco_proyectos_det det
                    INNER JOIN plan_banco_proyectos cab ON cab.id = det.banco_proyecto_id
                    INNER JOIN plan_inscripcion_proyectos ins ON ins.banco_proyecto_id = cab.id
                    INNER JOIN ccpetproductos pro ON pro.codigo_indicador = det.indicador
                    WHERE cab.pdt_id = $pdt AND SUBSTR(det.indicador,1,7) = '$producto' AND ins.estado = 'S' GROUP BY det.indicador,cab.bpin";

                    $arrIndicadores = $this->select_all($sql);
                    $arrProyectos = $this->getProyectosRelacionados($arrProyectos,$arrIndicadores);

                    foreach ($arrIndicadores as &$indicador) {
                        $idProyecto = $indicador['id'];

                        $sqlMetas = "SELECT met.codigo,met.nombre,met.cuatrenio
                        FROM plan_indicativo_cab cab
                        INNER JOIN  plan_indicativo_det_metas met ON met.plan_id = cab.id
                        WHERE cab.sector = '$sector' AND cab.programa = '$programa' AND cab.pdt_id = $pdt 
                        AND cab.estado = 'S' AND met.indicador='{$indicador['codigo']}'";

                        $sqlFuentes = "SELECT det.fuente as codigo,f.nombre,det.valor,det.indicador 
                        FROM plan_banco_proyectos_det det
                        INNER JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                        WHERE det.banco_proyecto_id = '$idProyecto' AND f.version = $version AND det.indicador = '{$indicador['codigo']}'";

                        $sqlActividades = "SELECT det.descripcion 
                        FROM plan_banco_proyectos_det_actividades det
                        WHERE det.banco_proyecto_id = '$idProyecto' AND det.indicador = '{$indicador['codigo']}'";

                        $arrMetas = $this->select_all($sqlMetas);
                        $arrMetas = $this->getMetasVigentes($arrMetas);
                        
                        $indicador['fuentes'] = $this->select_all($sqlFuentes);
                        $indicador['actividades'] = $this->select_all($sqlActividades);
                        $indicador['metas'] = $arrMetas;
                    }

                    $det['valor_total'] = 0;
                    $det['indicadores'] = $arrIndicadores;
                    $det['indicadores_seleccionados'] = [];
                    $det['indicador'] = ["codigo"=>"","nombre"=>"","unidad"=>"","cantidad"=>0,"codigo_fuente"=>"","nombre_fuente"=>"","bpin"=>"","fuentes"=>[]];
                    $det['fuente'] = ["codigo"=>"","nombre"=>"","valor"=>0];
                    $det['vigencia'] = $this->intVigencia;
                }
                $cab['proyectos'] = $arrProyectos;
                $cab['proyecto'] = ['id'=>"",'bpin'=>"",'nombre'=>""];
                $cab['detalle'] = $arrDetalle;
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
        
        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSearch){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT 
            cab.id,
            cab.objeto,
            DATE_FORMAT(cab.fecha_solicitud,'%d/%m/%Y') as fecha_solicitud,
            DATE_FORMAT(cab.fecha_vencimiento,'%d/%m/%Y') as fecha_vencimiento,
            cab.estado,
            ar.nombrearea as solicita,
            cab.total
            FROM plan_solicitud_proyectos_cab cab
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            WHERE cab.id LIKE '$intCodigo%' AND (ar.nombrearea LIKE '$strSearch%' OR cab.objeto LIKE '$strSearch%')
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_solicitud_proyectos_cab cab
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            WHERE cab.id LIKE '$intCodigo%' AND (ar.nombrearea LIKE '$strSearch%' OR cab.objeto LIKE '$strSearch%')
            ORDER BY cab.id DESC";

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

        public function selectDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM plan_solicitud_proyectos_cab WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT 
                det.sector as codigo_sector,
                det.programa as codigo_programa,
                det.producto as codigo_producto,
                se.nombre as nombre_sector,
                pro.nombre as nombre_programa,
                ind.producto as nombre_producto,
                det.valor
                FROM plan_solicitud_proyectos_det det 
                INNER JOIN ccpetsectores se ON det.sector = se.codigo
                INNER JOIN ccpetprogramas pro ON det.programa = pro.codigo
                INNER JOIN ccpetproductos ind ON det.producto = ind.cod_producto
                WHERE det.solicitud_id = $this->intConsecutivo GROUP BY det.producto";

                $request['detalle'] = $this->select_all($sql);
            }
            return $request;
        }

        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE plan_solicitud_proyectos_cab SET estado=? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,["N"]);
            return $request;
        }

        private function getMetasVigentes($data){
            $arrMetas = [];
            foreach ($data as $e) {
                $cuatrenio = json_decode($e['cuatrenio'],true);
                foreach ($cuatrenio as $periodo) {
                    if($periodo['periodo'] == $this->intVigencia){
                        array_push($arrMetas,[
                            "codigo"=>$e['codigo'],
                            "nombre"=>$e['nombre'],
                            "periodo"=>$periodo['periodo'],
                            "cantidad_programada"=>$periodo['cantidad'],
                            "cantidad"=>$periodo['cantidad'],
                            "observaciones"=>$periodo['observaciones'],
                        ]);
                        break;
                    }
                }
            }
            return $arrMetas;
        }

        private function getProyectosRelacionados($proyectos,$data){
            $arrBpin = array_column($proyectos,"bpin");
            $arrBpin = array_flip($arrBpin);
            foreach ($data as $e) {
                if(!isset($arrBpin[$e['bpin']]) || empty($proyectos)){
                    $arrEstadoPtto = getPttoEstadoRubro([
                        "tipo_presupuesto" => 3,
                        "bpin" => $e['bpin'],
                        "dependencia" => $e['dependencia'],
                        "vigencia" => $this->intVigencia,
                        "medio_pago"=>"CSF"
                    ]);

                    $sql = "SELECT sum(valor) as total FROM plan_banco_proyectos_det WHERE banco_proyecto_id = {$e['id']}";
                    $totalProgramado = $this->select($sql)['total'];

                    array_push($proyectos,[
                        "id"=>$e['id'],
                        "bpin"=>$e['bpin'],
                        "objeto"=>$e['objeto'],
                        "saldo"=>$arrEstadoPtto['saldo'],
                        "total_programado" =>$totalProgramado,
                    ]);
                    $arrBpin[$e['bpin']] = true;
                }
            }
            return $proyectos;
        }

        public function getVigencia(){
            return $this->intVigencia;
        }
    }
?>
