<?php
    class CertificadoProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;

        function __construct(){
            parent::__construct();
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
            cab.pdt_id
            FROM plan_solicitud_proyectos_cab cab
            LEFT JOIN planacareas ar ON ar.codarea = cab.solicita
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
                WHERE det.solicitud_id = $id GROUP BY det.producto";

                $arrDetalle = $this->select_all($sql);
                foreach ($arrDetalle as &$det) {
                    $producto = $det['codigo_producto'];
                    $sql = "SELECT det.indicador as codigo,
                    pro.indicador_producto as nombre,
                    pro.unidad_medida as unidad,
                    cab.id,
                    cab.bpin
                    FROM plan_banco_proyectos_det det
                    INNER JOIN plan_banco_proyectos cab ON cab.id = det.banco_proyecto_id
                    INNER JOIN ccpetproductos pro ON pro.codigo_indicador = det.indicador
                    WHERE cab.pdt_id = $pdt AND SUBSTR(det.indicador,1,7) = '$producto' GROUP BY det.indicador";


                    $arrIndicadores = $this->select_all($sql);
                    foreach ($arrIndicadores as &$indicador) {
                        $idProyecto = $indicador['id'];

                        $sqlFuentes = "SELECT det.fuente as codigo,f.nombre,det.valor,det.indicador 
                        FROM plan_banco_proyectos_det det
                        INNER JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                        WHERE det.banco_proyecto_id = '$idProyecto' AND f.version = $version AND det.indicador = '{$indicador['codigo']}'";
                        
                        $arrFuentes = $this->select_all($sqlFuentes);
                        $indicador['fuentes'] = $arrFuentes;
                    }

                    $det['indicadores'] = $arrIndicadores;
                    $det['indicador'] = ["codigo"=>"","nombre"=>"","unidad"=>"","cantidad"=>0,"codigo_fuente"=>"","nombre_fuente"=>"","bpin"=>""];
                }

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
    }
?>
