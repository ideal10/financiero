<?php
namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Aprobar;

use App\Http\Controllers\Controller;
use Exception;
use HelperPaginacion;
use HelperVarios;

    class AprobarController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:gestion-humana/procesos/nomina/menu');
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

        public function ver(string $id = ''){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = $id;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/aprobar/crear"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"pdf()"],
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

        public function pdf(string $id = ''){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($id);
                $request = $this->model->selectEdit($intId);
                if(!empty($request)){
                    $data['titulo_pagina'] = "OBLIGACIÓN DE NÓMINA No.$intId";
                    $data['modulo'] = "GESTIÓN HUMANA";
                    $data['nombre_archivo'] ="obligacion_nomina_$intId";
                    $data['data'] = $request;
                    $this->view->getView($this,"aprobar-pdf",$data);
                }else{
                    echo "Error de datos";
                }

            }else{
                header("location: ".URL);
                die();
            }
        }

        public function save(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data = json_decode(file_get_contents("php://input"),true);
                if(!empty($data)){
                    $vigencia = getVigenciaActual();
                    $cdp = $data["liquidacion"]["cdp"];

                    $fechaRp = HelperVarios::getFechaMaxima(
                        "ccpetrp",
                        "fecha",
                        "WHERE estado NOT IN ('R','N') 
                        AND tipo_mov = 201 
                        AND vigencia=$vigencia 
                        AND idcdp = $cdp"
                    );

                    if(HelperVarios::compararFechas($data["fecha"],$fechaRp,">=")){
                        if(checkBlock($_SESSION['cedulausu'],$data['fecha'] )){
                            $arrTercero = $data['tercero'];
                            $arrLiquidacion = $data['liquidacion'];
                            $intTotalSolicitud = $arrLiquidacion['total_solicitud'];
                            $intTotalCdp = $arrLiquidacion['total_cdp'];
                            $intTotalRp = $arrLiquidacion['total_rp'];
                            $intMovimiento = intval($data['movimiento']);
                            $intModo = intval($data['modo']);
        
                            $arrCampos = ["liquidacion"=>$arrLiquidacion['nomina'],"modo"=>$intModo];
                            $arrValidaciones = [ "liquidacion"=>"required","modo"=>"required"];
                            if($intModo==2){
                                $arrCampos['tercero'] = $arrTercero['codigo'];
                                $arrValidaciones['tercero'] = "required";
                            }
        
                            if($arrLiquidacion['nomina'] != ""){
                                $arrCampos["cdp"]=$intTotalCdp;
                                $arrCampos["rp"]=$intTotalRp;
        
                                $arrValidaciones["cdp"]= "equal:$intTotalSolicitud";
                                $arrValidaciones["rp"]= "equal:$intTotalSolicitud";
                            }
                            
                            $errores = validator()->validate($arrValidaciones,$arrCampos)->getErrors();
                            if(!empty($errores)){
                                $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores];
                            }else{
                                $request = $this->model->insertData($data, (string) $_SESSION['cedulausu']);
                                if($request !== "existe" && $request > 0){
                                    insertAuditoria("hum_auditoria","hum_funciones_id",9,"Crear",$request,"Aprobar nomina","hum_funciones");
                                    $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                                }else if($request =="existe"){
                                    $arrResponse = ["status"=>false,"msg"=>"Esta liquidación ya fue aprobada, pruebe con otra."];
                                }else{
                                    $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar: ".$request,"error"=>$request];
                                }
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No es posible guardar, la fecha está bloqueada."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"La fecha no puede ser menor a la fecha del RP."];
                    }

                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function update(){
            if(checkPermiso("u","gestion-humana/procesos/nomina/menu")){
                try {
                    $request = $this->model->updateRps();
                    if($request > 0){
                        $arrResponse = ["status"=>true,"msg"=>"Datos actualizados"];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo"];
                    }
                } catch (Exception $e) {
                    $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo","error"=>$e->getMessage()];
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
                    $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("humnomina_aprobado","id_aprob","tipo_mov",201)];
                }else{
                    $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("humnomina_aprobado ","id_aprob")-1];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strLiquidacion = strClean($_POST['liquidacion']);
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));

                if($strTipo=="terceros"){
                    $request = HelperPaginacion::terceros($intPaginas,$intPaginaNow, $strBuscar);
                }else if($strTipo=="aprobar_liquidaciones"){
                    $request = HelperPaginacion::aprobarLiquidaciones($intPaginas,$intPaginaNow, $strBuscar);
                }else{
                    $request = $this->model->selectSearch($intPaginas,$intPaginaNow, $strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                }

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
                    $request = $this->model->updateStatus($id,$nomina,(string) $_SESSION['cedulausu']);
                    if($request == 1){
                        insertAuditoria("hum_auditoria","hum_funciones_id",9,"Anular",$id,"Aprobar nomina","hum_funciones");
                        $arrResponse = ["status"=>true];
                    }else if($request == "existe"){
                        $arrResponse = ["status"=>false,"msg"=>"La liquidación ".$nomina." ya tiene egreso, no puede anular."];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>is_string($request) && $request !== "" ? $request : "Error"];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
