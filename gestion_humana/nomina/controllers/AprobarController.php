<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/AprobarModel.php';
    session_start();

    class AprobarController extends AprobarModel{
        public function save(){
            if(!empty($_SESSION)){
                $arrTercero = json_decode($_POST['tercero'],true);
                $arrLiquidacion = json_decode($_POST['liquidacion'],true);
                $intMovimiento = intval($_POST['movimiento']);
                if($intMovimiento == 201){
                    if(empty($arrTercero['tercero']) || empty($arrLiquidacion['cdp'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else if($arrLiquidacion['total_solicitud'] != $arrLiquidacion['total_cdp'] || $arrLiquidacion['total_solicitud'] != $arrLiquidacion['total_rp'] ){
                        $arrResponse = array("status"=>false,"msg"=>"El valor de la solicitud, CDP y RP deben ser iguales.");
                    }else{
                        $strFecha = strClean($_POST['fecha']);
                        $intMes = intval($arrLiquidacion['mes']);
                        $intMes = $intMes < 10 ? "0".$intMes : $intMes;
                        $strMes = getMeses()[$intMes];
                        $request = $this->insertData($arrTercero,$arrLiquidacion,$strFecha,$intMovimiento);
                        if($request > 0){
                            $descripcion = "CAUSACION ".$arrLiquidacion['nomina']." MES $strMes";
                            $requestComp = $this->insertComprobanteCab($arrLiquidacion['nomina'],$descripcion,$strFecha,4);
                            if($requestComp > 0){
                                insertAuditoria("hum_auditoria","hum_funciones_id",9,"Crear",$request,"Aprobar nomina","hum_funciones");
                                $detalle = $this->selectNominaDetalle($arrLiquidacion['nomina']);
                                $detalle = $this->orderData($detalle,$strMes);
                                $this->insertComprobanteDet($arrLiquidacion['nomina'],$detalle);
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"Error al guardar comprobante.");
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"Esta liquidación ya fue aprobada, pruebe con otra.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                        }
                    }
                }else{
                    if(empty($_POST['descripcion_rev']) || empty($_POST['nomina_rev'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else{
                        $strDescripcion = strClean($_POST['descripcion_rev']);
                        $intNomina = intval($_POST['nomina_rev']);
                        $strFecha = strClean($_POST['fecha_rev']);
                        $request = $this->insertReversar($strDescripcion,$intNomina,$strFecha);
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function orderData(array $detalle,string $strMes){
            $total = count($detalle);
            $arrCuentas = [];
            if($total > 0){
                $arrSectores = $this->selectCuentasSectores();
                $arrParametros = $this->selectParametrosNomina();
                /*$arrVariablesPara = $this->selectVariablesPara();
                $arrPension = array_values(array_filter($arrVariablesPara,function($e){return $e['codigo'] == 25;}))[0];
                $arrSalud = array_values(array_filter($arrVariablesPara,function($e){return $e['codigo'] == 26;}))[0];
                $arrCcf = array_values(array_filter($arrVariablesPara,function($e){return $e['codigo'] == 28;}))[0];
                $arrArl = array_values(array_filter($arrVariablesPara,function($e){return $e['codigo'] == 29;}))[0];
                $arrIcbf = array_values(array_filter($arrVariablesPara,function($e){return $e['codigo'] == 30;}))[0];
                $arrSena = array_values(array_filter($arrVariablesPara,function($e){return $e['codigo'] == 31;}))[0];
                $arrEsap = array_values(array_filter($arrVariablesPara,function($e){return $e['codigo'] == 32;}))[0];
                $arrInst = array_values(array_filter($arrVariablesPara,function($e){return $e['codigo'] == 33;}))[0];*/
                for ($i=0; $i < $total ; $i++) {
                    $det = $detalle[$i];
                    $det['cuenta_sector'] ="";
                    if($det['indicador_producto'] != ""){
                        $sector = substr($det['indicador_producto'],0,2);
                        $cuenta = array_values(array_filter($arrSectores,function($e) use($sector){return $e['id_sector'] == $sector;}))[0];
                        $det['cuenta_sector'] = $cuenta['id_cuenta'];
                    }
                    if($det['ptto_salario'] == "I"){
                        $det['ptto_salario'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_salario'] == "G"){
                        $det['ptto_salario'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }
                    if($det['ptto_para'] == "I"){
                        $det['ptto_para'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_para'] == "G"){
                        $det['ptto_para'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }
                    if($det['ptto_pago'] == "I"){
                        $det['ptto_pago'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_pago'] == "G"){
                        $det['ptto_pago'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }
                    /*
                    $pensionTipo = $det['ptto_para'] =="IN" ? $arrPension['inversion'] : $det['ptto_para'] =="F" ? $arrPension['funcionamiento'] : $arrPension['comercial'];
                    $saludTipo = $det['ptto_para'] =="IN" ? $arrSalud['inversion'] : $det['ptto_para'] =="F" ? $arrSalud['funcionamiento'] : $arrSalud['comercial'];
                    $ccfTipo = $det['ptto_para'] =="IN" ? $arrCcf['inversion'] : $det['ptto_para'] =="F" ? $arrCcf['funcionamiento'] : $arrCcf['comercial'];
                    $arlTipo = $det['ptto_para'] =="IN" ? $arrArl['inversion'] : $det['ptto_para'] =="F" ? $arrArl['funcionamiento'] : $arrArl['comercial'];
                    $icbfTipo = $det['ptto_para'] =="IN" ? $arrIcbf['inversion'] : $det['ptto_para'] =="F" ? $arrIcbf['funcionamiento'] : $arrIcbf['comercial'];
                    $senaTipo = $det['ptto_para'] =="IN" ? $arrSena['inversion'] : $det['ptto_para'] =="F" ? $arrSena['funcionamiento'] : $arrSena['comercial'];
                    $esapTipo = $det['ptto_para'] =="IN" ? $arrEsap['inversion'] : $det['ptto_para'] =="F" ? $arrEsap['funcionamiento'] : $arrEsap['comercial'];
                    $insTipo = $det['ptto_para'] =="IN" ? $arrInst['inversion'] : $det['ptto_para'] =="F" ? $arrInst['funcionamiento'] : $arrInst['comercial'];*/

                    /********************************Salarios y otros pagos*********************************** */
                    //Salarios
                    if($det['total'] > 0 && $det['tipo_pago'] == "01"){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['total'],
                                "tipo"=>$det['ptto_salario'],
                                "cod_pago"=>$det['cod_pago'],
                                "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                            ]
                        );
                    }
                    //Otros pagos
                    if($det['total'] > 0 && $det['tipo_pago'] != "01"){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['total'],
                                "tipo"=>$det['ptto_pago'],
                                "cod_pago"=>$det['cod_pago'],
                                "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                            ]
                        );
                    }
                    /********************************Descuentos y retenciones*********************************** */
                    //Retenciones
                    if($det['valor_retencion'] > 0 ){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['total'],
                                "tipo"=>$det['ptto_pago'],
                                "cod_pago"=>$det['cod_pago'],
                                "detalle"=>"Retención mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                            ]
                        );
                    }
                    //Descuentos
                    if($det['valor_descuento'] > 0 ){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['total'],
                                "tipo"=>$det['ptto_pago'],
                                "cod_pago"=>$det['cod_pago'],
                                "detalle"=>"Descuento mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                            ]
                        );
                    }
                    /********************************Seguridad social*********************************** */
                    //Pension empresa
                    if($det['valor_pension_empresa'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_pension_empresa'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte pensión empleador mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['pension_empleador']
                            ]
                        );
                    }
                    //Pension empleado
                    if($det['valor_pension_empleado'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_pension_empleado'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte pensión empleado mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['pension_empleado']
                            ]
                        );
                    }
                    //Salud empresa
                    if($det['valor_salud_empresa'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_salud_empresa'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte salud empleador mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['salud_empleador']
                            ]
                        );
                    }
                    //Salud empleado
                    if($det['valor_salud_empleado'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_salud_empleado'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte salud empleado mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['salud_empleado']
                            ]
                        );
                    }
                    /********************************Parafiscales*********************************** */
                    //CCF
                    if($det['valor_aporte_ccf'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_ccf'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte caja compensación mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['cajacompensacion']
                            ]
                        );
                    }
                    //ARL
                    if($det['valor_arl'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_arl'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ARL mes de ".$strMes,
                                "cod_para"=>$arrParametros['arp']
                            ]
                        );
                    }
                    //ICBF
                    if($det['valor_aporte_icbf'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_icbf'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ICBF mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['icbf']
                            ]
                        );
                    }
                    //SENA
                    if($det['valor_aporte_sena'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_sena'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte SENA mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['sena']
                            ]
                        );
                    }
                    //ESAP
                    if($det['valor_aporte_esap'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_esap'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ESAP mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['esap']
                            ]
                        );
                    }
                    //Institutos
                    if($det['valor_aporte_esap'] > 0){
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_esap'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte institutos técnicos mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$arrParametros['iti']
                            ]
                        );
                    }
                }
            }
            return $arrCuentas;
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = array(
                    "liquidaciones" =>$this->selectLiquidaciones(),
                    "terceros"=>getTerceros(),
                    "aprobados"=>$this->selectAprobados()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $request = $this->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("humnomina_aprobado","id_aprob"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("humnomina_aprobado ","id_aprob")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strLiquidacion = strClean($_POST['liquidacion']);
                $request = $this->selectSearch($strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $strFechaFinal = strClean($_POST['fecha']);
                if(checkBlock($_SESSION['cedulausu'],$strFechaFinal )){
                    $id = intval($_POST['id']);
                    $nomina = intval($_POST['nomina']);
                    $request = $this->updateStatus($id,$nomina);
                    if($request == 1){
                        insertAuditoria("hum_auditoria","hum_funciones_id",9,"Anular",$id,"Aprobar nomina","hum_funciones");
                        $arrResponse = array("status"=>true);
                    }else if($request == "existe"){
                        $arrResponse = array("status"=>false,"msg"=>"La liquidación ".$nomina." ya tiene egreso, no puede anular.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Error");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada.");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new AprobarController();
        if($_POST['action'] == "save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="search"){
            $obj->getSearch();
        }else if($_POST['action']=="change"){
            $obj->changeData();
        }else if($_POST['action']=="get"){
            $obj->getData();
        }
    }

?>
