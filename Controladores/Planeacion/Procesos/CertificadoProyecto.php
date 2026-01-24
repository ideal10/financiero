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
            if(checkPermiso("w","planeacion/procesos/certificado-proyecto/buscar")){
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
            if(checkPermiso("w","planeacion/procesos/certificado-proyecto/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/certificado-proyecto/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/ver/$params"],
                    "pdf" => ["mostrar"=>true,"evento"=>"onclick","funcion"=>"mypop=window.open('".URL.'/planeacion/procesos/certificado-proyecto/pdf/'.$params."','',''); mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Certificado de proyecto";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Planeacion/Procesos/certificado_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/CertificadoProyecto/certificado-proyecto-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/certificado-proyecto/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Certificado de proyecto";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/certificado_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/CertificadoProyecto/certificado-proyecto-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf($params){
           if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                $intId = intval($params);
                $request = $this->model->selectDatos($intId);
                if(!empty($request)){
                    $data['titulo_pagina'] = "CERTIFICADO DE PROYECTO BPIN";
                    $data['modulo'] = "PLANEACIÓN ESTRATÉGICA";
                    $data['nombre_archivo'] ="certificado_proyecto_bpin_".rand()*1000;
                    $data['data'] = $request;
                    $this->view->getView($this,"Planeacion/Procesos/CertificadoProyecto/certificado-proyecto-pdf",$data,true);
                }else{
                    header("location: ".URL);
                    die();
                }
            }else{
                header("location: ".URL);
                die();
            } 
        }

        public function guardar(){
            if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                if($_POST){
                    $arrErrores = [];
                    $arrSolicitud = json_decode($_POST['data'],true);
                    $arrDetalle = $arrSolicitud['detalle'];
                    $arrProyecto = $arrSolicitud['proyecto'];
                    $intConsecutivo = intval($arrSolicitud['consecutivo']); 

                    if($intConsecutivo == 0){
                        $arrValid = [ "solicitud" =>$arrSolicitud['id'], "bpin" =>$arrProyecto['bpin'], "fecha"=>$arrSolicitud['fecha_certificado'] ];
                        $errores = validator()->validate([ 
                            "solicitud"=>"required;solicitud de proyecto",
                            "bpin"=>"required",
                            "objeto"=>"required",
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
                                $metas = $indicador['metas_seleccionadas'];
                                
                                foreach ($metas as &$meta) {
                                    $fuentes = empty($meta['fuentes_seleccionadas']) ? [] : $meta['fuentes_seleccionadas'];
                                    $arrValid = [ "fuentes" =>$fuentes];
        
                                    $errores = validator()->validate([ 
                                        "fuentes"=>"required|array|min:1;fuente",
                                    ], $arrValid)->getErrors();

                                    if(!empty($errores)){
                                        array_push($arrErrores,$errores);
                                    }

                                    $meta['errores'] = $errores;

                                    $cantidad = $meta['cantidad'];
                                    $cantidadProgramada = $meta['cantidad_programada']+1;
    
                                    $arrValid = [ "cantidad" =>$cantidad];
                                    $errores = validator()->validate([ 
                                        "cantidad"=>"number|less:$cantidadProgramada|greater:0;cantidad",
                                    ], $arrValid)->getErrors();
                                    if(!empty($errores)){
                                        array_push($arrErrores,$errores);
                                    }
                                    $meta['errores'] = $errores;

                                    foreach ($fuentes as &$fuente) {
                                        $valorFuente = $fuente['valor'];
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
        
                                    $meta['fuentes_seleccionadas'] = $fuentes;
                                }
                                $indicador['metas_seleccionadas'] = $metas;
    
                            }
                            $det['indicadores_seleccionados'] = $indicadores;
                        }
    
                        $arrSolicitud['detalle'] = $arrDetalle;
                    }

                    if(empty($arrErrores)){
                        $opcion="";
                        if($intConsecutivo == 0){
                            if(checkPermiso("w")){
                                $opcion = 1;
                                $request = $this->model->insertDatos($arrSolicitud);
                            }
                        }else{
                            if(checkPermiso("u")){
                                $opcion = 2;
                                $request = $this->model->updateDatos($intConsecutivo,$arrSolicitud);
                            }
                        }

                        if($request > 0){
                            if($opcion == 1){
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>getConsecutivoVigencia("contrasolicitudproyecto ","consecutivo")-1);
                            }else{
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"La solicitud de proyecto ya tiene certificado, anule el certificado o intente con otra.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$arrSolicitud);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true, 
                            "data"=>$request,
                            "consecutivos"=>getConsecutivosVigencia("contrasolicitudproyecto","consecutivo"),
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>getConsecutivoVigencia("contrasolicitudproyecto ","consecutivo")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                if($strTipoBusqueda == "solicitudes_proyecto"){ 
                    $request = $this->model->selectSolicitudes($intPaginas,$intPaginaNow,$intCodigo,$strBuscar);
                }else{
                    $strBuscarSector = strClean($_POST['buscar_sector']);
                    $strBuscarPrograma = strClean($_POST['buscar_programa']);
                    $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscarSector,$strBuscarPrograma,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSolicitud(){
            if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                if($_POST){
                    $id = intval($_POST['id']);
                    $request = $this->model->selectSolicitud($id);
                    if(!empty($request)){
                        $arrResponse = array("status"=>true,"data"=>$request);
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"La solicitud no existe");
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
           die(); 
        }

        public function getSaldosFuentes(){
            if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                if($_POST){
                    $arrFuentes = json_decode($_POST['fuentes'],true);
                    $strSeccion = strClean($_POST['seccion']);
                    $strDependencia = strClean($_POST['dependencia']);
                    $strBpin = strClean($_POST['bpin']);
                    $strIndicador = strClean($_POST['indicador']);
                    $strMeta = strClean($_POST['meta']);

                    foreach ($arrFuentes as &$fuente) {
                        $fuente['ptto'] = getPttoEstadoRubro([
                            "tipo_presupuesto" => 3,
                            "bpin" => $strBpin,
                            "dependencia" => $strDependencia,
                            "indicador"=>$strIndicador,
                            "vigencia" => getVigenciaActual(),
                            "medio_pago"=>"CSF",
                            "fuente"=>$fuente['codigo'],
                            "meta"=>$strMeta
                        ]);
                    }
                    echo json_encode($arrFuentes,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function changeEstado(){
            if(checkPermiso("d","planeacion/procesos/certificado-proyecto/buscar")){
                $intId = intval($_POST['id']);
                $request = $this->model->selectDatos($intId);
                if(!empty($request)){
                    $request = $this->model->deleteDatos($intId,$request);
                    if($request == 1){
                        $arrResponse = array("status"=>true,"msg"=>"Se ha anulado correctamente.");
                    }else if($request =="existe"){
                        $arrResponse = array(
                            "status"=>false,
                            "msg"=>"El BPIN certificado ya tiene certificados de disponibilidad presupuestal, por favor anularlos antes de anular el certificado."
                        );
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