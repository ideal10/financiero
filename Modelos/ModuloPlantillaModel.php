<?php
    class ModuloPlantillaModel extends Mysql{
        private $intConsecutivo;
        private $intIngreso;
        private $intIdComp;
        private $strFecha;
        private $strFechaFinal;
        private $strTercero;
        private $strPropietario;
        private $strPlaca;
        private $strEstado;
        private $strConcepto;
        private $floatTotal;
        private $intCausacion;
        private $intInicio;
        private $intPaginas;
        private $intPaginaNow;
        private $strBuscar;
        function __construct(){
            parent::__construct();
        }

        public function selectSearch(string $intPaginas,string $intPaginaNow,string $strFechaInicial,string $strFechaFinal,string $strBuscar,string $strPlaca,string $strTercero,string $intConsecutivo,string $strEstado){
            $this->strFecha = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $this->strBuscar = $strBuscar;
            $this->strPlaca = $strPlaca;
            $this->strTercero = $strTercero;
            $this->intConsecutivo = $intConsecutivo;
            $this->strEstado = $strEstado;
            $limit ="";
            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            $sql = "SELECT cab.*,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
            FROM trans_sin_recaudos_cab cab
            LEFT JOIN terceros t ON t.cedulanit = cab.tercero
            WHERE cab.fecha BETWEEN '$this->strFecha' AND '$this->strFechaFinal' AND tipo_mov = '101'
            AND CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$this->strTercero%' AND
            (cab.concepto LIKE '$strBuscar%' OR cab.id_recaudo LIKE '$strBuscar%') AND cab.id_recaudo LIKE '$this->intConsecutivo%'
            AND cab.placa LIKE '$this->strPlaca%' AND cab.estado LIKE '$this->strEstado%' ORDER BY id_recaudo DESC $limit";

            $sqlTotal = "SELECT cab.*,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
            FROM trans_sin_recaudos_cab cab
            LEFT JOIN terceros t ON t.cedulanit = cab.tercero
            WHERE cab.fecha BETWEEN '$this->strFecha' AND '$this->strFechaFinal' AND tipo_mov = '101'
            AND CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$this->strTercero%' AND
            (cab.concepto LIKE '$strBuscar%' OR cab.id_recaudo LIKE '$strBuscar%') AND cab.id_recaudo LIKE '$this->intConsecutivo%'
            AND cab.placa LIKE '$this->strPlaca%' AND cab.estado LIKE '$this->strEstado%' ORDER BY id_recaudo DESC";

            $requestFull = $this->select_all($sqlTotal);
            $totalRecords = count(is_array($requestFull ?? null) ? $requestFull : []);
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);


            if(!empty($request)){
                $total = count(is_array($request ?? null) ? $request : []);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                    $request[$i]['estado'] = getEstado($request[$i]['estado']);
                }
            }
            $arrResponse = array(
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "full_data"=>$requestFull,
                "total_records"=>$totalRecords,
                "estados"=>getFiltroEstados("trans_sin_recaudos_cab")
            );
            return $arrResponse;
        }
        public function selectIngresosTramites(){
            $sql = "SELECT * FROM trans_tramites_runt WHERE estado='S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectIngreso($codigo){
            $sql = "SELECT cab.*, det.concepto FROM trans_tramites_runt_cab as cab, trans_tramites_runt_det as det  WHERE cab.codigo = '$codigo' AND cab.estado = 'S' AND cab.numeral = det.numeral group by cab.numeral";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectRecaudo(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM trans_sin_recaudos_cab WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlAuto = "SELECT * FROM trans_automotores au WHERE au.placa = '$request[placa]'";
                $sqlCompCab = "SELECT * FROM comprobante_cab WHERE id_comp = {$request['id_comp']}";
                $arrComp = $this->select($sqlCompCab);
                $sqlCompDet = "SELECT * FROM comprobante_det WHERE numerotipo = {$arrComp['numerotipo']} AND tipo_comp = {$arrComp['tipo_comp']}";
                $arrCompDet = $this->select_all($sqlCompDet);
                $request['comprobante']['cab'] = $arrComp;
                $request['comprobante']['det'] = $arrCompDet;
                $arrAuto=$this->select($sqlAuto);
                $arrAuto['propietario'] = $request['propietario'];
                $arrAuto['tipo_tramite_id'] = $request['tramite_id'];
                $arrAuto['fecha'] = $arrAuto['fecha_tramite'];
                $request['auto'] = $arrAuto;
            }
            return $request;
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM trans_sin_recaudos_cab WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count(is_array($request ?? null) ? $request : []);
                for ($i=0; $i < $total; $i++) {
                    $sqlDet = "SELECT
                    det.ingreso as codigo_ingreso,
                    det.valor,
                    det.estado,
                    det.seccion as codigo_cc,
                    TT.nombre
                    FROM trans_sin_recaudos_det det
                    LEFT JOIN trans_tramites_runt_cab TT ON TT.numeral = det.ingreso
                    WHERE id_recaudo = $this->intConsecutivo";

                    if($request[$i]['estado'] == "P"){
                        $sql = "SELECT id_recibos FROM trans_sin_recibos_cab WHERE estado = 'S' AND id_recaudo = $this->intConsecutivo";
                        $request[$i]['ingreso_interno'] = $this->select($sql)['id_recibos'];
                    }
                    $request[$i]['det'] = $this->select_all($sqlDet);
                    $request[$i]['nombre_tercero'] = getNombreTercero($request[$i]['tercero']);
                    $sqlAuto = "SELECT * FROM trans_automotores au WHERE au.placa = '{$request[$i]['placa']}'";
                    $arrAuto=$this->select($sqlAuto);
                    $arrAuto['propietario'] = $request[$i]['propietario'];
                    $arrAuto['tipo_tramite_id'] = $request[$i]['tramite_id'];
                    $arrAuto['fecha'] = $arrAuto['fecha_tramite'];
                    $request[$i]['auto'] = $arrAuto;
                }
            }
            return $request;
        }
    }
?>
