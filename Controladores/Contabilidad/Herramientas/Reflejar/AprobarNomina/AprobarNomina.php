<?php
    require_once BASE_URL."/Modelos/GestionHumana/Procesos/Nomina/Aprobar/AprobarModel.php";
    class AprobarNomina extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
            $this->con = new AprobarModel();
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "reflejar" => ["mostrar"=>true,"funcion"=>"reflejar()","nombre"=>"Reflejar masivo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/cont-reflejardocsccpet.php"],
                ];
                $data['titulo_pagina'] = "Reflejar nóminas aprobadas";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "cont";
                $data['js'] = "/Contabilidad/Herramientas/Reflejar/aprobar_nomina.js";
                $this->view->getView($this,"aprobar-nomina-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){
                $intId = intval($params);
                $data['botones'] = [
                    "reflejar" => ["mostrar"=>true,"funcion"=>"reflejar($intId)"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/aprobar-nomina/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
                ];
                $data['titulo_pagina'] = "Reflejar nómina aprobada";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "cont";
                $data['consecutivo'] = $intId;
                $data['js'] = "/Contabilidad/Herramientas/Reflejar/aprobar_nomina.js";
                $this->view->getView($this,"aprobar-nomina-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function reflejar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['id']);
                    $intModo = intval($_POST['masivo']);
                    $arrResponse = $this->setReflejar($intId,$intModo);
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function setReflejar($intId,$intModo){
            if(!$intModo){
                $request = $this->con->selectEdit($intId);
                if(checkBlock($_SESSION['cedulausu'],$request['fecha'])){
                    if(!empty($request)){
                        $strFecha = strClean($request['fecha']);
                        $intMes = intval(explode("-",$strFecha)[1]);
                        $intMes = $intMes < 10 ? "0".$intMes : $intMes;
                        $strMes = getMeses()[$intMes];
                        $concepto = "CAUSACION $request[descripcion] MES $strMes";
                        $requestComp = setComprobanteCab($request['nomina'],$request['fecha'],$concepto,0,4,1,true);
                        if($requestComp > 0){
                            $detalle = $this->con->selectNominaDetalle($request['nomina']);
                            $detalle = $this->orderData($detalle,$strMes);
                            $this->con->insertComprobanteDet($request['nomina'],$detalle);
                            $arrResponse = array("status"=>true,"msg"=>"Se ha reflejado correctamente.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se reflejó la nómina, intente de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"La nómina no existe.");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"La fecha para la nómina ".$request['id']." está bloqueada");
                }
            }else{
                $request = $this->model->selectDatos();
                if(!empty($request)){
                    foreach ($request as $cab) {
                        if(checkBlock($_SESSION['cedulausu'],$cab['fecha'])){
                            $request = $this->con->selectEdit($cab['id']);
                            $strFecha = strClean($request['fecha']);
                            $intMes = intval(explode("-",$strFecha)[1]);
                            $intMes = $intMes < 10 ? "0".$intMes : $intMes;
                            $strMes = getMeses()[$intMes];
                            $concepto = "CAUSACION $request[descripcion] MES $strMes";
                            $requestComp = setComprobanteCab($request['nomina'],$cab['fecha'],$concepto,0,4,1,true);
                            if($requestComp > 0){
                                $detalle = $this->con->selectNominaDetalle($request['nomina']);
                                $detalle = $this->orderData($detalle,$strMes);
                                $this->con->insertComprobanteDet($request['nomina'],$detalle);
                                $arrResponse = array("status"=>true,"msg"=>"Se ha reflejado correctamente.");
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"No se reflejó la nómina ".$cab['id'].", intente de nuevo.");
                                break;
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"La fecha para la nómina ".$cab['id']." está bloqueada");
                            break;
                        }
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"La nómina no existe.");
                }
            }
            return $arrResponse;
        }
        public function orderData(array $detalle,string $strMes){
            $total = count($detalle);
            $arrCuentas = [];
            if($total > 0){
                $arrVariablesPago = $this->con->selectVariablesPago();
                $arrParametros = $this->con->selectParametrosNomina();
                $arrVariablesPara = $this->con->selectVariablesPara();
                $arrConfigBasica = configBasica();
                $arrSueldo = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sueldo'];}))[0];
                $arrSueldoAprendiz = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['aprendiz_sena'];}))[0];
                $arrTransporte = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['aux_transporte'];}))[0];
                $arrAlimento = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sub_alimentacion'];}))[0];
                $arrPensionEmpresa = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['pension_empleador'] && $e['sector']=="privado";}))[0];
                $arrPensionEmpleado = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['pension_empleado'];}))[0];
                $arrSaludEmpresa = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['salud_empleador'];}))[0];
                $arrSaludEmpleado = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['salud_empleado'];}))[0];
                $arrCcf = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['cajacompensacion'];}))[0];
                $arrArl = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['arp'];}))[0];
                $arrIcbf = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['icbf'];}))[0];
                $arrSena = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sena'];}))[0];
                $arrEsap = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['esap'];}))[0];
                $arrInst = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['iti'];}))[0];
                for ($i=0; $i < $total ; $i++) {
                    $det = $detalle[$i];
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

                    /********************************Salarios y otros pagos*********************************** */
                    //Salarios
                    if($det['total'] > 0 && $det['tipo_pago'] == "01"){
                         if($det['tipo_contrato'] == 4){
                            $tipo = ($det['ptto_para'] =="IN" ? $arrSueldoAprendiz['inversion'] : $det['ptto_para'] =="F") ? $arrSueldoAprendiz['funcionamiento'] : $arrSueldoAprendiz['gastoscomerc'];
                        }else{
                            $tipo = ($det['ptto_para'] =="IN" ? $arrSueldo['inversion'] : $det['ptto_para'] =="F") ? $arrSueldo['funcionamiento'] : $arrSueldo['gastoscomerc'];
                        }
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                        ];
                        array_push($arrCuentas,$data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
                    }
                    //Transporte
                    if($det['total'] > 0 && $det['tipo_pago'] == "05"){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrTransporte['inversion'] : $det['ptto_para'] =="F") ? $arrTransporte['funcionamiento'] : $arrTransporte['gastoscomerc'];
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                        ];
                        array_push($arrCuentas, $data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
                    }
                    //Alimentación
                    if($det['total'] > 0 && $det['tipo_pago'] == "04"){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrAlimento['inversion'] : $det['ptto_para'] =="F") ? $arrAlimento['funcionamiento'] : $arrAlimento['gastoscomerc'];
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                        ];
                        array_push($arrCuentas, $data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
                    }
                    //Otros pagos
                    if($det['total'] > 0 && $det['tipo_pago'] != "01" && $det['tipo_pago'] != "04" && $det['tipo_pago'] != "05"){
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_pago'],
                            "cod_pago"=>$det['cod_pago'],
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                        ];
                        array_push($arrCuentas,$data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
                    }
                    /********************************Seguridad social*********************************** */
                    //Pension empresa
                    if($det['valor_pension_empresa'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrPensionEmpresa['inversion'] : $det['ptto_para'] =="F") ? $arrPensionEmpresa['funcionamiento'] : $arrPensionEmpresa['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['tercero_afp'],
                                "total"=>$det['valor_pension_empresa'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte pensión empleador mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //Pension empleado
                    if($det['valor_pension_empleado'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrPensionEmpleado['inversion'] : $det['ptto_para'] =="F") ? $arrPensionEmpleado['funcionamiento'] : $arrPensionEmpleado['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_pension_empleado'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte pensión empleado mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "tipo_para"=>"empleado",
                                "entidad"=>$det['tercero_afp'],
                            ]
                        );
                    }
                    //Salud empresa
                    if($det['valor_salud_empresa'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrSaludEmpresa['inversion'] : $det['ptto_para'] =="F") ? $arrSaludEmpresa['funcionamiento'] : $arrSaludEmpresa['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['tercero_eps'],
                                "total"=>$det['valor_salud_empresa'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte salud empleador mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //Salud empleado
                    if($det['valor_salud_empleado'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrSaludEmpleado['inversion'] : $det['ptto_para'] =="F") ? $arrSaludEmpleado['funcionamiento'] : $arrSaludEmpleado['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_salud_empleado'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte salud empleado mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "tipo_para"=>"empleado",
                                "entidad"=>$det['tercero_eps'],
                            ]
                        );
                    }
                    /********************************Parafiscales*********************************** */
                    //CCF
                    if($det['valor_aporte_ccf'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrCcf['inversion'] : $det['ptto_para'] =="F") ? $arrCcf['funcionamiento'] : $arrCcf['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['cajac_doc'] !="0" && $arrConfigBasica['cajac_doc'] != "" ? $arrConfigBasica['cajac_doc'] : $det['documento'],
                                "total"=>$det['valor_aporte_ccf'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte caja compensación mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //ARL
                    if($det['valor_arl'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrArl['inversion'] : $det['ptto_para'] =="F") ? $arrArl['funcionamiento'] : $arrArl['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['tercero_arl'],
                                "total"=>$det['valor_arl'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ARL mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //ICBF
                    if($det['valor_aporte_icbf'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrIcbf['inversion'] : $det['ptto_para'] =="F") ? $arrIcbf['funcionamiento'] : $arrIcbf['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['icbf_doc'] !="0" && $arrConfigBasica['icbf_doc'] != "" ? $arrConfigBasica['icbf_doc'] : $det['documento'],
                                "total"=>$det['valor_aporte_icbf'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ICBF mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //SENA
                    if($det['valor_aporte_sena'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrSena['inversion'] : $det['ptto_para'] =="F") ? $arrSena['funcionamiento'] : $arrSena['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['sena_doc'] !="0" && $arrConfigBasica['sena_doc'] != "" ? $arrConfigBasica['sena_doc'] : $det['documento'],
                                "total"=>$det['valor_aporte_sena'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte SENA mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //ESAP
                    if($det['valor_aporte_esap'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrEsap['inversion'] : $det['ptto_para'] =="F") ? $arrEsap['funcionamiento'] : $arrEsap['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['esap_cod'] != "0" && $arrConfigBasica['esap_cod'] != "" ? $arrConfigBasica['esap_cod'] : $det['documento'],
                                "total"=>$det['valor_aporte_esap'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ESAP mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //Institutos
                    if($det['valor_aporte_inst'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrInst['inversion'] : $det['ptto_para'] =="F") ? $arrInst['funcionamiento'] : $arrInst['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['istec_doc'] != "0" && $arrConfigBasica['istec_doc'] != "" ? $arrConfigBasica['istec_doc'] :  $det['documento'],
                                "total"=>$det['valor_aporte_inst'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte institutos técnicos mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                }
            }
            return $arrCuentas;
        }
        public function setDescuentos($arrData,$arrDescuentos,$det,$strMes,$arrConfigBasica){
            foreach ($arrDescuentos as $desc) {
                $documento = $det['documento'];
                $cuenta="";
                $tipoRetencion = $desc['tipo_retencion'];
                if($desc['tipo_descuento'] =="DE"){
                    $arrCuenta = $this->con->selectCuentaDescuento($desc['tipo_retencion']);
                    $cuenta = $arrCuenta['cuenta'];
                    $documento = $arrCuenta['beneficiario'];
                }else{
                    $tipoRetencion = $this->con->selectCuentaRetencion($tipoRetencion);
                    $documento = $arrConfigBasica['nit'] != "" && $arrConfigBasica['nit'] !="0" ? $arrConfigBasica['nit'] : $det['documento'];
                }
                if($desc['valor'] > 0){
                    array_push($arrData,[
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$desc['valor'],
                            "tipo"=>$det['tipo'],
                            "cod_pago"=>$det['cod_pago'],
                            "detalle"=>$desc['descripcion']." mes de ".$strMes,
                            "sector"=>"",
                            "tipo_descuento"=>$desc['tipo_descuento'],
                            "tipo_retencion"=>$tipoRetencion,
                            "cuenta"=>$cuenta,
                            "entidad"=>$documento,
                        ]
                    );
                }
            }
            return $arrData;
        }
        public function getBuscar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $strLiquidacion = strtoupper(strClean($_POST['liquidacion']));
                    $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getDatos(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->con->selectEdit($intId);
                    if(!empty($request)){
                        $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>$this->model->selectConsecutivos());
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("humnomina_aprobado ","id_aprob")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
