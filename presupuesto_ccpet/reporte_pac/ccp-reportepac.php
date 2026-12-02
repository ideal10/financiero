<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once 'ccp-reportepac_model.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    class ReporteController extends ReporteModel{
        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = ["fuentes"=>$this->selectFuentes_1()];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function genData(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial'] ?? '');
                $strFechaFinal = strClean($_POST['fecha_final'] ?? '');
                $intVigenciaGasto = strClean($_POST['gasto'] ?? '');
                $arrFuentes = json_decode($_POST['fuentes'] ?? '[]', true);
                if(!is_array($arrFuentes)){
                    $arrFuentes = [];
                }
                $arrData = [];
                if(!empty($arrFuentes)){
                    /* $arrData = $this->selectInicial($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes);
                    $arrData = $this->selectAdiciones($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->selectReducciones($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->selectTraslados($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData); */
                    $arrData = $this->selectRecaudos($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->selectPagos($strFechaInicial,$strFechaFinal,$intVigenciaGasto,$arrFuentes,$arrData);
                    $arrData = $this->orderData($arrData);  
                }
                
                
                $requestGraficas = $this->selectDatosGraficas( $strFechaInicial,$strFechaFinal, $intVigenciaGasto, $arrFuentes);

                $arrMeses = [];

                foreach ($requestGraficas as $det) {

                    $mes = $det['mes'];

                    if (!isset($arrMeses[$mes])) {
                        $arrMeses[$mes] = [
                            "mes" => $mes,
                            "recaudo" => 0,
                            "pago" => 0
                        ];
                    }

                    if ($det['tipo_movimiento'] == "RECAUDO") {
                        $arrMeses[$mes]["recaudo"] += (float)$det['total'];
                    }

                    if ($det['tipo_movimiento'] == "PAGO") {
                        $arrMeses[$mes]["pago"] += (float)$det['total'];
                    }
                }

                $arrDatosGraficas = array_values($arrMeses);

                $fechaActual = new DateTime();
                $mesFinalFiltro = (int)(new DateTime($strFechaFinal))->format('n');

                $ultimoMesCompleto = min(
                    $mesFinalFiltro,
                    (int)$fechaActual->format('n') - 1
                );

                $datosPorMes = [];

                foreach ($arrDatosGraficas as $dato) {
                    $datosPorMes[$dato['mes']] = $dato;
                }

                $arrDatosPredictivos = [];

                $muestras = [];
                $objetivosRecaudo = [];
                $objetivosPago = [];

                $mesesRecaudo = 0;
                $mesesPago = 0;

                for ($mes = 1; $mes <= $ultimoMesCompleto; $mes++) {

                    $clave = '2026-' . str_pad($mes, 2, '0', STR_PAD_LEFT);

                    $recaudo = (float)($datosPorMes[$clave]['recaudo'] ?? 0);
                    $pago = (float)($datosPorMes[$clave]['pago'] ?? 0);

                    $esTrimestral = in_array($mes, [3, 6, 9, 12]) ? 1 : 0;

                    $muestras[] = [$mes, $esTrimestral];

                    $objetivosRecaudo[] = $recaudo;
                    $objetivosPago[] = $pago;

                    if (abs($recaudo) > 0.01) {
                        $mesesRecaudo++;
                    }

                    if (abs($pago) > 0.01) {
                        $mesesPago++;
                    }

                    $arrDatosPredictivos[] = [
                        "mes" => $clave,
                        "recaudo" => $recaudo,
                        "pago" => $pago,
                        "recaudo_proyectado" => null,
                        "pago_proyectado" => null,
                        "proyectado" => false
                    ];
                }

                if ($mesesRecaudo >= 4 && $mesesPago >= 4) {

                    $modeloRecaudo = new \Phpml\Regression\LeastSquares();
                    $modeloPago = new \Phpml\Regression\LeastSquares();

                    $modeloRecaudo->train($muestras, $objetivosRecaudo);
                    $modeloPago->train($muestras, $objetivosPago);

                    for ($mes = $ultimoMesCompleto + 1; $mes <= 12; $mes++) {

                        $esTrimestral = in_array($mes, [3, 6, 9, 12]) ? 1 : 0;

                        $muestra = [[$mes, $esTrimestral]];

                        $recaudoEstimado = (float)$modeloRecaudo->predict($muestra)[0];
                        $pagoEstimado = (float)$modeloPago->predict($muestra)[0];

                        $clave = '2026-' . str_pad($mes, 2, '0', STR_PAD_LEFT);

                        $arrDatosPredictivos[] = [
                            "mes" => $clave,
                            "recaudo" => 0,
                            "pago" => 0,
                            "recaudo_proyectado" => round(max(0, $recaudoEstimado), 2),
                            "pago_proyectado" => round(max(0, $pagoEstimado), 2),
                            "proyectado" => true
                        ];
                    }
                }


                $arrResponse=[
                    "datos" => $arrData,
                    "graficas" => $arrDatosGraficas,
                    "predictivas" => $arrDatosPredictivos
                ];


                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function orderData($arrData){
            $arrGastos = [
                1=>"1 - Vigencia actual",
                2=>"2 - Reservas",
                3=>"3 - Cuentas por pagar",
                4=>"4 - Vigencias futuras - vigencia actual",
                5=>"5 - Vigencias futuras - reservas",
                6=>"6 - Vigencias futuras - cuentas por pagar",
            ];
            $arrTempFuentes = array_values(array_unique(array_column($arrData,"llave")));
            $arrTempData = [];
            foreach ($arrTempFuentes as $data) {
                array_push($arrTempData,
                    array_values(is_array($arrData) ? array_filter($arrData,fn($e) => $data==$e['llave']) : [])
                );
            }
            $arrData = $arrTempData;
            $arrTempData = [];
            $totalData = count($arrData);
            for ($i=0; $i < $totalData; $i++) {
                $data = $arrData[$i];
                $recaudos = 0;
                $pagos201 = 0;
                $pagos401 = 0;
                foreach ($data as $det) {
                    if($det['tipo'] == "ingreso" && $det['dato'] == "recaudo")$recaudos+=$det['total'];
                    if(isset($det['movimiento']) && $det['movimiento']  == "201" && $det['dato'] == "pago")$pagos201+=$det['total'];
                    if(isset($det['movimiento']) && $det['movimiento']  == "401" && $det['dato'] == "pago")$pagos401+=$det['total'];
                }
                $pagos = $pagos201-$pagos401;
                $diferencia = $recaudos-$pagos;
                array_push($arrTempData,[
                    "nombre"=>$data[0]['nombre'],
                    "codigo"=>$data[0]['codigo'],
                    "vigencia"=>$arrGastos[$data[0]['vigencia']] ?? "",
                    "recaudo"=>$recaudos,
                    "pago"=>$pagos,
                    "diferencia"=>$diferencia,
                    "diferencia_estado"=>$diferencia >= 0 ? 1 : 0,
                    "mes"=>$data[0]['mes'],
                ]);
            }
            $arrData = array_values(array_filter($arrTempData,fn($e) => $e['vigencia']!=""));
            return $arrData;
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
