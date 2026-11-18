<?php
    class AuxiliarIngresosModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function selectInicial($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];
            $total = 0;
            $fecha = "";


            $sql = "SELECT COALESCE(SUM(valor),0) as valor, vigencia
            FROM ccpetinicialing
            WHERE cuenta = '$filtros[cuenta]' 
            AND seccion_presupuestal = '$filtros[dependencia]'
            AND vigencia_gasto = '$filtros[vigencia_gasto]'
            AND medio_pago = '$filtros[medio_pago]' 
            AND fuente = '$filtros[fuente]'
            AND (vigencia = '$vigenciaIni' OR vigencia = '$vigenciaFin') 
            GROUP BY cuenta, vigencia, fuente, medio_pago, vigencia_gasto, seccion_presupuestal";

            $request = $this->select($sql);

            if(!empty($request)){
                $total = $request['valor'];
                $fecha = $request['vigencia'];
            }

            array_push($arrData,array(
                "tipo"=>"D",
                "comprobante"=>"Presupuesto inicial",
                "consecutivo"=>"",
                "fecha"=>$fecha,
                "estado"=>"",
                "valor"=>$total,
                "tercero"=>"",
                "objeto"=>""
            ));

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectReduccion($filtros){
            $arrData = [];

            $sql = "SELECT id_acuerdo, fecha, valor, estado 
            FROM ccpet_reducciones
            WHERE cuenta LIKE '$filtros[cuenta]%' AND tipo_cuenta = 'I' 
            AND seccion_presupuestal LIKE '$filtros[dependencia]' 
            AND medio_pago LIKE '$filtros[medio_pago]'
            AND codigo_vigenciag LIKE '$filtros[vigencia_gasto]' 
            AND fuente = '$filtros[fuente]'
            AND estado = 'S' 
            AND bpim LIKE '{$filtros['proyecto']['codigo']}%' 
            AND programatico LIKE '{$filtros['proyecto']['indicador']}%'
            AND meta LIKE '{$filtros['proyecto']['meta']}%' 
            AND fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]'";
            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sqlAcuerdo = "SELECT consecutivo, tipo_acto_adm FROM ccpetacuerdos WHERE id_acuerdo = $e[id_acuerdo]";
                    $requestAcuerdo = $this->select($sqlAcuerdo);
                    $tipoActo = '';
                    $estado = $requestAcuerdo['estado'] == 'S' ? 'Activo' : 'Anulado';
                    if($requestAcuerdo['tipo_acto_adm'] == 1) {
                        $tipoActo = 'Acuerdo';
                    }elseif ($requestAcuerdo['tipo_acto_adm'] == 2) {
                        $tipoActo = 'Resolucion';
                    }else {
                        $tipoActo = 'Decreto';
                    }
                    array_push($arrData,array(
                        "url"=>URL.'/presupuesto/procesos/modificacion-programacion-presupuestal/buscar/2/'.$e['id_acuerdo'],
                        "tipo"=>"D",
                        "comprobante"=>"Reducción",
                        "consecutivo"=>$e['id_adicion']."-".$tipoActo.":".$requestAcuerdo['consecutivo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>"",
                        "objeto"=>""
                    ));
                    $total+=$e['valor'];
                }
            }

            array_push($arrData,array(
                "tipo"=>"T",
                "comprobante"=>"Total reducción",
                "valor"=>$total,
            ));

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectAdicion($filtros){
            $arrData = [];
            $sql = "SELECT id_acuerdo, fecha, valor, estado 
            FROM ccpet_adiciones
            WHERE cuenta LIKE '$filtros[cuenta]%' 
            AND tipo_cuenta = 'I' 
            AND seccion_presupuestal LIKE '$filtros[dependencia]'
            AND medio_pago LIKE '$filtros[medio_pago]' 
            AND codigo_vigenciag LIKE '$filtros[vigencia_gasto]' 
            AND fuente = '$filtros[fuente]'
            AND estado = 'S' 
            AND bpim LIKE '{$filtros['proyecto']['codigo']}%' 
            AND programatico LIKE '{$filtros['proyecto']['indicador']}%' 
            AND meta LIKE '{$filtros['proyecto']['meta']}%' 
            AND fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]'";

            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sqlAcuerdo = "SELECT consecutivo, tipo_acto_adm,estado FROM ccpetacuerdos WHERE id_acuerdo = $e[id_acuerdo]";
                    $requestAcuerdo = $this->select($sqlAcuerdo);
                    $tipoActo = '';
                    $estado = $requestAcuerdo['estado'] == 'S' ? 'Activo' : 'Anulado';
                    if($requestAcuerdo['tipo_acto_adm'] == 1) {
                        $tipoActo = 'Acuerdo';
                    }elseif ($requestAcuerdo['tipo_acto_adm'] == 2) {
                        $tipoActo = 'Resolucion';
                    }else {
                        $tipoActo = 'Decreto';
                    }
                    array_push($arrData,array(
                        "url"=>URL.'/presupuesto/procesos/modificacion-programacion-presupuestal/buscar/1/'.$e['id_acuerdo'],
                        "tipo"=>"D",
                        "comprobante"=>"Adición",
                        "consecutivo"=>$e['id_acuerdo']."-".$tipoActo.":".$requestAcuerdo['consecutivo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>"",
                        "objeto"=>""
                    ));
                    $total+=$e['valor'];
                }
            }

            array_push($arrData,array(
                "tipo"=>"T",
                "comprobante"=>"Total adición",
                "valor"=>$total,
            ));

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRecaudoFacturaAcuerdo($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $vigGasto = " AND prc.vigencia_gasto = '$filtros[vigencia_gasto]'";
            $secPresupuestal = " AND prc.seccion_presupuestal = '$filtros[dependencia]'";
            $medioPago = " AND prc.medio_pago = '$filtros[medio_pago]'";
            $fuente = " AND prc.fuente = '$filtros[fuente]'";

            $sql = "SELECT prc.codigo_acuerdo, 
            trc.fecha_acuerdo, 
            prc.valor,
            trc.documento, 
            trc.nombre_suscriptor
            FROM srv_acuerdo_ppto prc
            INNER JOIN srv_acuerdo_cab trc ON trc.codigo_acuerdo=prc.codigo_acuerdo
            WHERE prc.cuenta = '$filtros[cuenta]' 
            AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin')
            AND NOT(trc.estado_acuerdo='Reversado') 
            AND trc.fecha_acuerdo between '$strFechaInicial' AND '$strFechaFinal'
            AND prc.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND prc.seccion_presupuestal = '$filtros[dependencia]'
            AND prc.medio_pago = '$filtros[medio_pago]'
            AND prc.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $estado = "";
                    $url = URL."/serv-visualizarAcuerdoPago?id=".$e['codigo_acuerdo'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Recaudo acuerdo servicios públicos",
                        "consecutivo"=>$e['codigo_acuerdo'],
                        "fecha"=>$e['fecha_acuerdo'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$e['documento']."-".$e['nombre_suscriptor'],
                        "objeto"=>""
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectCumariboSpAntiguo($filtros){
            $arrData = [];

            $sql = "SELECT servreciboscaja_det.id_recibos, 
            servreciboscaja.fecha, 
            servreciboscaja_det.valor
            FROM servreciboscaja_det, servreciboscaja
            WHERE servreciboscaja.estado =  'S' 
            AND servreciboscaja.id_recibos = servreciboscaja_det.id_recibos 
            AND servreciboscaja_det.cuentapres = '$filtros[cuenta]'
            AND servreciboscaja.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            AND servreciboscaja_det.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND servreciboscaja_det.seccion_presupuestal = '$filtros[dependencia]'
            AND servreciboscaja_det.medio_pago = '$filtros[medio_pago]'
            AND servreciboscaja_det.fuente = '$filtros[fuente]'";

            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $estado = "";
                    $url = URL."/serv-visualizar-recaudo.php?codRec=".$e['id_recibos'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Recaudo servicios públicos",
                        "consecutivo"=>$e['id_recibos'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>"",
                        "objeto"=>""
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRecaudoFactura($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql = "SELECT prc.codigo_recaudo, trc.fecha_recaudo, prc.valor,trc.documento as tercero,trc.concepto
            FROM srv_recaudo_factura_ppto prc
            INNER JOIN srv_recaudo_factura trc ON trc.codigo_recaudo=prc.codigo_recaudo
            WHERE prc.cuenta = '$filtros[cuenta]' 
            AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin')
            AND NOT(trc.estado='REVERSADO') 
            AND trc.fecha_recaudo between '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND prc.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND prc.seccion_presupuestal = '$filtros[dependencia]'
            AND prc.medio_pago = '$filtros[medio_pago]'
            AND prc.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                    $estado = "";
                    $url = URL."/serv-visualizar-recaudo.php?codRec=".$e['codigo_recaudo'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Recaudo servicios públicos",
                        "consecutivo"=>$e['codigo_recaudo'],
                        "fecha"=>$e['fecha_recaudo'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$e['conceptorden']
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRetencionOrdenPago($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql = "SELECT prc.idrecibo, 
            trc.fecha, 
            prc.valor,
            trc.tercero,
            trc.conceptorden
            FROM pptoretencionpago prc
            INNER JOIN tesoordenpago trc ON trc.id_orden=prc.idrecibo
            WHERE prc.cuenta = '$filtros[cuenta]' 
            AND (prc.vigencia='$vigenciaIni' OR prc.vigencia = '$vigenciaFin') 
            AND trc.id_orden=prc.idrecibo
            AND NOT(trc.estado='N') 
            AND trc.fecha between '$filtros[fecha_inicial]' 
            AND '$filtros[fecha_final]' 
            AND trc.tipo_mov='201' 
            AND prc.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND prc.seccion_presupuestal = '$filtros[dependencia]'
            AND prc.medio_pago = '$filtros[medio_pago]'
            AND prc.fuente = '$filtros[fuente]'
            AND prc.tipo='orden'
            AND NOT EXISTS (SELECT 1 FROM tesoordenpago tca WHERE tca.id_orden=trc.id_orden  AND tca.tipo_mov='401')";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                    $estado = "";
                    $url = URL."/teso-egresoverccpet.php?idop=".$e['idrecibo'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Orden Pago",
                        "consecutivo"=>$e['idrecibo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$e['conceptorden']
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRetencionOtrosEgresos($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql = "SELECT prc.idrecibo, 
            trc.fecha, 
            prc.valor,
            trc.concepto,
            trc.tercero
            FROM pptoretencionotrosegresos prc
            INNER JOIN tesopagotercerosvigant trc ON trc.id_pago=prc.idrecibo
            WHERE prc.cuenta = '$filtros[cuenta]' AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin') 
            AND NOT(trc.estado='N') 
            AND trc.fecha between '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND prc.seccion_presupuestal = '$filtros[dependencia]'
            AND prc.medio_pago = '$filtros[medio_pago]' 
            AND prc.vigencia_gasto = '$filtros[vigencia_gasto]' 
            AND prc.tipo='egreso' 
            AND prc.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                    $estado = "";
                    $url = URL."/teso-editapagotercerosvigant.php?idpago=".$e['idrecibo'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Otros Egresos",
                        "consecutivo"=>$e['idrecibo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$e['concepto']
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRetencionPagoTerceros($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql = "SELECT prc.idrecibo, 
            trc.fecha, 
            prc.valor,
            trc.concepto,
            trc.tercero
            FROM pptoretencionpago prc
            INNER JOIN tesopagotercerosvigant trc ON trc.id_pago=prc.idrecibo
            WHERE prc.cuenta = '$filtros[cuenta]' AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin') 
            AND NOT(trc.estado='N') 
            AND trc.fecha between '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND prc.seccion_presupuestal = '$filtros[dependencia]'
            AND prc.medio_pago = '$filtros[medio_pago]' 
            AND prc.vigencia_gasto = '$filtros[vigencia_gasto]' 
            AND prc.tipo='egreso' 
            AND prc.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                    $estado = "";
                    $url = URL."/teso-editapagotercerosvigant.php?idpago=".$e['idrecibo'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Otros Egresos",
                        "consecutivo"=>$e['idrecibo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$e['concepto']
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRetencionPagoTercerosRet($filtros){
            $arrData = [];
            $total = 0;

            try{
                $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
                $vigenciaFin = explode("-",$filtros['fecha_final'])[0];
    
                $sql = "SELECT prc.idrecibo, 
                trc.fecha, 
                prc.valor,
                trc.concepto,
                trc.tercero
                FROM tesopagotercerosvigant_retencionpago prc
                INNER JOIN tesopagotercerosvigant trc ON trc.id_pago=prc.idrecibo
                WHERE prc.cuenta = '$filtros[cuenta]' AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin') 
                AND NOT(trc.estado='N') 
                AND trc.fecha between '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
                AND prc.seccion_presupuestal = '$filtros[dependencia]'
                AND prc.medio_pago = '$filtros[medio_pago]' 
                AND prc.vigencia_gasto = '$filtros[vigencia_gasto]' 
                AND prc.tipo='egreso' 
                AND prc.fuente = '$filtros[fuente]'";
    
                $request = $this->select_all($sql);
                
                if(!empty($request)){
                    foreach ($request as $e) {
                        $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                        $estado = "";
                        $url = URL."/teso-editapagotercerosvigant.php?idpago=".$e['idrecibo'];
                        array_push($arrData,array(
                            "url"=>$url,
                            "tipo"=>"D",
                            "comprobante"=>"Otros Egresos",
                            "consecutivo"=>$e['idrecibo'],
                            "fecha"=>$e['fecha'],
                            "estado"=>$estado,
                            "valor"=>$e['valor'],
                            "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                            "objeto"=>$e['concepto']
                        ));
                        $total+=$e['valor'];
                    }
                }
            }catch(Exception $e){

            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRetencionEgresos($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql = "SELECT prc.idrecibo, 
            trc.fecha, 
            prc.valor,
            trc.concepto,
            trc.tercero
            FROM pptoretencionpago prc
            INNER JOIN tesoegresos trc ON trc.id_egreso=prc.idrecibo
            WHERE prc.cuenta = '$filtros[cuenta]' AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin') 
            AND trc.id_egreso=prc.idrecibo
            AND NOT(trc.estado='N') 
            AND trc.fecha between '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND trc.tipo_mov='201' 
            AND prc.seccion_presupuestal = '$filtros[dependencia]' 
            AND prc.medio_pago = '$filtros[medio_pago]'
            AND prc.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND prc.tipo='egreso' 
            AND NOT EXISTS (SELECT 1 FROM tesoegresos tra WHERE tra.id_egreso=trc.id_egreso  AND tra.tipo_mov='401')
            AND prc.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                    $estado = "";
                    $url = URL."/teso-girarchequesver-ccpet.php?idegre=".$e['idrecibo'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Egresos",
                        "consecutivo"=>$e['idrecibo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$e['concepto']
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectCumariboSp($filtros){
            $arrData = [];
            $total = 0;
            try {
                $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
                $vigenciaFin = explode("-",$filtros['fecha_final'])[0];
    
                $vigGasto = " AND TB2.vigencia_gasto = '$filtros[vigencia_gasto]'";
                $secPresupuestal = " AND TB2.seccion_presupuestal = '$filtros[dependencia]'";
                $medioPago = " AND TB2.medio_pago = '$filtros[medio_pago]'";
                $fuente = " AND TB2.fuente = '$filtros[fuente]'";
    
                $sql = "SELECT TB2.idrecibo, TB1.fecha, TB2.valor,b.tercero
                FROM tesosinreciboscajasp TB1,pptosinrecibocajaspppto TB2
                LEFT JOIN tesobancosctas b ON TB1.cuentabanco = b.cuenta
                WHERE TB1.id_recibos=TB2.idrecibo AND TB1.estado='S' 
                AND (TB2.vigencia = '$vigenciaIni' OR TB2.vigencia = '$vigenciaFin')
                AND TB1.vigencia=TB2.vigencia 
                AND TB2.cuenta = '$filtros[cuenta]' 
                AND TB1.fecha between '$filtros[fecha_inicial]' AND '$filtros[fecha_final]'
                AND TB2.seccion_presupuestal = '$filtros[dependencia]'
                AND TB2.medio_pago = '$filtros[medio_pago]'
                AND TB2.vigencia_gasto = '$filtros[vigencia_gasto]'
                AND TB2.fuente = '$filtros[fuente]'";
    
                $request = $this->select_all($sql);
                
                if(!empty($request)){
                    foreach ($request as $e) {
                        $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                        $estado = "";
                        array_push($arrData,array(
                            "tipo"=>"D",
                            "comprobante"=>"Recaudos servicios publicos Cumaribo",
                            "consecutivo"=>$e['idrecibo'],
                            "fecha"=>$e['fecha'],
                            "estado"=>$estado,
                            "valor"=>$e['valor'],
                            "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                            "objeto"=>""
                        ));
                        $total+=$e['valor'];
                    }
                }
            } catch (\Throwable $th) {
                
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectTransferencias($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql = "SELECT pitp.idrecibo, 
            titp.fecha, 
            pitp.valor,
            titp.concepto,
            titp.tercero
            FROM pptoingtranppto pitp,tesorecaudotransferencia titp
            WHERE pitp.cuenta = '$filtros[cuenta]' 
            AND (pitp.vigencia = '$vigenciaIni' OR pitp.vigencia = '$vigenciaFin') 
            AND pitp.idrecibo=titp.id_recaudo
            AND NOT(titp.estado='N' OR titp.estado='R') 
            AND titp.fecha between '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND pitp.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND pitp.seccion_presupuestal = '$filtros[dependencia]'
            AND pitp.medio_pago = '$filtros[medio_pago]'
            AND pitp.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                    $estado = "";
                    $url = URL."/teso-editarecaudotransferencia.php?idrecaudo=".$e['idrecibo'];
                    $reflejar = URL."/ccp-recaudotransferencia-reflejar.php?idrecaudo=".$e['idrecibo'];
                    array_push($arrData,array(
                        "reflejar"=>$reflejar,
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Recaudos Transferencias",
                        "consecutivo"=>$e['idrecibo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$e['concepto']
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectNotasBancarias($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql = "SELECT pnb.idrecibo, 
            tnp.fecha, 
            pnb.valor,
            tnp.concepto
            FROM pptonotasbanppto pnb
            INNER JOIN tesonotasbancarias_cab tnp ON tnp.id_comp=pnb.idrecibo 
            WHERE pnb.cuenta = '$filtros[cuenta]' 
            AND (pnb.vigencia = '$vigenciaIni' OR pnb.vigencia = '$vigenciaFin')
            AND NOT(tnp.estado='R' OR tnp.estado='N')  
            AND (tnp.vigencia = '$vigenciaIni' OR tnp.vigencia = '$vigenciaFin')
            AND tnp.fecha 
            BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND pnb.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND pnb.seccion_presupuestal = '$filtros[dependencia]' 
            AND pnb.medio_pago = '$filtros[medio_pago]' 
            AND pnb.fuente = '$filtros[fuente]'";

            try{
                $request = $this->select_all($sql);
                $total = 0;
                if(!empty($request)){
                    foreach ($request as $e) {
                        $estado = "";
                        $url = URL."/teso-editanotasbancarias_new.php?id=".$e['idrecibo'];
                        array_push($arrData,array(
                            "url"=>$url,
                            "tipo"=>"D",
                            "comprobante"=>"Notas bancarias",
                            "consecutivo"=>$e['idrecibo'],
                            "fecha"=>$e['fecha'],
                            "estado"=>$estado,
                            "valor"=>$e['valor'],
                            "tercero"=>"",
                            "objeto"=>$e['concepto']
                        ));
                        $total+=$e['valor'];
                    }
                }
                return array("data"=>$arrData,"total"=>$total);
            } catch (\Throwable $th) {
                return array("data"=>[],"total"=>0);
            }
            
        }

        public function selectSinRecibo($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql="SELECT psrc.idrecibo, 
            tsrc.fecha, 
            psrc.valor, 
            tsrc.id_recaudo
            FROM pptosinrecibocajappto psrc
            INNER JOIN tesosinreciboscaja tsrc ON tsrc.id_recibos=psrc.idrecibo
            WHERE psrc.cuenta = '$filtros[cuenta]' AND (psrc.vigencia=$vigenciaIni OR psrc.vigencia = '$vigenciaFin')
            AND NOT(tsrc.estado='N' OR tsrc.estado='R') 
            AND tsrc.fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND psrc.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND psrc.seccion_presupuestal = '$filtros[dependencia]'
            AND psrc.medio_pago = '$filtros[medio_pago]'
            AND psrc.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $sqlObj = "SELECT concepto,tercero FROM tesosinrecaudos WHERE id_recaudo = '$e[id_recaudo]'";
                    $requestObj = $this->select($sqlObj);
                    $arrTercero = $requestObj['tercero'] != "" ? getTercero($requestObj['tercero']) : "";
                    $estado = "";
                    $url = URL."/teso-ingresoInternoEditar?id=".$e['idrecibo'];
                    $reflejar = URL."/ccp-sinrecibocaja-reflejar.php?idrecibo=".$e['idrecibo'];

                    array_push($arrData,array(
                        "reflejar"=>$reflejar,
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Ingresos internos",
                        "consecutivo"=>$e['idrecibo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$requestObj['concepto']
                    ));

                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectBienesYServicios($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $vigGasto = " AND psrc.vigencia_gasto = '$vigGasto'";
            $secPresupuestal = " AND psrc.seccion_presupuestal = '$secPresupuestal'";
            $medioPago = " AND psrc.medio_pago = '$medioPago'";
            $fuente = " AND psrc.fuente = '$fuente'";

            $sql="SELECT psrc.idrecibo, 
            tsrc.fecha, 
            psrc.valor, 
            tsrc.id_recaudo, 
            tsrc.tercero, 
            tsrc.concepto
            FROM pptobienesyservicios psrc
            INNER JOIN tesobienesservicios tsrc ON tsrc.id_recaudo=psrc.idrecibo
            WHERE psrc.cuenta = '$filtros[cuenta]' 
            AND (psrc.vigencia=$vigenciaIni OR psrc.vigencia = '$vigenciaFin')
            AND NOT(tsrc.estado='N' OR tsrc.estado='R') 
            AND tsrc.fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND psrc.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND psrc.seccion_presupuestal = '$filtros[dependencia]'
            AND psrc.medio_pago = '$filtros[medio_pago]'
            AND psrc.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                    $estado = "";
                    $url = URL."/teso-visualizarIngresosBienesServicios.php?pos=".$e['idrecibo'];
                    $reflejar = "#";
                    
                    array_push($arrData,array(
                        "reflejar"=>$reflejar,
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Bienes y Servicios",
                        "consecutivo"=>$e['idrecibo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$e['concepto']
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectSuperavit($filtros){
            $arrData = [];

            $sql = "SELECT tsa.id, 
            tsa.fecha, 
            tsad.valor,
            tsa.concepto
            FROM tesosuperavit AS tsa
            INNER JOIN tesosuperavit_det AS tsad ON tsa.id = tsad.id_tesosuperavit
            WHERE tsa.estado = 'S'  AND tsa.fecha
            BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND tsad.rubro = '$filtros[cuenta]' 
            AND tsad.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND tsad.seccion_presupuestal = '$filtros[dependencia]'
            AND tsad.medio_pago = '$filtros[medio_pago]'
            AND tsad.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $estado = "";
                    $url = URL."/teso-verSuperavit-ccpet.php?is=".$e['id'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Superavit",
                        "consecutivo"=>$e['id'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>"",
                        "objeto"=>$e['concepto']
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRecibos($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $vigGasto = " AND prc.vigencia_gasto = '$vigGasto'";
            $secPresupuestal = " AND prc.seccion_presupuestal = '$secPresupuestal'";
            $medioPago = " AND prc.medio_pago = '$medioPago'";
            $fuente = " AND prc.fuente = '$fuente'";

            $sql = "SELECT prc.idrecibo, 
            trc.fecha, 
            prc.valor,
            trc.descripcion, 
            trc.tipo, 
            trc.id_recaudo
            FROM pptorecibocajappto prc
            INNER JOIN tesoreciboscaja trc ON trc.id_recibos=prc.idrecibo 
            WHERE prc.cuenta = '$filtros[cuenta]' AND (prc.vigencia = $vigenciaIni OR prc.vigencia = $vigenciaFin)
            AND NOT(trc.estado='N' OR trc.estado='R') 
            AND NOT(prc.tipo='R')
            AND trc.fecha between '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND prc.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND prc.seccion_presupuestal = '$filtros[dependencia]'
            AND prc.medio_pago = '$filtros[medio_pago]'
            AND prc.fuente = '$filtros[fuente]'";

            try{
                $request = $this->select_all($sql);
                $total = 0;
                if(!empty($request)){
                    foreach ($request as $e) {
                        if($e['tipo'] == 1){
                            $sqlr = "SELECT tercero FROM tesoliquidapredial WHERE idpredial = '$e[id_recaudo]'";
                            $tercero = $this->select($sqlr);
                        }else if($e['tipo'] == 2){
                            $sqlr = "SELECT tercero FROM  tesoindustria WHERE id_industria = '$e[id_recaudo]'";
                            $tercero = $this->select($sqlr);
                        }else{
                            $sqlr = "SELECT tercero FROM tesorecaudos WHERE id_recaudo = '$e[id_recaudo]'";
                            $tercero = $this->select($sqlr);
                        }
    
                        $arrTercero = $tercero != "" ? getTercero($tercero['tercero']) : "";
                        $estado = "";
                        $url = URL."/teso-recibocajaver.php?idrecibo=".$e['idrecibo'];
                        $reflejar = URL."/ccp-recibocaja-reflejarppto?idrecibo=".$e['idrecibo'];
                        array_push($arrData,array(
                            "reflejar"=>$reflejar,
                            "url"=>$url,
                            "tipo"=>"D",
                            "comprobante"=>"Recibo de caja",
                            "consecutivo"=>$e['idrecibo'],
                            "fecha"=>$e['fecha'],
                            "estado"=>$estado,
                            "valor"=>$e['valor'],
                            "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                            "objeto"=>$e['descripcion']
                        ));
                        $total+=$e['valor'];
                    }
                }
                return array("data"=>$arrData,"total"=>$total);
            }catch (\Throwable $th) {
                return array("data"=>[],"total"=>0);
            }

        }

        public function selectRecaudoIndustria($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];

            $sql="SELECT psrc.idrecibo, 
            tsrc.fecha, 
            psrc.valor,
            tsrc.tercero,
            tsrc.concepto
            FROM tesoindustriaretencione_ppto psrc
            INNER JOIN tesoindustriaretenciones_cab tsrc ON tsrc.id=psrc.idrecibo
            WHERE psrc.cuenta = '$filtros[cuenta]' AND (psrc.vigencia=$vigenciaIni OR psrc.vigencia = '$vigenciaFin')
            AND NOT(tsrc.estado='N' OR tsrc.estado='R') 
            AND tsrc.fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND psrc.vigencia_gasto = '$filtros[vigencia_gasto]'
            AND psrc.seccion_presupuestal = '$filtros[dependencia]'
            AND psrc.medio_pago = '$filtros[medio_pago]'
            AND psrc.fuente = '$filtros[fuente]'";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $arrTercero = $e['tercero'] != "" ? getTercero($e['tercero']) : "";
                    $estado = "";
                    $url = URL."/tesoreria/ica/retenciones/ver/".$e['idrecibo'];

                    array_push($arrData,array(
                        "reflejar"=>$reflejar,
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Retenciones industria y comercio",
                        "consecutivo"=>$e['idrecibo'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['cedulanit']."-".$arrTercero['nombre'],
                        "objeto"=>$e['concepto']
                    ));

                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectReservas($filtros){
            $arrData = [];

            $sql = "SELECT tsa.id, tsa.fecha, tsa.valor
            FROM tesoreservas AS tsa
            INNER JOIN tesoreservas_det AS tsad ON tsa.id = tsad.id_reserva
            WHERE tsa.estado = 'S' AND tsa.fecha
            BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]' 
            AND tsad.rubro = '$filtros[cuenta]' 
            AND tsad.fuente = '$filtros[fuente]' 
            AND tsad.clasificacion = '$filtros[dependencia]'
            AND tsad.clasificador = '$filtros[medio_pago]'
            AND tsad.vigencia_gasto = '$filtros[vigencia_gasto]'
            GROUP BY tsad.fuente, tsad.vigencia_gasto";

            $request = $this->select_all($sql);
            $total = 0;
            if(!empty($request)){
                foreach ($request as $e) {
                    $estado = $e['estado'] == 'S' ? 'Activo' : 'Anulado';
                    $url = URL."/teso-verReservas-ccpet.php?is=".$e['id'];
                    array_push($arrData,array(
                        "url"=>$url,
                        "tipo"=>"D",
                        "comprobante"=>"Reservas",
                        "consecutivo"=>$e['id'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$e['valor'],
                        "tercero"=>"",
                        "objeto"=>""
                    ));
                    $total+=$e['valor'];
                }
            }
            return array("data"=>$arrData,"total"=>$total);
        }
    }
?>
