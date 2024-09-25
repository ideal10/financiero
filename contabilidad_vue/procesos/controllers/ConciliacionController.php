<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/ConciliacionModel.php';
    session_start();

    class ConciliacionController extends ConciliacionModel{
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = array(
                    "cuentas"=>$this->selectCuentas()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function generate(){
            if(!empty($_SESSION)){
                if(empty($_POST['fecha_inicial']) || empty($_POST['fecha_final']) || empty($_POST['cuenta'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $intFechaInicial = strtotime($strFechaInicial);
                    $arrFilterData = [];
                    $debitoConciliado = 0;
                    $debitoNoConciliado = 0;
                    $creditoConciliado = 0;
                    $creditoNoConciliado = 0;
                    $totalDebito = 0;
                    $totalCredito = 0;
                    $strCuenta = strClean($_POST['cuenta']);
                    $arrConciliacion = $this->selectConciliacionCab($strFechaInicial,$strFechaFinal,$strCuenta);
                    $intSaldoInicial = $this->selectSaldoInicial($strFechaInicial,$strCuenta);
                    $intSaldoFinal = $this->selectSaldoFinal($strFechaInicial,$strFechaFinal,$strCuenta,$intSaldoInicial);
                    $arrComprobantes = $this->selectComprobantes($strFechaInicial,$strFechaFinal,$strCuenta);
                    $arrConciliado = $this->selectConciliado($strFechaInicial,$strFechaFinal,$strCuenta);
                    if(!empty($arrComprobantes)){
                        $total = count($arrComprobantes);
                        $arrConcilioActual = array_values(array_column($arrConciliado['periodo_actual'],"id_comp"));
                        $arrConcilioAnterior = array_values(array_column($arrConciliado['periodo_anterior'],"id_comp"));
                        for ($i=0; $i < $total; $i++) {
                            $e = $arrComprobantes[$i];
                            $e['is_status'] = 0;
                            $e['is_checked'] = 0;
                            $intFechaComprobante = strtotime($e['fecha']);
                            $flagActual = in_array($e['id_comp_det'],$arrConcilioActual);
                            if($flagActual){
                                $e['is_status'] = 1;
                                $e['is_checked'] = 1;
                            }else {
                                if ($intFechaComprobante > $intFechaInicial){
                                    $e['is_status'] = 1;
                                }else{
                                    $e['is_status'] = $flagActual ? 0 : 1;
                                    if(in_array($e['id_comp_det'],$arrConcilioAnterior)){$e['is_status'] = 0;}
                                }
                            }
                            if($e['is_status']){
                                $totalCredito +=$e['credito'];
                                $totalDebito +=$e['debito'];
                                if($e['is_checked']){
                                    $debitoConciliado+=$e['debito'];
                                    $creditoConciliado+=$e['credito'];
                                }else{
                                    $debitoNoConciliado+=$e['debito'];
                                    $creditoNoConciliado+=$e['credito'];
                                }
                                $e['concepto'] = strtoupper($e['concepto']);
                                array_push($arrFilterData,$e);
                            }
                        }
                        $saldoExtracto = round($arrConciliacion['saldo_extracto']);
                        $diferencia = round($arrConciliacion['diferencia']);
                        $intSaldoInicial = round($intSaldoInicial);
                        $intSaldoFinal = round($intSaldoFinal);
                        usort($arrFilterData,function($a,$b){return $a['id_det']>$b['id_det'];});
                        $arrData = array (
                            "saldo_extracto"=>$saldoExtracto,
                            "diferencia"=>$diferencia,
                            "saldo_inicial"=>$intSaldoInicial,
                            "saldo_final"=>$intSaldoFinal,
                            "debito_conciliado"=>$debitoConciliado,
                            "credito_conciliado"=>$creditoConciliado,
                            "debito_noconciliado"=>$debitoNoConciliado,
                            "credito_noconciliado"=>$creditoNoConciliado,
                            "total_debito"=>$totalDebito,
                            "total_credito"=>$totalCredito,
                            "saldo_extracto_calculado"=>$intSaldoFinal-$debitoNoConciliado+$creditoNoConciliado,
                            "data"=>$arrFilterData
                        );
                        //dep($arrData);exit;
                        $arrResponse = array("status"=>true,"data"=>$arrData);
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No hay datos.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
    if($_POST){
        $obj = new ConciliacionController();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="gen"){
            $obj->generate();
        }
    }

?>
