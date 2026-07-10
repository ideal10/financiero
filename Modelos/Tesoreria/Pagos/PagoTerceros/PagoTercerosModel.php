<?php
    class PagoTercerosModel extends Mysql {
        private $data;
        private $id;
        private $comprobante;
        private $cuenta;

        function __construct(){
            parent::__construct();

            $this->comprobante = 12;
        }

        public function insertDatos($data){
            $this->data = $data;
            $this->cuenta = $this->data["forma"] != "caja" ? $this->data["banco"]["cuenta"] : HelperContabilidad::getCuentaCaja();

            $sql ="INSERT INTO tesopagoterceros(
                tercero,
                banco,
                valor,
                mes,
                concepto,
                cc,
                estado,
                fecha,
                anos
            ) VALUES(?,?,?,?,?,?,?,?,?)";

            $this->id = $this->insert($sql,[
                $this->data["tercero"]["cedulanit"],
                $this->cuenta,
                $this->data["total_pago"],
                $this->data["mes"],
                $this->data["concepto"],
                "01",
                "S",
                $this->data["fecha"],
                $this->data["vigencia"]
            ]);

            HelperContabilidad::setComprobanteCab(
                [
                    "consecutivo"=>$this->id,
                    "fecha"=>$this->data["fecha"],
                    "concepto"=>$this->data["concepto"],
                    "total"=> $this->data["total_pago"],
                    "comprobante"=>$this->comprobante,
                    "con"=>$this
                ]
            );

            $this->insertDatosDet();

            return $this->id;
        }

        public function insertDatosDet(){
            $detalle = $this->data["retenciones"];

            foreach($detalle as $det){
                $retenciones = $det["detalle"];
                foreach($retenciones as $ret){
                    $sql = "INSERT INTO tesopagoterceros_det(
                        id_pago,
                        movimiento,
                        tipo,
                        valor,
                        cuenta,
                        estado,
                        anio,
                        cc,
                        destino,
                        consecutivo
                    ) VALUES(?,?,?,?,?,?,?,?,?,?)";

                    $this->insert($sql,[
                        $this->id,
                        $ret["codigo"],
                        $ret["sigla"],
                        $ret["valor"],
                        $ret["cuenta"],
                        "S",
                        $this->data["vigencia"],
                        $ret["cc"],
                        $det["destino"],
                        $ret["consecutivo"],
                    ]);

                    HelperContabilidad::setComprobanteDet([
                        "conceptos"=>[
                            [
                                "debito"=>"S",
                                "credito"=>"N",
                                "cuenta"=>$ret["cuenta"],
                            ],
                            [
                                "debito"=>"N",
                                "credito"=>"S",
                                "cuenta"=>$this->cuenta,
                            ]
                        ],
                        "consecutivo"=>$this->id,
                        "comprobante"=>$this->comprobante,
                        "centro"=>$ret["cc"],
                        "valor"=>$ret["valor"],
                        "tercero"=>$this->data["tercero"]["cedulanit"],
                        "descripcion"=>"PAGO RECAUDO A TERCERO MES {$this->data["mes"]} DEL {$this->data["vigencia"]}",
                        "vigencia"=>$this->data["vigencia"],
                    ]);
                }
            }
        }

        public function selectDatos(array $filtros){
            $intPaginaNow = $filtros['pagina'];
            $intPaginas = $filtros['paginas'];
            $strFechaInicial = $filtros['fecha_inicial'];
            $strFechaFinal = $filtros['fecha_final'];
            $strCodigo = $filtros['codigo'];
            $strTercero = $filtros['tercero'];
            $strBuscar =$filtros['buscar'];

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
           

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }            

            $sql = "SELECT 
            id_pago as id,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,
            concepto,
            estado,
            tercero,
            banco,
            valor 
            FROM tesopagoterceros
            WHERE id_pago LIKE '$strCodigo%'
            AND concepto LIKE '$strBuscar%'
            AND tercero LIKE '$strTercero%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            ORDER BY id_pago DESC $limit";
            
            $sqlTotal = "SELECT  count(*) as total
            FROM tesopagoterceros
            WHERE id_pago LIKE '$strCodigo%'
            AND concepto LIKE '$strBuscar%'
            AND tercero LIKE '$strTercero%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' ";

            $request = $this->select_all($sql);

            foreach($request as &$req){
                $req["tercero"] = getTercero($req["tercero"]);
                $req["banco"] = HelperVarios::getCuentaBanco($request["banco"]);
            }

            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);

            //calcular las paginas
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array(
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages
            );

            return $arrResponse;
            
        }

        public function selectDato($id){
            $sql = "SELECT *,anos as vigencia,
            id_pago as consecutivo,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha_formato 
            FROM tesopagoterceros WHERE id_pago =?";

            $request = $this->select($sql,[$id]);

            if(!empty($request)){
                $sqlRet = "SELECT * FROM tesoretenciones WHERE estado = 'S'";
                $retenciones = $this->select_all($sqlRet);
                $arrRetenciones = [];
                
                foreach($retenciones as $ret){
                    $arrRetenciones[$ret["codigo"]] = $ret["nombre"];
                }
            
                $sql = "SELECT * FROM tesopagoterceros_det WHERE id_pago =?";
                $detalle = $this->select_all($sql,[$id]);

                foreach($detalle as &$det){
                    $det["nombre"] = $arrRetenciones[$det["movimiento"]];
                }

                $request["tercero"] = getTercero($request["tercero"]);
                $request["banco"] = HelperVarios::getCuentaBanco($request["banco"]);
                $request["retenciones"][0]["detalle"] = $detalle;
            }

            return $request;
        }

        public function delDatos($id){
            $this->update("UPDATE tesopagoterceros SET estado =? WHERE id_pago = ? ",["N",$id]);
            $this->update("UPDATE comprobante_cab SET estado =? WHERE numerotipo = ? AND tipo_comp = ?",[0,$id,$this->comprobante]);
        }

        public function selectRetenciones(){
            $sql = "SELECT cab.id,det.codigo,cab.nombre,cab.tipo,det.destino 
            FROM tesoretenciones cab
            INNER JOIN tesoretenciones_det det ON cab.codigo = det.codigo
            WHERE cab.estado = 'S' GROUP BY cab.codigo ORDER BY cab.codigo";
            $request = $this->select_all($sql);
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['opcion_nombre'] = "Retención";
                    $request[$i]['sigla'] = "R";
                    $request[$i]['todo'] = "T";
                }
            }
            return $request;
        }

        public function selectIngresos(){
            $sql = "SELECT codigo,nombre,tipo,terceros as destino FROM tesoingresos WHERE estado = 'S' ORDER BY codigo";
            $request = $this->select_all($sql);
            $total = count($request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['opcion_nombre'] = "Ingreso";
                    $request[$i]['sigla'] = "I";
                    $request[$i]['todo'] = "T";
                }
            }
            return $request;
        }

        public function selectRetencion($data){
            $d = $data['data'];
            $mes = $data['mes'];
            $vigencia = $data['vigencia'];
            $retencion = $data['retencion'];
            $arrData = [];

            $sql = "SELECT coalesce(SUM(ret.valor),0) as valor 
            FROM humnomina_det_desc AS ret 
            INNER JOIN humnomina AS nom on ret.id_nom = nom.id_nom 
            WHERE ret.tipo_descuento = 'RE' AND ret.tipo_retencion = '$retencion' 
            AND nom.vigencia = '$vigencia' 
            AND nom.mes = '$mes' AND ret.estado = 'S'";

            $sqlConceptoCodigo = "SELECT T2.conceptoingreso as codigo 
            FROM tesoretenciones T1, tesoretenciones_det T2 
            WHERE T1.codigo = T2.codigo AND T1.id = '$retencion'";
			$codigo = $this->select($sqlConceptoCodigo)['codigo'];

            $sqlConcepto = "SELECT * FROM conceptoscontables_det 
            WHERE codigo='$codigo'
            AND modulo=2 
            AND cc = '01' 
            ORDER BY fechainicial DESC";

            $arrConcepto = $this->select($sqlConcepto);

            $d['consecutivo'] = 0;
            $d['valor'] = $this->select($sql)['valor'];
            $d['cuenta'] = $arrConcepto['cuenta'];
            return $d;
        }

        public function selectPagoTerceros($data){
            $d = $data['data'];
            $mes = $data['mes'];
            $vigencia = $data['vigencia'];
            $arrData = [];

            $sql="SELECT tr.id_retencion,
            tr.valor,
            tp.banco,
            tp.id_pago,
            tr.valor,
            tp.tercero,
            tp.cc
            FROM tesopagotercerosvigant_retenciones AS tr
            LEFT JOIN tesopagotercerosvigant AS tp ON tp.id_pago=tr.id_egreso
            WHERE  tp.estado='S' AND MONTH(tp.fecha) = '$mes' AND YEAR(tp.fecha) = '$vigencia'
            AND tr.id_retencion='$d[id]' ORDER BY tp.id_pago";

            $request = $this->select_all($sql);
            $condicion = $d['tipo'] == "C" ? "AND destino='$d[destino]' AND conceptoingreso!= '-1'" : "";

            foreach ($request as $req) {
                $sql="SELECT * FROM tesoretenciones_det 
                WHERE codigo='$req[id_retencion]' $condicion 
                ORDER BY porcentaje DESC";

                $retenciones = $this->select_all($sql);
                foreach ($retenciones as $ret) {
                    if($ret['tipo'] == 'C' && $ret['destino'] != $d['destino']){
                        continue;
                    }

                    $sql = "SELECT * FROM conceptoscontables_det 
                    WHERE codigo='$ret[codigo]'
                    AND modulo='$ret[modulo]' 
                    AND tipo='RI' 
                    AND cc LIKE '$req[cc]' 
                    ORDER BY fechainicial DESC";

                    $arrConcepto = $this->select($sql);
                    if(!empty($arrConcepto['cuenta'])){
                        $porcentaje = $ret['porcentaje'];
                        $valor = $ret['valor'];

                        if($d['tipo'] == "C"){
                            if($porcentaje <= 100){
                                $valor = $req['valor']*($porcentaje/100);
                            }
                        }

                        $d["cc"] = $req["cc"];
                        $d['consecutivo'] = $req['id_retencion'];
                        $d['cuenta'] = $arrConcepto['cuenta'];
                        $d['valor'] = $valor;

                        if($valor > 0){
                            array_push($arrData,$d);
                        }
                    }
                }
            }

            return $arrData;
        }

        public function selectOrdenPago($data){
            $d = $data['data'];
            $mes = $data['mes'] >= 10 ? $data['mes'] : "0".$data['mes'];
            $vigencia = $data['vigencia'];
            $parametros = $data['parametros'];
            $arrData = [];

            if($parametros == 1){
                $sql="SELECT DISTINCT tr.id_retencion,
                tr.valor,
                tp.base,
                tp.iva,
                tp.id_orden
                FROM tesoordenpago as tp
                INNER JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                WHERE MONTH(tp.fecha) =  '$mes' AND YEAR(tp.fecha) = '$vigencia' AND tr.id_retencion='$d[id]'
                AND tp.estado!='R' AND tp.estado!='N' AND tp.tipo_mov='201'  ORDER BY tp.id_orden";

            }else{
                $sql="SELECT tr.id_retencion,
                tr.valor,
                tp.base,
                tp.iva,
                tp.id_orden
                FROM tesoordenpago AS tp
                INNER JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                WHERE tp.estado!='N' AND MONTH(te.fecha) =  '$mes' AND YEAR(te.fecha) = '$vigencia'
                AND tr.id_retencion='$d[id]' AND tp.tipo_mov='201'";
            }   

            $request = $this->select_all($sql);
            foreach ($request as $req) {
                $sql = "SELECT valor, cc FROM tesoordenpago_det WHERE id_orden='$req[id_orden]'";
                $orden = $this->select_all($sql);
                $total = 0;

                foreach ($orden as $ord) {
                    $total +=$ord['valor'];
                }

                foreach ($orden as $ord) {
                    if($parametros == 1){
                        $condicion = $d['tipo'] == "C" ? "AND destino='$d[destino]' AND conceptoingreso!= '-1'" : "";
                        $sql="SELECT * FROM tesoretenciones_det WHERE codigo='$req[id_retencion]' $condicion ORDER BY porcentaje DESC";
                    }else{
                        $condicion = $d['tipo'] == "C" ? "AND tesoretenciones_det.destino='$d[destino]'" : "";
                        $sql="SELECT * FROM tesoretenciones, tesoretenciones_det  WHERE tesoretenciones_det.codigo='$req[id_retencion]'
                        AND tesoretenciones.id=tesoretenciones_det.codigo $condicion ORDER BY porcentaje DESC";
                    }

                    $retPorcentaje = $ord['valor']/$total;
                    $retenciones = $this->select_all($sql);

                    foreach ($retenciones as $ret) {
                        if($parametros !=1 && $ret['tipo'] == 'C' && $ret['destino'] != $d['destino']){
                            continue;
                        }
    
                        $sql = "SELECT * FROM conceptoscontables_det 
                        WHERE codigo='$ret[codigo]'
                        AND modulo='$ret[modulo]' 
                        AND tipo='RI' 
                        AND cc LIKE '$ord[cc]' 
                        ORDER BY fechainicial DESC";

    
                        $arrConcepto = $this->select($sql);
                        if(!empty($arrConcepto['cuenta'])){
                            $porcentaje = $ret['porcentaje'];
                            $valor = $req['valor'];
                            $valor = ($valor*($porcentaje/100))*$retPorcentaje;

                            $d["cc"] = $ord["cc"];
                            $d['consecutivo'] = $req['id_orden'];
                            $d['cuenta'] = $arrConcepto['cuenta'];
                            $d['valor'] = round($valor);
    
                            if($valor > 0){
                                array_push($arrData,$d);
                            }
                        }
                    }
                }
                
            }

            return $arrData;
        }

        public function selectRecaudosTransferencias($data){
            $d = $data['data'];
            $mes = $data['mes'];
            $vigencia = $data['vigencia'];
            $arrData = [];

            $sql="SELECT DISTINCT td.ingreso,
            sum(td.valor) as valor,
            tr.banco as tercero_banco,
            tr.ncuentaban as cuenta_banco,
            tr.valortotal,
            tr.id_recaudo,
            tr.tercero
            FROM tesorecaudotransferencia_det td
            INNER JOIN tesorecaudotransferencia tr ON td.id_recaudo=tr.id_recaudo
            WHERE tr.estado='S' 
            AND MONTH(tr.fecha) = '$mes' AND YEAR(tr.fecha) = '$vigencia'
            AND td.ingreso='$d[id]' GROUP BY td.ingreso";

            $request = $this->select_all($sql);
            
            
            foreach ($request as $req) {
                $element = [];
                $arrRecaudo = $request[$i];
                $sql_ingreso="SELECT * FROM  tesoingresos_det WHERE codigo='$req[ingreso]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$req[ingreso]')";

                $ingresos = $this->select_all($sql);

                foreach ($ingresos as $ingr) {
                    $sql = "SELECT * FROM conceptoscontables_det WHERE codigo='$ingr[concepto]'
                    AND modulo='4' AND tipo='C' AND cuenta LIKE '2%' 
                    ORDER BY fechainicial DESC";

                    $arrConcepto = $this->select($sql);

                    if(!empty($arrConcepto['cuenta'])){
                        $porcentaje = $ingr['porcentaje'];
                        $d['valor'] = $req['valor']*($porcentaje/100);
                        $d['cuenta'] = $arrConcepto['cuenta'];
                        $d['cc'] = $arrConcepto['cc'];

                        if($d['valor'] > 0){
                            array_push($arrData,$d);
                        }
                    }
                }
            }

            return $arrData;
        }

        public function selectRecaudosPropios($data){
            $d = $data['data'];
            $mes = $data['mes'];
            $vigencia = $data['vigencia'];
            $arrData = [];

            $sql="SELECT DISTINCT td.ingreso,
            sum(td.valor) as valor,
            trc.cuentabanco,
            trc.cuentacaja,
            trc.id_recibos,
            tr.tercero,
            tc.ncuentaban as cuenta_banco,
            tc.tercero as tercero_banco
            FROM tesosinreciboscaja_det td
            INNER JOIN tesosinreciboscaja trc ON td.id_recibos=trc.id_recibos
            LEFT JOIN tesosinrecaudos tr ON trc.id_recaudo=tr.id_recaudo
            LEFT JOIN tesobancosctas as tc ON tc.cuenta = trc.cuentabanco
            WHERE trc.estado='S' AND 
            AND MONTH(trc.fecha) = '$mes' AND YEAR(trc.fecha) = '$vigencia'
            AND td.ingreso='$d[codigo]' 
            GROUP BY trc.id_recibos";

            $request = $this->select_all($sql);
            
            foreach ($request as $req) {
                $sql="SELECT * FROM  tesoingresos_det 
                WHERE codigo='$req[ingreso]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$req[ingreso]')";

                $ingresos = $this->select_all($sql);
                foreach ($ingresos as $ingr) {
                    $sql = "SELECT * FROM conceptoscontables_det 
                    WHERE codigo='$ingr[concepto]'
                    AND modulo='4' 
                    AND tipo='C' 
                    AND (cuenta LIKE '4%' OR cuenta LIKE '2%'
                    OR cuenta LIKE '4%' OR cuenta LIKE '3%' OR cuenta LIKE '1%')
                    ORDER BY fechainicial DESC";

                    $arrConcepto = $this->select($sql);
                    if(!empty($arrConcepto)){
                        $porcentaje = $ingr['porcentaje'];
                        $d['valor'] = $req['valor']*($porcentaje/100);
                        $d['cuenta'] = $arrConcepto['cuenta'];
                        $d['cc'] = $arrConcepto['cc'];

                        if($d['valor'] > 0){
                            array_push($arrData,$d);
                            break;
                        }
                    }
                }
            }

            return $arrData;
        }

        public function selectRecaudos($data){
            $d = $data['data'];
            $mes = $data['mes'];
            $vigencia = $data['vigencia'];
            $arrData = [];

            $sql="SELECT trd.ingreso,
            trd.valor,
            trc.cuentabanco,
            trc.cuentacaja,
            trc.id_recibos,
            tr.id_recaudo,
            tr.tercero,
            tc.ncuentaban as cuenta_banco,
            tc.tercero as tercero_banco
            FROM tesorecaudos tr
            INNER JOIN tesorecaudos_det trd ON tr.id_recaudo=trd.id_recaudo
            LEFT JOIN tesoreciboscaja trc ON tr.id_recaudo=trc.id_recaudo
            LEFT JOIN tesobancosctas as tc ON tc.cuenta = trc.cuentabanco
            WHERE tr.estado='P' AND MONTH(tr.fecha) = '$mes' AND YEAR(tr.fecha) = '$vigencia'
            AND trd.ingreso='$d[codigo]' AND trc.tipo=3";

            $request = $this->select_all($sql);
            foreach ($request as $req) {
                $element = [];
                $arrRecaudo = $request[$i];
                $sql="SELECT * FROM  tesoingresos_det 
                WHERE codigo='$req[ingreso]'
                AND vigencia =
                (
                    SELECT MAX(vigencia) 
                    FROM tesoingresos_det
                    WHERE codigo = '$req[ingreso]'
                )";

                $ingresos = $this->select_all($sql);
                foreach ($ingresos as $ingr) {
                    $sql = "SELECT * FROM conceptoscontables_det 
                    WHERE codigo='$ingr[concepto]'
                    AND modulo='4' 
                    AND tipo='C' 
                    AND cuenta LIKE '2%' 
                    ORDER BY fechainicial DESC";
                    
                    $arrConcepto = $this->select($sql);
                    if(!empty($arrConcepto['cuenta'])){
                        $porcentaje = $ingr['porcentaje'];
                        $d['valor'] = $req['valor']*($porcentaje/100);
                        $d['cuenta'] = $arrConcepto['cuenta'];
                        $d['cc'] = $arrConcepto['cc'];
                        
                        if($d['valor'] > 0){
                            array_push($arrData,$d);
                        }
                    }
                }
            }

            return $arrData;
        }

        public function selectParametros(){
            $sql="SELECT conta_pago FROM tesoparametros";
            $request = $this->select($sql)['conta_pago'];
            return $request;
        }

        public function selectCodigoRetencion(){
            $id = HelperNomina::getParametrosNomina()['retencion'];
            $sql = "SELECT COALESCE(codigo,'') as codigo FROM tesoretenciones WHERE  id = $id";
            $request = $this->select($sql)['codigo'];
            return $request;
        }
    }
?>
