<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/reporte_model.php';
    session_start();

    class ReporteController extends ReporteModel{

        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = array("fuentes"=>$this->selectFuentes());
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function genData(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $intVigenciaGasto = strClean($_POST['gasto']);
                $arrFuentes = json_decode($_POST['fuentes'],true);
                if(!empty($arrFuentes)){
                    $arrGastos = array(
                        1=>"1 - Vigencia actual",
                        2=>"2 - Reservas",
                        3=>"3 - Cuentas por pagar",
                        4=>"4 - Vigencias futuras - vigencia actual",
                        5=>"5 - Vigencias futuras - reservas",
                        6=>"6 - Vigencias futuras - cuentas por pagar",
                    );
                    $arrData = [];
                    $arrFuentes = $this->selectInicial($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes);
                    $arrFuentes = $this->selectAdiciones($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes);
                    $arrFuentes = $this->selectReducciones($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes);
                    $arrFuentes = $this->selectTraslados($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes);
                    $arrFuentes = $this->selectRecaudos($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes);
                    $arrFuentes = $this->selectPagos($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes);
                    $total = count($arrFuentes);
                    for ($i=0; $i < $total ; $i++) {
                        if($arrFuentes[$i]['vigencia'] != ""){

                            $recaudos = $arrFuentes[$i]['recaudo'];
                            $pagos = $arrFuentes[$i]['pago'];
                            $diferencia = $recaudos-$pagos;

                            $inicialIngresos =  $arrFuentes[$i]['inicial_ingresos'];
                            $adicionesIngresos = $arrFuentes[$i]['adiciones_ingresos'];
                            $reduccionesIngresos = $arrFuentes[$i]['reducciones_ingresos'];

                            $inicialGastos =  $arrFuentes[$i]['inicial_gastos'];
                            $adicionesGastos = $arrFuentes[$i]['adiciones_gastos'];
                            $reduccionesGastos = $arrFuentes[$i]['reducciones_gastos'];
                            $trasladosCredito = $arrFuentes[$i]['traslados_credito'];
                            $trasladosContracredito = $arrFuentes[$i]['traslados_contracredito'];

                            $definitivoIngresos =$inicialIngresos+$adicionesIngresos-$reduccionesIngresos;
                            $definitivoGastos = $inicialGastos+$adicionesGastos+$trasladosCredito-$reduccionesGastos-$trasladosContracredito;
                            $arrFuentes[$i]['definitivo_ingresos'] = $definitivoIngresos;
                            $arrFuentes[$i]['definitivo_gastos'] = $definitivoGastos;
                            $arrFuentes[$i]['definitivo_estado'] = $definitivoIngresos == $definitivoGastos ? 1 : 0;
                            $arrFuentes[$i]['definitivo_gastos'] = $definitivoGastos;
                            $arrFuentes[$i]['diferencia'] = $diferencia;
                            $arrFuentes[$i]['diferencia_estado'] = $diferencia >= 0 ? 1 : 0;
                            $arrFuentes[$i]['vigencia'] = $arrGastos[$arrFuentes[$i]['vigencia']];
                            array_push($arrData,$arrFuentes[$i]);
                        }
                    }
                }
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
    if($_POST){
        $obj = new ReporteController();
        if($_POST['action'] == "get"){
            $obj->initialData();
        }else if($_POST['action'] == "gen"){
            $obj->genData();
        }
    }

?>
