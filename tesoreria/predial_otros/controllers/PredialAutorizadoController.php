<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/PredialAutorizadoModel.php';
    session_start();

    class PredialAutorizadoController extends PredialAutorizadoModel{
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['codigo'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $intId = intval($_POST['codigo']);
                    $arrEstado = $this->selectEstado($intId);
                    if(!empty($arrEstado)){
                        $arrDet = json_decode($arrEstado['data'],true);
                        $arrVigencias = $arrDet['liquidacion']['vigencias'];
                        $id = searchConsec("factura_predials","id");
                        $totalVigencias = count($arrVigencias);
                        for ($i=0; $i < $totalVigencias ; $i++) {
                            $arrVigencias[$i]['intereses_totales_sin_descuento'] = $arrVigencias[$i]['total_intereses'];
                        }
                        $arrDet['liquidacion']['vigencias'] = $arrVigencias;
                        $arrDet['totales']['intereses_totales_sin_descuento'] = $arrDet['totales']['intereses'];
                        $arrDet['factura_pagada']=false;
                        $arrDet['facturado_desde'] = $arrVigencias[count($arrVigencias)-1]['vigencia'];
                        $arrDet['facturado_hasta'] = $arrVigencias[0]['vigencia'];

                        $dateTime = new DateTime('now', new DateTimeZone('UTC'));
                        $isoDate = $dateTime->format('Y-m-d\TH:i:s.u\Z');
                        $arrDet['pague_hasta']  = $isoDate;
                        $arrDet['private'] = true;
                        $arrDet['barcode'] = genBarcodePredial($arrDet['totales']['liquidacion'],$id);
                        $request = $this->insertFacturaPredial($id,$arrDet);
                        if($request > 0){
                            insertAuditoria("teso_auditoria","teso_funciones_id",7,"Crear",$request);
                            $request = $this->insertLiquidaPredial($arrDet,$request);
                            if($request > 0){
                                $this->insertLiquidaPredialDet($request,$arrDet['liquidacion']['vigencias'],$arrDet['codigo_catastro']);
                                $arrResponse = array("status"=>true,"msg"=>"La factura se ha generado correctamente","id"=>$request);
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"El consecutivo generado para facturar el estado de cuenta ya existe, intente de nuevo");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar la factura, intente de nuevo.");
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
        }
    }

?>
