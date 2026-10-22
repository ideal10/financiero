<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/PredialAutorizadoModel.php';
    require_once "../../../Librerias/vendor/autoload.php";
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    class PredialAutorizadoController extends PredialAutorizadoModel{
        public function getData(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                try {
                    $arrEstado = $this->selectEstado($intId);
                } catch (\AMS\ApiException $e) {
                    echo json_encode(array("status"=>false,"msg"=>"No se pudo consultar el estado de cuenta, intente de nuevo."),JSON_UNESCAPED_UNICODE);
                    return;
                }

                if (empty($arrEstado)) {
                    echo json_encode(array("status"=>false,"msg"=>"El estado de cuenta no existe."),JSON_UNESCAPED_UNICODE);
                    return;
                }

                try {
                    $objEstado = $this->buildEstado($arrEstado);
                } catch (\InvalidArgumentException $e) {
                    echo json_encode(array("status"=>false,"msg"=>$e->getMessage()),JSON_UNESCAPED_UNICODE);
                    return;
                }

                echo json_encode(array("status"=>true,"data"=>$objEstado),JSON_UNESCAPED_UNICODE);
            }
        }
        /**
         * Rebuilds the screen's `liquidacion.vigencias` breakdown from the account
         * statement AMS serves (property, owners and, per assessment, its record and
         * details). Amounts come from AssessmentDetail already capped and with
         * interest/discounts applied by AMS; nothing is recomputed here. Interest
         * stays gross with its discount beside it, as save() and the cash desk expect.
         *
         * @param array<string, mixed> $arrEstado
         * @return array<string, mixed>
         */
        private function buildEstado(array $arrEstado): array
        {
            $typeToField = [
                'property' => 'predial',
                'environmental' => 'ambiental',
                'fire_department' => 'bomberil',
                'street_lighting' => 'alumbrado',
            ];

            $assessments = $arrEstado['assessments'] ?? [];
            $property = $arrEstado['property'] ?? null;

            if (empty($assessments) || empty($property)) {
                throw new \InvalidArgumentException("El estado de cuenta no tiene vigencias o predio asociado.");
            }

            usort($assessments, fn($a, $b) => (int) $b['fiscal_year'] <=> (int) $a['fiscal_year']);

            $arrVigencias = [];
            foreach ($assessments as $assessment) {
                $record = $assessment['record'] ?? [];
                $row = [
                    'vigencia' => (int) $assessment['fiscal_year'],
                    'valor_avaluo' => (float) ($record['appraisal_value'] ?? 0),
                    'tasa_por_mil' => (float) ($record['rate_per_mille'] ?? 0),
                    'predial' => 0.0, 'predial_descuento' => 0.0,
                    'predial_intereses' => 0.0, 'predial_descuento_intereses' => 0.0,
                    'bomberil' => 0.0, 'bomberil_intereses' => 0.0, 'bomberil_descuento_intereses' => 0.0,
                    'ambiental' => 0.0, 'ambiental_intereses' => 0.0, 'ambiental_descuento_intereses' => 0.0,
                    'alumbrado' => 0.0,
                    'total_intereses' => 0.0,
                    'total_liquidacion' => 0.0,
                    'dias_mora' => (int) ($assessment['days_of_delay'] ?? 0),
                    'selected' => true,
                ];

                foreach ($assessment['details'] ?? [] as $detail) {
                    $field = $typeToField[$detail['type']] ?? throw new \InvalidArgumentException("Tipo de detalle desconocido [{$detail['type']}].");
                    $interest = (float) ($detail['interest'] ?? 0);
                    $interestDiscount = (float) ($detail['interest_discount'] ?? 0);

                    $row[$field] += (float) ($detail['net_value'] ?? 0);
                    $row['total_liquidacion'] += (float) $detail['total'];

                    if ($field === 'alumbrado') {
                        continue;
                    }

                    $row["{$field}_intereses"] += $interest;
                    $row["{$field}_descuento_intereses"] += $interestDiscount;
                    $row['total_intereses'] += $interest;

                    if ($field === 'predial') {
                        $row['predial_descuento'] += (float) ($detail['incentive_discount'] ?? 0);
                    }
                }

                $arrVigencias[] = $row;
            }

            $owners = $property['owners'] ?? [];
            $owner = $owners[0] ?? [];
            $latestRecord = $assessments[0]['record'] ?? [];
            $ownerCount = count(array_filter(is_array($owners ?? null) ? $owners : [], fn($o) => ($o['fiscal_year'] ?? null) == ($owner['fiscal_year'] ?? null)));

            return [
                'codigo_catastro' => $property['cadastral_code'],
                'documento' => $owner['identification_number'] ?? '',
                'nombre_propietario' => $owner['name'] ?? '',
                'orden' => $owner['order'] ?? 1,
                'total' => $ownerCount ?: 1,
                'hectareas' => $latestRecord['hectares'] ?? 0,
                'metros_cuadrados' => $latestRecord['square_meters'] ?? 0,
                'area_construida' => $latestRecord['built_area'] ?? 0,
                'direccion' => $latestRecord['address'] ?? '',
                'valor_avaluo' => (float) ($latestRecord['appraisal_value'] ?? 0),
                'predio_tipo' => $latestRecord['property_type']['name'] ?? '',
                'predio_tipo_codigo' => $latestRecord['property_type']['code'] ?? '',
                'destino_economico' => $latestRecord['economic_destination']['name'] ?? '',
                'codigo_destino_economico' => $latestRecord['economic_destination_code'] ?? '',
                // AMS prices interest per assessment; there is no single statement-level rate to show.
                'interes_vigente' => 0,
                'descuento_vigente' => 0,
                'liquidacion' => array('vigencias' => $arrVigencias),
            ];
        }

        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['codigo'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $intId = intval($_POST['codigo']);
                    try {
                        $arrEstado = $this->selectEstado($intId);
                    } catch (\AMS\ApiException $e) {
                        $arrEstado = null;
                    }
                    if(!empty($arrEstado)){
                        $arrDet = json_decode($_POST['data'],true);
                        $arrVigencias = $arrDet['liquidacion']['vigencias'];
                        if(!empty($arrVigencias)){
                            $totalBomberil = 0;
                            $totalBomberilIntereses = 0;
                            $totalBomberilDescuentoIntereses = 0;
                            $totalAlumbrado = 0;
                            $totalAmbiental = 0;
                            $totalAmbientalIntereses = 0;
                            $totalAmbientalDescuentoIntereses = 0;
                            $totalIntereses = 0;
                            $totalDescuentos = 0;
                            $totalLiquidacion = 0;
                            $totalPredial = 0;
                            $totalPredialDescuento = 0;
                            $totalPredialIntereses = 0;
                            $totalPredialDescuentoIntereses = 0;
                            $totalAvaluo = 0;
                            $totalInteresesSinDescuento = 0;
                            $totalVigencias = count(is_array($arrVigencias ?? null) ? $arrVigencias : []);
                            for ($i=0; $i < $totalVigencias ; $i++) {
                                $arrVigencias[$i]['intereses_totales_sin_descuento'] = $arrVigencias[$i]['total_intereses'];
                                $totalBomberil +=$arrVigencias[$i]['bomberil'];
                                $totalBomberilIntereses +=$arrVigencias[$i]['bomberil_intereses'];
                                $totalBomberilDescuentoIntereses +=$arrVigencias[$i]['bomberil_descuento_intereses'];
                                $totalAmbiental +=$arrVigencias[$i]['ambiental'];
                                $totalAmbientalIntereses += $arrVigencias[$i]['ambiental_intereses'];
                                $totalAmbientalDescuentoIntereses += $arrVigencias[$i]['ambiental_descuento_intereses'];
                                $totalLiquidacion += $arrVigencias[$i]['total_liquidacion'];
                                $totalPredial += $arrVigencias[$i]['predial'];
                                $totalPredialDescuento += $arrVigencias[$i]['predial_descuento'];
                                $totalPredialIntereses += $arrVigencias[$i]['predial_intereses'];
                                $totalPredialDescuentoIntereses += $arrVigencias[$i]['predial_descuento_intereses'];
                                $totalAlumbrado +=$arrVigencias[$i]['alumbrado'];
                                $totalIntereses+=$arrVigencias[$i]['total_intereses'];
                                $totalAvaluo+=$arrVigencias[$i]['valor_avaluo'];
                                $totalInteresesSinDescuento+=$arrVigencias[$i]['intereses_totales_sin_descuento'];

                                $descuentos = $arrVigencias[$i]['predial_descuento_intereses']+$arrVigencias[$i]['ambiental_descuento_intereses']+$arrVigencias[$i]['bomberil_descuento_intereses'];
                                $totalDescuentos += $descuentos;
                            }
                            $arrDet['totales'] = array(
                                "bomberil"=>$totalBomberil,
                                "alumbrado"=>$totalAlumbrado,
                                "ambiental"=>$totalAmbiental,
                                "intereses"=>$totalIntereses,
                                "descuentos"=>$totalDescuentos,
                                "liquidacion"=>$totalLiquidacion,
                                "predial"=>$totalPredial,
                                "total_avaluo"=>$totalAvaluo,
                                "intereses_totales_sin_descuento"=>$totalInteresesSinDescuento
                            );
                            $arrDet['liquidacion']['vigencias'] = $arrVigencias;
                            $arrDet['liquidacion']['total_liquidacion'] =$totalLiquidacion;
                            $arrDet['liquidacion']['total_predial']  = $totalPredial;
                            $arrDet['liquidacion']['total_predial_descuento'] =$totalPredialDescuento;
                            $arrDet['liquidacion']['total_predial_intereses']  = $totalPredialIntereses;
                            $arrDet['liquidacion']['total_predial_descuento_intereses'] =$totalPredialDescuentoIntereses;
                            $arrDet['liquidacion']['total_bomberil'] = $totalBomberil;
                            $arrDet['liquidacion']['total_bomberil_intereses'] = $totalBomberilIntereses;
                            $arrDet['liquidacion']['total_bomberil_descuento_intereses'] = $totalBomberilDescuentoIntereses;
                            $arrDet['liquidacion']['total_ambiental'] =$totalAmbiental;
                            $arrDet['liquidacion']['total_ambiental_intereses'] =$totalAmbientalIntereses;
                            $arrDet['liquidacion']['total_ambiental_descuento_intereses'] = $totalAmbientalDescuentoIntereses;
                            $arrDet['liquidacion']['total_alumbrado'] = $totalAlumbrado;
                            $arrDet['liquidacion']['total_intereses'] = $totalIntereses;
                            $arrDet['factura_pagada']=false;
                            $arrDet['facturado_desde'] = $arrVigencias[count(is_array($arrVigencias ?? null) ? $arrVigencias : [])-1]['vigencia'];
                            $arrDet['facturado_hasta'] = $arrVigencias[0]['vigencia'];

                            $dateTime = new DateTime('now', new DateTimeZone('UTC'));
                            $isoDate = $dateTime->format('Y-m-d\TH:i:s.u\Z');
                            $arrDet['pague_hasta']  = $isoDate;
                            $arrDet['private'] = true;

                            $authorizedInvoiceId = null;
                            try {
                                $authorizedInvoiceId = $this->insertFacturaPredial($arrEstado,$arrDet);
                                insertAuditoria("teso_auditoria","teso_funciones_id",7,"Crear",$authorizedInvoiceId);

                                $this->beginTransaction();
                                try {
                                    $liquidacionId = $this->insertLiquidaPredial($arrDet,$authorizedInvoiceId);
                                    if($liquidacionId > 0){
                                        $this->insertLiquidaPredialDet($liquidacionId,$arrDet['liquidacion']['vigencias'],$arrDet['codigo_catastro']);
                                    }
                                    $this->commit();
                                } catch (\Exception $e) {
                                    $this->rollBack();
                                    throw $e;
                                }

                                $arrResponse = array("status"=>true,"msg"=>"La factura se ha generado correctamente","id"=>$authorizedInvoiceId);
                            } catch (\Exception $e) {
                                error_log(sprintf(
                                    'PredialAutorizadoController::save failed (authorized_invoice_id=%s): %s',
                                    $authorizedInvoiceId ?? 'n/a',
                                    $e->getMessage()
                                ));
                                $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar la factura, intente de nuevo.");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Debe seleccionar al menos una vigencia.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"El estado de cuenta no existe, intente con otro.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
    if($_POST){
        $obj = new PredialAutorizadoController();
        if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="get"){
            $obj->getData();
        }
    }

?>
