<?php
    class Descuentos extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                    "cargar" => ["mostrar"=>true,"funcion"=>"isModal=true","nombre"=>"Cargar descuentos"],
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
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                ];
                $data['titulo_pagina'] = "Descuentos de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/descuentos.js";
                $this->view->getView($this,"descuentos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){
                $intId = $params;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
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
            if(!empty($_SESSION)){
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
            if(!empty($_SESSION)){
                $arrResponse = [
                    "variables_pago"=>$this->model->selectVariablesPago(),
                    "variables_ret"=>$this->model->selectVariablesRetenciones(),
                    "variables_ssf"=>$this->model->selectVariablesSsf(),
                    "contratos"=>$this->model->selectContratos(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        public function save(){
            if(!empty($_SESSION)){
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
                    }else{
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
            if(!empty($_SESSION)){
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
                $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strDocumento,$intContrato,$strDescripcion);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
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
            if(!empty($_SESSION)){
                //$this->resetTables();exit;

                $intVigencia = intval($_POST['vigencia']);
                $tmpfname = $_FILES['file']['tmp_name'];
                $excelReader = PHPExcel_IOFactory::createReaderForFile($tmpfname);
                $excelObj = $excelReader->load($tmpfname);
                $sheet = $excelObj->getSheet(0);
                $lastRow = $sheet->getHighestRow();
                $lastColumnString = $sheet->getHighestColumn();
                $startColumnInt = PHPExcel_Cell::columnIndexFromString("I");
                $lastColumnInt = PHPExcel_Cell::columnIndexFromString($lastColumnString);
                $arrData = [];
                $strTipo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("B4")->getValue()))));
                $tipo = $this->select("SELECT id FROM trans_caracterizacion_tipo WHERE nombre = '$strTipo'");
                if(empty($tipo)){
                    $tipo = $this->insert("INSERT INTO trans_caracterizacion_tipo (nombre) VALUES(?)",[$strTipo]);
                }else{
                    $tipo = $tipo['id'];
                }
                insertAuditoria("trans_auditoria","trans_funciones_id",100,"Crear",$intVigencia,"Base gravable","trans_funciones");
                $this->delete("DELETE FROM trans_base_gravable WHERE tipo = $tipo AND vigencia = $intVigencia");
                //Formatos
                for ($i=4; $i <= $lastRow ; $i++) {
                    $marca = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("D$i")->getValue()))));
                    if($marca !=""){
                        $clase = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("C$i")->getValue()))));
                        $id = strClean($sheet->getCell("A$i")->getValue());
                        $tipo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("B$i")->getValue()))));
                        $linea = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("E$i")->getValue()))));
                        $cilindraje = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("F$i")->getValue()))));
                        $capacidad = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("G$i")->getValue()))));
                        $pasajeros = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("H$i")->getValue()))));


                        $arrTablas = $this->checkCaracterizacion($tipo,$clase,$cilindraje,$pasajeros,$capacidad,$marca,$linea);
                        $colModelo = "I";
                        for ($j=$startColumnInt; $j <= $lastColumnInt; $j++) {
                            $modelo = $sheet->getCell($colModelo."3")->getValue();
                            $valor = doubleval(str_replace([",","$","."],"",$sheet->getCell($colModelo.$i)->getValue()));
                            if($modelo!="" && $valor!=""){
                                $data = array(
                                    "id"=>$id,
                                    "tipo"=>$arrTablas[0]['id'],
                                    "clase"=>$arrTablas[1]['id'],
                                    "marca"=>$arrTablas[5]['id'],
                                    "linea"=>$arrTablas[6]['id'],
                                    "cilindraje"=>$arrTablas[2]['id'],
                                    "capacidad"=>$arrTablas[4]['id'],
                                    "pasajeros"=>$arrTablas[3]['id'],
                                    "modelo"=>$modelo,
                                    "valor"=>$valor,
                                    "vigencia"=>$intVigencia
                                );
                                array_push($arrData,$data);
                            }
                            $colModelo++;
                        }
                    }

                }
                $request = $this->insertData($arrData);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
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
