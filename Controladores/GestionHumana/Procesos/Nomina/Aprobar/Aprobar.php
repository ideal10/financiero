<?php
    class Aprobar extends Controllers{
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
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/aprobar/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Aprobar liquidación";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/aprobar.js";
                $this->view->getView($this,"aprobar-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                ];
                $data['titulo_pagina'] = "Aprobar liquidación";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/aprobar.js";
                $this->view->getView($this,"aprobar-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = $params;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/aprobar/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Aprobar liquidación";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/aprobar.js";
                $this->view->getView($this,"aprobar-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function save(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $arrTercero = json_decode($_POST['tercero'],true);
                $arrLiquidacion = json_decode($_POST['liquidacion'],true);
                $intMovimiento = intval($_POST['movimiento']);
                if($intMovimiento == 201 && checkPermiso("w")){
                    if(empty($arrTercero) || empty($arrLiquidacion)){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else if($arrLiquidacion['total_solicitud'] != $arrLiquidacion['total_cdp'] || $arrLiquidacion['total_solicitud'] != $arrLiquidacion['total_rp'] ){
                        $arrResponse = array("status"=>false,"msg"=>"El valor de la solicitud, CDP y RP deben ser iguales.");
                    }else{
                        $strFecha = strClean($_POST['fecha']);
                        $intMes = intval($arrLiquidacion['mes']);
                        $intMes = $intMes < 10 ? "0".$intMes : $intMes;
                        $strMes = getMeses()[$intMes];
                        /* $detalle = $this->model->selectNominaDetalle($arrLiquidacion['nomina']);
                        $detalle = $this->model->orderData($detalle,$strMes);
                        dep($detalle);exit; */
                        $request = $this->model->insertData($arrTercero,$arrLiquidacion,$strFecha,$intMovimiento);
                        if($request > 0){
                            $descripcion = "CAUSACION ".$arrLiquidacion['nomina']." MES $strMes";
                            $requestComp = $this->model->insertComprobanteCab($arrLiquidacion['nomina'],$descripcion,$strFecha,4);
                            if($requestComp > 0){
                                $detalle = $this->model->selectNominaDetalle($arrLiquidacion['nomina']);
                                $detalle = $this->model->orderData($detalle,$strMes);
                                insertAuditoria("hum_auditoria","hum_funciones_id",9,"Crear",$request,"Aprobar nomina","hum_funciones");
                                $this->model->insertComprobanteDet($arrLiquidacion['nomina'],$detalle,$strFecha);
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
                    if((checkPermiso("u"))){
                        if(empty($_POST['descripcion_rev']) || empty($_POST['nomina_rev'])){
                            $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                        }else{
                            $strDescripcion = strClean($_POST['descripcion_rev']);
                            $intNomina = intval($_POST['nomina_rev']);
                            $strFecha = strClean($_POST['fecha_rev']);
                            $intAprobado = intval($_POST['aprobado']);
                            $request = $this->model->insertReversar($strDescripcion,$intNomina,$strFecha,$intAprobado);
                            if($request > 0){
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente","id"=>$request);
                            }else if($request == "aprob"){
                                $arrResponse = array("status"=>false,"msg"=>"Error al actualizar la aprobación");
                            }else if($request == "aprov_rev"){
                                $arrResponse = array("status"=>false,"msg"=>"Error al guardar la aprobación reversada");
                            }else if($request == "comp_det"){
                                $arrResponse = array("status"=>false,"msg"=>"Error al guardar detalle de comprobante de ingreso reversado");
                            }else if($request == "comp"){
                                $arrResponse = array("status"=>false,"msg"=>"Error al guardar cabecera de comprobante de ingreso reversado");
                            }else if($request == "existe"){
                                $arrResponse = array("status"=>false,"msg"=>"Esta liquidación ya se ha reversado, intente con otro.");
                            }else if($request == "egreso"){
                                $arrResponse = array("status"=>false,"msg"=>"La liquidación ".$intNomina." ya tiene egreso, no puede reversar.");
                            }
                        }
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getData(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $arrData = array(
                    "liquidaciones" =>$this->model->selectLiquidaciones(),
                    "terceros"=>getTerceros(),
                    "aprobados"=>$this->model->selectAprobados()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getEdit(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("humnomina_aprobado","id_aprob","tipo_mov",201));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("humnomina_aprobado ","id_aprob")-1);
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
                $strLiquidacion = strClean($_POST['liquidacion']);
                $request = $this->model->selectSearch($strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function changeData(){
            if(checkPermiso("d","gestion-humana/procesos/nomina/menu")){
                $strFechaFinal = strClean($_POST['fecha']);
                if(checkBlock($_SESSION['cedulausu'],$strFechaFinal )){
                    $id = intval($_POST['id']);
                    $nomina = intval($_POST['nomina']);
                    $request = $this->model->updateStatus($id,$nomina);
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
?>
