<?php
    class BancoProyectosModel extends Mysql{
        private $intConsecutivo;
        private $arrData;

        public function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intPlan = intval($this->arrData['plan']);
            $strSector = strClean($this->arrData['sector']);
            $strPrograma = strClean($this->arrData['programa']);
            $strSubprograma = strClean($this->arrData['subprograma']);
            $strEstado = strClean($this->arrData['estado']);
            $strSeccion = strClean($this->arrData['seccion']);
            $strDependencia = strClean($this->arrData['dependencia']);
            $strEstadoProyecto = strClean($this->arrData['estado_proyecto']);
            $strBpin = strClean($this->arrData['bpin']);
            $strObjeto = strClean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_registro']);
            $intInscrito = 0;
            $intResponsable = intval($this->arrData['responsable']);

            $sql = "SELECT * FROM plan_banco_proyectos  
            WHERE pdt_id = $intPlan AND bpin = '$strBpin' AND seccion = '$strSeccion' AND dependencia = '$strDependencia'";

            $request = $this->select_all($sql);
            if(empty($request)){
                $sql = "INSERT INTO plan_banco_proyectos(pdt_id,sector,programa,subprograma,bpin,
                    seccion,dependencia,objeto,estado_proyecto,estado,fecha_registro,inscrito,responsable) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $data = [
                    $intPlan,
                    $strSector,
                    $strPrograma,
                    $strSubprograma,
                    $strBpin,
                    $strSeccion,
                    $strDependencia,
                    $strObjeto,
                    $strEstadoProyecto,
                    $strEstado,
                    $strFecha,
                    $intInscrito,
                    $intResponsable
                ];
                $request = $this->insert($sql,$data);
                $this->intConsecutivo = $request;
                $this->insertDatosDet();
            }else{
                $request = "existe";
            }

            return $request;
        }

        public function insertDatosDet(){
            $this->delete("DELETE FROM plan_banco_proyectos_det WHERE banco_proyecto_id = $this->intConsecutivo");
            $this->delete("DELETE FROM plan_banco_proyectos_det_actividades WHERE banco_proyecto_id = $this->intConsecutivo");

            foreach ($this->arrData['rubros'] as $rubro) {
                $sql = "INSERT INTO plan_banco_proyectos_det(
                    banco_proyecto_id,
                    indicador,
                    fuente,
                    valor,
                    meta,
                    medio_pago,
                    vigencia
                ) VALUES(?,?,?,?,?,?,?)";

                $data = [
                    $this->intConsecutivo,
                    $rubro['indicador'],
                    $rubro['codigo'],
                    $rubro['valor'],
                    $rubro['codigo_meta'],
                    $rubro['medio_pago'],
                    $rubro['vigencia'],
                ];
                $this->insert($sql,$data);
            }

            foreach ($this->arrData['indicadores'] as $indicador) {
                $actividades = $indicador['actividades'];
                foreach ($actividades as $actividad) {
                    $sql = "INSERT INTO plan_banco_proyectos_det_actividades(banco_proyecto_id,indicador,descripcion) VALUES(?,?,?)";
                    $data = [
                        $this->intConsecutivo,
                        $actividad['indicador'],
                        $actividad['descripcion'],
                    ];
                    $this->insert($sql,$data);
                }
            }

        }

        public function updateDatos($id,$arrData){
            $this->intConsecutivo = $id;
            $this->arrData = $arrData;
            $intPlan = intval($this->arrData['plan']);
            $strSector = strClean($this->arrData['sector']);
            $strPrograma = strClean($this->arrData['programa']);
            $strSubprograma = strClean($this->arrData['subprograma']);
            $strEstado = strClean($this->arrData['estado']);
            $strSeccion = strClean($this->arrData['seccion']);
            $strDependencia = strClean($this->arrData['dependencia']);
            $strEstadoProyecto = strClean($this->arrData['estado_proyecto']);
            $strBpin = strClean($this->arrData['bpin']);
            $strObjeto = strClean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_registro']);
            $intResponsable = intval($this->arrData['responsable']);

            $sql = "SELECT * FROM plan_inscripcion_proyectos WHERE banco_proyecto_id = $this->intConsecutivo AND estado = 'S'";
            $intInscrito = empty($this->select($sql)) ? 0 : 1;

            $sql = "SELECT * FROM plan_banco_proyectos  
            WHERE pdt_id = $intPlan AND bpin = '$strBpin' AND id != $this->intConsecutivo 
            AND seccion = '$strSeccion' AND dependencia = '$strDependencia'";

            $request = $this->select($sql);
            if(empty($request)){
                $sql = "UPDATE plan_banco_proyectos SET pdt_id=?,sector=?,programa=?,subprograma=?,bpin=?,
                    seccion=?,dependencia=?,objeto=?,estado_proyecto=?,estado=?,fecha_actualizacion=?,inscrito=?, responsable=? WHERE id = $this->intConsecutivo";
                $data = [
                    $intPlan,
                    $strSector,
                    $strPrograma,
                    $strSubprograma,
                    $strBpin,
                    $strSeccion,
                    $strDependencia,
                    $strObjeto,
                    $strEstadoProyecto,
                    $strEstado,
                    $strFecha,
                    $intInscrito,
                    $intResponsable
                ];
                $request = $this->update($sql,$data);
                $this->insertDatosDet();
            }else{
                $request = "existe";
            }

            return $request;

        }
        
        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSector,$strPrograma,$strSubprograma,$strBpin){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT 
            cab.id,
            cab.bpin,
            cab.sector,
            cab.seccion,
            cab.dependencia,
            sec.nombre as nombre_seccion,
            dep.nombre as nombre_dependencia,
            cab.objeto,
            cab.programa,
            cab.inscrito,
            cab.subprograma,  
            pdt.nombre_pdt as nombre_plan,
            pro.nombre as nombre_programa,
            pro.nombre_subprograma,
            se.nombre as nombre_sector,
            cab.estado,
            cab.estado_proyecto,
            ar.nombrearea as responsable,
            DATE_FORMAT(cab.fecha_registro,'%d/%m/%Y') as fecha_registro,
            DATE_FORMAT(cab.fecha_actualizacion,'%d/%m/%Y') as fecha_actualizacion,
            CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            LEFT JOIN pptouniejecu sec ON sec.id_cc = cab.seccion
            LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia AND YEAR(cab.fecha_registro) = dep.vigencia
            LEFT JOIN planacareas ar ON ar.codarea = cab.responsable
            WHERE cab.id LIKE '$intCodigo%' AND (cab.sector LIKE '$strSector%' OR se.nombre LIKE '$strSector%')
            AND (cab.programa LIKE '$strPrograma%' OR pro.nombre_subprograma LIKE '$strPrograma%') 
            AND (cab.subprograma LIKE '$strSubprograma%' OR pro.nombre_subprograma LIKE '$strSubprograma%') 
            AND cab.bpin LIKE '$strBpin%'
            GROUP BY cab.bpin,cab.seccion,cab.dependencia,cab.sector,cab.programa ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            WHERE cab.id LIKE '$intCodigo%' AND (cab.sector LIKE '$strSector%' OR se.nombre LIKE '$strSector%')
            AND (cab.programa LIKE '$strPrograma%' OR pro.nombre_subprograma LIKE '$strPrograma%') 
            AND (cab.subprograma LIKE '$strSubprograma%' OR pro.nombre_subprograma LIKE '$strSubprograma%') 
            AND cab.bpin LIKE '$strBpin%'
            GROUP BY cab.bpin,cab.seccion,cab.dependencia,cab.sector,cab.programa";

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
            $sql = "SELECT 
                cab.id,
                cab.bpin,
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
                cab.inscrito,
                cab.responsable,
                pro.nombre as nombre_programa,
                pro.nombre_subprograma,
                se.nombre as nombre_sector
            FROM 
                plan_banco_proyectos cab
            INNER JOIN 
                ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN 
                ccpetsectores se ON cab.sector = se.codigo
            WHERE 
                cab.id = $this->intConsecutivo";

            $request = $this->select($sql);
            if(!empty($request)){
                $version = getVersionFuentesCcpet();
                $strPrograma = $request['programa'];
                $strSubprograma = $request['subprograma'];
                $arrIndicadores = getIndicadores($strPrograma);
                $arrRubros = [];
                foreach ($arrIndicadores as &$indicador) {
                    $metas = $indicador['metas'];
                    $sql = "SELECT 
                        id as codigo, 
                        descripcion,
                        indicador 
                    FROM 
                        plan_banco_proyectos_det_actividades
                    WHERE 
                        banco_proyecto_id = '$this->intConsecutivo' AND 
                        indicador = '{$indicador['codigo']}'";

                    $arrActividades = $this->select_all($sql);

                    foreach ($metas as &$meta) {
                        $sql = "SELECT 
                            det.fuente as codigo,
                            f.nombre,
                            det.valor,
                            det.indicador,
                            det.meta,
                            det.medio_pago,
                            det.vigencia
                        FROM 
                            plan_banco_proyectos_det det
                        INNER JOIN 
                            ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                        WHERE 
                            det.banco_proyecto_id = '$this->intConsecutivo' AND 
                            f.version = $version AND 
                            det.indicador = '{$indicador['codigo']}' AND 
                            det.meta = '{$meta['codigo']}'";
                        
                        $arrFuentes = $this->select_all($sql);
                        $total = 0;
                        foreach ($arrFuentes as &$fuente) { 
                            $total+=$fuente['valor']; 
                            $fuente['valor_formato'] = formatNum($fuente['valor']);
                            array_push($arrRubros,[
                                "vigencia"=>$fuente["vigencia"],
                                "codigo"=>$fuente['codigo'],
                                "nombre"=>$fuente['nombre'],
                                "indicador"=>$indicador['codigo'],
                                "codigo_meta"=>$meta['codigo'],
                                "nombre_meta"=>$meta['nombre'],
                                "codigo_indicador"=>$indicador['codigo'],
                                "nombre_indicador"=>$indicador['nombre'],
                                "codigo_producto"=>$indicador['producto']['codigo'],
                                "nombre_producto"=>$indicador['producto']['nombre'],
                                "valor"=>$fuente['valor'],
                                "valor_formato"=>formatNum($fuente['valor']),
                                "medio_pago"=>$fuente['medio_pago']
                            ]);
                        }
                        $meta["vigencia"] = HelperVarios::setFecha(["formato"=>"Y"]);
                        $meta['fuentes'] = $arrFuentes;
                        $meta['valor_total'] = $total;
                    }
                    
                    $indicador['metas'] = $metas;
                    $indicador['actividad'] = "";
                    $indicador['actividades'] = $arrActividades;
                }
                
                $request['indicadores'] = $arrIndicadores;
                $request['rubros']= $arrRubros;
                $request["cuatrenio"] = HelperPlaneacion::getCuatrenio($arrIndicadores[0]["plan_id"]);
                unset($indicador);
            }
            return $request;
        }
    }
?>
