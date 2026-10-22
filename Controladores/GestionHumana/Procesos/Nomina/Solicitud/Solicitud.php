<?php
    class Solicitud extends Controllers{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/solicitud/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/solicitud/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Solicitud de CDP";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/solicitud.js";
                $this->view->getView($this,"solicitud-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/solicitud/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/solicitud/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/solicitud/buscar"],
                ];
                $data['titulo_pagina'] = "Solicitud de CDP";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/solicitud.js";
                $this->view->getView($this,"solicitud-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = $params;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/solicitud/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/solicitud/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/solicitud/ver/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData()"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/solicitud/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Solicitud de CDP";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/solicitud.js";
                $this->view->getView($this,"solicitud-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['titulo_pagina'] = "FORMATO SOLICITUD CERTIFICADO DISPONIBILIDAD PRESUPUESTAL NÓMINA";
                $data['modulo'] = "GESTIÓN HUMANA";
                $data['nombre_archivo'] ="solicitud_nomina_".rand()*1000;
                $data['con'] = $this->model;
                $this->view->getView($this,"solicitud-pdf",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getData(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $arrData = array(
                    "liquidaciones"=>$this->model->selectLiquidaciones()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
        }

        public function getLiquidacion(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($_POST['id']);
                $arrLiquidacion = $this->model->selectLiquidacion($intId);
               
                if(!empty($arrLiquidacion)){
                    $arrVariablesPago = HelperNomina::getVariablesPago();
                    $arrVariablesPara = HelperNomina::getVariablesParafiscales();
                    $arrParametros = HelperNomina::getParametrosNomina();
                    $codViatico = 17;

                    $arrSueldo = array_values(array_filter(is_array($arrVariablesPago ?? null) ? $arrVariablesPago : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sueldo'];}))[0];
                    $arrSueldoAprendiz = array_values(array_filter(is_array($arrVariablesPago ?? null) ? $arrVariablesPago : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['aprendiz_sena'];}))[0];
                    $arrTransporte = array_values(array_filter(is_array($arrVariablesPago ?? null) ? $arrVariablesPago : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['aux_transporte'];}))[0];
                    $arrAlimento = array_values(array_filter(is_array($arrVariablesPago ?? null) ? $arrVariablesPago : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sub_alimentacion'];}))[0];
                    
                    $arrPension = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['pension_empleador'] && $e['sector']=="privado";}))[0];
                    $arrSalud = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['salud_empleador'];}))[0];
                    $arrCcf = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['cajacompensacion'];}))[0];
                    $arrArl = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['arp'];}))[0];
                    $arrIcbf = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['icbf'];}))[0];
                    $arrSena = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sena'];}))[0];
                    $arrEsap = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['esap'];}))[0];
                    $arrInst = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e) use($arrParametros){return $e['codigo'] == $arrParametros['iti'];}))[0];
                    
                    $arrCuentasCcpet = $this->model->selectCcpetNomina();
                    $detalle = $arrLiquidacion['detalle'];
                    $arrCuentas = [];
                    $intTotal = 0;

                    foreach ($arrCuentasCcpet as $cuenta) {
                        $total = 0;
                        foreach ($detalle as $det) {
                            $det = $this->getTipoPago($det);

                            $pensionTipo = $det['ptto_para'] =="IN" ? $arrPension['inversion'] : ($det['ptto_para'] =="F" ? $arrPension['funcionamiento'] : $arrPension['comercial']);
                            $saludTipo = $det['ptto_para'] =="IN" ? $arrSalud['inversion'] : ($det['ptto_para'] =="F" ? $arrSalud['funcionamiento'] : $arrSalud['comercial']);
                            $ccfTipo = $det['ptto_para'] =="IN" ? $arrCcf['inversion'] : ($det['ptto_para'] =="F" ? $arrCcf['funcionamiento'] : $arrCcf['comercial']);
                            $arlTipo = $det['ptto_para'] =="IN" ? $arrArl['inversion'] : ($det['ptto_para'] =="F" ? $arrArl['funcionamiento'] : $arrArl['comercial']);
                            $icbfTipo = $det['ptto_para'] =="IN" ? $arrIcbf['inversion'] : ($det['ptto_para'] =="F" ? $arrIcbf['funcionamiento'] : $arrIcbf['comercial']);
                            $senaTipo = $det['ptto_para'] =="IN" ? $arrSena['inversion'] : ($det['ptto_para'] =="F" ? $arrSena['funcionamiento'] : $arrSena['comercial']);
                            $esapTipo = $det['ptto_para'] =="IN" ? $arrEsap['inversion'] : ($det['ptto_para'] =="F" ? $arrEsap['funcionamiento'] : $arrEsap['comercial']);
                            $insTipo = $det['ptto_para'] =="IN" ? $arrInst['inversion'] : ($det['ptto_para'] =="F" ? $arrInst['funcionamiento'] : $arrInst['comercial']);
                            
                            //Salario
                            if($det['tipo_pago'] == "01" && strpos($det['descripcion'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false){
                                if($det['tipo_contrato'] == 4){
                                    $tipo = $det['ptto_para'] =="IN" ? $arrSueldoAprendiz['inversion'] : ($det['ptto_para'] =="F" ? $arrSueldoAprendiz['funcionamiento'] : $arrSueldoAprendiz['gastoscomerc']);
                                }else{
                                    $tipo = $det['ptto_para'] =="IN" ? $arrSueldo['inversion'] : ($det['ptto_para'] =="F" ? $arrSueldo['funcionamiento'] : $arrSueldo['gastoscomerc']);
                                }
                                if($tipo ==  $cuenta['tipo_pago'] && $det['ptto_salario'] == $cuenta['tipo']){
                                    $total += $det['total'];
                                }
                            }

                            //Transporte
                            if($det['tipo_pago'] == "05"){
                                $tipo = $det['ptto_para'] =="IN" ? $arrTransporte['inversion'] : ($det['ptto_para'] =="F" ? $arrTransporte['funcionamiento'] : $arrTransporte['gastoscomerc']);
                                if($tipo ==  $cuenta['tipo_pago'] && $det['ptto_pago'] == $cuenta['tipo']){
                                    $total += $det['total'];
                                }
                            }

                            //Alimentación
                            if($det['tipo_pago'] == "04"){
                                $tipo = $det['ptto_para'] =="IN" ? $arrAlimento['inversion'] : ($det['ptto_para'] =="F" ? $arrAlimento['funcionamiento'] : $arrAlimento['gastoscomerc']);
                                if($tipo ==  $cuenta['tipo_pago'] && $det['ptto_pago'] == $cuenta['tipo']){
                                    $total += $det['total'];
                                }
                            }

                            //Otros pagos
                            if($det['tipo_pago'] != "01" && $det['tipo_pago'] != "04" && $det['tipo_pago'] != "05" && $det['cod_pago'] == $cuenta['tipo_pago']  
                            && $det['ptto_pago'] == $cuenta['tipo'] &&  $det['tipo_pago'] != $codViatico){
                                $total += $det['total'];
                            }

                            //Viáticos
                            if($det['tipo_pago'] == $codViatico){
                                $tipo = "F2";
                                if($tipo == $cuenta['tipo'] && $det['servicios'] == $cuenta['tipo_pago']){
                                    $total += $det['total'];
                                }
                            }

                            //Pension
                            if($pensionTipo == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                                $total += $det['valor_pension_empresa'];
                            }

                            //Salud
                            if($saludTipo == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                                $total += $det['valor_salud_empresa'];
                            }

                            //CCF
                            if($ccfTipo == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                                $total += $det['valor_aporte_ccf'];
                            }

                            //ARL
                            if($arlTipo == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                                $total += $det['valor_arl'];
                            }

                            //ICBF
                            if($icbfTipo == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                                $total += $det['valor_aporte_icbf'];
                            }

                            //SENA
                            if($senaTipo == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                                $total += $det['valor_aporte_sena'];
                            }

                            //ESAP
                            if($esapTipo == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                                $total += $det['valor_aporte_esap'];
                            }

                            //Institutos
                            if($insTipo == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                                $total += $det['valor_aporte_inst'];
                            }
                        }
                        array_push($arrCuentas,array(
                            "codigo"=>$cuenta['cuenta'],
                            "nombre"=>$cuenta['nombre'],
                            "tipo_pago"=>$cuenta['tipo_pago'],
                            "valor"=>$total,
                        ));
                        $intTotal+=$total;
                    }
                    $arrCuentas = array_values(array_filter(is_array($arrCuentas ?? null) ? $arrCuentas : [],function($e){return $e['valor'] > 0;}));
                    usort($arrCuentas, function($a,$b){return $a['tipo_pago'] > $b['tipo_pago'];});
                    $arrLiquidacion['detalle'] = $arrCuentas;
                    $arrResponse = array("status"=>true,"data"=>$arrLiquidacion,"total"=>$intTotal);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"La liquidación no existe!");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }

        public function save(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $arrData = json_decode($_POST['data'],true);
                if(empty($_POST['fecha'] || empty($_POST['liquidacion']))){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $intTotal = intval($_POST['total']);
                    $intLiquidacion = intval($_POST['liquidacion']);
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $strDescripcion = ucfirst(strClean(replaceChar($arrData['descripcion'])));
                    $strFecha = $_POST['fecha'];
                    $opcion="";
                    if($intConsecutivo == 0){
                        if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                            $opcion = 1;
                            $request = $this->model->insertData($strFecha,$strDescripcion,$intLiquidacion,$intTotal);
                            $intConsecutivo = $request;
                        }
                    }else{
                        if(checkPermiso("u","gestion-humana/procesos/nomina/menu")){
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$strFecha);
                        }
                    }
                    if($request > 0){
                        if($opcion == 1){
                            insertAuditoria("ccpet_auditoria","ccpet_funciones_id",3,"Crear",$request,"Solicitud cdp nomina","ccpet_funciones");
                            $this->model->insertDet($request,$arrData['detalle']);
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            insertAuditoria("ccpet_auditoria","ccpet_funciones_id",3,"Editar",$intConsecutivo,"Solicitud cdp nomina","ccpet_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
                    }else if($request =="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"La liquidación ".$intLiquidacion." ya tiene solicitud de cdp.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        
        public function getEdit(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>$this->model->selectConsecutivos());
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>$this->model->selectConsecutivo()-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSearch(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strLiquidacion = strClean($_POST['liquidacion']);
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function changeData(){
            if(checkPermiso("d","gestion-humana/procesos/nomina/menu")){
                $id = intval($_POST['id']);
                $request = $this->model->updateStatus($id);
                if($request == 1){
                    insertAuditoria("ccpet_auditoria","ccpet_funciones_id",3,"Anular",$request,"Solicitud cdp nomina","ccpet_funciones");
                    $arrResponse = array("status"=>true);
                }else if($request == "existe"){
                    $arrResponse = array("status"=>false,"msg"=>"La solicitud ya tiene cdp, deberá anularlo.");
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, inténtelo de nuevo.");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        private function getTipoPago($det){
            if($det['ptto_salario'] == "I"){
                $det['ptto_salario'] = "IN";
                $det['cod_pago'] = $det['inversion'];
            }else if($det['ptto_salario'] == "G"){
                $det['ptto_salario'] = "CP";
                $det['cod_pago'] = $det['comercial'];
            }else if($det['ptto_salario'] == "V"){
                $det['ptto_salario'] = "FV";
            }else{
                $det['cod_pago'] = $det['funcionamiento'];
            }

            if($det['ptto_para'] == "I"){
                $det['ptto_para'] = "IN";
                $det['cod_pago'] = $det['inversion'];
            }else if($det['ptto_para'] == "G"){
                $det['ptto_para'] = "CP";
                $det['cod_pago'] = $det['comercial'];
            }else{
                $det['cod_pago'] = $det['funcionamiento'];
            }

            if($det['ptto_pago'] == "I"){
                $det['ptto_pago'] = "IN";
                $det['cod_pago'] = $det['inversion'];
            }else if($det['ptto_pago'] == "G"){
                $det['ptto_pago'] = "CP";
                $det['cod_pago'] = $det['comercial'];
            }else{
                $det['cod_pago'] = $det['funcionamiento'];
            }

            return $det;
        }
    }

?>
