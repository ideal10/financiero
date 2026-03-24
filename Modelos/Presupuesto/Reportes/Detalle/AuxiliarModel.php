<?php
    class AuxiliarModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function selectInicial($filtros){
            $arrData = [];
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];
            $total = 0;
            $fecha = "";

            if($cuenta !=""){
                $sql = "SELECT COALESCE(SUM(valor),0) as valor, vigencia
                FROM ccpetinicialgastosfun
                WHERE cuenta = '$filtros[cuenta]' 
                AND seccion_presupuestal = '$filtros[dependencia]'
                AND vigencia_gasto = '$filtros[vigencia_gasto]'
                AND medio_pago = '$filtros[medio_pago]' 
                AND fuente = '$filtros[fuente]'
                AND (vigencia = '$vigenciaIni' OR vigencia = '$vigenciaFin') 
                GROUP BY cuenta, vigencia, fuente, medio_pago, vigencia_gasto, seccion_presupuestal";
            }else{
                $sql="SELECT COALESCE(SUM(TB2.valorcsf) + SUM(TB2.valorssf), 0) as valor, TB1.vigencia
                FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2
                WHERE TB1.id = TB2.codproyecto 
                AND TB1.codigo = '$filtros[proyecto][codigo]' 
                AND TB1.vigencia = '$vigenciaIni' 
                AND TB1.vigencia = '$vigenciaFin'
                AND TB2.id_fuente = '$filtros[fuente]' 
                AND TB2.medio_pago = '$filtros[medio_pago]' 
                AND TB2.indicador_producto = '$filtros[proyecto][indicador]' 
                AND TB2.metas = '$filtros[proyecto][meta]' 
                AND TB2.vigencia_gasto = '$filtros[vigencia_gasto]' 
                GROUP BY TB1.codigo, TB1.vigencia, TB2.id_fuente, TB2.medio_pago, TB2.vigencia_gasto, TB2.indicador_producto,TB2.metas";
            }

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

        public function selectTraslados($filtros,$tipo){
            $arrData = [];

            $sql = "SELECT id_acuerdo, fecha, valor, estado FROM ccpet_traslados
            WHERE cuenta LIKE '$filtros[cuenta]%' 
            AND tipo = '$tipo' 
            AND seccion_presupuestal = '$filtros[dependencia]'
            AND medio_pago = '$filtros[medio_pago]' 
            AND codigo_vigenciag = '$filtros[vigencia_gasto]' 
            AND fuente = '$filtros[fuente]'
            AND estado = 'S' 
            AND bpim LIKE '$filtros[proyecto][codigo]%' 
            AND meta LIKE '$filtros[proyecto][meta]%'
            AND programatico LIKE '$filtros[proyecto][indicador]%' 
            AND fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]'";

            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sqlAcuerdo = "SELECT consecutivo, tipo_acto_adm FROM ccpetacuerdos WHERE id_acuerdo = $e[id_acuerdo]";
                    $requestAcuerdo = $this->select($sqlAcuerdo);
                    $tipoActo = '';
                    $estado = $e['estado'] == 'S' ? 'Activo' : 'Anulado';
                    if($requestAcuerdo['tipo_acto_adm'] == 1) {
                        $tipoActo = 'Acuerdo';
                    }elseif ($requestAcuerdo['tipo_acto_adm'] == 2) {
                        $tipoActo = 'Resolucion';
                    }else {
                        $tipoActo = 'Decreto';
                    }
                    array_push($arrData,array(
                        "url"=>"ccp-visualizaTraslado.php?id=".$e['id_acuerdo'],
                        "tipo"=>"D",
                        "comprobante"=>$tipo == "C" ? "Credito" :"Contra credito",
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
                "comprobante"=>$tipo == "C" ? "Total creditos" :"Total contra creditos",
                "valor"=>$total,
            ));

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectReduccion($filtros){
            $arrData = [];
            $vigGasto = $vigGasto != 0 ? " AND codigo_vigenciag LIKE '$vigGasto'" : "";
            $secPresupuestal = $secPresupuestal != 0 ? " AND seccion_presupuestal LIKE '$secPresupuestal'" : "";
            $medioPago = $medioPago != 0 ? " AND medio_pago LIKE '$medioPago'" : "";

            $sql = "SELECT id_adicion, fecha, valor, estado 
            FROM ccpet_reducciones
            WHERE cuenta LIKE '$cuenta%' AND tipo_cuenta = 'G' 
            AND seccion_presupuestal LIKE '$filtros[dependencia]' 
            AND medio_pago LIKE '$filtros[medio_pago]'
            AND codigo_vigenciag LIKE '$filtros[vigencia_gasto]' 
            AND fuente = '$filtros[fuente]'
            AND estado = 'S' 
            AND bpim LIKE '$filtros[proyecto][codigo]%' 
            AND programatico LIKE '$filtros[proyecto][indicador]%'
            AND meta LIKE '$filtros[proyecto][meta]%' 
            AND fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]'";
            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sqlAcuerdo = "SELECT consecutivo, tipo_acto_adm FROM ccpetacuerdos WHERE id_acuerdo = $e[id_acuerdo]";
                    $requestAcuerdo = $this->select($sqlAcuerdo);
                    $tipoActo = '';
                    $estado = $e['estado'] == 'S' ? 'Activo' : 'Anulado';
                    if($requestAcuerdo['tipo_acto_adm'] == 1) {
                        $tipoActo = 'Acuerdo';
                    }elseif ($requestAcuerdo['tipo_acto_adm'] == 2) {
                        $tipoActo = 'Resolucion';
                    }else {
                        $tipoActo = 'Decreto';
                    }
                    array_push($arrData,array(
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
            AND tipo = '$tipo' 
            AND tipo_cuenta = 'G' 
            AND seccion_presupuestal LIKE '$filtros[dependencia]'
            AND medio_pago LIKE '$filtros[medio_pago]' 
            AND codigo_vigenciag LIKE '$filtros[vigencia_gasto]' 
            AND fuente = '$filtros[fuente]'
            AND estado = 'S' 
            AND bpim LIKE '$filtros[proyecto][codigo]%' 
            AND programatico LIKE '$filtros[proyecto][indicador]%' 
            AND meta LIKE '$filtros[proyecto][meta]%' 
            AND fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]'";

            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sqlAcuerdo = "SELECT consecutivo, tipo_acto_adm FROM ccpetacuerdos WHERE id_acuerdo = $e[id_acuerdo]";
                    $requestAcuerdo = $this->select($sqlAcuerdo);
                    $tipoActo = '';
                    $estado = $e['estado'] == 'S' ? 'Activo' : 'Anulado';
                    if($requestAcuerdo['tipo_acto_adm'] == 1) {
                        $tipoActo = 'Acuerdo';
                    }elseif ($requestAcuerdo['tipo_acto_adm'] == 2) {
                        $tipoActo = 'Resolucion';
                    }else {
                        $tipoActo = 'Decreto';
                    }
                    array_push($arrData,array(
                        "url"=>'ccp-visualizaAdicion.php?id='.$e['id_acuerdo'],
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

        public function selectNomina($filtros){
            $arrData = [];

            $sql = "SELECT  HN.id_aprob, HN.fecha, cab.valor,HN.tercero
            FROM ccpetrp_detalle AS det
            INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
            INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp 
            WHERE  HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
            AND HN.fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]'  
            AND det.cuenta LIKE '$filtros[cuenta]%'
            AND det.seccion_presupuestal = '$filtros[dependencia]' 
            AND det.codigo_vigenciag = '$filtros[vigencia_gasto]' 
            AND det.fuente = '$filtros[fuente]' 
            AND det.medio_pago = '$filtros[medio_pago]'
            AND det.meta LIKE '$filtros[proyecto][meta]%' 
            AND det.indicador_producto LIKE '$filtros[proyecto][indicador]%' 
            AND det.bpim LIKE '$filtros[proyecto][codigo]%'";

            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sql="SELECT cedulanit as documento,
                    CASE WHEN razonsocial IS NULL OR razonsocial = ''
                    THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
                    ELSE razonsocial END AS nombre FROM terceros  WHERE cedulanit = '$e[tercero]'";
                    $arrTercero = mysqli_query($this->linkbd,$sql)->fetch_assoc();
                    array_push($arrData,array(
                        "url"=>'hum-aprobarnominaver.php?idr='.$e['id_aprob'],
                        "tipo"=>"D",
                        "comprobante"=>"Obligacion nomina",
                        "consecutivo"=>$e['id_aprob'],
                        "fecha"=>$e['fecha'],
                        "estado"=>"Activo",
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['documento']."-".$arrTercero['nombre'],
                        "objeto"=>""
                    ));
                    $total+=$e['valor'];
                }
            }

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectCxp($filtros){
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];
            $arrData = [];

            $sql = "SELECT CAB.id_orden, 
            CAB.fecha, 
            DET.valor, 
            CAB.estado,
            CAB.tercero,
            CAB.conceptorden
            FROM tesoordenpago_det AS DET, tesoordenpago AS CAB
            WHERE CAB.id_orden = DET.id_orden 
            AND CAB.fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]'
            AND (DET.vigencia = '$vigenciaIni' OR DET.vigencia = '$vigenciaFin') 
            AND DET.cuentap LIKE '$filtros[cuenta]%'
            AND DET.codigo_vigenciag LIKE '$filtros[vigencia_gasto]'
            AND DET.seccion_presupuestal LIKE '$filtros[dependencia]'
            AND DET.medio_pago LIKE '$filtros[medio_pago]'
            AND DET.fuente = '$filtros[fuente]' 
            AND DET.bpim LIKE '$filtros[proyecto][codigo]%'
            AND DET.indicador_producto LIKE '$filtros[proyecto][indicador]%' 
            AND DET.meta LIKE '$filtros[proyecto][meta]%' 
            AND CAB.estado != 'R' 
            AND CAB.estado != 'N'";

            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sql="SELECT cedulanit as documento,
                    CASE WHEN razonsocial IS NULL OR razonsocial = ''
                    THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
                    ELSE razonsocial END AS nombre FROM terceros  WHERE cedulanit = '$e[tercero]'";
                    $arrTercero = $this->select($sql);
                    array_push($arrData,array(
                        "url"=>'teso-egresoverccpet.php?idop='.$e['id_orden'],
                        "tipo"=>"D",
                        "comprobante"=>"Obligacion",
                        "consecutivo"=>$e['id_orden'],
                        "fecha"=>$e['fecha'],
                        "estado"=>"Activo",
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['documento']."-".$arrTercero['nombre'],
                        "objeto"=>$e['conceptorden']
                    ));
                    $total+=$e['valor'];
                }
            }

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectRp($filtros){
            $vigenciaIni = explode("-",$filtros['fecha_inicial'])[0];
            $vigenciaFin = explode("-",$filtros['fecha_final'])[0];
            $arrData = [];

            $sql = "SELECT TB2.consvigencia, 
            TB1.fecha, 
            TB2.valor, 
            TB1.vigencia, 
            TB1.estado,
            TB1.detalle,
            TB1.tercero
            FROM ccpetrp AS TB1, ccpetrp_detalle AS TB2
            WHERE TB1.vigencia = TB2.vigencia AND TB1.consvigencia = TB2.consvigencia 
            AND (TB1.fecha BETWEEN '$filtros[fecha_inicial]' AND '$filtros[fecha_final]')
            AND (TB1.vigencia = '$vigenciaIni' OR TB1.vigencia = '$vigenciaFin')  
            AND TB2.seccion_presupuestal = '$filtros[dependencia]'
            AND TB2.medio_pago = '$filtros[medio_pago]'
            AND TB2.codigo_vigenciag = '$filtros[vigencia_gasto]' 
            AND TB2.bpim LIKE '$filtros[proyecto][codigo]%' 
            AND TB2.indicador_producto LIKE '$filtros[proyecto][indicador]%'
            AND TB2.meta LIKE '$filtros[proyecto][meta]%'
            AND TB2.cuenta LIKE '$filtros[cuenta]%' 
            AND TB1.tipo_mov = '201'
            AND TB2.tipo_mov LIKE '201' AND TB2.fuente = '$filtros[fuente]'";

            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sqlRev = "SELECT COALESCE(SUM(TB2.valor),0) as valor
                    FROM ccpetrp_detalle AS TB2, ccpetrp AS TB1
                    WHERE TB1.consvigencia = TB2.consvigencia 
                    AND TB1.vigencia = TB2.vigencia 
                    AND TB1.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                    AND TB1.consvigencia = '$e[consvigencia]'  
                    AND TB1.vigencia = '$e[vigencia]' 
                    AND (TB2.vigencia = '$vigenciaIni' OR TB2.vigencia = '$vigenciaFin')
                    AND TB2.cuenta LIKE '$filtros[cuenta]' 
                    AND TB1.tipo_mov LIKE '4%' 
                    AND TB2.tipo_mov LIKE '4%' 
                    AND TB2.bpim LIKE '$filtros[proyecto][codigo]'
                    AND TB2.indicador_producto LIKE '$filtros[proyecto][indicador]%' 
                    AND TB2.seccion_presupuestal = '$filtros[dependencia]' 
                    AND TB2.fuente = '$filtros[fuente]'
                    AND TB2.medio_pago = '$filtros[medio_pago]'
                    
                    $medioPago $vigGasto";
                    $estado = $e['estado'] != 'N' ? 'Activo' : 'Anulado';
                    $requestRev = mysqli_query($this->linkbd,$sqlRev)->fetch_assoc();
                    $valor = $e['valor'];

                    if(!empty($requestRev)){
                        $valor = $e['valor']-$requestRev['valor'];
                    }

                    $strFecha = explode("-",$e['fecha'])[0];
                    $sql="SELECT cedulanit as documento,
                    CASE WHEN razonsocial IS NULL OR razonsocial = ''
                    THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
                    ELSE razonsocial END AS nombre FROM terceros  WHERE cedulanit = '$e[tercero]'";
                    $arrTercero = mysqli_query($this->linkbd,$sql)->fetch_assoc();

                    array_push($arrData,array(
                        "url"=>'ccp-rpVisualizar.php?is='.$e['consvigencia'].'&vig='.$strFecha,
                        "tipo"=>"D",
                        "comprobante"=>"Compromisos",
                        "consecutivo"=>$e['consvigencia'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$valor,
                        "tercero"=>$arrTercero['documento']."-".$arrTercero['nombre'],
                        "objeto"=>$e['detalle']
                    ));
                    $total+=$valor;
                }
            }

            array_push($arrData,array(
                "tipo"=>"T",
                "comprobante"=>"Total compromisos",
                "valor"=>$total,
            ));

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectCdp($cuenta,$secPresupuestal,$vigGasto,$medioPago,$fuente,$bpim,$programatico,$strFechaInicial,$strFechaFinal){
            $arrData = [];
            $vigGasto = $vigGasto != 0 ? " AND TB2.codigo_vigenciag LIKE '$vigGasto'" : "";
            $secPresupuestal = $secPresupuestal != 0 ? " AND TB2.seccion_presupuestal LIKE '$secPresupuestal'" : "";
            $medioPago = $medioPago != 0 ? " AND TB2.medio_pago LIKE '$medioPago' " : "";

            $sql = "SELECT TB2.consvigencia, TB1.fecha,TB1.solicita,TB1.objeto, TB2.valor, TB2.vigencia, TB1.estado
            FROM ccpetcdp AS TB1, ccpetcdp_detalle AS TB2
            WHERE TB1.vigencia = TB2.vigencia AND TB1.consvigencia = TB2.consvigencia $secPresupuestal $medioPago $vigGasto
            AND TB2.fuente = '$fuente' AND TB2.cuenta LIKE '%$cuenta%' AND TB2.tipo_mov LIKE '201' AND TB1.tipo_mov LIKE '201'
            AND TB2.bpim LIKE '%$bpim%' AND TB2.indicador_producto LIKE '%$programatico%'
            AND TB1.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";

            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sqlCdpRev = "SELECT COALESCE(SUM(TB2.valor),0) as valor
                    FROM ccpetcdp AS TB1, ccpetcdp_detalle AS TB2
                    WHERE TB1.vigencia = TB2.vigencia AND TB1.consvigencia = TB2.consvigencia AND TB1.consvigencia = '$e[consvigencia]'
                    $secPresupuestal $medioPago $vigGasto AND TB2.cuenta LIKE '%$cuenta%' AND TB2.tipo_mov LIKE '4%'
                    AND TB1.tipo_mov LIKE '4%' AND TB2.bpim LIKE '%$bpim%' AND TB2.indicador_producto LIKE '%$programatico%'
                    AND TB1.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND TB2.fuente = '$fuente'";
                    $estado = $e['estado'] != 'N' ? 'Activo' : 'Anulado';
                    $requestCdp = mysqli_query($this->linkbd,$sqlCdpRev)->fetch_assoc();
                    $valor = $e['valor'];
                    if(!empty($requestCdp)){
                        $valor = $e['valor']-$requestCdp['valor'];
                    }
                    $strFecha = explode("-",$e['fecha'])[0];
                    $sql="SELECT cedulanit as documento,
                    CASE WHEN razonsocial IS NULL OR razonsocial = ''
                    THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
                    ELSE razonsocial END AS nombre FROM terceros  WHERE CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2) = '$e[solicita]'
                    OR razonsocial = '$e[solicita]'";
                    $arrTercero = mysqli_query($this->linkbd,$sql)->fetch_assoc();
                    array_push($arrData,array(
                        "url"=>'ccp-cdpVisualizar.php?is='.$e['consvigencia'].'&vig='.$strFecha,
                        "tipo"=>"D",
                        "comprobante"=>"Disponibilidad",
                        "consecutivo"=>$e['consvigencia'],
                        "fecha"=>$e['fecha'],
                        "estado"=>$estado,
                        "valor"=>$valor,
                        "tercero"=>!empty($arrTercero) ? $arrTercero['documento']."-".$arrTercero['nombre'] : $e['solicita'],
                        "objeto"=>$e['objeto']
                    ));
                    $total+=$valor;
                }
            }

            array_push($arrData,array(
                "tipo"=>"T",
                "comprobante"=>"Total disponibilidad",
                "valor"=>$total,
            ));

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectEgresosNomina($cuenta,$secPresupuestal,$vigGasto,$medioPago,$fuente,$bpim,$programatico,$strFechaInicial,$strFechaFinal){
            $vigenciaIni = explode("-",$strFechaInicial)[0];
            $vigenciaFin = explode("-",$strFechaFinal)[0];
            $arrData = [];
            $vigGasto = $vigGasto != 0 ? " AND TD.vigencia_gasto LIKE '$vigGasto'" : "";
            $secPresupuestal = $secPresupuestal != 0 ? " AND TD.seccion_presupuestal LIKE '$secPresupuestal'" : "";
            $medioPago = !is_numeric($medioPago) ? " AND TD.medio_pago LIKE '$medioPago' " : "";

            $sql = "SELECT TE.id_egreso, TE.fecha, TD.valordevengado as valor,TE.concepto,TE.tercero
            FROM tesoegresosnomina_det AS TD, tesoegresosnomina AS TE
            WHERE (TE.vigencia = '$vigenciaIni' OR TE.vigencia = '$vigenciaFin') AND TE.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND TD.id_egreso = TE.id_egreso AND TE.estado = 'S' AND NOT(TD.tipo='SE' OR TD.tipo='PE' OR TD.tipo='DS' OR TD.tipo='RE' OR TD.tipo='FS')
            AND TD.cuentap LIKE '%$cuenta%' $secPresupuestal $vigGasto $medioPago AND TD.fuente = '$fuente' AND TD.bpin LIKE '%$bpim%'
            AND TD.indicador_producto LIKE '%$programatico%'";

            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sql="SELECT cedulanit as documento,
                    CASE WHEN razonsocial IS NULL OR razonsocial = ''
                    THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
                    ELSE razonsocial END AS nombre FROM terceros  WHERE cedulanit = '$e[tercero]'";
                    $arrTercero = $this->select($sql);
                    array_push($arrData,array(
                        "url"=>'teso-pagonominaver.php?idegre='.$e['id_egreso'],
                        "tipo"=>"D",
                        "comprobante"=>"Egresos nomina",
                        "consecutivo"=>$e['id_egreso'],
                        "fecha"=>$e['fecha'],
                        "estado"=>"Activo",
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['documento']."-".$arrTercero['nombre'],
                        "objeto"=>$e['concepto']
                    ));
                    $total+=$e['valor'];
                }
            }

            return array("data"=>$arrData,"total"=>$total);
        }

        public function selectEgresos($cuenta,$secPresupuestal,$vigGasto,$medioPago,$fuente,$bpim,$programatico,$strFechaInicial,$strFechaFinal){
            $vigenciaIni = explode("-",$strFechaInicial)[0];
            $vigenciaFin = explode("-",$strFechaFinal)[0];
            $arrData = [];
            $vigGasto = $vigGasto != 0 ? " AND TD.codigo_vigenciag LIKE '$vigGasto'" : "";
            $secPresupuestal = $secPresupuestal != 0 ? " AND TD.seccion_presupuestal LIKE '$secPresupuestal'" : "";
            $medioPago = !is_numeric($medioPago) ? " AND TD.medio_pago LIKE '$medioPago' " : "";

            $sql = "SELECT TE.id_egreso, TE.fecha, TD.valor,TE.tercero,TE.concepto
            FROM tesoordenpago_det AS TD, tesoegresos AS TE
            WHERE (TD.vigencia = '$vigenciaIni' OR TD.vigencia = '$vigenciaFin') AND TE.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND TE.estado != 'N' AND TE.estado != 'R' AND TD.id_orden = TE.id_orden AND TD.cuentap LIKE '%$cuenta%' $secPresupuestal
            $vigGasto $medioPago AND TD.bpim LIKE '%$bpim%' AND TD.indicador_producto LIKE '%$programatico%'
            AND TD.fuente = '$fuente'";
            
            $request = $this->select_all($sql);
            $total = 0;

            if(!empty($request)){
                foreach ($request as $e) {
                    $sql="SELECT cedulanit as documento,
                    CASE WHEN razonsocial IS NULL OR razonsocial = ''
                    THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
                    ELSE razonsocial END AS nombre FROM terceros  WHERE cedulanit = '$e[tercero]'";
                    $arrTercero = $this->select($sql);
                    array_push($arrData,array(
                        "url"=>'teso-girarchequesver-ccpet.php?idegre='.$e['id_egreso'],
                        "tipo"=>"D",
                        "comprobante"=>"Egresos",
                        "consecutivo"=>$e['id_egreso'],
                        "fecha"=>$e['fecha'],
                        "estado"=>"Activo",
                        "valor"=>$e['valor'],
                        "tercero"=>$arrTercero['documento']."-".$arrTercero['nombre'],
                        "objeto"=>$e['concepto']
                    ));
                    $total+=$e['valor'];
                }
            }

            return array("data"=>$arrData,"total"=>$total);
        }
    }
?>
