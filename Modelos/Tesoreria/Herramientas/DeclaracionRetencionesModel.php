<?php
    class DeclaracionRetencionesModel extends Mysql{
        private $contabilizaRete;
        public function __construct(){
            $this->contabilizaRete = HelperTesoreria::getContabilizaPago();
            parent::__construct();
        }

        public function selectRecaudosTransferencias($strFechaInicial,$strFechaFinal,$data,$tipo){
            
            $arrData = [];
            $sql="SELECT DISTINCT td.ingreso,
            sum(td.valor) as valor,
            tr.banco as tercero_banco,
            tr.ncuentaban as cuenta_banco,
            tr.valortotal,
            tr.id_recaudo,
            tr.tercero,
            tr.concepto
            FROM tesorecaudotransferencia_det td
            INNER JOIN tesorecaudotransferencia tr ON td.id_recaudo=tr.id_recaudo
            WHERE tr.estado='S' 
            AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND td.ingreso='$data[codigo]' 
            GROUP BY td.ingreso";

            $request = $this->select_all($sql);
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $element = [];
                $arrRecaudo = $request[$i];
                $sql_ingreso="SELECT * FROM  tesoingresos_det WHERE codigo='$arrRecaudo[ingreso]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$arrRecaudo[ingreso]')";
                $request_ingreso = $this->select_all($sql_ingreso);
                $totalRecaudo = count(is_countable($request_ingreso) ? $request_ingreso : (array) $request_ingreso);
                for ($j=0; $j < $totalRecaudo ; $j++) {
                    $arrIngreso = $request_ingreso[$j];
                    $sql_concepto = "SELECT * FROM conceptoscontables_det WHERE codigo='$arrIngreso[concepto]'
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' AND (cuenta LIKE '4%' OR cuenta LIKE '2%'
                    OR cuenta LIKE '4%' OR cuenta LIKE '3%' OR cuenta LIKE '1%') ORDER BY fechainicial DESC";
                    $arrConcepto =$this->select($sql_concepto);
                    if(!empty($arrConcepto['cuenta'])){ 
                        $porcentaje = $arrIngreso['porcentaje'];
                        $element['nombre'] = $data["sigla"]."-".$data["codigo"]."-".$data['nombre'];
                        $element['nombre_retencion'] = $data['nombre'];
                        $element['codigo'] = $data['codigo'];
                        $element['sigla'] = $data['sigla'];
                        $element['valor'] = $arrRecaudo['valor']*($porcentaje/100);
                        $element['cuentas'] = $arrRecaudo['valor'];
                        $element['bancos'] = $arrRecaudo['id_recibos'];
                        $element['cuenta_bancos'] = $arrRecaudo['id_recaudo'];
                        $element['tercero'] = $arrRecaudo['tercero'];
                        $element['descuentos'] = $arrRecaudo['ingreso'];
                        $element['concepto'] = $arrRecaudo['concepto'];
                        $element['nombre_descuentos'] = $data['nombre'];
                        $element['nombre_tercero'] = getNombreTercero($arrRecaudo['tercero']);
                        $element['cuenta_banco'] = $arrRecaudo['cuenta_banco'];
                        $element['tercero_banco'] = $arrRecaudo['tercero_banco'] !="" ? getNombreTercero($arrRecaudo['tercero_banco']) : $arrRecaudo['tercero_banco'];
                        array_push($arrData,$element);
                    }
                }
            }
            return $arrData;
        }

        public function selectRecaudosPropios($strFechaInicial,$strFechaFinal,$data,$tipo){
            $arrData = [];
            $sql="SELECT DISTINCT tesosinrecaudos_det.ingreso,
            sum(tesosinrecaudos_det.valor) as valor,
            tesosinrecaudos.id_recaudo,
            tesosinrecaudos.tercero,
            tesosinrecaudos.concepto
            FROM tesosinrecaudos_det,tesosinrecaudos
            WHERE tesosinrecaudos.estado!='N' AND tesosinrecaudos.estado!='R'
            AND tesosinrecaudos.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesosinrecaudos_det.ingreso='$data[codigo]'
            AND tesosinrecaudos_det.id_recaudo=tesosinrecaudos.id_recaudo
            GROUP BY tesosinrecaudos.id_recaudo";

            if($tipo != "documento"){
                $sql="SELECT DISTINCT td.ingreso,
                sum(td.valor) as valor,
                trc.cuentabanco,
                trc.cuentacaja,
                trc.id_recibos,
                tr.tercero,
                tc.ncuentaban as cuenta_banco,
                tc.tercero as tercero_banco,
                trc.id_recibos
                FROM tesosinreciboscaja_det td
                INNER JOIN tesosinreciboscaja trc ON td.id_recibos=trc.id_recibos
                LEFT JOIN tesosinrecaudos tr ON trc.id_recaudo=tr.id_recaudo
                LEFT JOIN tesobancosctas as tc ON tc.cuenta = trc.cuentabanco
                WHERE trc.estado='S' AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND td.ingreso='$data[codigo]' GROUP BY trc.id_recibos";
            }

            $request = $this->select_all($sql);
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $element = [];
                $arrRecaudo = $request[$i];
                $sql_ingreso="SELECT * FROM  tesoingresos_det WHERE codigo='$arrRecaudo[ingreso]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$arrRecaudo[ingreso]')";
                $request_ingreso = $this->select_all($sql_ingreso);
                $totalRecaudo = count(is_countable($request_ingreso) ? $request_ingreso : (array) $request_ingreso);
                for ($j=0; $j < $totalRecaudo ; $j++) {
                    $arrIngreso = $request_ingreso[$j];
                    $sql_concepto = "SELECT * FROM conceptoscontables_det WHERE codigo='$arrIngreso[concepto]'
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' AND (cuenta LIKE '4%' OR cuenta LIKE '2%'
                    OR cuenta LIKE '4%' OR cuenta LIKE '3%' OR cuenta LIKE '1%')
                    ORDER BY fechainicial DESC";
                    $arrConcepto = $this->select($sql_concepto);
                    if(!empty($arrConcepto)){
                        $porcentaje = $arrIngreso['porcentaje'];
                        $element['nombre_retencion'] = $data['nombre'];
                        $element['codigo'] = $data['codigo'];
                        $element['sigla'] = $data['sigla'];
                        $element['nombre'] = $data["sigla"]."-".$data["codigo"]."-".$data['nombre'];
                        $element['valor'] = $arrRecaudo['valor']*($porcentaje/100);
                        $element['cuentas'] = $arrRecaudo['valor'];
                        $element['bancos'] = $arrRecaudo['id_recibos'];
                        $element['cuenta_bancos'] = $arrRecaudo['id_recaudo'];
                        $element['tercero'] = $arrRecaudo['tercero'];
                        $element['descuentos'] = $arrRecaudo['ingreso'];
                        $element['concepto'] = $arrRecaudo['concepto'];
                        $element['cuenta_banco'] = $arrRecaudo['cuenta_banco'];
                        $element['nombre_descuentos'] = $data['nombre'];
                        $element['nombre_tercero'] = getNombreTercero($arrRecaudo['tercero']);
                        $element['tercero_banco'] = $arrRecaudo['tercero_banco'] !="" ? getNombreTercero($arrRecaudo['tercero_banco']) : $arrRecaudo['tercero_banco'];
                        array_push($arrData,$element);
                        break;
                    }
                }
            }
            return $arrData;
        }

        public function selectRecaudos($strFechaInicial,$strFechaFinal,$data,$tipo){
            $arrData = [];
            $sql="SELECT tesorecaudos_det.ingreso,
            tesorecaudos_det.valor,
            tesoreciboscaja.cuentabanco,
            tesoreciboscaja.cuentacaja,
            tesoreciboscaja.id_recibos,
            tesorecaudos.id_recaudo,
            tesorecaudos.concepto,
            tesorecaudos.tercero FROM tesorecaudos, tesorecaudos_det,tesoreciboscaja
            WHERE tesorecaudos.estado='P'
            AND tesoreciboscaja.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesorecaudos_det.ingreso='$data[codigo]'
            AND tesorecaudos.id_recaudo=tesorecaudos_det.id_recaudo
            AND tesorecaudos.id_recaudo=tesoreciboscaja.id_recaudo
            AND tesoreciboscaja.tipo=3";

            if($tipo != "documento"){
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
                WHERE tr.estado='P' AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND trd.ingreso='$data[codigo]' AND trc.tipo=3";
            }

            $request = $this->select_all($sql);
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $element = [];
                $arrRecaudo = $request[$i];
                $sql_ingreso="SELECT * FROM  tesoingresos_det WHERE codigo='$arrRecaudo[ingreso]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$arrRecaudo[ingreso]')";
                $request_ingreso =  $this->select_all($sql_ingreso);
                $totalRecaudo = count(is_countable($request_ingreso) ? $request_ingreso : (array) $request_ingreso);
                for ($j=0; $j < $totalRecaudo ; $j++) {
                    $arrIngreso = $request_ingreso[$j];
                    $sql_concepto = "SELECT * FROM conceptoscontables_det WHERE codigo='$arrIngreso[concepto]'
                    AND modulo='4' AND tipo='C' AND fechainicial < '$strFechaFinal' AND (cuenta LIKE '4%' OR cuenta LIKE '2%'
                    OR cuenta LIKE '4%' OR cuenta LIKE '3%' OR cuenta LIKE '1%') ORDER BY fechainicial DESC";
                    $arrConcepto = $this->select($sql_concepto);
                    if(!empty($arrConcepto['cuenta'])){
                        $porcentaje = $arrIngreso['porcentaje'];
                        $element['nombre'] = $data["sigla"]."-".$data["codigo"]."-".$data['nombre'];
                        $element['nombre_retencion'] = $data['nombre'];
                        $element['codigo'] = $data['codigo'];
                        $element['sigla'] = $data['sigla'];
                        $element['valor'] = $arrRecaudo['valor']*($porcentaje/100);
                        $element['cuentas'] = $arrRecaudo['valor'];
                        $element['bancos'] = $arrRecaudo['id_recibos'];
                        $element['cuenta_bancos'] = $arrRecaudo['id_recaudo'];
                        $element['tercero'] = $arrRecaudo['tercero'];
                        $element['descuentos'] = $arrRecaudo['ingreso'];
                        $element['concepto'] = $arrRecaudo['concepto'];
                        $element['nombre_descuentos'] = $data['nombre'];
                        $element['nombre_tercero'] = getNombreTercero($arrRecaudo['tercero']);
                        $element['tercero_banco'] = $arrRecaudo['tercero_banco'] !="" ? getNombreTercero($arrRecaudo['tercero_banco']) : $arrRecaudo['tercero_banco'];
                        $element['cuenta_banco'] = $arrRecaudo['cuenta_banco'];
                        array_push($arrData,$element);
                    }
                }
            }
            return $arrData;
        }

        public function selectPagoTerceros($strFechaInicial,$strFechaFinal,$data,$strDestino,$tipo){
            $arrData = [];
            $sql="SELECT tesopagotercerosvigant_retenciones.id_retencion,
            tesopagotercerosvigant_retenciones.valor,
            tesopagotercerosvigant.banco,
            tesopagotercerosvigant.id_pago,
            tesopagotercerosvigant_retenciones.valor,
            tesopagotercerosvigant.tercero,
            tesopagotercerosvigant.concepto
            FROM tesopagotercerosvigant_retenciones,
            tesopagotercerosvigant
            WHERE tesopagotercerosvigant.id_pago=tesopagotercerosvigant_retenciones.id_egreso
            AND tesopagotercerosvigant.estado='S'
            AND tesopagotercerosvigant.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND tesopagotercerosvigant_retenciones.id_retencion='$data[id]'
            ORDER BY tesopagotercerosvigant.id_pago";

            if($tipo != "documento"){
                $sql="SELECT tr.id_retencion,
                tr.valor,
                tp.banco,
                tp.id_pago,
                tr.valor,
                tp.tercero,
                tc.ncuentaban as cuenta_banco,
                tc.tercero as tercero_banco
                FROM tesopagotercerosvigant_retenciones AS tr
                INNER JOIN tesopagotercerosvigant AS tp ON tp.id_pago=tr.id_egreso
                LEFT JOIN tesobancosctas as tc ON tc.cuenta = tp.banco
                WHERE  tp.estado='S' AND tp.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND tr.id_retencion='$data[id]' ORDER BY tp.id_pago";
            }

            $request = $this->select_all($sql);
            $destino = $strDestino != "T" ? "AND destino='$strDestino'" : "";
            $condicion = $data['tipo'] == "C" ? " $destino AND conceptoingreso!= '-1'" : "";
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total ; $i++) {
                $element = [];
                $arrOrden = $request[$i];
                $sql_ret="SELECT * FROM tesoretenciones_det WHERE codigo='$arrOrden[id_retencion]' $condicion ORDER BY porcentaje DESC";
                $request_ret = $this->select_all($sql_ret);
                $totalRet = count(is_countable($request_ret) ? $request_ret : (array) $request_ret);
                for ($j=0; $j < $totalRet ; $j++) {
                    $arrRet = $request_ret[$j];
                    if($arrRet['tipo'] == 'C' && $arrRet['destino'] != $strDestino && $strDestino != "T"){
                        continue;
                    }
                    
                    $porcentaje = $arrRet['porcentaje'];
                    $element['nombre'] = $data["sigla"]."-".$data["codigo"]."-".$data['nombre'];
                    $element['nombre_retencion'] = $data['nombre'];
                    $element['codigo'] = $data['codigo'];
                    $element['sigla'] = $data['sigla'];
                    $element['valor'] = $arrOrden['valor'];
                    $element['cuentas'] = $arrOrden['base'];
                    $element['bancos'] = $arrOrden['id_orden'];
                    $element['cuenta_bancos'] = "CXP";
                    $element['tercero'] = $arrOrden['tercero'];
                    $element['nombre_tercero'] = getNombreTercero($arrOrden['tercero']);
                    $element['descuentos'] = $arrOrden['id_retencion'];
                    $element['nombre_descuentos'] = $data['nombre'];
                    $element['concepto'] = $arrOrden['concepto'];
                    $element['tercero_banco'] = $arrOrden['tercero_banco'] !="" ? getNombreTercero($arrOrden['tercero_banco']) : $arrOrden['tercero_banco'];
                    $element['cuenta_banco'] = $arrOrden['cuenta_banco'];

                    if($data['tipo'] == "C"){
                        if($porcentaje <= 100){
                            $element['valor'] = $arrOrden['valor']*($porcentaje/100);
                        }
                    }

                    array_push($arrData,$element);
                }
            }
            return $arrData;
        }

        public function selectOrdenPago($strFechaInicial,$strFechaFinal,$data,$strDestino,$parametros,$tipo){
            $arrData = [];

            if($parametros == 1){
                $sql="SELECT tesoordenpago_retenciones.id_retencion,
                tesoordenpago_retenciones.valor,
                tesoordenpago_retenciones.base,
                tesoordenpago.iva,
                tesoordenpago.id_orden,
                tesoordenpago.tercero,
                tesoordenpago.conceptorden
                FROM tesoordenpago,
                tesoordenpago_retenciones
                WHERE tesoordenpago.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND tesoordenpago_retenciones.id_retencion='$data[id]'
                AND tesoordenpago.id_orden=tesoordenpago_retenciones.id_orden
                AND tesoordenpago.estado!='R'
                AND tesoordenpago.estado!='N'
                AND tesoordenpago.tipo_mov='201'
                AND tesoordenpago_retenciones.valor > 0
                ORDER BY tesoordenpago.id_orden";
            }else{
                $sql="SELECT tesoordenpago_retenciones.id_retencion,
                tesoordenpago_retenciones.valor,
                tesoegresos.banco,
                tesoegresos.cuentabanco,
                tesoegresos.id_egreso as id_orden,
                tesoordenpago_retenciones.base,
                tesoordenpago.iva,
                tesoegresos.tercero,
                tesoordenpago.conceptorden
                FROM tesoordenpago, tesoordenpago_retenciones,tesoegresos
                WHERE tesoegresos.id_orden=tesoordenpago.id_orden
                AND tesoegresos.estado='S'
                AND tesoordenpago.estado!='N'
                AND tesoegresos.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND tesoordenpago_retenciones.id_retencion='$data[id]'
                AND tesoordenpago.id_orden=tesoordenpago_retenciones.id_orden
                AND tesoegresos.estado='S'
                AND tesoegresos.tipo_mov='201'
                AND tesoordenpago_retenciones.valor > 0
                AND tesoordenpago.tipo_mov='201' ORDER BY tesoegresos.id_egreso";
            }

            if($tipo != "documento"){
                if($parametros == 1){
                    $sql="SELECT DISTINCT tr.id_retencion,
                    tr.valor,
                    tr.base,
                    tp.iva,
                    tp.id_orden,
                    tp.tercero,
                    tc.tercero as tercero_banco,
                    te.cuentabanco as cuenta_banco,
                    te.banco
                    FROM tesoordenpago as tp
                    INNER JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                    LEFT JOIN tesoegresos as te ON tr.id_orden = te.id_orden AND te.estado = 'S' AND ".\Modules\Tesoreria\Egreso\PagosSql::unoPorOrden('te')."
                    LEFT JOIN tesobancosctas as tc ON tc.ncuentaban = te.cuentabanco
                    WHERE tp.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND tr.id_retencion='$data[id]'
                    AND tp.estado!='R' AND tp.estado!='N' AND tp.tipo_mov='201'  ORDER BY tp.id_orden";

                }else{
                    $sql="SELECT tr.id_retencion,
                    tr.valor,
                    te.banco,
                    te.cuentabanco as cuenta_banco,
                    te.id_egreso,
                    tr.base,
                    tp.iva,
                    tp.id_orden,
                    te.tercero,
                    tc.tercero as tercero_banco
                    FROM tesoordenpago AS tp
                    INNER JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                    LEFT JOIN tesoegresos as te ON tp.id_orden = te.id_orden AND te.estado = 'S'
                    LEFT JOIN tesobancosctas as tc ON tc.ncuentaban = te.cuentabanco
                    WHERE tp.estado!='N' AND te.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                    AND tr.id_retencion='$data[id]' AND te.estado='S' AND te.tipo_mov='201' AND tp.tipo_mov='201' ORDER BY te.id_egreso";
                }
            }

            $request = $this->select_all($sql);
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total ; $i++) {
                $element = [];
                $arrOrden = $request[$i];
                $sql = "SELECT codigo FROM tesoretenciones WHERE id = '{$arrOrden['id_retencion']}'";
                $codigoRetencion = $this->select($sql)['codigo'];
                if($parametros == 1){
                    $destino = $strDestino != "T" ? "AND destino='$strDestino'" : "";
                    $condicion = $data['tipo'] == "C" ? " $destino AND conceptoingreso!= '-1'" : "";
                    $sql_ret="SELECT * FROM tesoretenciones_det WHERE codigo='$codigoRetencion' $condicion ORDER BY porcentaje DESC";
                }else{
                    $destino = $strDestino != "T" ? "AND tesoretenciones_det.destino='$strDestino'" : "";
                    $condicion = $data['tipo'] == "C" ? $destino : "";
                    $sql_ret="SELECT * FROM tesoretenciones, tesoretenciones_det  WHERE tesoretenciones_det.codigo='$codigoRetencion'
                    AND tesoretenciones.codigo=tesoretenciones_det.codigo $condicion ORDER BY porcentaje DESC";
                }

                
                $request_ret = $this->select_all($sql_ret);
                $totalRet = count(is_countable($request_ret) ? $request_ret : (array) $request_ret);
                for ($j=0; $j < $totalRet ; $j++) {
                    $arrRet = $request_ret[$j];
                    
                    if($parametros !=1 && $arrRet['tipo'] == 'C' && $arrRet['destino'] != $strDestino && $strDestino != "T"){
                        continue;
                    }

                    $porcentaje = $arrRet['porcentaje'];
                    $element['nombre'] = $data["sigla"]."-".$data["codigo"]."-".$data['nombre'];
                    $element['nombre_retencion'] = $data['nombre'];
                    $element['codigo'] = $data['codigo'];
                    $element['sigla'] = $data['sigla'];
                    $element['valor'] = $arrOrden['valor'];
                    $element['cuentas'] = $arrOrden['base'];
                    $element['bancos'] = $arrOrden['id_orden'];
                    $element['cuenta_bancos'] = $this->contabilizaRete ? "Egreso" : "CXP";
                    $element['tercero'] = $arrOrden['tercero'];
                    $element['nombre_tercero'] = getNombreTercero($arrOrden['tercero']);
                    $element['descuentos'] = $arrOrden['id_retencion'];
                    $element['nombre_descuentos'] = $data['nombre'];
                    $element['concepto'] = $arrOrden['conceptorden'];
                    $element['tercero_banco'] = $arrOrden['tercero_banco'] !="" ? getNombreTercero($arrOrden['tercero_banco']) : $arrOrden['tercero_banco'];
                    $element['cuenta_banco'] = $arrOrden['cuenta_banco'];
                    if($data['tipo'] == "C"){
                        if($porcentaje <= 100){
                            $element['valor'] = $arrOrden['valor']*($porcentaje/100);
                        }
                    }
                    array_push($arrData,$element);
                }
            }

            return $arrData;
        }

        public function selectDescuentosNomina($strFechaInicial,$strFechaFinal,$data,$tipo){
            $sql = "SELECT SUM(det.valor) as valor_neto, 
            det.tercero,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial
            END AS nombre,
            ap.id_aprob as id_orden,
            re.nombre as nombre_retencion,
            re.codigo,
            cab.descripcion
            FROM humnomina_det_desc det
            INNER JOIN humnomina cab ON det.id_nom = cab.id_nom
            INNER JOIN humnomina_aprobado ap ON cab.id_nom = ap.id_nom AND ap.tercero = det.tercero
            INNER JOIN humvariablesretenciones re ON det.tipo_retencion = re.codigo
            LEFT JOIN terceros t ON det.tercero = t.cedulanit
            WHERE ap.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'  
            AND ap.estado != 'N' AND det.tipo_retencion = '{$data["codigo"]}' 
            AND det.tipo_descuento = 'DE'
            AND cab.tipo = 1
            GROUP BY ap.id_aprob,det.tercero";

            if($tipo != "documento"){
                $sql = "SELECT SUM(det.valor) as valor_neto, 
                det.tercero,
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                    THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                    ELSE t.razonsocial
                END AS nombre,
                ap.id_aprob as id_orden,
                re.nombre as nombre_retencion,
                re.codigo,
                cab.descripcion,
                tc.tercero as tercero_banco,
                te.cuentabanco as cuenta_banco
                FROM humnomina_det_desc det
                INNER JOIN humnomina cab ON det.id_nom = cab.id_nom
                INNER JOIN humnomina_aprobado ap ON cab.id_nom = ap.id_nom AND ap.tercero = det.tercero
                INNER JOIN humvariablesretenciones re ON det.tipo_retencion = re.codigo
                INNER JOIN tesoegresosnomina te ON ap.id_nom = te.id_orden
                LEFT JOIN tesobancosctas as tc ON tc.ncuentaban = te.cuentabanco
                LEFT JOIN terceros t ON tc.tercero = t.cedulanit
                WHERE ap.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'  
                AND ap.estado != 'N' AND det.tipo_retencion = '{$data["codigo"]}' 
                AND det.tipo_descuento = 'DE'
                AND cab.tipo = 1 AND te.estado != 'N'
                GROUP BY te.cuentabanco,det.tipo_retencion";
            }
            
            $request = $this->select_all($sql);
            $datos = [];
            foreach($request as $req){
                $datos[] = [
                    'nombre' =>$data["sigla"]."-".$data["codigo"]."-".$req['nombre_retencion'],
                    'nombre_retencion' =>$req['nombre_retencion'],
                    'codigo' =>$data['codigo'],
                    'sigla' =>$data['sigla'],
                    'valor' => $req['valor_neto'],
                    'cuentas' => $req['valor_neto'],
                    'bancos' => $req['id_orden'],
                    'cuenta_bancos' => "CXP",
                    'tercero' => $req['tercero'],
                    'nombre_tercero' => $req['nombre'],
                    'descuentos' => $req['codigo'],
                    'nombre_descuentos' => $data["sigla"]."-".$data["codigo"]."-".$req['nombre_retencion'],
                    'concepto' => $req['descripcion'],
                    'tercero_banco' => $req['nombre'],
                    'cuenta_banco' => $req['cuenta_banco'],
                ];
            }

            return $datos;
        }

        public function selectDescuentosNominaSsf($strFechaInicial,$strFechaFinal,$data,$tipo){
            $sql = "SELECT SUM(det.valor) as valor_neto, 
            det.tercero,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial
            END AS nombre,
            ap.id_aprob as id_orden,
            re.nombre as nombre_retencion,
            re.id as codigo,
            cab.descripcion
            FROM humnomina_det_desc det
            INNER JOIN humnomina cab ON det.id_nom = cab.id_nom
            INNER JOIN humnomina_aprobado ap ON cab.id_nom = ap.id_nom AND ap.tercero = det.tercero
            INNER JOIN tesomediodepagossf re ON det.tipo_retencion = re.id
            LEFT JOIN terceros t ON det.tercero = t.cedulanit
            WHERE ap.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'  
            AND ap.estado != 'N' AND det.tipo_retencion = '{$data["codigo"]}'
            GROUP BY ap.id_aprob,det.tercero";

            if($tipo != "documento"){
                $sql = "SELECT SUM(det.valor) as valor_neto, 
                det.tercero,
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                    THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                    ELSE t.razonsocial
                END AS nombre,
                ap.id_aprob as id_orden,
                re.nombre as nombre_retencion,
                re.id as codigo,
                cab.descripcion,
                tc.tercero as tercero_banco,
                te.cuentabanco as cuenta_banco
                FROM humnomina_det_desc det
                INNER JOIN humnomina cab ON det.id_nom = cab.id_nom
                INNER JOIN humnomina_aprobado ap ON cab.id_nom = ap.id_nom AND ap.tercero = det.tercero
                INNER JOIN tesomediodepagossf re ON det.tipo_retencion = re.id
                INNER JOIN tesoegresosnomina te ON ap.id_nom = te.id_orden
                LEFT JOIN tesobancosctas as tc ON tc.ncuentaban = te.cuentabanco
                LEFT JOIN terceros t ON tc.tercero = t.cedulanit
                WHERE ap.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'  
                AND ap.estado != 'N' AND det.tipo_retencion = '{$data["codigo"]}' 
                AND cab.tipo = 1 AND te.estado != 'N'
                GROUP BY te.cuentabanco,det.tipo_retencion";
            }
            
            $request = $this->select_all($sql);
            $datos = [];
            foreach($request as $req){
                $datos[] = [
                    'nombre' =>$data["sigla"]."-".$data["codigo"]."-".$req['nombre_retencion'],
                    'nombre_retencion' =>$req['nombre_retencion'],
                    'codigo' =>$data['codigo'],
                    'sigla' =>$data['sigla'],
                    'valor' => $req['valor_neto'],
                    'cuentas' => $req['valor_neto'],
                    'bancos' => $req['id_orden'],
                    'cuenta_bancos' => "CXP",
                    'tercero' => $req['tercero'],
                    'nombre_tercero' => $req['nombre'],
                    'descuentos' => $req['codigo'],
                    'nombre_descuentos' => $data["sigla"]."-".$data["codigo"]."-".$req['nombre_retencion'],
                    'concepto' => $req['descripcion'],
                    'tercero_banco' => $req['nombre'],
                    'cuenta_banco' => $req['cuenta_banco'],
                ];
            }

            return $datos;
        }

        public function selectRete34($strFechaInicial,$strFechaFinal,$data,$tipo){
            $arrData = [];
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            
            $strFechaInicialFiltro = $strFechaInicial;
            $strFechaFinalFiltro = $strFechaFinal;

            $strFechaInicial = intval($arrFechaInicial[1]);
            $strFechaFinal = intval($arrFechaFinal[1]);

            $sqlrete_id = "SELECT COALESCE(ret.codigo, 0) AS codigo,ret.id 
            FROM humparametrosliquida pa
            INNER JOIN tesoretenciones ret ON ret.id = pa.retencion";
            $rowrete_id = $this->select($sqlrete_id);
            $intRetencion =  $rowrete_id['codigo'];

            $sql = "SELECT SUM(ret.valor) as total, 
            ret.tercero as docfuncionario, 
            ret.descripcion as descripcion 
            FROM humnomina_det_desc AS ret 
            INNER JOIN humnomina AS nom on ret.id_nom = nom.id_nom 
            WHERE ret.tipo_descuento = 'RE' 
            AND ret.tipo_retencion = '$intRetencion' 
            AND nom.vigencia = '$arrFechaFinal[0]' 
            AND nom.mes  BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            AND ret.estado = 'S'";
            
            $request = $this->select($sql);
            if(!empty($request['total'])){
                $sql = "SELECT det.id_pago,
                tc.ncuentaban as cuenta_banco,
                tc.tercero as tercero_banco
                FROM tesopagoterceros_det as det
                INNER JOIN  tesopagoterceros cab ON det.id_pago = cab.id_pago
                LEFT JOIN tesobancosctas as tc ON tc.cuenta = cab.banco
                WHERE cab.estado = 'S' AND det.movimiento = '$rowrete_id[id]'
                AND cab.fecha  BETWEEN '$strFechaInicialFiltro' AND '$strFechaFinalFiltro' ";

                $retEgreso = $this->select($sql);

                
                $arrData['nombre'] = $data["sigla"]."-".$data["codigo"]."-".$data['nombre'];
                $arrData['nombre_retencion'] = $data['nombre'];
                $arrData['codigo'] = $data['codigo'];
                $arrData['sigla'] = $data['sigla'];
                $arrData['nombre'] = $data['nombre'];
                $arrData['valor'] = $request['total'];
                $arrData['cuentas'] = 0;
                $arrData['bancos'] = "";
                $arrData['tercero'] = $request['docfuncionario'];
                $arrData['nombre_tercero'] = getNombreTercero($request['docfuncionario']);
                $arrData['tercero_banco'] = $retEgreso['tercero_banco'] !="" ? getNombreTercero($retEgreso['tercero_banco']) : "";
                $arrData['cuenta_banco'] = $retEgreso['cuenta_banco'];
                $arrData['descuentos'] = 35;
                $arrData['nombre_descuentos'] = $data['nombre'];

            }
            return [$arrData];
        }

        public function selectRetenciones(){
            $sql = "SELECT cab.id,det.codigo,cab.nombre,cab.tipo,det.destino 
            FROM tesoretenciones cab
            INNER JOIN tesoretenciones_det det ON cab.codigo = det.codigo
            WHERE cab.estado = 'S' GROUP BY cab.codigo ORDER BY cab.codigo";
            $request = $this->select_all($sql);
            $total = count(is_countable($request) ? $request : (array) $request);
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
            $total = count(is_countable($request) ? $request : (array) $request);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['opcion_nombre'] = "Ingreso";
                    $request[$i]['sigla'] = "I";
                    $request[$i]['todo'] = "T";
                }
            }
            return $request;
        }

        public function selectVariablesRetenciones(){
            $sql = "SELECT * FROM humvariablesretenciones WHERE estado = 'S'";
            $request = $this->select_all($sql);

            foreach($request as &$req){
                $req['opcion_nombre'] = "Descuentos";
                $req['sigla'] = "D";
                $req['todo'] = "T";
                $req['destino'] = "NO";
            }

            return $request;
        }

        public function selectVariablesSsf(){
            $sql = "SELECT id as codigo, nombre FROM tesomediodepagossf WHERE estado = 'S'";
            $request = $this->select_all($sql);

            foreach($request as &$req){
                $req['opcion_nombre'] = "Descuentos";
                $req['sigla'] = "D";
                $req['todo'] = "T";
                $req['destino'] = "NO";
            }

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
