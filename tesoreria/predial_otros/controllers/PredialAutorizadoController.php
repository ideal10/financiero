<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/PredialAutorizadoModel.php';
    require_once "../../../Librerias/vendor/autoload.php";
    session_start();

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

                // FIXME: AMS's AccountStatementController@show only eager-loads
                // `assessments`, not `assessments.details` (its index() action
                // does). AssessmentDetail is what actually splits an assessment
                // into predial/bomberil/ambiental/alumbrado (with rate caps and
                // per-type interest/discount already applied), which is exactly
                // what this screen's `liquidacion.vigencias` used to come from
                // via the old `estado_cuentas.data` JSON blob (removed by the
                // AMS migration, see commit ab6fee3ad). Recomputing that split
                // in financiero isn't safe — it would need to reimplement rate
                // caps it has no visibility into. Once show() loads
                // `assessments.details` too, replace this with a real mapping
                // from $arrEstado['assessments'][]['details'] into the vigencias
                // shape functions_predial_autorizado.js expects.
                echo json_encode(array(
                    "status"=>false,
                    "msg"=>"AMS aún no expone el detalle de vigencias (predial/bomberil/ambiental) necesario para facturar este estado de cuenta.",
                ),JSON_UNESCAPED_UNICODE);
            }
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
                            $totalVigencias = count($arrVigencias);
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
                            $arrDet['facturado_desde'] = $arrVigencias[count($arrVigencias)-1]['vigencia'];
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
