<?php 
    class Retenciones extends Controllers{
        
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                    "cargar" => ["mostrar"=>checkPermiso("w"),"funcion"=>"isModal=true","nombre"=>"Cargar descuentos"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Descuentos de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/descuentos.js";
                $this->view->getView($this,"descuentos-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","tesoreria/ica/crear")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                ];
                $data['titulo_pagina'] = "Retenciones Ica";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "teso";
                $data['js'] = "/Tesoreria/Ica/retenciones.js";
                $this->view->getView($this,"retenciones-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = $params;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","gestion-humana/procesos/nomina/menu"),"url"=>URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u","gestion-humana/procesos/nomina/menu"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Descuentos de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/descuentos.js";
                $this->view->getView($this,"descuentos-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function plantilla(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['titulo_pagina'] = "PLANTILLA DESCUENTOS DE NÓMINA";
                $data['modulo'] = "GESTIÓN HUMANA";
                $data['nombre_archivo'] ="plantilla_descuentos_nomina_".rand()*1000;
                $this->view->getView($this,"descuentos-plantilla",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getData(){
            if(checkPermiso("r","tesoreria/ica/crear")){
                $arrResponse = [
                    //"variables_pago"=>$this->model->selectVariablesPago(),
                    //"variables_ret"=>$this->model->selectVariablesRetenciones(),
                    //"variables_ssf"=>$this->model->selectVariablesSsf(),
                    "terceros"=>$this->model->selectTerceros(),
                ]; 
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }

        public function save(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $arrData = json_decode($_POST['data'],true);
                if(empty($_POST['codigo']) || empty($_POST['cuotas']) || empty($_POST['valor']) || empty($arrData)
                || empty($_POST['descripcion']) || empty($_POST['modo_pago']) || empty($_POST['variable_retencion'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $strFecha = strClean($_POST['fecha']);
                    $strTercero = strClean($_POST['tercero']);
                    $intContrato = intval($_POST['codigo']);
                    $intValorDeuda = floatval($_POST['valor']);
                    $intCuotas = intval($_POST['cuotas']);
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $strDescripcion = replaceChar(strClean($_POST['descripcion']));
                    $strModoPago = strClean($_POST['modo_pago']);
                    $strVariableRetencion = strClean($_POST['variable_retencion']);

                    $opcion="";
                    if($intConsecutivo == 0){
                        if(checkPermiso("w")){
                            $opcion = 1;
    
                            $request = $this->model->insertData(
                                $strDescripcion,
                                $strFecha,
                                $intContrato,
                                $intValorDeuda,
                                $intCuotas,
                                $strModoPago,
                                $strVariableRetencion,
                                $strTercero
                            );
                            $id = $request;
                        }
                    }else{
                        if(checkPermiso("u")){
                            $opcion = 2;
                            $id = $intConsecutivo;
                            $request = $this->model->updateData(
                                $intConsecutivo,
                                $strDescripcion,
                                $strFecha,
                                $intContrato,
                                $intValorDeuda,
                                $intCuotas,
                                $strModoPago,
                                $strVariableRetencion,
                                $strTercero
                            );
                        }
                    }
                    if($request > 0){
                        $this->model->insertDet($id,$arrData);
                        if($opcion == 1){
                            insertAuditoria("hum_auditoria","hum_funciones_id",5,"Crear",$request,"Descuentos de nomina","hum_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            insertAuditoria("hum_auditoria","hum_funciones_id",5,"Editar",$intConsecutivo,"Descuentos de nomina","hum_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
                    }else if($request =="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"El contrato ya tiene este descuento asignado, debe pagarlo por completo o desactivarlo para crear uno nuevo.");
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
                    $arrResponse = array(
                    "status"=>true,
                    "data"=>$request,
                    "variables_pago"=>$this->model->selectVariablesPago(),
                    "variables_ret"=>$this->model->selectVariablesRetenciones(),
                    "variables_ssf"=>$this->model->selectVariablesSsf(),
                    "contratos"=>$this->model->selectContratos(),
                    "consecutivos"=>getConsecutivos("humretenempleados","id"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("humretenempleados ","id")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSearch(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strDocumento = strClean($_POST['documento']);
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intContrato = strClean($_POST['contrato']);
                $strDescripcion = strClean($_POST['descripcion']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                if($strTipo == "buscar"){
                    $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strDocumento,$intContrato,$strDescripcion);
                }else if($strTipo == "bancos"){
                        $request = getPaginacionCuentasBancarias($intPaginas,$intPaginaNow,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function changeData(){
            if(checkPermiso("d","gestion-humana/procesos/nomina/menu")){
                $id = intval($_POST['id']);
                $idContrato = intval($_POST['contrato']);
                $idRetencion = strClean($_POST['retencion']);
                $estado = $_POST['estado'];
                $request = $this->model->updateStatus($id,$idContrato,$idRetencion,$estado);
                if($request == 1){
                    insertAuditoria("hum_auditoria","hum_funciones_id",5,"Editar estado",$id,"Descuentos de nomina","hum_funciones");
                    $arrResponse = array("status"=>true);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Error");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function upload(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $arrContratos = $this->model->selectContratos();
                $tmpfname = $_FILES['file']['tmp_name'];
                $excelReader = PHPExcel_IOFactory::createReaderForFile($tmpfname);
                $excelObj = $excelReader->load($tmpfname);
                $sheet = $excelObj->getSheet(0);
                $lastRow = $sheet->getHighestRow();
                $errores = [];
                $objFecha = new DateTime();

                for ($i=4; $i <= $lastRow ; $i++) {
                    $intContrato = intval($sheet->getCell("A$i")->getValue());
                    $intValorDeuda = doubleval($sheet->getCell("B$i")->getValue());
                    $intCuotas = intval($sheet->getCell("C$i")->getValue());
                    $strModoPago = strtoupper(replaceChar(strClean($sheet->getCell("D$i")->getValue())));
                    $strVariableRetencion = replaceChar(strClean($sheet->getCell("E$i")->getValue()));
                    $variablePago = replaceChar(strClean($sheet->getCell("F$i")->getValue()));
                    $strDescripcion = strtoupper(replaceChar(strClean($sheet->getCell("G$i")->getValue())));
                    if($intContrato == "" || $intValorDeuda=="" || $intCuotas=="" || $strModoPago =="" || $strVariableRetencion =="" || $variablePago == "" || $strDescripcion==""){
                        array_push($errores,[
                            "fila"=>$i,
                            "contrato"=>$intContrato,
                            "cuotas"=>$intCuotas,
                            "modo_pago"=>$strModoPago,
                            "retencion"=>$strVariableRetencion,
                            "tipo_pago"=>$variablePago,
                            "descripcion"=>$strDescripcion,
                        ]);
                    }else{
                        $arrCuotas = [];
                        $strFecha = $objFecha->format("Y-m-d");
                        $strTercero = array_values(array_filter($arrContratos,function($e) use($intContrato){return $intContrato == $e['codigo'];}))[0]['tercero'];
                        $intValorCuota = round($intValorDeuda/$intCuotas);
                        for ($j=0; $j < $intCuotas ; $j++) { 
                            $mes = clone $objFecha;
                            $mes->modify("last day of +$j month");
                            array_push($arrCuotas,[
                                "tipo_pago"=>$variablePago,
                                "cuota"=>$j+1,
                                "valor"=>$intValorCuota,
                                "mes"=>$mes->format("Y-m"),
                                "estado"=>"S"
                            ]);
                        }
                        $request = $this->model->insertData(
                            $strDescripcion,
                            $strFecha,
                            $intContrato,
                            $intValorDeuda,
                            $intCuotas,
                            $strModoPago,
                            $strVariableRetencion,
                            $strTercero
                        );
                        $this->model->insertDet($request,$arrCuotas);
                    }
                }
                if(empty($errores)){
                    $arrResponse = array("status"=>true,"msg"=>"Descuentos cargados correctamente.");
                }else {
                    $arrResponse = array("status"=>false,"msg"=>"Algunos descuentos no se han podido cargar.","errores"=>$errores);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getPlantilla(){
            if(!empty($_SESSION)){
                
            }
            die();
        }
    }
?>
