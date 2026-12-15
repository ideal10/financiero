<?php
    class SolicitudProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;

        public function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intValor = floatval($this->arrData['total']);
            $intSolicita = strClean($this->arrData['solicita']);
            $strObjeto = strclean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_solicitud']);
            $strFechaVencimiento = strClean($this->arrData['fecha_vencimiento']);
            $sql = "INSERT INTO plan_solicitud_proyectos_cab(
                objeto,
                total,
                fecha_solicitud,
                fecha_vencimiento,
                solicita
            ) VALUES(?,?,?,?,?)";

            $data = [ 
                $strObjeto, 
                $intValor, 
                $strFecha, 
                $strFechaVencimiento,
                $intSolicita
            ];
            
            $this->intConsecutivo = $this->insert($sql,$data);
            $this->insertDatosDet();
            $this->insertVigenciasFuturas($arrData["vigencias_futuras"]);
            
            return $this->intConsecutivo;
        }

        private function insertVigenciasFuturas($data){
            $total = 0;
            $sql = "DELETE FROM plan_solicitud_proyectos_cab_vigencias_futuras where solicitud_id = ?";
            $this->delete($sql,[$this->intConsecutivo]);

            foreach($data["detalle"] as $d){
                $sql = "INSERT INTO plan_solicitud_proyectos_cab_vigencias_futuras(
                    solicitud_id,
                    vigencia,
                    sector,
                    proyecto,
                    fuente,
                    valor
                ) VALUES(?,?,?,?,?,?)";

                $this->insert($sql,[
                    $this->intConsecutivo,
                    $d["vigencia"],
                    $d["sector"],
                    $d["proyecto"],
                    $d["fuente"],
                    $d["valor"]
                ]);

                $total+=$d["valor"];
            }

            $sql = "UPDATE plan_solicitud_proyectos_cab SET 
                numero_vigencia_futura =?,
                objeto_vigencia_futura = ?,
                total_vigencia_futura=? 
            WHERE id = ?";
            $this->update($sql,[$data["numero"],$data["objeto"],$total,$this->intConsecutivo]);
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
                            $sql = "INSERT INTO plan_solicitud_proyectos_det(solicitud_id,sector,programa,producto,indicador,meta,fuente,banco_proyecto_id,valor,medio_pago)
                            VALUES(?,?,?,?,?,?,?,?,?,?)";
                            $data = [
                                $this->intConsecutivo,
                                $sector,
                                $programa,
                                $producto,
                                $codigo,
                                $meta['codigo'],
                                $fuente['codigo'],
                                $idBpin,
                                $fuente['valor'],
                                $fuente['medio_pago']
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
            $intValor = floatval($this->arrData['total']);
            $intSolicita = strClean($this->arrData['solicita']);
            $strObjeto = strclean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_solicitud']);
            $strFechaVencimiento = strClean($this->arrData['fecha_vencimiento']);

            $sql = "UPDATE plan_solicitud_proyectos_cab SET objeto=?,total=?,fecha_solicitud=?,fecha_vencimiento=?,solicita=?
            WHERE id = $this->intConsecutivo";

            $data = [ $strObjeto, $intValor, $strFecha, $strFechaVencimiento,$intSolicita];
            $request = $this->update($sql,$data);
            $this->insertDatosDet();
            $this->insertVigenciasFuturas($arrData["vigencias_futuras"]);
            return $request;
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

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($intCodigo !=""){
                $intCodigo = " AND cab.id = $intCodigo";
            }

            if($strSector!= ""){
                $strSector = " AND det.sector = '$strSector'";
            }

            if($strPrograma != ""){
                $strPrograma = " AND det.programa = '$strPrograma'";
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
            INNER JOIN plan_solicitud_proyectos_det det ON cab.id = det.solicitud_id
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            WHERE cab.objeto LIKE '$strBuscar%'
            AND cab.fecha_solicitud BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $intCodigo $strSector $strPrograma
            GROUP BY cab.id
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_solicitud_proyectos_cab cab
            INNER JOIN plan_solicitud_proyectos_det det ON cab.id = det.solicitud_id
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
            WHERE cab.objeto LIKE '$strBuscar%'
            AND cab.fecha_solicitud BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $intCodigo $strSector $strPrograma
            GROUP BY cab.id";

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
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT cab.*,
            DATE_FORMAT(cab.fecha_solicitud,'%d/%m/%Y') as fecha_solicitud_formato,
            DATE_FORMAT(cab.fecha_vencimiento,'%d/%m/%Y') as fecha_vencimiento_formato,
            cab.numero_vigencia_futura,
            cab.objeto_vigencia_futura,
            cab.total_vigencia_futura,
            ar.nombrearea as nombre_solicita
            FROM plan_solicitud_proyectos_cab cab
            INNER JOIN planacareas ar ON cab.solicita = ar.codarea
            WHERE cab.id = $this->intConsecutivo";
            $request = $this->select($sql);
            $arrDetalle = [];
            if(!empty($request)){
                $request["vigencias_futuras"] = $this->selectVigenciasFuturas();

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
                        "indicadores_seleccionados"=>[],
                        "sector"=>["codigo"=>$arrProyecto['sector'],"nombre"=>$arrProyecto['nombre_sector']],
                        "programa"=>["codigo"=>$arrProyecto['programa'],"nombre"=>$arrProyecto['nombre_programa']],
                        "indicador"=>["proyecto_id"=>$arrProyecto['id'],"codigo"=>"","nombre"=>""],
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
                            'meta'=>['proyecto_id'=>$proyecto['banco_proyecto_id'],'codigo'=>"",'nombre'=>""],
                            'actividades'=>$arrActividades,
                            'actividad'=>"",
                        ];

                        $sql = "SELECT * FROM plan_solicitud_proyectos_det 
                        WHERE solicitud_id = $this->intConsecutivo AND banco_proyecto_id = '$proyecto[banco_proyecto_id]' 
                        AND indicador = '$indicador[indicador]' GROUP BY meta ORDER BY id";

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
                            GROUP BY fuente,medio_pago ORDER BY id";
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
                                    "medio_pago"=>$fuente['medio_pago'],
                                    "valor_formato"=>formatNum($fuente['valor'],2)
                                ];
                                $totalProyecto +=$fuente['valor'];
                                $arrFuentes[] = $arrFuente;
                            }
                            $arrMeta['fuentes_seleccionadas'] = $arrFuentes;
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

        private function selectVigenciasFuturas(){
            $sql = "SELECT * FROM plan_solicitud_proyectos_cab_vigencias_futuras WHERE solicitud_id = ?";
            $request = $this->select_all($sql,[$this->intConsecutivo]);
            foreach($request as &$req){
                $req["valor_formato"] = formatNum($req["valor"]);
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
