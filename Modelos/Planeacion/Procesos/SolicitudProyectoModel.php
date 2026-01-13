<?php
    class SolicitudProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intPdt = intval($this->arrData['pdt']);
            $intValor = floatval($this->arrData['total']);
            $intSolicita = strClean($this->arrData['solicita']);
            $strObjeto = strclean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_solicitud']);
            $strFechaVencimiento = strClean($this->arrData['fecha_vencimiento']);
            $strSector = strClean($this->arrData['sector']);
            $strPrograma = strClean($this->arrData['programa']);
            $sql = "INSERT INTO plan_solicitud_proyectos_cab(pdt_id,objeto,total,fecha_solicitud,fecha_vencimiento,solicita,sector,programa) VALUES(?,?,?,?,?,?,?,?)";
            $data = [ $intPdt, $strObjeto, $intValor, $strFecha, $strFechaVencimiento,$intSolicita,$strSector,$strPrograma];
            $this->intConsecutivo = $this->insert($sql,$data);
            $this->insertDatosDet();

            return $this->intConsecutivo;
        }

        private function insertDatosDet(){
            $arrDetalle = $this->arrData['detalle'];
            $this->delete("DELETE FROM plan_solicitud_proyectos_det WHERE solicitud_id = $this->intConsecutivo");
            $this->delete("DELETE FROM plan_solicitud_proyectos_det_actividades WHERE solicitud_id = $this->intConsecutivo");

            foreach ($arrDetalle as $det) {
                $sql = "INSERT INTO plan_solicitud_proyectos_det(solicitud_id,sector,programa,producto,valor) VALUES(?,?,?,?,?)";
                $data = [$this->intConsecutivo,$det['codigo_sector'],$det['codigo_programa'],$det['codigo_producto'],$det['valor']];
                $this->insert($sql,$data);

                $actividades = $det['actividades'];
                foreach ($actividades as $actividad) {
                    $sql = "INSERT INTO plan_solicitud_proyectos_det_actividades(solicitud_id,producto,descripcion) VALUES(?,?,?)";
                    $data = [
                        $this->intConsecutivo,
                        $actividad['producto'],
                        $actividad['descripcion'],
                    ];
                    $this->insert($sql,$data);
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
            cab.sector as codigo_sector,
            cab.programa as codigo_programa, 
            se.nombre as nombre_sector,
            pro.nombre as nombre_programa,
            ar.nombrearea as nombre_solicita
            FROM plan_solicitud_proyectos_cab cab
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN planacareas ar ON cab.solicita = ar.codarea
            WHERE cab.id = $this->intConsecutivo";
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

                $arrDet = $this->select_all($sql);
                foreach ($arrDet as &$det) {
                    $producto = $det['codigo_producto'];
                    $sql = "SELECT * FROM plan_solicitud_proyectos_det_actividades 
                    WHERE solicitud_id = $this->intConsecutivo AND producto = '$producto'";
                    $det['actividades'] = $this->select_all($sql);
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
