<?php
    class CertificadoProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;
        private $intVigencia;

        public function __construct(){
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

                $sql = "INSERT INTO contrasolicitudproyecto(estado,fecha,val_actividad,apor_municipio,descripcion,solicitud_id,consecutivo,vigencia,observaciones)
                VALUES(?,?,?,?,?,?,?,?,?)";
                $data = [ 
                    "CE", 
                    $strFecha,
                    $intValor,
                    $intValor,
                    $strObjeto,
                    $intIdSolicitud,
                    getConsecutivoVigencia("contrasolicitudproyecto",'consecutivo'),
                    $intVigencia,
                    $strObjeto,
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
            $intValor = $this->arrData['total'];
            $strObjeto = $this->arrData['objeto'];
            $strFecha = $this->arrData['fecha_certificado'];
            $intVigencia = ($legacyDate = date_create($strFecha)) instanceof \DateTimeInterface ? date_format($legacyDate,"Y") : false;

            $sql = "SELECT * FROM contrasolicitudproyecto WHERE consecutivo != $id AND estado = 'CE' AND vigencia = $intVigencia";
            $request = $this->select($sql);

            $sql = "UPDATE  contrasolicitudproyecto SET estado=?,fecha=?,val_actividad=?,apor_municipio=?,descripcion=?,observaciones=?
            WHERE consecutivo = $id AND vigencia = $intVigencia";
            $data = [  "CE", $strFecha, $intValor, $intValor, $strObjeto,$strObjeto];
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
            AND cab.estado = 'S'
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_solicitud_proyectos_cab cab
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            WHERE cab.id LIKE '$intCodigo%' AND (ar.nombrearea LIKE '$strSearch%' OR cab.objeto LIKE '$strSearch%')
            AND cab.estado = 'S'
            ORDER BY cab.id DESC";

            $request = $this->select_all($sql);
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

        public function selectSolicitud(int $intConsecutivo){
            $vigencia = getVigenciaActual();

            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT cab.*,
            DATE_FORMAT(cab.fecha_solicitud,'%d/%m/%Y') as fecha_solicitud_formato,
            DATE_FORMAT(cab.fecha_vencimiento,'%d/%m/%Y') as fecha_vencimiento_formato,
            DATE_FORMAT(cab.fecha_solicitud,'%Y') as vigencia,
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
                        "total_programado"=>$arrProyecto['total_programado'],
                        "vigencia"=>$arrProyecto['vigencia']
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
                            GROUP BY fuente,medio_pago ORDER BY id";
                            $fuentes = $this->select_all($sql);
                            $arrFuentes = [];

                            foreach ($fuentes as $fuente) {
                                $arrFuente = HelperPaginacion::bancoProyectoFuentes($proyecto['banco_proyecto_id'],$indicador['indicador'],$meta['meta'],1,1,$fuente['fuente'])['data'][0];
                                $saldo = HelperPresupuesto::getEstadoRubro([
                                    "tipo_presupuesto" => 3,
                                    "bpin" => $arrProyecto['bpin'],
                                    "dependencia" => $arrProyecto['dependencia']['codigo'],
                                    "indicador"=>$indicador['indicador'],
                                    "vigencia" => $vigencia,
                                    "medio_pago"=>$fuente['medio_pago'],
                                    "vig_gasto"=>1,
                                    "fuente"=>$fuente['fuente'],
                                    "meta"=>$meta['meta'],
                                ])['saldo'];
                                
                                $arrFuente = [
                                    "indicador"=>$indicador['indicador'],
                                    "proyecto_id"=>$proyecto['banco_proyecto_id'],
                                    "codigo"=>$fuente['fuente'],
                                    "nombre"=>$arrFuente['nombre'],
                                    "valor"=>$fuente['valor'],
                                    "saldo"=>$saldo,
                                    "medio_pago"=>$fuente['medio_pago'],
                                ];
                                $totalFuente+=$fuente['valor'];
                                $totalProyecto +=$fuente['valor'];
                                $arrFuentes[] = $arrFuente;
                            }
                            $porcentaje = $this->selectPorcentajeCantidad($proyecto['banco_proyecto_id'],$indicador['indicador'],$totalFuente);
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

        private function selectPorcentajeCantidad($proyecto,$indicador,$totalFuente){
            $sql = "SELECT SUM(valor) as total FROM plan_banco_proyectos_det 
            WHERE banco_proyecto_id = $proyecto AND indicador = '$indicador'";
            $totalIndicador = $this->select($sql)['total'];
            $porcentaje = $totalIndicador == 0 ? 0 : $totalFuente/$totalIndicador;
            return $porcentaje;
        }
        
        public function selectBuscar($filtros){
            $intPaginas = $filtros["paginas"];
            $intPaginaNow = $filtros["pagina"];
            $intCodigo = $filtros["codigo"];
            $strBuscar = $filtros["buscar"];
            $strSector = $filtros["sector"];
            $strPrograma = $filtros["programa"];
            $strFechaInicial = $filtros["fecha_inicial"];
            $strFechaFinal = $filtros["fecha_final"];

            $vigencia = getVigenciaActual();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($intCodigo !=""){
                $intCodigo = " AND cab.codigo = $intCodigo";
            }

            if($strSector!= ""){
                $strSector = " AND det.sector = '$strSector'";
            }

            if($strPrograma != ""){
                $strPrograma = " AND det.programa = '$strPrograma'";
            }

            $sql = "SELECT 
            cab.codigo as id,
            cab.consecutivo,
            CASE 
                WHEN cab.observaciones = '' 
                THEN cab.descripcion
                ELSE cab.observaciones
            END as objeto,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            cab.estado,
            cab.vigencia,
            ar.nombrearea as responsable,
            sol.total,
            sol.id as solicitud
            FROM contrasolicitudproyecto cab
            INNER JOIN  plan_solicitud_proyectos_cab sol ON sol.id = cab.solicitud_id
            INNER JOIN plan_solicitud_proyectos_det det ON sol.id = det.solicitud_id
            LEFT JOIN planacareas ar ON ar.codarea = sol.solicita
            WHERE cab.vigencia = '$vigencia' $intCodigo $strSector $strPrograma 
            AND (cab.observaciones LIKE '$strBuscar%' OR cab.descripcion LIKE '$strBuscar%')
            AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            GROUP BY cab.codigo ORDER BY cab.consecutivo DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM contrasolicitudproyecto cab
            INNER JOIN  plan_solicitud_proyectos_cab sol ON sol.id = cab.solicitud_id
            INNER JOIN plan_solicitud_proyectos_det det ON sol.id = det.solicitud_id
            LEFT JOIN planacareas ar ON ar.codarea = sol.solicita
            WHERE cab.vigencia = '$vigencia' $intCodigo $strSector $strPrograma
            AND (cab.observaciones LIKE '$strBuscar%' OR cab.descripcion LIKE '$strBuscar%')
            AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            GROUP BY cab.codigo";

            $request = $this->select_all($sql);
            $totalRecords = count($this->select_all($sqlTotal));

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
            $vigencia = getVigenciaActual();
            $this->intConsecutivo = $intConsecutivo;

            $sql = "SELECT fecha,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha_formato,
            solicitud_id, 
            consecutivo, 
            vigencia,
            CASE 
                WHEN observaciones = '' 
                THEN descripcion
                ELSE observaciones
            END as objeto,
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
                            AND indicador = '$indicador[codigo]' 
                            AND periodo = $meta[periodo]
                            AND banco_proyecto_id = $proyecto[id]";
                            $cantidad = $this->select($sql)['cantidad'];
                            $meta['cantidad'] = $cantidad;
                        }
                        $indicador['metas_seleccionadas'] = $metas;
                    }
                    $proyecto['indicadores_seleccionados'] = $indicadores;
                }
                
                $arrSolicitud['detalle'] = $arrDetalle;
                $arrSolicitud['objeto'] = $request['objeto'];
                $arrSolicitud["vigencias_futuras"] = $this->selectVigenciasFuturas($request['solicitud_id']);
                $request['solicitud'] = $arrSolicitud;
            }
            return $request;
        }

        private function selectVigenciasFuturas($id){
            $sql = "SELECT * FROM plan_solicitud_proyectos_cab_vigencias_futuras WHERE solicitud_id = ?";
            $request = $this->select_all($sql,[$id]);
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
                    $metas = $indicador['metas_seleccionadas'];
                    foreach ($metas as $meta) {
                        $fuentes = $indicador['fuentes_seleccionadas'];
                        foreach ($fuentes as $fuente) {
                            $bpin = $det['bpin'];
                            $dependencia = $det['dependencia']['codigo'];
                            $codigoFuente = $fuente['codigo'];
                            $vigencia = $det['vigencia'];
                            $indicadorProducto = $fuente['indicador'];
                            $meta = $meta['codigo'];
                            $medioPago = $fuente['medio_pago'];
    
                            $sql = "SELECT *
                            FROM ccpetcdp_detalle 
                            WHERE bpim = '$bpin' AND fuente = '$codigoFuente' 
                            AND indicador_producto = '$indicador' AND vigencia = '$vigencia' 
                            AND codigo_vigenciag = '1' AND medio_pago = '$medioPago' 
                            AND tipo_mov = '201' AND seccion_presupuestal = '$dependencia' AND meta = '$meta'";
    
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
                if($flag){
                    break;
                }
            }

            if(!$flag){
                $sql = "UPDATE contrasolicitudproyecto SET estado=? WHERE consecutivo = $this->intConsecutivo AND vigencia = '$vigencia'";
                $return = $this->update($sql,["N"]);
                $this->update("UPDATE plan_solicitud_proyectos_cab SET estado = ? WHERE id = $intIdSolicitud",['S']);
            }
            return $return;
        }

        public function selectTempProyectos(){
            echo "inicio";
            $sql = "SELECT ban.*,pro.descripcion, pro.codigo,pro.solicitud_id
            FROM contrasolicitudproyecto pro
            INNER JOIN plan_banco_proyectos ban ON ban.bpin = pro.codproyecto";
            $proyectos = $this->select_all($sql);
            $arrData = [];
            foreach ($proyectos as $pro) {
                $sql = "SELECT me.codigo,me.producto,me.indicador,me.periodo,me.cantidad,ind.fuente,ind.valor 
                FROM plan_certificado_indicadores ind
                INNER JOIN plan_certificado_metas me ON me.codigo = ind.meta
                WHERE ind.cab_id = $pro[codigo] GROUP BY me.codigo,me.producto,me.indicador,ind.fuente";
                $metas = $this->select_all($sql);

                $sql = "SELECT ind.producto,ind.indicador,act.descripcion
                FROM plan_certificado_indicadores ind
                INNER JOIN plan_solicitud_proyectos_det_actividades act ON ind.producto = act.producto
                WHERE ind.cab_id = $pro[codigo] AND act.solicitud_id = $pro[solicitud_id]";
                $actividades = $this->select_all($sql);

                foreach ($metas as $met) {
                    $sql = "UPDATE plan_solicitud_proyectos_det SET indicador=?,meta=?,fuente=?,banco_proyecto_id=?
                    WHERE solicitud_id = $pro[solicitud_id] AND producto = '$met[producto]'";
                    $this->update($sql,[$met['indicador'],$met['codigo'],$met['fuente'],$pro['id']]);

                    $sql = "UPDATE plan_certificado_metas SET banco_proyecto_id=?
                    WHERE cab_id = $pro[codigo] AND producto = '$met[producto]' AND indicador = '$met[indicador]'
                    AND codigo = '$met[codigo]' AND periodo = $met[periodo]";
                    $this->update($sql,[$pro['id']]);
                }

                foreach ($actividades as $act) {
                    $sql = "UPDATE plan_solicitud_proyectos_det_actividades SET indicador=?,banco_proyecto_id=?
                    WHERE solicitud_id = $pro[solicitud_id] AND producto = '$act[producto]'";
                    $this->update($sql,[$act['indicador'],$pro['id']]);
                }

                $pro['detalle'] = $metas;
                $pro['actividades'] = $actividades;
                array_push($arrData,$pro);
            }
            echo "finalizado";
        }
    }
?>
