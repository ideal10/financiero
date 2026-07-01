<?php
    class PagoTercerosModel extends Mysql {
        function __construct(){
            parent::__construct();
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

            $d['valor'] = $this->select($sql)['valor'];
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
            tc.ncuentaban as cuenta_banco,
            tc.tercero as tercero_banco
            FROM tesopagotercerosvigant_retenciones AS tr
            LEFT JOIN tesopagotercerosvigant AS tp ON tp.id_pago=tr.id_egreso
            LEFT JOIN tesobancosctas as tc ON tc.cuenta = tp.banco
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

                    $porcentaje = $ret['porcentaje'];
                    $valor = $ret['valor'];

                    if($d['tipo'] == "C"){
                        if($porcentaje <= 100){
                            $valor = $req['valor']*($porcentaje/100);
                        }
                    }

                    $d['valor'] = $valor;
                    array_push($arrData,$d);
                }
            }

            return $arrData;
        }

        public function selectOrdenPago($data){
            $d = $data['data'];
            $mes = $data['mes'];
            $vigencia = $data['vigencia'];
            $parametros = $data['parametros'];
            $arrData = [];

            if($parametros == 1){
                $sql="SELECT DISTINCT tr.id_retencion,
                tr.valor,
                tp.base,
                tp.iva,
                tp.id_orden,
                tp.tercero,
                tc.tercero as tercero_banco,
                te.cuentabanco as cuenta_banco,
                te.banco
                FROM tesoordenpago as tp
                INNER JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                LEFT JOIN tesoegresos as te ON tr.id_orden = te.id_orden
                LEFT JOIN tesobancosctas as tc ON tc.ncuentaban = te.cuentabanco
                WHERE MONTH(tp.fecha) =  '$mes' AND YEAR(tp.fecha) = '$vigencia' AND tr.id_retencion='$d[id]'
                AND tp.estado!='R' AND tp.estado!='N' AND tp.tipo_mov='201'  ORDER BY tp.id_orden";

            }else{
                $sql="SELECT tr.id_retencion,
                tr.valor,
                te.banco,
                te.cuentabanco as cuenta_banco,
                te.id_egreso,
                tp.base,
                tp.iva,
                te.tercero,
                tc.tercero as tercero_banco
                FROM tesoordenpago AS tp
                INNER JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                LEFT JOIN tesoegresos as te ON tp.id_orden = te.id_orden
                LEFT JOIN tesobancosctas as tc ON tc.ncuentaban = te.cuentabanco
                WHERE tp.estado!='N' AND MONTH(te.fecha) =  '$mes' AND YEAR(te.fecha) = '$vigencia'
                AND tr.id_retencion='$d[id]' AND te.estado='S' AND te.tipo_mov='201' AND tp.tipo_mov='201' ORDER BY te.id_egreso";
            }

            $request = $this->select_all($sql);
            foreach ($request as $req) {
                if($parametros == 1){
                    $condicion = $d['tipo'] == "C" ? "AND destino='$d[destino]' AND conceptoingreso!= '-1'" : "";
                    $sql="SELECT * FROM tesoretenciones_det WHERE codigo='$req[id_retencion]' $condicion ORDER BY porcentaje DESC";
                }else{
                    $condicion = $d['tipo'] == "C" ? "AND tesoretenciones_det.destino='$d[destino]'" : "";
                    $sql="SELECT * FROM tesoretenciones, tesoretenciones_det  WHERE tesoretenciones_det.codigo='$req[id_retencion]'
                    AND tesoretenciones.id=tesoretenciones_det.codigo $condicion ORDER BY porcentaje DESC";
                }

                $retenciones = $this->select_all($sql);
                foreach ($retenciones as $ret) {
                    if($parametros !=1 && $ret['tipo'] == 'C' && $ret['destino'] != $d['destino']){
                        continue;
                    }

                    $porcentaje = $ret['porcentaje'];
                    $valor = $ret['valor'];

                    if($d['tipo'] == "C"){
                        if($porcentaje <= 100){
                            $valor = $req['valor']*($porcentaje/100);
                        }
                    }

                    $d['valor'] = $valor;
                    array_push($arrData,$d);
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
