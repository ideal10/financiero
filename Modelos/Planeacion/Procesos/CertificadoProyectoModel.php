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
            $intValor = $this->arrData['total'];
            $strObjeto = $this->arrData['objeto'];
            $strFecha = $this->arrData['fecha_certificado'];
            $intVigencia = getVigenciaActual();

            $sql = "SELECT * FROM contrasolicitudproyecto WHERE solicitud_id = $intIdSolicitud AND estado = 'CE'";
            $request = $this->select($sql);
            $return = "";
            if(empty($request)){

                $sql = "INSERT INTO contrasolicitudproyecto(estado,fecha,val_actividad,apor_municipio,descripcion,solicitud_id,consecutivo,vigencia)
                VALUES(?,?,?,?,?,?,?,?)";
                $data = [ 
                    "CE", 
                    $strFecha,
                    $intValor,
                    $intValor,
                    $strObjeto,
                    $intIdSolicitud,
                    getConsecutivoVigencia("contrasolicitudproyecto",'consecutivo'),
                    $intVigencia,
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
            $this->delete("DELETE FROM plan_certificado_metas WHERE cab_id = $this->intConsecutivo");

            foreach ($arrDetalle as $det) {
                $indicadores = $det['indicadores_seleccionados'];
                foreach ($indicadores as $indicador) {
                    $metas = $indicador['metas_seleccionadas'];
                    $producto = substr($indicador['codigo'],0,7);
                    foreach ($metas as $meta) {
                        $sql = "INSERT INTO plan_certificado_metas(cab_id,codigo,producto,indicador,periodo,cantidad,banco_proyecto_id) VALUES(?,?,?,?,?,?,?)";
                        $data = [
                            $this->intConsecutivo,
                            $meta['codigo'],
                            $producto,
                            $indicador['codigo'],
                            $meta['periodo'],
                            $meta['cantidad'],
                            $meta['proyecto_id']
                        ];
                        $this->insert($sql,$data);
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

        public function selectSolicitudes($intPaginas,$intPaginaNow,$intCodigo,$strSearch){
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

        public function selectSolicitud(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT cab.*,
            DATE_FORMAT(cab.fecha_solicitud,'%d/%m/%Y') as fecha_solicitud_formato,
            DATE_FORMAT(cab.fecha_vencimiento,'%d/%m/%Y') as fecha_vencimiento_formato,
            ar.nombrearea as nombre_solicita
            FROM plan_solicitud_proyectos_cab cab
            INNER JOIN planacareas ar ON cab.solicita = ar.codarea
            WHERE cab.id = $this->intConsecutivo";
            $request = $this->select($sql);
            $arrDetalle = [];
            if(!empty($request)){
                $sql = "SELECT * FROM plan_solicitud_proyectos_det 
                WHERE solicitud_id = $this->intConsecutivo GROUP BY banco_proyecto_id ORDER BY id";

                $proyectos = $this->select_all($sql);
                foreach ($proyectos as $proyecto) {
                    $totalProyecto = 0;
                    $arrProyecto = HelperPaginacion::bancoProyectos(1,1,"","","",$proyecto['banco_proyecto_id'])['data'][0];
                    $arrProyecto = [
                        "id"=>$arrProyecto['id'],
                        "bpin"=>$arrProyecto['bpin'],
                        "objeto"=>$arrProyecto['objeto'],
                        "dependencia"=>["codigo"=>$arrProyecto['dependencia'],"nombre"=>$arrProyecto['nombre_dependencia']],
                        "indicadores_seleccionados"=>[],
                        "sector"=>["codigo"=>$arrProyecto['sector'],"nombre"=>$arrProyecto['nombre_sector']],
                        "programa"=>["codigo"=>$arrProyecto['programa'],"nombre"=>$arrProyecto['nombre_programa']],
                        "total_programado"=>$arrProyecto['total_programado']
                    ];

                    $sql = "SELECT * FROM plan_solicitud_proyectos_det 
                    WHERE solicitud_id = $this->intConsecutivo AND banco_proyecto_id = '$proyecto[banco_proyecto_id]' GROUP BY indicador ORDER BY id";
                    $indicadores = $this->select_all($sql);
                    $arrIndicadores = [];
                    foreach ($indicadores as $indicador) {
                        $arrActividades = [];
                        $sql = "SELECT descripcion, indicador, banco_proyecto_id as proyecto_id 
                        FROM plan_solicitud_proyectos_det_actividades 
                        WHERE solicitud_id = $this->intConsecutivo AND indicador = '$indicador[indicador]' 
                        AND banco_proyecto_id = '$proyecto[banco_proyecto_id]' ORDER BY id";
                        $actividades = $this->select_all($sql);
                        foreach ($actividades as $ac) { $arrActividades[] = $ac;}

                        $arrIndicador = HelperPaginacion::bancoProyectoIndicadores($proyecto['banco_proyecto_id'],1,1,$indicador['indicador'])['data'][0];
                        $arrIndicador = [
                            'proyecto_id'=>$proyecto['banco_proyecto_id'],
                            'codigo'=>$arrIndicador['codigo'],
                            'nombre'=>$arrIndicador['nombre'],
                            'unidad'=>$arrIndicador['unidad_medida'],
                            'metas_seleccionadas'=>[],
                            'actividades'=>$arrActividades,
                        ];

                        $sql = "SELECT * FROM plan_solicitud_proyectos_det 
                        WHERE solicitud_id = $this->intConsecutivo AND banco_proyecto_id = '$proyecto[banco_proyecto_id]' 
                        AND indicador = '$indicador[indicador]' GROUP BY meta ORDER BY id";

                        $metas = $this->select_all($sql);
                        $arrMetas = [];
                        foreach ($metas as $meta) {
                            $totalFuente = 0;
                            $arrMeta = HelperPaginacion::bancoProyectoMetas($proyecto['banco_proyecto_id'],$indicador['indicador'],1,1,$meta['meta'])['data'][0];
                            $arrMeta = [
                                "indicador"=>$indicador['indicador'],
                                "proyecto_id"=>$proyecto['banco_proyecto_id'],
                                "codigo"=>$meta['meta'],
                                "nombre"=>$arrMeta['nombre'],
                                "cantidad_programada"=>$arrMeta['cantidad_programada'],
                                "periodo"=>$arrMeta['periodo'],
                                "cantidad"=>0,
                                "fuentes_seleccionadas"=>[],
                            ];

                            $sql = "SELECT * FROM plan_solicitud_proyectos_det 
                            WHERE solicitud_id = $this->intConsecutivo AND banco_proyecto_id = '$proyecto[banco_proyecto_id]' 
                            AND indicador = '$indicador[indicador]' AND meta = '$meta[meta]'
                            GROUP BY fuente ORDER BY id";
                            $fuentes = $this->select_all($sql);
                            $arrFuentes = [];

                            foreach ($fuentes as $fuente) {
                                $arrFuente = HelperPaginacion::bancoProyectoFuentes($proyecto['banco_proyecto_id'],$indicador['indicador'],$meta['meta'],1,1,$fuente['fuente'])['data'][0];
                                $saldo = HelperPresupuesto::getEstadoRubro([
                                    "tipo_presupuesto" => 3,
                                    "bpin" => $arrProyecto['bpin'],
                                    "dependencia" => $arrProyecto['dependencia']['codigo'],
                                    "indicador"=>$indicador['indicador'],
                                    "vigencia" => getVigenciaActual(),
                                    "medio_pago"=>"CSF",
                                    "vig_gasto"=>1,
                                    "fuente"=>$fuente['fuente'],
                                    "meta"=>$meta['meta']
                                ])['saldo'];
                                
                                $arrFuente = [
                                    "indicador"=>$indicador['indicador'],
                                    "proyecto_id"=>$proyecto['banco_proyecto_id'],
                                    "codigo"=>$fuente['fuente'],
                                    "nombre"=>$arrFuente['nombre'],
                                    "valor"=>$fuente['valor'],
                                    "saldo"=>$saldo
                                ];
                                $totalFuente+=$fuente['valor'];
                                $totalProyecto +=$fuente['valor'];
                                $arrFuentes[] = $arrFuente;
                            }
                            $porcentaje = $totalFuente/$arrProyecto['total_programado'];
                            $arrMeta['cantidad'] = round($porcentaje*$arrMeta['cantidad_programada'],2);
                            $arrMeta['fuentes_seleccionadas'] = $arrFuentes;
                            $arrMeta['total_fuentes'] = $totalFuente;
                            $arrMetas[] = $arrMeta;
                        }
                        $arrIndicador['metas_seleccionadas'] = $arrMetas;
                        $arrIndicadores[] = $arrIndicador;
                    }
                    
                    $arrProyecto['indicadores_seleccionados'] = $arrIndicadores;
                    $arrProyecto['total_proyecto'] = $totalProyecto;
                    $arrDetalle[] = $arrProyecto;
                }
                $request['detalle'] = $arrDetalle;
            }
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
            consecutivo, 
            vigencia,
            descripcion as objeto,
            estado,
            codigo
            FROM contrasolicitudproyecto 
            WHERE consecutivo = $this->intConsecutivo AND vigencia = '$vigencia'";

            $request = $this->select($sql);
            if(!empty($request)){
                $intCodigo = $request['codigo'];
                $arrSolicitud = $this->selectSolicitud($request['solicitud_id']);
                $arrDetalle = $arrSolicitud['detalle'];
                foreach ($arrDetalle as &$proyecto) {
                    $indicadores = $proyecto['indicadores_seleccionados'];
                    foreach ($indicadores as &$indicador) {
                        $metas = $indicador['metas_seleccionadas'];
                        foreach ($metas as &$meta) {
                            $sql = "SELECT cantidad 
                            FROM plan_certificado_metas
                            WHERE codigo = '$meta[codigo]' 
                            AND cab_id = $intCodigo 
                            AND indicador = '$indicador[indicador]' 
                            AND periodo = $meta[periodo]
                            AND banco_proyecto_id = $proyecto[proyecto_id]";
                            $cantidad = $this->select($sql)['cantidad'];
                            $meta['cantidad'] = $cantidad;
                        }
                        $indicador['metas_seleccionadas'] = $metas;
                    }
                    $proyecto['indicadores_seleccionados'] = $indicadores;
                }
                
                $arrSolicitud['detalle'] = $arrDetalle;
                $arrSolicitud['objeto_certificado'] = $request['objeto'];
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
    }
?>
