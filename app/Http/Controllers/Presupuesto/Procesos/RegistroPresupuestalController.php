<?php
namespace App\Http\Controllers\Presupuesto\Procesos;

use App\Http\Controllers\Controller;
use HelperPaginacion;
use HelperVarios;

    class RegistroPresupuestalController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:presupuesto/procesos/registro-presupuestal/menu');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function crearNomina(){
            if(checkPermiso("w", "presupuesto/procesos/registro-presupuestal/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/ccp-rrp-buscar.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/registro-presupuestal/nomina"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/presupuesto/procesos/registro-presupuestal/menu"]
                ];
                $data['titulo_pagina'] = "Registro presupuestal de nómina";
                $data['nombre_tipo_pagina'] = "crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "/Presupuesto/Procesos/registro_presupuestal_nomina.js";
                $this->view->getView($this,"Presupuesto/Procesos/RegistroPresupuestal/registro-presupuestal-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function menu(){
            if(checkPermiso("r","presupuesto/procesos/registro-presupuestal/menu")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/registro-presupuestal/menu"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/ccp-rrp-buscar.php"],
                ];
                $data['titulo_pagina'] = "Registro presupuestal";
                $data['nombre_tipo_pagina'] ="Menú";
                $data['js'] = "menu.js";
                $this->view->getView($this,"Presupuesto/Procesos/RegistroPresupuestal/registro-presupuestal-menu",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("r","presupuesto/procesos/registro-presupuestal/menu")){
                $data = json_decode(file_get_contents("php://input"),true);
                if(!empty($data)){
                    $arrValid = [
                        "cdp"=>$data['cdp'],
                        "saldo"=>doubleval($data['cdp_saldo']),
                        "objeto"=>$data['objeto'],
                        "fecha"=>$data['fecha'],
                        "contrato"=>$data['contrato'],
                    ];

                    $errores = validator()->validate([
                        "cdp"=>"required",
                        "saldo"=>"greater:0",
                        "objeto"=>"required",
                        "fecha"=>"required",
                        "contrato"=>"required",
                    ],$arrValid)->getErrors();

                    if(empty($errores)){
                        $vigencia = getVigenciaActual();
                        $fechaCdp = HelperVarios::getFechaMaxima(
                            "ccpetcdp",
                            "fecha",
                            "WHERE estado NOT IN ('R','N') 
                            AND tipo_mov = 201 
                            AND vigencia=$vigencia 
                            AND consvigencia = $data[cdp]"
                        );

                        if(HelperVarios::compararFechas($data["fecha"],$fechaCdp,">=")){
                            $fechaMaximaRp = HelperVarios::getFechaMaxima(
                                "ccpetrp",
                                "fecha",
                                "WHERE estado NOT IN ('R','N') 
                                AND tipo_mov = 201 
                                AND vigencia=$vigencia"
                            );

                            if(HelperVarios::compararFechas($data["fecha"],$fechaMaximaRp,">=")){
                                $request = $this->model->insertDatos($data);
                                if($request !== "existe" && $request > 0){
                                    $arrResponse = [
                                        "status"=>true,
                                        "msg"=>"Datos guardados correctamente.",
                                        "id"=>getConsecutivoVigencia("ccpetrp","consvigencia")-1,
                                        "vigencia"=>getVigenciaActual(),
                                    ];
                                }else if($request=="existe"){
                                    $arrResponse = ["status"=>false,"msg"=>"El CDP pertenece a una planilla, por favor use el rp básico."];
                                }else{
                                    $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$request];
                                }
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"La fecha no puede ser menor a la fecha del rp anterior."];    
                            }

                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"La fecha no puede ser menor a la fecha del CDP."];
                        }

                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","presupuesto/procesos/registro-presupuestal/menu")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $strFecha = strClean($_POST['fecha']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                
                if($strTipoBusqueda == "cdps_nomina"){
                    $request = HelperPaginacion::cdpsNomina($intPaginas,$intPaginaNow,$strBuscar,$strFecha);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>