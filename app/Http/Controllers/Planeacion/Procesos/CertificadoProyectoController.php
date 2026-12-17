<?php
namespace App\Http\Controllers\Planeacion\Procesos;

use App\Http\Controllers\Controller;
use HelperVarios;

    class CertificadoProyectoController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:planeacion/procesos/certificado-proyecto/buscar');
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

        public function ver(string $consecutivo = ''){
            if(checkPermiso("w","planeacion/procesos/certificado-proyecto/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/certificado-proyecto/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/ver/$consecutivo"],
                    "pdf" => ["mostrar"=>true,"evento"=>"onclick","funcion"=>"mypop=window.open('".URL.'/planeacion/procesos/certificado-proyecto/pdf/'.$consecutivo."','',''); mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/certificado-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Certificado de proyecto";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $consecutivo;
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

        public function pdf(string $id = ''){
           if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                $intId = intval($id);
                $request = $this->model->selectDatos($intId);
                if(!empty($request)){
                    $data['titulo_pagina'] = "CERTIFICADO DE PROYECTO BPIN";
                    $data['modulo'] = "PLANEACIÓN ESTRATÉGICA";
                    $data['nombre_archivo'] ="certificado_proyecto_bpin_".random_int(0, mt_getrandmax())*1000;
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
                        $arrValid = [ "solicitud" =>$arrSolicitud['id'], "objeto" =>$arrSolicitud['objeto'], "fecha"=>$arrSolicitud['fecha_certificado'] ];
                        $errores = validator()->validate([ 
                            "solicitud"=>"required;solicitud de proyecto",
                            "objeto"=>"required",
                            "fecha"=>"required;fecha certificado"
                        ], $arrValid)->getErrors();
    
                        $arrSolicitud['errores'] = $errores;
    
                        if(!empty($errores)){ array_push($arrErrores,$errores); }
    
                        foreach ($arrDetalle as &$det) {
                            $indicadores = $det['indicadores_seleccionados'];
                            foreach ($indicadores as &$indicador) {
                                $metas = $indicador['metas_seleccionadas'];
                                
                                foreach ($metas as &$meta) {
                                    $fuentes = $meta['fuentes_seleccionadas'];
                                    $cantidadProgramada = $meta['cantidad_programada']+1;
                                    $errores = validator()->validate( [ "cantidad"=>"required|less:$cantidadProgramada"],["cantidad"=>doubleval($meta['cantidad'])])->getErrors();
                                    $meta['errores'] = $errores;
                                    if(!empty($errores)){ array_push($arrErrores,$errores);}

                                    foreach ($fuentes as &$fuente) {
                                        $saldo = $fuente['saldo']+1;
                                        $errores = validator()->validate( ["valor"=>"required|less:$saldo;valor solicitado",],["valor"=>$fuente['valor']])->getErrors();
                                        $fuente['errores'] = $errores;
                                        if(!empty($errores)){ array_push($arrErrores,$errores);}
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

                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                HelperVarios::auditoria($request, 'crear');
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>getConsecutivoVigencia("contrasolicitudproyecto ","consecutivo")-1];
                            }else{
                                HelperVarios::auditoria($intConsecutivo, 'editar');
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request =="existe"){
                            $arrResponse = ["status"=>false,"msg"=>"La solicitud de proyecto ya tiene certificado, anule el certificado o intente con otra."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$arrSolicitud];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                echo json_encode([
                    "sectores"=>getSectoresBancoProyectos(),
                    "programas"=>getProgramasBancoProyectos(),
                ],JSON_UNESCAPED_UNICODE);
            }

            die();
        }

        public function getDatos(){
            if(checkPermiso("r","planeacion/procesos/certificado-proyecto/buscar")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = [
                            "status"=>true, 
                            "data"=>$request,
                            "consecutivos"=>getConsecutivosVigencia("contrasolicitudproyecto","consecutivo"),
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>getConsecutivoVigencia("contrasolicitudproyecto ","consecutivo")-1];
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
                $strSector = strClean($_POST['buscar_sector']);
                $strPrograma = strClean($_POST['buscar_programa']);

                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                if($strTipoBusqueda == "solicitudes_proyecto"){ 
                    $request = $this->model->selectSolicitudes($intPaginas,$intPaginaNow,$intCodigo,$strBuscar);
                }else{
                    $request = $this->model->selectBuscar(
                        [
                            "fecha_inicial"=>strClean($_POST["fecha_inicial"]),
                            "fecha_final"=>strClean($_POST["fecha_final"]),
                            "paginas"=>$intPaginas,
                            "pagina"=>$intPaginaNow,
                            "codigo"=>$intCodigo,
                            "buscar"=>$strBuscar,
                            "sector"=>$strSector,
                            "programa"=>$strPrograma
                        ]
                    );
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
                        $arrResponse = ["status"=>true,"data"=>$request];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"La solicitud no existe"];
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
                        HelperVarios::auditoria($intId, 'anular');
                        $arrResponse = ["status"=>true,"msg"=>"Se ha anulado correctamente."];
                    }else if($request =="existe"){
                        $arrResponse = [
                            "status"=>false,
                            "msg"=>"El BPIN certificado ya tiene certificados de disponibilidad presupuestal, por favor anularlos antes de anular el certificado."
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido anular, intente de nuevo."];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"El código que intenta eliminar no existe."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function moverInfo(){
            if($_SESSION["id"]==1){
                $request = $this->model->selectTempProyectos();
            }
            die();
        }
    }
?>