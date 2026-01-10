<?php
    class CertificadoProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;
        private $intVigencia;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intIdSolicitud = $this->arrData['id'];
            $intPdt = $this->arrData['pdt_id'];
            $intValor = $this->arrData['total'];
            $arrProyecto = $this->arrData['proyecto'];
            $strObservaciones = $this->arrData['objeto'];
            $strObjeto = $arrProyecto['objeto'];
            $strBpin = $arrProyecto['bpin'];
            $strSeccion = $arrProyecto['seccion'];
            $strDependencia = $arrProyecto['dependencia'];
            $intVigencia = $arrProyecto['vigencia'];
            $strFecha = $this->arrData['fecha_certificado'];

            $sql = "SELECT * FROM contrasolicitudproyecto WHERE solicitud_id = $intIdSolicitud AND estado = 'CE' AND vigencia = $intVigencia";
            $request = $this->select($sql);
            $return = "";
            if(empty($request)){

                $sql = "INSERT INTO contrasolicitudproyecto(codsolicitud,codproyecto,vigencia,estado,
                fecha,val_actividad,apor_municipio,observaciones,descripcion,solicitud_id,pdt_id,consecutivo,seccion,dependencia)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $data = [ 
                    $strBpin, 
                    $strBpin, 
                    $intVigencia, 
                    "CE", 
                    $strFecha,
                    $intValor,
                    $intValor,
                    $strObservaciones,
                    $strObjeto,
                    $intIdSolicitud,
                    $intPdt,
                    getConsecutivoVigencia("contrasolicitudproyecto",'consecutivo'),
                    $strSeccion,
                    $strDependencia
                ];

                $this->intConsecutivo = $this->insert($sql,$data);
                $this->insertDatosDet();
                $this->update("UPDATE plan_solicitud_proyectos_cab SET estado = ? WHERE id = $intIdSolicitud",['A']);
                $return =  $this->intConsecutivo;
            }else{
                $return = "existe";
            }

            return $return;
        }

        private function insertDatosDet(){
            $arrDetalle = $this->arrData['detalle'];
            $this->delete("DELETE FROM plan_certificado_indicadores WHERE cab_id = $this->intConsecutivo");
            $this->delete("DELETE FROM plan_certificado_metas WHERE cab_id = $this->intConsecutivo");

            foreach ($arrDetalle as $det) {
                $indicadores = $det['indicadores_seleccionados'];
                foreach ($indicadores as $indicador) {
                    $metas = $indicador['metas_seleccionadas'];
                    foreach ($metas as $meta) {
                        $sql = "INSERT INTO plan_certificado_metas(cab_id,codigo,producto,indicador,periodo,cantidad) VALUES(?,?,?,?,?,?)";
                        $data = [
                            $this->intConsecutivo,
                            $meta['codigo'],
                            $det['codigo_producto'],
                            $indicador['codigo'],
                            $meta['periodo'],
                            $meta['cantidad']
                        ];

                        $this->insert($sql,$data);
                        $fuentes = $meta['fuentes_seleccionadas'];
                        foreach ($fuentes as $fuente) {
                            $sql = "INSERT INTO plan_certificado_indicadores(cab_id,producto,indicador,fuente,valor,meta) VALUES(?,?,?,?,?,?)";
                            $data = [
                                $this->intConsecutivo,
                                $det['codigo_producto'],
                                $indicador['codigo'],
                                $fuente['codigo'],
                                $fuente['valor'],
                                $meta['codigo']
                            ];
                            $this->insert($sql,$data);
                        }
                        
                    }
                }
            }
        }

        public function updateDatos($id,$arrData){
            $this->arrData = $arrData;
            $intIdSolicitud = $this->arrData['id'];
            $intPdt = $this->arrData['pdt_id'];
            $intValor = $this->arrData['total'];
            $strObservaciones = $this->arrData['objeto'];
            $strObjeto = $this->arrData['proyecto']['objeto'];
            $strBpin = $this->arrData['proyecto']['bpin'];
            $intVigencia = $this->arrData['proyecto']['vigencia'];
            $strFecha = $this->arrData['fecha_certificado'];

            $sql = "SELECT * FROM contrasolicitudproyecto WHERE consecutivo != $id AND estado = 'CE' AND vigencia = $intVigencia";

            $request = $this->select($sql);
            $sql = "UPDATE  contrasolicitudproyecto SET codsolicitud=?,codproyecto=?,vigencia=?,estado=?,
            fecha=?,val_actividad=?,apor_municipio=?,observaciones=?,descripcion=?,solicitud_id=?,pdt_id=?
            WHERE consecutivo = $id AND vigencia = $intVigencia";
            $data = [ 
                $strBpin, 
                $strBpin, 
                $intVigencia, 
                "CE", 
                $strFecha,
                $intValor,
                $intValor,
                $strObservaciones,
                $strObjeto,
                $intIdSolicitud,
                $intPdt
            ];
            $request = $this->update($sql,$data);
            return $request;
        }

        public function selectSolicitudes($intPaginas,$intPaginaNow,$intCodigo,$strSearch,$intPdt="",$strSector="",$strPrograma=""){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($intCodigo != ""){
                $intCodigo =" AND cab.id = '$intCodigo'";
            }

            if($intPdt != ""){
                $intPdt =" AND cab.pdt_id = '$intPdt'";
            }

            if($strSector!=""){
                $strSector = " AND cab.sector = '$strSector'";
            }

            if($strPrograma!=""){
                $strPrograma = " AND cab.programa = '$strPrograma'";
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
            WHERE (ar.nombrearea LIKE '$strSearch%' OR cab.objeto LIKE '$strSearch%')
            AND cab.estado = 'S' $intCodigo $intPdt $strPrograma $strSector
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_solicitud_proyectos_cab cab
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            WHERE (ar.nombrearea LIKE '$strSearch%' OR cab.objeto LIKE '$strSearch%')
            AND cab.estado = 'S' $intCodigo $intPdt
            ORDER BY cab.id DESC";

            $vigencia = getVigenciaActual();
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
                    cab.dependencia,
                    sec.nombre as nombre_seccion,
                    dep.nombre as nombre_dependencia,
                    ins.vigencia
                    FROM plan_banco_proyectos_det det
                    INNER JOIN plan_banco_proyectos cab ON cab.id = det.banco_proyecto_id
                    INNER JOIN plan_inscripcion_proyectos ins ON ins.banco_proyecto_id = cab.id
                    INNER JOIN ccpetproductos pro ON pro.codigo_indicador = det.indicador
                    LEFT JOIN pptouniejecu sec ON sec.id_cc = cab.seccion
                    LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia AND YEAR(cab.fecha_registro) = dep.vigencia
                    WHERE cab.pdt_id = $pdt AND SUBSTR(det.indicador,1,7) = '$producto' AND ins.estado = 'S' AND ins.vigencia = $vigencia
                    GROUP BY det.indicador,cab.bpin,cab.seccion,cab.dependencia";

                    $arrIndicadores = $this->select_all($sql);
                    $arrProyectos = $this->getProyectosRelacionados($arrProyectos,$arrIndicadores);

                    foreach ($arrIndicadores as &$indicador) {
                        $idProyecto = $indicador['id'];
                        $sqlMetas = "SELECT met.codigo,met.nombre,met.cuatrenio,met.indicador
                        FROM plan_indicativo_cab cab
                        INNER JOIN  plan_indicativo_det_metas met ON met.plan_id = cab.id
                        WHERE cab.sector = '$sector' AND cab.programa = '$programa' AND cab.pdt_id = $pdt 
                        AND cab.estado = 'S' AND met.indicador='{$indicador['codigo']}'";

                        $sqlActividades = "SELECT det.descripcion 
                        FROM plan_banco_proyectos_det_actividades det
                        WHERE det.banco_proyecto_id = '$idProyecto' AND det.indicador = '{$indicador['codigo']}'";

                        $arrMetas = $this->select_all($sqlMetas);
                        $arrMetas = $this->getMetasVigentes($arrMetas,$indicador,$idProyecto,$version);
                        
                        $indicador['actividades'] = $this->select_all($sqlActividades);
                        $indicador['metas'] = $arrMetas;
                        $indicador['metas_seleccionadas'] = [];
                        $indicador['valor_producto'] = $det['valor'];
                    }

                    $sql = "SELECT * FROM plan_solicitud_proyectos_det_actividades 
                    WHERE solicitud_id = $id AND producto = '$producto'";

                    $det['actividades'] = $this->select_all($sql);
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

        public function selectSolicitud($intSolicitud){
            $vigencia = getVigenciaActual();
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
            cab.programa,
            pdt.nombre_pdt as nombre_plan,
            CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo
            FROM plan_solicitud_proyectos_cab cab
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            WHERE cab.id = $intSolicitud";

            $request = $this->select($sql);
            $sector = $request['sector'];
            $programa = $request['programa'];
            $pdt = $request['pdt_id'];
            $id = $request['id'];


            $sql = "SELECT li.nombre,li.id
            FROM plan_indicativo_det_lineas cab 
            INNER JOIN plan_indicativo_cab ind ON cab.plan_id = ind.id
            INNER JOIN plan_eje_estrategico li ON cab.linea_id = li.id
            WHERE ind.sector = '$sector' AND ind.programa = '$programa' AND ind.estado = 'S'";
            $lineas = $this->select_all($sql);
            $arrLineas = [];
            foreach ($lineas as &$linea) {
                array_push($arrLineas,$linea['id']."-".$linea['nombre']);
            }

            $request['lineas'] = implode(",",$arrLineas);

            $sql = "SELECT 
            det.producto as codigo_producto,
            ind.producto as nombre_producto,
            det.valor,
            det.sector,
            det.programa
            FROM plan_solicitud_proyectos_det det 
            INNER JOIN ccpetproductos ind ON det.producto = ind.cod_producto
            WHERE det.solicitud_id = $id GROUP BY det.producto";

            $version = getVersionFuentesCcpet();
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
                cab.dependencia,
                ar.nombrearea as responsable,
                sec.nombre as nombre_seccion,
                dep.nombre as nombre_dependencia,
                DATE_FORMAT(ins.fecha,'%Y') as vigencia
                FROM plan_banco_proyectos_det det
                INNER JOIN plan_banco_proyectos cab ON cab.id = det.banco_proyecto_id
                LEFT JOIN planacareas ar ON ar.codarea = cab.responsable
                INNER JOIN plan_inscripcion_proyectos ins ON ins.banco_proyecto_id = cab.id
                INNER JOIN ccpetproductos pro ON pro.codigo_indicador = det.indicador
                LEFT JOIN pptouniejecu sec ON sec.id_cc = cab.seccion
                LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia AND YEAR(cab.fecha_registro) = dep.vigencia
                WHERE cab.pdt_id = $pdt AND SUBSTR(det.indicador,1,7) = '$producto' AND ins.estado = 'S' AND ins.vigencia = $vigencia
                GROUP BY det.indicador,cab.bpin,cab.seccion,cab.dependencia";

                $arrIndicadores = $this->select_all($sql);
                $arrProyectos = $this->getProyectosRelacionados($arrProyectos,$arrIndicadores);

                foreach ($arrIndicadores as &$indicador) {

                    $idProyecto = $indicador['id'];
                    $sqlMetas = "SELECT met.codigo,met.nombre,met.cuatrenio,met.indicador
                    FROM plan_indicativo_cab cab
                    INNER JOIN  plan_indicativo_det_metas met ON met.plan_id = cab.id
                    WHERE cab.sector = '$sector' AND cab.programa = '$programa' AND cab.pdt_id = $pdt 
                    AND cab.estado = 'S' AND met.indicador='{$indicador['codigo']}'";

                    $sqlActividades = "SELECT det.descripcion 
                    FROM plan_banco_proyectos_det_actividades det
                    WHERE det.banco_proyecto_id = '$idProyecto' AND det.indicador = '{$indicador['codigo']}'";

                    $arrMetas = $this->select_all($sqlMetas);
                    $arrMetas = $this->getMetasVigentes($arrMetas,$indicador,$idProyecto,$version);
                    
                    $indicador['actividades'] = $this->select_all($sqlActividades);
                    $indicador['metas'] = $arrMetas;
                    $indicador['metas_seleccionadas'] = [];
                }

                $sql = "SELECT * FROM plan_solicitud_proyectos_det_actividades 
                WHERE solicitud_id = $id AND producto = '$producto'";

                $det['actividades'] = $this->select_all($sql);
                $det['valor_total'] = 0;
                $det['indicadores'] = $arrIndicadores;
                $det['indicadores_seleccionados'] = [];
                $det['indicador'] = ["codigo"=>"","nombre"=>"","unidad"=>"","cantidad"=>0,"codigo_fuente"=>"","nombre_fuente"=>"","bpin"=>"","fuentes"=>[]];
                $det['fuente'] = ["codigo"=>"","nombre"=>"","valor"=>0];
                $det['vigencia'] = $this->intVigencia;
            }

            $request['proyectos'] = $arrProyectos;
            $request['proyecto'] = ['id'=>"",'bpin'=>"",'nombre'=>""];
            $request['detalle'] = $arrDetalle;
            return $request;
        }
        
        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSector="",$strPrograma="",$strBuscar){
            $vigencia = getVigenciaActual();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($strSector!=""){
                $strSector = " AND sol.sector = '$strSector'";
            }

            if($strPrograma!=""){
                $strPrograma = " AND sol.programa = '$strPrograma'";
            }

            if($intCodigo !=""){
                $intCodigo = " AND cab.codigo = $intCodigo";
            }

            $sql = "SELECT 
            cab.codigo as id,
            cab.consecutivo,
            cab.observaciones as objeto,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            cab.estado,
            cab.codproyecto as bpin,
            cab.descripcion as nombre_proyecto,
            cab.vigencia,
            ar.nombrearea as responsable,
            sol.total,
            se.nombre as nombre_sector,
            pro.nombre as nombre_programa,
            sol.pdt_id,
            sol.id as solicitud,
            sol.sector,
            sol.programa
            FROM contrasolicitudproyecto cab
            INNER JOIN  plan_solicitud_proyectos_cab sol ON sol.id = cab.solicitud_id
            LEFT JOIN planacareas ar ON ar.codarea = sol.solicita
            INNER JOIN ccpetsectores se ON sol.sector = se.codigo
            INNER JOIN ccpetprogramas pro ON sol.programa = pro.codigo
            WHERE cab.codproyecto LIKE '$strBuscar%' AND cab.vigencia = '$vigencia' $intCodigo $strPrograma $strSector
            ORDER BY cab.consecutivo DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM contrasolicitudproyecto cab
            INNER JOIN  plan_solicitud_proyectos_cab sol ON sol.id = cab.solicitud_id
            LEFT JOIN planacareas ar ON ar.codarea = sol.solicita
            INNER JOIN ccpetsectores se ON sol.sector = se.codigo
            INNER JOIN ccpetprogramas pro ON sol.programa = pro.codigo
            WHERE cab.codproyecto LIKE '$strBuscar%' AND cab.vigencia = '$vigencia' $intCodigo $strPrograma $strSector";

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
            $vigencia = getVigenciaActual();
            $this->intConsecutivo = $intConsecutivo;

            $sql = "SELECT fecha,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha_formato,
            solicitud_id, 
            pdt_id,
            consecutivo, 
            codproyecto as bpin,
            vigencia,
            observaciones as objeto,
            estado,
            seccion,
            dependencia,
            codigo
            FROM contrasolicitudproyecto 
            WHERE consecutivo = $this->intConsecutivo AND vigencia = '$vigencia'";

            $request = $this->select($sql);
            if(!empty($request)){
                
                $strBpin = $request['bpin'];
                $strDependencia = $request['dependencia'];
                $strSeccion = $request['seccion'];
                $intVigencia = $request['vigencia'];
                $intId = $request['codigo'];
                $arrIndicadoresSeleccionados = $this->select_all("SELECT * FROM plan_certificado_indicadores WHERE cab_id = $intId");
                $arrColumnIndicadores = array_flip(array_column($arrIndicadoresSeleccionados,"indicador"));
                $arrColumnMetas = array_flip(array_column($arrIndicadoresSeleccionados,"meta"));

                $arrMetasVigentes = $this->select_all("SELECT * FROM plan_certificado_metas WHERE cab_id = $intId");

                $arrSolicitud = $this->selectSolicitud($request['solicitud_id']);
                $arrSolicitud['proyecto'] = array_values(array_filter($arrSolicitud['proyectos'],function($e)use($strDependencia,$strSeccion,$strBpin,$intVigencia){
                    return $e['bpin'] == $strBpin && $intVigencia == $e['vigencia'] && $e['seccion']==$strSeccion && $e['dependencia'] == $strDependencia;
                }))[0];

                $arrDetalle = $arrSolicitud['detalle'];
                foreach ($arrDetalle as &$producto) {
                    $indicadores = $producto['indicadores'];
                    $arrIndicadores = [];

                    foreach ($indicadores as $indicador) {
                        $metas = $indicador['metas'];
                        $arrMetas = [];
                        if(isset($arrColumnIndicadores[$indicador['codigo']]) && $indicador['seccion'] == $strSeccion 
                        && $indicador['dependencia']==$strDependencia && $indicador['bpin'] == $strBpin){
                            foreach ($metas as $meta) {
                                $fuentes = $meta['fuentes'];
                                if(isset($arrColumnMetas[$meta['codigo']])){
                                    $arrFuentes = [];
                                    $totalFuentes = 0;
                                    foreach ($fuentes as &$fuente) {
                                        $fuenteSeleccionada = array_values(array_filter($arrIndicadoresSeleccionados,function($e) use($indicador,$fuente,$meta){
                                            return $fuente['codigo'] == $e['fuente'] && $indicador['codigo'] == $e['indicador'] && $meta['codigo'] == $e['meta'];
                                        }));
            
                                        if(!empty($fuenteSeleccionada)){
                                            $fuenteSeleccionada = $fuenteSeleccionada[0];
                                            $fuente['valor_programado'] = $fuente['valor'];
                                            $fuente['valor'] = $fuenteSeleccionada['valor'];
                                            $fuente['bpin'] = $arrSolicitud['proyecto']['bpin'];
                                            $fuente['dependencia'] = $indicador['dependencia'];
                                            $totalFuentes+=$fuente['valor'];
                                            array_push($arrFuentes,$fuente);
                                        }
                                    }
    
        
                                    $metaSeleccionada = array_values(array_filter($arrMetasVigentes,function($e) use($indicador,$meta){
                                        return $meta['codigo']== $e['codigo']  && $meta['periodo'] == $e['periodo']
                                        && $indicador['codigo'] == $e['indicador'];
                                    }));
        
                                    if(!empty($metaSeleccionada)){
                                        $meta['cantidad'] = $metaSeleccionada[0]['cantidad'];
                                        $meta['fuentes_seleccionadas'] = $arrFuentes;
                                        $meta['total_fuentes'] = $totalFuentes;
                                        array_push($arrMetas,$meta);
                                    }
                                }
                            }
                            $indicador['metas_seleccionadas'] = $arrMetas;
                            array_push($arrIndicadores,$indicador);
                        }
                    }
                    $producto['indicadores_seleccionados'] = $arrIndicadores;
                }
                $arrSolicitud['detalle'] = $arrDetalle;
                $arrSolicitud['objeto'] = $request['objeto'];
                $request['solicitud'] = $arrSolicitud;
            }
            return $request;
        }

        public function deleteDatos(int $intConsecutivo,$arrData){
            $this->intConsecutivo = $intConsecutivo;
            $vigencia = getVigenciaActual();
            $arrProyecto = $arrData['solicitud']['proyecto'];
            $intIdSolicitud = $arrData['solicitud']['id'];
            $arrDetalle = $arrData['solicitud']['detalle'];
            $flag = false;
            $return ="";

            foreach ($arrDetalle as $det) {
                $indicadores = $det['indicadores_seleccionados'];
                foreach ($indicadores as $indicador) {
                    $fuentes = $indicador['fuentes_seleccionadas'];
                    foreach ($fuentes as $fuente) {
                        $bpin = $fuente['bpin'];
                        $codigoFuente = $fuente['codigo'];
                        $dependencia = $fuente['dependencia'];
                        $vigencia = $arrProyecto['vigencia'];
                        $indicadorProducto = $fuente['indicador'];

                        $sql = "SELECT *
                        FROM ccpetcdp_detalle 
                        WHERE bpim = '$bpin' AND fuente = '$codigoFuente' 
                        AND indicador_producto = '$indicador' AND vigencia = '$vigencia' 
                        AND codigo_vigenciag LIKE '1' AND medio_pago = 'CSF' 
                        AND tipo_mov = '201' AND seccion_presupuestal LIKE '$dependencia'";

                        $request = $this->select($sql);
                        if(!empty($request)){
                            $flag = true;
                            $return ="existe";
                            break;
                        }
                    }
                    if($flag){
                        break;
                    }
                }

                if($flag){
                    break;
                }
            }

            if(!$flag){
                $sql = "UPDATE contrasolicitudproyecto SET estado=? WHERE consecutivo = $this->intConsecutivo AND vigencia = '$vigencia'";
                $return = $this->update($sql,["N"]);
                if($return > 0){
                    $this->update("UPDATE plan_solicitud_proyectos_cab SET estado = ? WHERE id = $intIdSolicitud",['S']);
                }
            }
            return $return;
        }

        private function getMetasVigentes($data,$indicador,$idProyecto,$version){
            $arrMetas = [];
            $vigencia = $indicador['vigencia'];

            foreach ($data as $e) {
                $cuatrenio = json_decode($e['cuatrenio'],true);
                foreach ($cuatrenio as $periodo) {
                    if($periodo['periodo'] == $vigencia){
                        $sqlFuentes = "SELECT det.fuente as codigo,f.nombre,det.valor,det.indicador,det.meta 
                        FROM plan_banco_proyectos_det det
                        INNER JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                        WHERE det.banco_proyecto_id = '$idProyecto' AND f.version = $version 
                        AND det.indicador = '{$indicador['codigo']}' AND det.meta = '{$e['codigo']}'";

                        array_push($arrMetas,[
                            "codigo"=>$e['codigo'],
                            "nombre"=>$e['nombre'],
                            "periodo"=>$periodo['periodo'],
                            "cantidad_programada"=>$periodo['cantidad'],
                            "cantidad"=>$periodo['cantidad'],
                            "observaciones"=>$periodo['observaciones'],
                            "indicador"=>$e['indicador'],
                            "fuentes"=> $this->select_all($sqlFuentes),
                            "fuentes_seleccionadas"=>[]
                        ]);
                        break;
                    }
                }
            }
            return $arrMetas;
        }

        private function getProyectosRelacionados($proyectos,$data){
            foreach ($data as $e) {
                $proyecto = array_filter($proyectos,function($pro) use($e){
                    return $e['bpin'] == $pro['bpin'] && $e['dependencia'] == $pro['dependencia']
                    && $e['seccion'] == $pro['seccion'];
                });

                if(empty($proyecto)){
                    $arrEstadoPtto = getPttoEstadoRubro([
                        "tipo_presupuesto" => 3,
                        "bpin" => $e['bpin'],
                        "dependencia" => $e['dependencia'],
                        "vigencia" => $e['vigencia'],
                        "medio_pago"=>"CSF"
                    ]);
    
                    $sql = "SELECT sum(valor) as total FROM plan_banco_proyectos_det WHERE banco_proyecto_id = {$e['id']}";
                    $totalProgramado = $this->select($sql)['total'];
    
                    array_push($proyectos,[
                        "id"=>$e['id'],
                        "bpin"=>$e['bpin'],
                        "objeto"=>$e['objeto'],
                        "seccion"=>$e['seccion'],
                        "dependencia"=>$e['dependencia'],
                        "nombre_seccion"=>$e['nombre_seccion'],
                        "nombre_dependencia"=>$e['nombre_dependencia'],
                        "saldo"=>$arrEstadoPtto['saldo'],
                        "vigencia" => $e['vigencia'],
                        "total_programado" =>$totalProgramado,
                        "responsable"=>$e['responsable']
                    ]);
                }
            }
            return $proyectos;
        }

    }
?>
