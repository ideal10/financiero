<?php
    class SolicitudProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intValor = floatval($this->arrData['total']);
            $intSolicita = strClean($this->arrData['solicita']);
            $strObjeto = strclean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_solicitud']);
            $strFechaVencimiento = strClean($this->arrData['fecha_vencimiento']);
            $sql = "INSERT INTO plan_solicitud_proyectos_cab(objeto,total,fecha_solicitud,fecha_vencimiento,solicita) VALUES(?,?,?,?,?)";
            $data = [ $strObjeto, $intValor, $strFecha, $strFechaVencimiento,$intSolicita];
            $this->intConsecutivo = $this->insert($sql,$data);
            $this->insertDatosDet();
            return $this->intConsecutivo;
        }

        private function insertDatosDet(){
            $arrDetalle = $this->arrData['detalle'];
            $this->delete("DELETE FROM plan_solicitud_proyectos_det WHERE solicitud_id = $this->intConsecutivo");
            $this->delete("DELETE FROM plan_solicitud_proyectos_det_actividades WHERE solicitud_id = $this->intConsecutivo");

            foreach ($arrDetalle as $det) {
                $idBpin = $det['id'];
                $indicadores = $det['indicadores_seleccionados'];
                foreach ($indicadores as $indicador) {
                    $codigo = $indicador['codigo'];
                    $metas = $indicador['metas_seleccionadas'];
                    $actividades = $indicador['actividades'];
                    $sector = substr($codigo,0,2);
                    $programa = substr($codigo,0,4);
                    $producto = substr($codigo,0,7);

                    foreach ($metas as $meta) {
                        $fuentes = $meta['fuentes_seleccionadas'];
                        foreach ($fuentes as $fuente) {
                            $sql = "INSERT INTO plan_solicitud_proyectos_det(solicitud_id,sector,programa,producto,indicador,meta,fuente,banco_proyecto_id,valor)
                            VALUES(?,?,?,?,?,?,?,?,?)";
                            $data = [
                                $this->intConsecutivo,
                                $sector,
                                $programa,
                                $producto,
                                $codigo,
                                $meta['codigo'],
                                $fuente['codigo'],
                                $idBpin,
                                $fuente['valor']
                            ];
                            $this->insert($sql,$data);
                        }
                    }

                    foreach ($actividades as $act) {
                        $sql = "INSERT INTO plan_solicitud_proyectos_det_actividades(solicitud_id,producto,indicador,banco_proyecto_id,descripcion) VALUES(?,?,?,?,?)";
                        $data = [$this->intConsecutivo,$producto,$codigo,$idBpin,$act['descripcion']];
                        $this->insert($sql,$data);
                    }
                }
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
            $strSector = strClean($this->arrData['sector']);
            $strPrograma = strClean($this->arrData['programa']);

            $sql = "UPDATE plan_solicitud_proyectos_cab SET pdt_id=?,objeto=?,total=?,fecha_solicitud=?,fecha_vencimiento=?,solicita=?,sector=?,programa=? 
            WHERE id = $this->intConsecutivo";

            $data = [ $intPdt, $strObjeto, $intValor, $strFecha, $strFechaVencimiento,$intSolicita,$strSector,$strPrograma];
            $request = $this->update($sql,$data);
            $this->insertDatosDet();
            return $request;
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
                WHERE solicitud_id = $this->intConsecutivo GROUP BY banco_proyecto_id";

                $proyectos = $this->select_all($sql);
                foreach ($proyectos as $proyecto) {
                    $arrProyecto = HelperPaginacion::bancoProyectos(1,1,"","","",$proyecto['banco_proyecto_id'])['data'][0];
                    $arrProyecto = [
                        "id"=>$arrProyecto['id'],
                        "bpin"=>$arrProyecto['bpin'],
                        "objeto"=>$arrProyecto['objeto'],
                        "indicadores_seleccionados"=>[],
                        "sector"=>["codigo"=>$arrProyecto['sector'],"nombre"=>$arrProyecto['nombre_sector']],
                        "programa"=>["codigo"=>$arrProyecto['programa'],"nombre"=>$arrProyecto['nombre_programa']],
                        "indicador"=>["proyecto_id"=>$arrProyecto['id'],"codigo"=>"","nombre"=>""],
                    ];

                    $sql = "SELECT * FROM plan_solicitud_proyectos_det 
                    WHERE solicitud_id = $this->intConsecutivo AND '$proyecto[banco_proyecto_id]' GROUP BY indicador";
                    $indicadores = $this->select_all($sql);
                    $arrIndicadores = [];
                    foreach ($indicadores as $indicador) {
                        $arrActividades = [];
                        $sqlActividades = "SELECT descripcion as actividad,indicador,banco_proyecto_id as proyecto_id 
                        FROM plan_banco_proyectos_det_actividades
                        WHERE banco_proyecto_id = '$proyecto[banco_proyecto_id]' AND indicador = '$indicador[indicador]'";
                        $actividades = $this->select_all($sqlActividades);

                        foreach ($actividades as $ac) { $arrActividades[] = $ac;}

                        $sql = "SELECT descripcion as actividad, indicador, banco_proyecto_id as proyecto_id 
                        FROM plan_solicitud_proyectos_det_actividades 
                        WHERE solicitud_id = $this->intConsecutivo AND indicador = '$indicador[indicador]' 
                        AND banco_proyecto_id = '$proyecto[banco_proyecto_id]'";
                        $actividades = $this->select_all($sql);

                        foreach ($actividades as $ac) { $arrActividades[] = $ac;}

                        $arrIndicador = HelperPaginacion::bancoProyectoIndicadores($proyecto['banco_proyecto_id'],1,1,$indicador['indicador'])['data'][0];
                        $arrIndicador = [
                            'proyecto_id'=>$proyecto['banco_proyecto_id'],
                            'codigo'=>$arrIndicador['codigo'],
                            'nombre'=>$arrIndicador['nombre'],
                            'unidad'=>$arrIndicador['unidad'],
                            'metas_seleccionadas'=>[],
                            'meta'=>['proyecto_id'=>$proyecto['banco_proyecto_id'],'codigo'=>"",'nombre'=>""],
                            'actividades'=>$arrActividades,
                            'actividad'=>"",
                        ];

                        $sql = "SELECT * FROM plan_solicitud_proyectos_det 
                        WHERE solicitud_id = $this->intConsecutivo AND banco_proyecto_id = '$proyecto[banco_proyecto_id]' 
                        AND indicador = '$indicador[indicador]' GROUP BY meta";

                        $metas = $this->select_all($sql);
                        $arrMetas = [];
                        foreach ($metas as $meta) {
                            $arrMeta = HelperPaginacion::bancoProyectoMetas($proyecto['banco_proyecto_id'],$indicador['indicador'],1,1,$meta['meta'])['data'][0];
                            $arrMeta = [
                                "indicador"=>$indicador['indicador'],
                                "proyecto_id"=>$proyecto['banco_proyecto_id'],
                                "codigo"=>$meta['meta'],
                                "nombre"=>$arrMeta['nombre'],
                                "fuentes_seleccionadas"=>[],
                                "fuente"=>["proyecto_id"=>$proyecto['banco_proyecto_id'],"codigo"=>"","nombre"=>"","valor"=>0,"valor_formato"=>0],
                            ];

                            $sql = "SELECT * FROM plan_solicitud_proyectos_det 
                            WHERE solicitud_id = $this->intConsecutivo AND banco_proyecto_id = '$proyecto[banco_proyecto_id]' 
                            AND indicador = '$indicador[indicador]' AND meta = '$meta[meta]'
                            GROUP BY fuente";
                            $fuentes = $this->select_all($sql);
                            $arrFuentes = [];

                            foreach ($fuentes as $fuente) {
                                $arrFuente = HelperPaginacion::bancoProyectoFuentes($proyecto['banco_proyecto_id'],$indicador['indicador'],$meta['meta'],1,1,$fuente['fuente'])['data'][0];
                                $arrFuente = [
                                    "indicador"=>$indicador['indicador'],
                                    "proyecto_id"=>$proyecto['banco_proyecto_id'],
                                    "codigo"=>$fuente['fuente'],
                                    "nombre"=>$arrFuente['nombre'],
                                    "valor"=>$fuente['valor'],
                                    "valor_formato"=>formatNum($fuente['valor'],2)
                                ];
                                $arrFuentes[] = $arrFuente;
                            }
                            $arrMeta['fuentes_seleccionadas'] = $arrFuentes;
                            $arrMetas[] = $arrMeta;
                        }
                        $arrIndicador['metas_seleccionadas'] = $arrMetas;
                        $arrIndicadores[] = $arrIndicador;
                    }
                    
                    $arrProyecto['indicadores_seleccionados'] = $arrIndicadores;
                    $arrDetalle[] = $arrProyecto;
                }
                $request['detalle'] = $arrDet;
            }
            return $request;
        }

        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE plan_solicitud_proyectos_cab SET estado=? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,["N"]);
            return $request;
        }
    }
?>
