<?php 
    HelperVarios::getFile("/Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasUtiles");
    class EjecucionCuentasOrdenar extends EjecucionCuentasUtiles{
        public function __construct(private $tipo){
            parent::__construct();
        }

        public function setCuentaGeneralDatos($arrDetalle,$tipo){
            $cuenta = [];
            if($tipo=="funcionamiento"){
                $arrGeneral = is_array($arrDetalle) ? array_filter($arrDetalle,fn($e) => $e['longitud'] == 1 && !isset($e['tipo_inversion'])) : [];
            }else if($tipo=="inversion"){
                $arrGeneral = is_array($arrDetalle) ? array_filter($arrDetalle,fn($e) => $e['longitud'] == 2 && isset($e['tipo_inversion'])) : [];
            }else if($tipo=="general"){
                $arrGeneral = $arrDetalle;
            }
            foreach ($arrGeneral as $captura) {
                $cuenta['inicial']+=$captura['inicial'];
                $cuenta['adicion']+=$captura['adicion'];
                $cuenta['reduccion']+=$captura['reduccion'];
                $cuenta['credito']+=$captura['credito'];
                $cuenta['contracredito']+=$captura['contracredito'];
                $cuenta['disponibilidad']+=$captura['disponibilidad'];
                $cuenta['compromisos']+=$captura['compromisos'];
                $cuenta['disponibilidad_liberados']+=$captura['disponibilidad_liberados'];
                $cuenta['compromisos_liberados']+=$captura['compromisos_liberados'];
                $cuenta['obligacion']+=$captura['obligacion'];
                $cuenta['pagos']+=$captura['pagos'];
                $cuenta['recaudo']+=$captura['recaudo'];

                $cuenta['adicion_anterior']+=$captura['adicion_anterior'];
                $cuenta['reduccion_anterior']+=$captura['reduccion_anterior'];
                $cuenta['credito_anterior']+=$captura['credito_anterior'];
                $cuenta['contracredito_anterior']+=$captura['contracredito_anterior'];
                $cuenta['disponibilidad_anterior']+=$captura['disponibilidad_anterior'];
                $cuenta['compromisos_anterior']+=$captura['compromisos_anterior'];
                $cuenta['disponibilidad_liberados_anterior']+=$captura['disponibilidad_liberados_anterior'];
                $cuenta['compromisos_liberados_anterior']+=$captura['compromisos_liberados_anterior'];
                $cuenta['obligacion_anterior']+=$captura['obligacion_anterior'];
                $cuenta['pagos_anterior']+=$captura['pagos_anterior'];
                $cuenta['recaudo_anterior']+=$captura['recaudo_anterior'];
            }
            $cuenta = $this->setTotalyPorcentajes($cuenta);
            return $cuenta;
        }

        public function setCuentaMayorDatos($cuenta,$capturas){
            foreach ($capturas as $captura) {
                $cuenta['inicial']+=$captura['inicial'];
                $cuenta['adicion']+=$captura['adicion'];
                $cuenta['reduccion']+=$captura['reduccion'];
                $cuenta['credito']+=$captura['credito'];
                $cuenta['contracredito']+=$captura['contracredito'];
                $cuenta['disponibilidad']+=$captura['disponibilidad'];
                $cuenta['compromisos']+=$captura['compromisos'];
                $cuenta['disponibilidad_liberados']+=$captura['disponibilidad_liberados'];
                $cuenta['compromisos_liberados']+=$captura['compromisos_liberados'];
                $cuenta['obligacion']+=$captura['obligacion'];
                $cuenta['pagos']+=$captura['pagos'];
                $cuenta['recaudo']+=$captura['recaudo'];

                $cuenta['adicion_anterior']+=$captura['adicion_anterior'];
                $cuenta['reduccion_anterior']+=$captura['reduccion_anterior'];
                $cuenta['credito_anterior']+=$captura['credito_anterior'];
                $cuenta['contracredito_anterior']+=$captura['contracredito_anterior'];
                $cuenta['disponibilidad_anterior']+=$captura['disponibilidad_anterior'];
                $cuenta['compromisos_anterior']+=$captura['compromisos_anterior'];
                $cuenta['disponibilidad_liberados_anterior']+=$captura['disponibilidad_liberados_anterior'];
                $cuenta['compromisos_liberados_anterior']+=$captura['compromisos_liberados_anterior'];
                $cuenta['obligacion_anterior']+=$captura['obligacion_anterior'];
                $cuenta['pagos_anterior']+=$captura['pagos_anterior'];
                $cuenta['recaudo_anterior']+=$captura['recaudo_anterior'];
            }
            $cuenta = $this->setTotalyPorcentajes($cuenta);
            return $cuenta;
        }

        public function setCuentaDatos($strCuentaInicial,$strCuentaFinal,$arrBloqueCuentas,$arrClasificadores,$tipo){
            $arrCuentasUsadas = [];
            $arrCuentas = [];
            $flagClasificador = !empty($arrClasificadores);
            foreach ($arrBloqueCuentas as $cuentas) { 
                foreach ($cuentas as $cuenta) { 
                    if(isset($cuenta['indicador'])){
                        $cuenta['formato'] = formatCodigo($cuenta['indicador'],[2,2,3,3]);
                    }
                    if($flagClasificador){
                        

                        foreach ($arrClasificadores as $clasificador) {
                            $arrClasificador = explode("-",$clasificador);
                            $totalClasificador = count($arrClasificador);

                            if(
                                $cuenta['cuenta'] == $arrClasificador[0] && 
                                $cuenta['fuente'] == $arrClasificador[1] &&
                                $cuenta['seccion_presupuestal'] == $arrClasificador[2] &&
                                $cuenta['vigencia_gasto'] == $arrClasificador[3] &&
                                $cuenta['medio_pago'] == $arrClasificador[4] 
                            ){
                                array_push($arrCuentas,$cuenta); 
                            }
                            
                            if($totalClasificador == 7){
                                if(
                                    $cuenta['indicador'] == $arrClasificador[0] && 
                                    $cuenta['bpim'] == $arrClasificador[1] && 
                                    $cuenta['meta'] == $arrClasificador[2] &&
                                    $cuenta['fuente'] == $arrClasificador[3] && 
                                    $cuenta['seccion_presupuestal'] == $arrClasificador[4] &&
                                    $cuenta['vigencia_gasto'] == $arrClasificador[5] &&
                                    $cuenta['medio_pago'] == $arrClasificador[6]
                                ){
                                    array_push($arrCuentas,$cuenta);
                                }
                            }else if($totalClasificador == 6){
                                if(
                                    $cuenta['indicador'] == $arrClasificador[0] && 
                                    $cuenta['bpim'] == $arrClasificador[1] && 
                                    $cuenta['fuente'] == $arrClasificador[2] && 
                                    $cuenta['seccion_presupuestal'] == $arrClasificador[3] &&
                                    $cuenta['vigencia_gasto'] == $arrClasificador[4] &&
                                    $cuenta['medio_pago'] == $arrClasificador[5]
                                ){
                                    array_push($arrCuentas,$cuenta);
                                }
                            }
                            
                        }
                    }else{
                        array_push($arrCuentas,$cuenta); 
                    }
                } 
            }
            if($strCuentaInicial != "" || $strCuentaFinal != ""){
                $arrCuentaInicial = str_split($strCuentaInicial);
                $arrCuentaFinal = str_split($strCuentaFinal);
                $totalCuentaInicial = count($arrCuentaInicial);
                $totalCuentaFinal = count($arrCuentaFinal);
                $arrCuentas = array_filter($arrCuentas,function($e)use($strCuentaInicial,$strCuentaFinal,$totalCuentaInicial,$totalCuentaFinal){
                    if(isset($e['indicador'])){
                        return substr($e['formato'],0,$totalCuentaInicial) == $strCuentaInicial || substr($e['formato'],0,$totalCuentaFinal) == $strCuentaFinal ;
                    }else{
                        return substr($e['cuenta'],0,$totalCuentaInicial) == $strCuentaInicial || substr($e['cuenta'],0,$totalCuentaFinal) == $strCuentaFinal ;
                    }
                });
            }
            foreach ($arrCuentas as $cuenta) {
                $flag = boolval(empty($this->setCuentasValores($arrCuentasUsadas,$cuenta,$tipo)) && $cuenta['fuente'] !="");
                if($flag){
                    $inicial = 0;
                    //Periodo actual
                    $adicion = 0;
                    $reduccion = 0;
                    $credito = 0;
                    $contracredito = 0;
                    $disponibilidad = 0;
                    $compromisos = 0;
                    $disponibilidadLiberados=0;
                    $compromisosLiberados = 0;
                    $obligacion = 0;
                    $pagos = 0;
                    $recaudo = 0;

                    //Periodo anterior
                    $adicionAnterior = 0;
                    $reduccionAnterior = 0;
                    $creditoAnterior = 0;
                    $contracreditoAnterior = 0;
                    $disponibilidadAnterior = 0;
                    $compromisosAnterior = 0;
                    $disponibilidadLiberadosAnterior=0;
                    $compromisosLiberadosAnterior = 0;
                    $obligacionAnterior = 0;
                    $pagosAnterior = 0;
                    $recaudoAnterior = 0;

                    $arrInicial = $this->setCuentasValores($arrBloqueCuentas['inicial'] ?? [],$cuenta,$tipo);
                    $arrAdicion = $this->setCuentasValores($arrBloqueCuentas['adicion'] ?? [],$cuenta,$tipo);
                    $arrReduccion = $this->setCuentasValores($arrBloqueCuentas['reduccion'] ?? [],$cuenta,$tipo);
                    $arrCredito = $this->setCuentasValores($arrBloqueCuentas['creditos'] ?? [],$cuenta,$tipo);
                    $arrContracredito = $this->setCuentasValores($arrBloqueCuentas['contracreditos'] ?? [],$cuenta,$tipo);
                    $arrDisponibilidad = $this->setCuentasValores($arrBloqueCuentas['disponibilidad'] ?? [],$cuenta,$tipo);
                    $arrCompromisos = $this->setCuentasValores($arrBloqueCuentas['compromisos'] ?? [],$cuenta,$tipo);
                    $arrDisponibilidadLiberados = $this->setCuentasValores($arrBloqueCuentas['disponibilidad_liberados'] ?? [],$cuenta,$tipo);
                    $arrCompromisosLiberados = $this->setCuentasValores($arrBloqueCuentas['compromisos_liberados'] ?? [],$cuenta,$tipo);
                    $arrObligaciones = $this->setCuentasValores($arrBloqueCuentas['obligaciones'] ?? [],$cuenta,$tipo);
                    $arrPagos = $this->setCuentasValores($arrBloqueCuentas['egresos'] ?? [],$cuenta,$tipo);
                    $arrRecaudo = $this->setCuentasValores($arrBloqueCuentas['recaudo'] ?? [],$cuenta,$tipo);

                    $arrAdicionAnterior = $this->setCuentasValores($arrBloqueCuentas['adicion_anterior'] ?? [],$cuenta,$tipo);
                    $arrReduccionAnterior = $this->setCuentasValores($arrBloqueCuentas['reduccion_anterior'] ?? [],$cuenta,$tipo);
                    $arrCreditoAnterior = $this->setCuentasValores($arrBloqueCuentas['creditos_anterior'] ?? [],$cuenta,$tipo);
                    $arrContracreditoAnterior = $this->setCuentasValores($arrBloqueCuentas['contracreditos_anterior'] ?? [],$cuenta,$tipo);
                    $arrDisponibilidadAnterior = $this->setCuentasValores($arrBloqueCuentas['disponibilidad_anterior'] ?? [],$cuenta,$tipo);
                    $arrCompromisosAnterior = $this->setCuentasValores($arrBloqueCuentas['compromisos_anterior'] ?? [],$cuenta,$tipo);
                    $arrDisponibilidadLiberadosAnterior = $this->setCuentasValores($arrBloqueCuentas['disponibilidad_liberados_anterior'] ?? [],$cuenta,$tipo);
                    $arrCompromisosLiberadosAnterior = $this->setCuentasValores($arrBloqueCuentas['compromisos_liberados_anterior'] ?? [],$cuenta,$tipo);
                    $arrObligacionesAnterior = $this->setCuentasValores($arrBloqueCuentas['obligaciones_anterior'] ?? [],$cuenta,$tipo);
                    $arrPagosAnterior = $this->setCuentasValores($arrBloqueCuentas['egresos_anterior'] ?? [],$cuenta,$tipo);
                    $arrRecaudoAnterior = $this->setCuentasValores($arrBloqueCuentas['recaudo_anterior'] ?? [],$cuenta,$tipo);

                    foreach ($arrInicial as $dato) {
                        if(isset($dato['bpim'])){
                            if($dato['medio_pago'] == "CSF"){
                                $inicial += round($dato['valorcsf'],2);
                            }else{
                                $inicial += round($dato['valorssf'],2);
                            }
                        }else{
                            $inicial += round($dato['valor'],2);
                        }
                    }
                    foreach ($arrAdicion as $dato) {$adicion += round($dato['valor'],2);}
                    foreach ($arrReduccion as $dato) {$reduccion += round($dato['valor'],2);}
                    foreach ($arrCredito as $dato) {$credito += round($dato['valor'],2);}
                    foreach ($arrContracredito as $dato) {$contracredito += round($dato['valor'],2);}
                    foreach ($arrDisponibilidad as $dato) {$disponibilidad += round($dato['valor'],2);}
                    foreach ($arrCompromisos as $dato) {$compromisos += round($dato['valor'],2);}
                    foreach ($arrDisponibilidadLiberados as $dato) {$disponibilidadLiberados += round($dato['valor'],2);}
                    foreach ($arrCompromisosLiberados as $dato) {$compromisosLiberados += round($dato['valor'],2);}
                    foreach ($arrObligaciones as $dato) {$obligacion += round($dato['valor'],2);}
                    foreach ($arrPagos as $dato) {$pagos += round($dato['valor'],2);}
                    foreach ($arrRecaudo as $dato) {$recaudo += round($dato['valor'],2);}

                    foreach ($arrAdicionAnterior as $dato) {$adicionAnterior += round($dato['valor'],2);}
                    foreach ($arrReduccionAnterior as $dato) {$reduccionAnterior += round($dato['valor'],2);}
                    foreach ($arrCreditoAnterior as $dato) {$creditoAnterior += round($dato['valor'],2);}
                    foreach ($arrContracreditoAnterior as $dato) {$contracreditoAnterior += round($dato['valor'],2);}
                    foreach ($arrDisponibilidadAnterior as $dato) {$disponibilidadAnterior += round($dato['valor'],2);}
                    foreach ($arrCompromisosAnterior as $dato) {$compromisosAnterior += round($dato['valor'],2);}
                    foreach ($arrDisponibilidadLiberadosAnterior as $dato) {$disponibilidadLiberadosAnterior += round($dato['valor'],2);}
                    foreach ($arrCompromisosLiberadosAnterior as $dato) {$compromisosLiberadosAnterior += round($dato['valor'],2);}
                    foreach ($arrObligacionesAnterior as $dato) {$obligacionAnterior += round($dato['valor'],2);}
                    foreach ($arrPagosAnterior as $dato) {$pagosAnterior += round($dato['valor'],2);}
                    foreach ($arrRecaudoAnterior as $dato) {$recaudoAnterior += round($dato['valor'],2);}

                    $cuenta['inicial'] = $inicial;
                    $cuenta['adicion'] = $adicion;
                    $cuenta['reduccion'] = $reduccion;
                    $cuenta['credito'] = $credito;
                    $cuenta['contracredito'] = $contracredito;
                    $cuenta['disponibilidad'] = $disponibilidad;
                    $cuenta['compromisos'] = $compromisos;
                    $cuenta['disponibilidad_liberados'] = $disponibilidadLiberados;
                    $cuenta['compromisos_liberados'] = $compromisosLiberados;
                    $cuenta['obligacion'] = $obligacion;
                    $cuenta['pagos'] = $pagos;
                    $cuenta['recaudo'] = $recaudo;

                    $cuenta['adicion_anterior'] = $adicionAnterior;
                    $cuenta['reduccion_anterior'] = $reduccionAnterior;
                    $cuenta['credito_anterior'] = $creditoAnterior;
                    $cuenta['contracredito_anterior'] = $contracreditoAnterior;
                    $cuenta['disponibilidad_anterior'] = $disponibilidadAnterior;
                    $cuenta['compromisos_anterior'] = $compromisosAnterior;
                    $cuenta['disponibilidad_liberados_anterior'] = $disponibilidadLiberadosAnterior;
                    $cuenta['compromisos_liberados_anterior'] = $compromisosLiberadosAnterior;
                    $cuenta['obligacion_anterior'] = $obligacionAnterior;
                    $cuenta['pagos_anterior'] = $pagosAnterior;
                    $cuenta['recaudo_anterior'] = $recaudoAnterior;

                    $cuenta = $this->setTotalyPorcentajes($cuenta);
                    if($cuenta['total']> 0){
                        array_push($arrCuentasUsadas,$cuenta);
                    }
                }
            }
            
            return $arrCuentasUsadas;
        }

        public function setTotalyPorcentajes($cuenta){
            $saldoPorRecaudar = 0;
            $saldoPorRecaudarTotal = 0;
            $recaudo = $cuenta['recaudo'];
            $recaudoAnterior = $cuenta["recaudo_anterior"];
            $recaudoTotal = $recaudo+$recaudoAnterior;

            $inicial = $cuenta["inicial"];

            $adicion = $cuenta["adicion"];
            $adicionAnterior = $cuenta["adicion_anterior"];
            $adicionTotal = $adicion+$adicionAnterior;

            $reduccion = $cuenta["reduccion"];
            $reduccionAnterior = $cuenta["reduccion_anterior"];
            $reduccionTotal = $reduccion+$reduccionAnterior;

            $credito = $cuenta["credito"];
            $creditoAnterior = $cuenta["credito_anterior"];
            $creditoTotal = $credito+$creditoAnterior;

            $contracredito = $cuenta["contracredito"];
            $contracreditoAnterior = $cuenta["contracredito_anterior"];
            $contracreditoTotal = $contracredito+$contracreditoAnterior;

            $disponibilidad = $cuenta["disponibilidad"];
            $disponibilidadAnterior = $cuenta["disponibilidad_anterior"];
            $disponibilidadTotal = $disponibilidad+$disponibilidadAnterior;

            $disponibilidadLiberada = $cuenta["disponibilidad_liberados"];
            $disponibilidadLiberadaAnterior = $cuenta["disponibilidad_liberados_anterior"];
            $disponibilidadLiberadaTotal = $disponibilidadLiberada+$disponibilidadLiberadaAnterior;
            $disponibilidadDefinitivo = $disponibilidad-$disponibilidadLiberada;
            $disponibilidadDefinitivoTotal = $disponibilidadTotal-$disponibilidadLiberadaTotal;

            $compromisos = $cuenta["compromisos"];
            $compromisosAnterior = $cuenta["compromisos_anterior"];
            $compromisosTotal = $compromisos+$compromisosAnterior;

            $compromisosLiberados = $cuenta["compromisos_liberados"];
            $compromisosLiberadosAnterior = $cuenta["compromisos_liberados_anterior"];
            $compromisosLiberadosTotal = $compromisosLiberados+$compromisosLiberadosAnterior;
            $compromisosDefinitivo = $compromisos-$compromisosLiberados;
            $compromisosDefinitivoTotal = $compromisosTotal-$compromisosLiberadosTotal;

            $definitivo = $inicial+$adicion-$reduccion+$credito-$contracredito;
            $definitivoTotal = $inicial+$adicionTotal-$reduccionTotal+$creditoTotal-$contracreditoTotal;

            $obligacion = $cuenta["obligacion"];
            $obligacionAnterior = $cuenta["obligacion_anterior"];
            $obligacionTotal = $obligacion + $obligacionAnterior;

            $pagos = $cuenta["pagos"];
            $pagosAnterior = $cuenta["pagos_anterior"];
            $pagosTotal = $pagos+$pagosAnterior;

            $saldoPorApropiar = $definitivo-$disponibilidadDefinitivo;
            $saldoPorComprometer = $definitivo-$compromisosDefinitivo;
            $saldoPorObligar = $compromisosDefinitivo-$obligacion;
            $saldoPorPagar = $obligacion-$pagos;

            $saldoPorApropiarTotal = $definitivoTotal-$disponibilidadDefinitivoTotal;
            $saldoPorComprometerTotal = $definitivoTotal-$compromisosDefinitivoTotal;
            $saldoPorObligarTotal = $compromisosDefinitivoTotal-$obligacionTotal;
            $saldoPorPagarTotal = $obligacionTotal-$pagosTotal;
            
            $porcentajeApropiado = $definitivo > 0 ? (round(($disponibilidadDefinitivo/$definitivo),2)*100)."%" : "0%";
            $porcentajePorApropiar = $definitivo > 0 ? (round(($saldoPorApropiar/$definitivo),2)*100)."%" : "0%";
            $porcentajePorComprometer = $saldoPorComprometer > 0 ? (round(($compromisosDefinitivo/$saldoPorComprometer),2)*100)."%" : "0%";
            $porcentajeEjecucion = $definitivo > 0 ? (round(($compromisosDefinitivo/$definitivo),2)*100)."%" : "0%";
            $porcentajePagos = $definitivo > 0 ? (round(($pagos/$definitivo),2)*100)."%" : "0%";

            $porcentajeApropiadoTotal = $definitivoTotal > 0 ? (round(($disponibilidadDefinitivoTotal/$definitivoTotal),2)*100)."%" : "0%";
            $porcentajePorApropiarTotal = $definitivoTotal > 0 ? (round(($saldoPorApropiarTotal/$definitivoTotal),2)*100)."%" : "0%";
            $porcentajePorComprometerTotal = $saldoPorComprometerTotal > 0 ? (round(($compromisosDefinitivoTotal/$saldoPorComprometerTotal),2)*100)."%" : "0%";
            $porcentajeEjecucionTotal = $definitivoTotal > 0 ? (round(($compromisosDefinitivoTotal/$definitivoTotal),2)*100)."%" : "0%";
            $porcentajePagosTotal = $definitivoTotal > 0 ? (round(($pagosTotal/$definitivoTotal),2)*100)."%" : "0%";

            if($this->tipo=="ingresos"){
                $porcentajeEjecucion =  $definitivo > 0 ? (round(($recaudo/$definitivo),2)*100)."%" : "0%";
                $saldoPorRecaudar = $definitivo-$recaudo;
                $saldoPorRecaudarTotal = $definitivoTotal-$recaudoTotal;
                $porcentajeEjecucionTotal = $definitivoTotal > 0 ? (round(($recaudoTotal/$definitivoTotal),2)*100)."%" : "0%";
            }
            
            $total = $inicial+
            $adicionTotal+
            $reduccionTotal+
            $creditoTotal+
            $contracreditoTotal+
            $disponibilidadDefinitivoTotal+
            $compromisosDefinitivoTotal+
            $obligacionTotal+
            $pagosTotal+
            $recaudoTotal;

            $cuenta['recaudo_total'] = $recaudoTotal;
            $cuenta["saldo_total"] = $saldoPorRecaudarTotal;
            $cuenta['saldo'] = $saldoPorRecaudar;
            
            $cuenta['total'] = $total;
            $cuenta['adicion_total'] = $adicionTotal;
            $cuenta['reduccion_total'] = $reduccionTotal;
            $cuenta['credito_total'] = $creditoTotal;
            $cuenta['contracredito_total'] = $contracreditoTotal;

            $cuenta['definitivo'] = $definitivo;
            $cuenta["definitivo_total"] = $definitivoTotal;

            
            $cuenta['disponibilidad_definitivo'] = $disponibilidadDefinitivo;
            $cuenta["disponibilidad_definitivo_total"] = $disponibilidadDefinitivoTotal;
            $cuenta['disponibilidad_total'] = $disponibilidadTotal;
            $cuenta['disponibilidad_liberados_total'] = $disponibilidadLiberadaTotal;

            $cuenta['compromisos_definitivo'] = $compromisosDefinitivo;
            $cuenta["compromisos_definitivo_total"] = $compromisosDefinitivoTotal;
            $cuenta['compromisos_total'] = $compromisosTotal;
            $cuenta['compromisos_liberados_total'] = $compromisosLiberadosTotal;

            $cuenta['pagos_total'] = $pagosTotal;
            $cuenta["obligacion_total"] = $obligacionTotal;

            $cuenta['porcentaje_apropiado'] = $porcentajeApropiado;
            $cuenta['porcentaje_por_apropiar'] = $porcentajePorApropiar;
            $cuenta['porcentaje_por_comprometer'] = $porcentajePorComprometer;
            $cuenta['porcentaje_ejecucion'] = $porcentajeEjecucion;
            $cuenta['porcentaje_pagos'] = $porcentajePagos;

            $cuenta['porcentaje_apropiado_total'] = $porcentajeApropiadoTotal;
            $cuenta['porcentaje_por_apropiar_total'] = $porcentajePorApropiarTotal;
            $cuenta['porcentaje_por_comprometer_total'] = $porcentajePorComprometerTotal;
            $cuenta['porcentaje_ejecucion_total'] = $porcentajeEjecucionTotal;
            $cuenta['porcentaje_pagos_total'] = $porcentajePagosTotal;
            
            $cuenta['saldo_por_apropiar'] = $saldoPorApropiar;
            $cuenta['saldo_por_comprometer'] = $saldoPorComprometer;
            $cuenta['saldo_por_obligar'] = $saldoPorObligar;
            $cuenta['saldo_por_pagar'] = $saldoPorPagar;

            $cuenta['saldo_por_apropiar_total'] = $saldoPorApropiarTotal;
            $cuenta['saldo_por_comprometer_total'] = $saldoPorComprometerTotal;
            $cuenta['saldo_por_obligar_total'] = $saldoPorObligarTotal;
            $cuenta['saldo_por_pagar_total'] = $saldoPorPagarTotal;
            return $cuenta;
        }

        public function setCuentasValores($arrData,$cuenta,$tipo){
            if (!is_array($arrData) || empty($arrData)) {
                return [];
            }
            $arrCuentas = array_filter($arrData,function($e)use($cuenta,$tipo){
                if($tipo == "funcionamiento"){
                    return ($e['cuenta'] ?? '') == ($cuenta['cuenta'] ?? '') && ($e['fuente'] ?? '') == ($cuenta['fuente'] ?? '') && ($e['seccion_presupuestal'] ?? '') == ($cuenta['seccion_presupuestal'] ?? '')
                    && ($e['vigencia_gasto'] ?? '') == ($cuenta['vigencia_gasto'] ?? '') && ($e['medio_pago'] ?? '') == ($cuenta['medio_pago'] ?? '') && ($e['area'] ?? '') == ($cuenta['area'] ?? '');
                }else{
                    if ($cuenta['meta'] != "" && $cuenta['meta'] != "0") {
                        return $e['bpim'] == $cuenta['bpim'] && $e['fuente'] == $cuenta['fuente'] && $e['seccion_presupuestal'] == $cuenta['seccion_presupuestal']
                        && $e['vigencia_gasto'] == $cuenta['vigencia_gasto'] && $e['medio_pago'] == $cuenta['medio_pago'] && $e['area'] == $cuenta['area']
                        && $e['indicador'] == $cuenta['indicador'] && $e['meta'] == $cuenta['meta'];
                    } else {
                        return $e['bpim'] == $cuenta['bpim'] && $e['fuente'] == $cuenta['fuente'] && $e['seccion_presupuestal'] == $cuenta['seccion_presupuestal']
                        && $e['vigencia_gasto'] == $cuenta['vigencia_gasto'] && $e['medio_pago'] == $cuenta['medio_pago'] && $e['area'] == $cuenta['area']
                        && $e['indicador'] == $cuenta['indicador'];
                    }
                }
            });
            return $arrCuentas;
        }

        public function setValoresMensuales($arrData,$arrMeses,$llave="resumen"){
            $data = [];
            foreach($arrMeses as $mes){
                foreach($arrData as $d){
                    if($d["nombre"] == $mes["nombre"]){
                        if(isset($mes[$llave])){
                            foreach ($d[$llave] as $key => $valor) {

                                if (is_numeric($valor)) {
                                    $mes[$llave][$key] = $mes[$llave][$key] + $valor;
                                }

                            }
                        }else{
                            $mes[$llave] = $d[$llave];
                        }
                    }
                }
                $data[] = $mes;
            }
            return $data;
        }

        
        public function generarResumenGraficasIngresos($arrRegistros, $strFechaInicial, $strFechaFinal){

            $calcularResumen = function($arrDatos){

                $resumen = [
                    "inicial" => 0,
                    "adicion" => 0,
                    "reduccion" => 0,
                    "definitivo" => 0,
                    "recaudo" => 0,
                    "saldo" => 0,
                    "porcentaje_ejecucion" => "0%"
                ];

                foreach($arrDatos as $registro){

                    $valor = round((float)$registro['valor'], 2);

                    switch($registro['tipo_movimiento']){

                        case "INICIAL":
                            $resumen['inicial'] += $valor;
                            break;

                        case "ADICION":
                            $resumen['adicion'] += $valor;
                            break;

                        case "REDUCCION":
                            $resumen['reduccion'] += $valor;
                            break;

                        case "RECAUDO":
                            $resumen['recaudo'] += $valor;
                            break;
                    }
                }


                $resumen['definitivo'] = $resumen['inicial'] +$resumen['adicion'] -$resumen['reduccion'];

                $resumen['saldo'] = $resumen['definitivo'] - $resumen['recaudo'];

                $resumen['porcentaje_ejecucion'] = $resumen['definitivo'] > 0 ? (round(($resumen['recaudo'] / $resumen['definitivo']), 2) * 100) . "%": "0%";

                return $resumen;
            };


            $resumenGeneral = $calcularResumen($arrRegistros);


            $arrMeses = $this->getMeses($strFechaInicial, $strFechaFinal);

            $datosMensuales = [];
            $definitivo=0;

            foreach($arrMeses as $mes){


                $registrosMes = array_filter($arrRegistros, function($registro) use ($mes){

                    if($registro['tipo_movimiento'] == "INICIAL"){
                        return true;
                    }

                    $fecha = $registro['fecha_movimiento'];

                    return $fecha !== null &&
                        $fecha >= $mes['fecha_inicial'] &&
                        $fecha <= $mes['fecha_final'];
                });

                $mes['resumen'] = $calcularResumen($registrosMes);

                if($definitivo == 0){
                    $definitivo= $mes['resumen']['inicial'];
                }
                $definitivo += $mes ['resumen']['adicion'] - $mes ['resumen']['reduccion'];
                $mes['resumen']['definitivo']=$definitivo;

                $datosMensuales[] = $mes;
            }

            return [
                "resumen" => $resumenGeneral,
                "datosMensuales" => $datosMensuales
            ];
        }

        
        public function generarResumenGraficasGastos($arrRegistros, $strFechaInicial, $strFechaFinal){

            $calcularResumen = function($arrDatos){

                $resumen = [
                    "inicial" => 0,
                    "adicion" => 0,
                    "reduccion" => 0,
                    "credito" => 0,
                    "contracredito" => 0,
                    "definitivo" => 0,
                    "disponibilidad" => 0,
                    "disponibilidad_liberada" => 0,
                    "disponibilidad_actual" => 0,
                    "compromisos" => 0,
                    "compromisos_liberados" => 0,
                    "compromisos_actual" => 0,
                    "obligacion" => 0,
                    "pagos" => 0,
                    "saldo_por_apropiar" => 0,
                    "saldo_por_comprometer" => 0,
                    "saldo_por_obligar" => 0,
                    "saldo_por_pagar" => 0,
                    "porcentaje_ejecucion" => "0%",
                    "porcentaje_pagos" => "0%"
                ];

                foreach($arrDatos as $registro){

                    $valor = round((float)$registro['valor'], 2);

                    switch($registro['movimiento']){

                        case "INICIAL":
                            $resumen['inicial'] += $valor;
                            break;

                        case "ADICION":
                            $resumen['adicion'] += $valor;
                            break;

                        case "REDUCCION":
                            $resumen['reduccion'] += $valor;
                            break;

                        case "CREDITO":
                            $resumen['credito'] += $valor;
                            break;

                        case "CONTRACREDITO":
                            $resumen['contracredito'] += $valor;
                            break;

                        case "DISPONIBILIDAD":
                            $resumen['disponibilidad'] += $valor;
                            break;

                        case "DISPONIBILIDAD_LIBERADA":
                            $resumen['disponibilidad_liberada'] += $valor;
                            break;

                        case "COMPROMISO":
                            $resumen['compromisos'] += $valor;
                            break;

                        case "COMPROMISO_LIBERADO":
                            $resumen['compromisos_liberados'] += $valor;
                            break;

                        case "OBLIGACION":
                            $resumen['obligacion'] += $valor;
                            break;

                        case "EGRESO":
                        case "EGRESO_NOMINA":
                            $resumen['pagos'] += $valor;
                            break;
                    }
                }

                $resumen['definitivo'] =
                    $resumen['inicial']
                    + $resumen['adicion']
                    - $resumen['reduccion']
                    + $resumen['credito']
                    - $resumen['contracredito'];

                $resumen['disponibilidad_actual'] =
                    $resumen['disponibilidad'] - $resumen['disponibilidad_liberada'];

                $resumen['compromisos_actual'] =
                    $resumen['compromisos'] - $resumen['compromisos_liberados'];

                $resumen['saldo_por_apropiar'] =
                    $resumen['definitivo'] - $resumen['disponibilidad_actual'];

                $resumen['saldo_por_comprometer'] =
                    $resumen['definitivo'] - $resumen['compromisos_actual'];

                $resumen['saldo_por_obligar'] =
                    $resumen['compromisos_actual'] - $resumen['obligacion'];

                $resumen['saldo_por_pagar'] =
                    $resumen['obligacion'] - $resumen['pagos'];

                $resumen['porcentaje_ejecucion'] =
                    $resumen['definitivo'] > 0
                    ? (round($resumen['compromisos_actual'] / $resumen['definitivo'], 2) * 100) . "%"
                    : "0%";

                $resumen['porcentaje_pagos'] =
                    $resumen['definitivo'] > 0
                    ? (round($resumen['pagos'] / $resumen['definitivo'], 2) * 100) . "%"
                    : "0%";

                return $resumen;
            };

            
            $resumenGeneral = $calcularResumen($arrRegistros);

            $datosPorFuente=[];

            foreach($arrRegistros as $registro){

                $codigo = trim($registro['fuente']);

                if($codigo == ''){
                    continue;
                }

                if(!isset($datosPorFuente[$codigo])){

                    $datosPorFuente[$codigo] = [
                        "codigo" => $codigo,
                        "nombre" => $registro['nombre_fuente'],
                        "inicial" => 0,
                        "adicion" => 0,
                        "reduccion" => 0,
                        "credito" => 0,
                        "contracredito" => 0,
                        "compromisos" => 0,
                        "compromisos_liberados" => 0
                    ];
                }

                $valor = round((float)$registro['valor'], 2);

                switch($registro['movimiento']){

                    case "INICIAL":
                        $datosPorFuente[$codigo]['inicial'] += $valor;
                        break;

                    case "ADICION":
                        $datosPorFuente[$codigo]['adicion'] += $valor;
                        break;

                    case "REDUCCION":
                        $datosPorFuente[$codigo]['reduccion'] += $valor;
                        break;

                    case "CREDITO":
                        $datosPorFuente[$codigo]['credito'] += $valor;
                        break;

                    case "CONTRACREDITO":
                        $datosPorFuente[$codigo]['contracredito'] += $valor;
                        break;

                    case "COMPROMISO":
                        $datosPorFuente[$codigo]['compromisos'] += $valor;
                        break;

                    case "COMPROMISO_LIBERADO":
                        $datosPorFuente[$codigo]['compromisos_liberados'] += $valor;
                        break;
                }
            }

            foreach($datosPorFuente as &$fuente){

                $fuente['definitivo'] =
                    $fuente['inicial']
                    + $fuente['adicion']
                    - $fuente['reduccion']
                    + $fuente['credito']
                    - $fuente['contracredito'];

                $fuente['compromisos_actual'] =
                    $fuente['compromisos']
                    - $fuente['compromisos_liberados'];

                $fuente['saldo_por_comprometer'] =
                    $fuente['definitivo']
                    - $fuente['compromisos_actual'];

                $fuente['porcentaje_ejecucion'] =
                    $fuente['definitivo'] > 0
                    ? round(($fuente['compromisos_actual'] / $fuente['definitivo']) * 100, 2)
                    : 0;

            }
            unset($fuente);
            $datosPorFuente=array_values($datosPorFuente);

         
            $arrMeses = $this->getMeses($strFechaInicial, $strFechaFinal);

            $datosMensuales = [];
            $definitivoAcumulado = 0;

            foreach($arrMeses as $mes){

                $registrosMes = array_filter($arrRegistros, function($registro) use ($mes){

                    if($registro['movimiento'] == "INICIAL"){
                        return true;
                    }

                    $fecha = $registro['fecha'];

                    return $fecha !== null
                        && $fecha >= $mes['fecha_inicial']
                        && $fecha <= $mes['fecha_final'];
                });

                $mes['gastos'] = $calcularResumen($registrosMes);

                if($definitivoAcumulado == 0){
                    $definitivoAcumulado = $mes['gastos']['inicial'];
                }

                $definitivoAcumulado +=
                    $mes['gastos']['adicion']
                    - $mes['gastos']['reduccion']
                    + $mes['gastos']['credito']
                    - $mes['gastos']['contracredito'];

                $mes['gastos']['definitivo'] = $definitivoAcumulado;

                $datosMensuales[] = $mes;
            }

            return [
                "gastos" => $resumenGeneral,
                "datosMensuales" => $datosMensuales,
                "datosFuente" => $datosPorFuente
            ];
        }

    }
?>