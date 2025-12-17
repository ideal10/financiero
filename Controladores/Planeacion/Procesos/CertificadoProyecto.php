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
                    $arrErrores = [];
                    $arrSolicitud = json_decode($_POST['data'],true);
                    $arrDetalle = $arrSolicitud['detalle'];
                    $arrProyecto = $arrSolicitud['proyecto'];
                    $strFecha = $arrData['fecha']; 

                    $arrValid = [ "solicitud" =>$arrSolicitud['id'], "bpin" =>$arrProyecto['bpin'], "fecha"=>$arrSolicitud['fecha_certificado'] ];
                    $errores = validator()->validate([ 
                        "solicitud"=>"required;solicitud de proyecto",
                        "bpin"=>"required",
                        "fecha"=>"required;fecha certificado"
                    ], $arrValid)->getErrors();

                    $arrSolicitud['errores'] = $errores;

                    if(!empty($errores)){
                        array_push($errores);
                    }

                    foreach ($arrDetalle as &$det) {
                        $codigoProducto = formatCodigo($det['codigo_producto'],[2,2,3]);
                        $indicadores = $det['indicadores_seleccionados'];
                        $valorTotal = $det['valor_total'];
                        $valorCertificar = $det['valor'];
                        $arrValid = [ "indicadores" =>$indicadores,"valor_total" => $valorTotal];

                        $errores = validator()->validate([ 
                            "indicadores"=>"required|array|min:1;indicadores",
                            "valor_total"=>"equal:$valorCertificar;valor actual del producto $codigoProducto"
                        ], $arrValid)->getErrors();
                        if(!empty($errores)){
                            array_push($arrErrores,$errores);
                        }
                        $det['errores'] = $errores;

                        foreach ($indicadores as &$indicador) {
                            $metas = $indicador['metas'];
                            $fuentes = empty($indicador['fuentes_seleccionadas']) ? [] : $indicador['fuentes_seleccionadas'];
                            $arrValid = [ "fuentes" =>$fuentes];

                            $errores = validator()->validate([ 
                                "fuentes"=>"required|array|min:1;fuente",
                            ], $arrValid)->getErrors();
                            if(!empty($errores)){
                                array_push($arrErrores,$errores);
                            }
                            $indicador['errores'] = $errores;

                            foreach ($metas as &$meta) {
                                $cantidad = $meta['cantidad'];
                                $cantidadProgramada = $meta['cantidad_programada']+1;

                                $arrValid = [ "cantidad" =>$meta['cantidad']];
                                $errores = validator()->validate([ 
                                    "cantidad"=>"number|less:$cantidadProgramada|greater:0;cantidad",
                                ], $arrValid)->getErrors();
                                if(!empty($errores)){
                                    array_push($arrErrores,$errores);
                                }
                                $meta['errores'] = $errores;
                            }

                            foreach ($fuentes as &$fuente) {
                                $valorFuente = $fuente['valor'];
                                $valorProgramado = $fuente['valor_programado'];
                                $valorSaldo = $fuente['ptto']['saldo']+1;

                                $arrValid = [ "valor" =>$valorFuente];
                                $errores = validator()->validate([ 
                                    "valor"=>"number|less:$valorSaldo|greater:0",
                                ], $arrValid)->getErrors();
                                if(!empty($errores)){
                                    array_push($arrErrores,$errores);
                                }
                                $fuente['errores'] = $errores;
                            }

                            $indicador['metas'] = $metas;
                            $indicador['fuentes_seleccionadas'] = $fuentes;
                        }
                        $det['indicadores_seleccionados'] = $indicadores;
                    }

                    $arrSolicitud['detalle'] = $arrDetalle;
                    if(empty($arrErrores)){
                        /* $intConsecutivo = intval($arrData['consecutivo']);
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
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                            }else{
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"Este código bpin ya se encuentra inscrito.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                        } */
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$arrSolicitud);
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