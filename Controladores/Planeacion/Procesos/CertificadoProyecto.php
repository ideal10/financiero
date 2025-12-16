<?php
    class CertificadoProyecto extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function crear(){
            if(checkPermiso("w","planeacion/procesos/solicitud-proyecto/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Certificado de proyecto";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/certificado_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/CertificadoProyecto/certificado-proyecto-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/certificado-proyecto/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/ver/$params"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Certificado de proyecto";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Planeacion/Procesos/solicitud_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/CertificadoProyecto/certificado-proyecto-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/certificado-proyecto/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Solicitudes de proyecto";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/solicitud_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/CertificadoProyecto/certificado-proyecto-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("r")){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    $arrValid = [
                        "detalle"=>$arrData['detalle'],
                        "fecha_solicitud"=>$arrData['fecha_solicitud'],
                        "solicitante"=>$arrData['solicita'],
                        "objeto"=>$arrData['objeto'],
                    ];

                    $errores = validator()->validate([ 
                        "detalle"=>"required|min:1",
                        "fecha_solicitud"=>"required;fecha solicitud",
                        "solicitante"=>"required",
                        "objeto"=>"required"
                    ], $arrValid)->getErrors();

                    if(empty($errores)){
                        $intConsecutivo = intval($arrData['consecutivo']);
                        $opcion="";

                        if($intConsecutivo == 0){
                            if(checkPermiso("w")){
                                $opcion = 1;
                                $request = $this->model->insertDatos($arrData);
                            }
                        }else{
                            if(checkPermiso("u")){
                                $opcion = 2;
                                $request = $this->model->updateDatos($intConsecutivo,$arrData);
                            }
                        }

                        if($request > 0){
                            if($opcion == 1){
                                //insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Crear",$request,"Dependencias","ccpet_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                            }else{
                                //insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Editar",$intConsecutivo,"Dependencias","ccpet_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"Este código bpin ya se encuentra inscrito.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true, 
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("plan_solicitud_proyectos_cab","id"),
                            "areas"=>getAreasPlaneacion(),
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("plan_solicitud_proyectos_cab ","id")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                if($strTipoBusqueda == "solicitudes_proyecto"){
                    $request = $this->model->selectSolicitudes($intPaginas,$intPaginaNow,$strBuscar);
                }else{
                    $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSaldosFuentes(){
            if(checkPermiso("r","planeacion/procesos/solicitud-proyecto/buscar")){
                if($_POST){
                    $arrFuentes = json_decode($_POST['fuentes'],true);
                    $strSeccion = strClean($_POST['seccion']);
                    $strDependencia = strClean($_POST['dependencia']);
                    $strBpin = strClean($_POST['bpin']);
                    $strIndicador = strClean($_POST['indicador']);

                    foreach ($arrFuentes as &$fuente) {
                        $fuente['ptto'] = getPttoEstadoRubro([
                            "tipo_presupuesto" => 3,
                            "bpin" => $strBpin,
                            "dependencia" => $strDependencia,
                            "indicador"=>$strIndicador,
                            "vigencia" => $this->model->getVigencia(),
                            "medio_pago"=>"CSF",
                            "fuente"=>$fuente['codigo']
                        ]);
                        
                    }
                    echo json_encode($arrFuentes,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function changeEstado(){
            if(checkPermiso("d")){
                $intId = intval($_POST['id']);
                $request = $this->model->selectDatos($intId);
                if(!empty($request)){
                    $request = $this->model->deleteDatos($intId);
                    if($request == 1){
                        $arrResponse = array("status"=>true,"msg"=>"Se ha anulado correctamente.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido anular, intente de nuevo.");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"El código que intenta eliminar no existe.");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>