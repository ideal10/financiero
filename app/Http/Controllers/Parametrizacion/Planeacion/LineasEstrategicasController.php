<?php
namespace App\Http\Controllers\Parametrizacion\Planeacion;

use App\Http\Controllers\Controller;
use Exception;
use HelperVarios;

    class LineasEstrategicasController extends Controller{
        private const RUTA_NUEVA = "parametrizacion/planeacion/lineas-estrategicas/buscar";
        private const RUTA_LEGACY = "plan-buscaEjeEstrategico";

        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        private function resolverRutaPermiso(): string{
            getPermisos();
            if(isset($_SESSION['opciones_permisos'][self::RUTA_NUEVA])){
                return self::RUTA_NUEVA;
            }
            return self::RUTA_LEGACY;
        }

        public function crear(){
            if(checkPermiso("w", $this->resolverRutaPermiso())){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/buscar"],
                ];
                $data['titulo_pagina'] = "Líneas estratégicas";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Planeacion/lineas_estrategicas.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/LineasEstrategicas/lineas-estrategicas-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/ver/$params"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/buscar"],
                ];
                $data['titulo_pagina'] = "Líneas estratégicas";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Parametrizacion/Planeacion/lineas_estrategicas.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/LineasEstrategicas/lineas-estrategicas-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/lineas-estrategicas/buscar"],
                ];
                $data['titulo_pagina'] = "Líneas estratégicas";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Planeacion/lineas_estrategicas.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/LineasEstrategicas/lineas-estrategicas-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                echo json_encode([
                    "status" => true,
                    "planes" => $this->model->selectPlanesActivos(),
                ], JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function guardar(){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                if($_POST){
                    $arrData = json_decode($_POST['data'] ?? '', true);
                    if(!is_array($arrData)){
                        echo json_encode(["status"=>false,"msg"=>"Los datos enviados no tienen un formato válido."], JSON_UNESCAPED_UNICODE);
                        die();
                    }

                    $arrValid = [
                        "pdt_id" => $arrData['pdt_id'] ?? '',
                        "nombre" => trim((string)($arrData['nombre'] ?? '')),
                        "descripcion" => trim((string)($arrData['descripcion'] ?? '')),
                        "prioridad" => $arrData['prioridad'] ?? '',
                        "color" => trim((string)($arrData['color'] ?? '')),
                    ];

                    $errores = validator()->validate([
                        "pdt_id" => "required|numeric;Plan de desarrollo territorial",
                        "nombre" => "required;Nombre de la línea estratégica",
                        "descripcion" => "required;Descripción",
                        "prioridad" => "required|numeric;Nivel de prioridad",
                        "color" => "required;Color indicativo",
                    ], $arrValid)->getErrors();

                    $prioridad = intval($arrValid['prioridad']);
                    if(empty($errores)){
                        if($prioridad < 1 || $prioridad > 5){
                            $errores['prioridad'][] = "El nivel de prioridad debe estar entre 1 y 5.";
                        }
                        if(!preg_match('/^#[0-9A-Fa-f]{6}$/', $arrValid['color'])){
                            $errores['color'][] = "El color indicativo debe tener formato hexadecimal válido (ej. #255290).";
                        }
                    }

                    if(empty($errores)){
                        $intConsecutivo = intval($arrData['consecutivo'] ?? 0);
                        $opcion = 0;
                        $request = 0;
                        $autorizado = false;

                        try{
                            if($intConsecutivo == 0){
                                if(checkPermiso("w")){
                                    $autorizado = true;
                                    $opcion = 1;
                                    $request = $this->model->insertDatos($arrData);
                                }
                            }else{
                                if(checkPermiso("u")){
                                    $autorizado = true;
                                    $opcion = 2;
                                    $request = $this->model->updateDatos($intConsecutivo, $arrData);
                                }
                            }

                            if(!$autorizado){
                                $arrResponse = ["status"=>false,"msg"=>"No tiene permisos para realizar esta acción."];
                            }else if($request === "pdt_invalido"){
                                $arrResponse = ["status"=>false,"msg"=>"El Plan de Desarrollo seleccionado no existe o está inactivo."];
                            }else if($request === "existe"){
                                $arrResponse = ["status"=>false,"msg"=>"Ya existe una línea estratégica con ese nombre en el Plan de Desarrollo seleccionado."];
                            }else if($request === "no_existe"){
                                $arrResponse = ["status"=>false,"msg"=>"La línea estratégica que intenta editar no existe."];
                            }else if($request > 0 || $request === true){
                                if($opcion == 1){
                                    HelperVarios::auditoria($request, 'crear');
                                    $arrResponse = ["status"=>true,"msg"=>"Línea estratégica guardada correctamente.","id"=>$request];
                                }else{
                                    HelperVarios::auditoria($intConsecutivo, 'editar');
                                    $arrResponse = ["status"=>true,"msg"=>"Línea estratégica actualizada correctamente."];
                                }
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, intente nuevamente."];
                            }
                        }catch(Exception $e){
                            error_log("LineasEstrategicas::guardar error: ".$e->getMessage());
                            $arrResponse = ["status"=>false,"msg"=>"Ocurrió un error al guardar la línea estratégica. Intente nuevamente."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores];
                    }
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                if($_POST){
                    $intId = intval($_POST['codigo'] ?? 0);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = [
                            "status" => true,
                            "data" => $request,
                            "planes" => $this->model->selectPlanesActivos(intval($request['pdt_id'])),
                            "consecutivos" => $this->model->selectConsecutivos(),
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>max(0, searchConsec("plan_eje_estrategico","id")-1)];
                    }
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                $intPaginas = intval($_POST['paginas'] ?? 25);
                $intPaginaNow = intval($_POST['pagina'] ?? 1);
                $strCodigo = strClean($_POST['codigo'] ?? '');
                $intPdt = intval($_POST['pdt_id'] ?? 0);
                $strBuscar = strClean($_POST['buscar'] ?? '');
                $strEstado = strClean($_POST['estado'] ?? 'S');

                $request = $this->model->selectBuscar($intPaginas, $intPaginaNow, $strCodigo, $intPdt, $strBuscar, $strEstado);
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function eliminar(){
            if(checkPermiso("d", $this->resolverRutaPermiso())){
                if($_POST){
                    $intId = intval($_POST['id'] ?? 0);
                    try{
                        $request = $this->model->deleteDatos($intId);
                        if($request === true){
                            HelperVarios::auditoria($intId, 'eliminar');
                            $arrResponse = ["status"=>true,"msg"=>"Línea estratégica inactivada correctamente."];
                        }else if($request === "en_uso"){
                            $arrResponse = ["status"=>false,"msg"=>"No es posible inactivar esta línea estratégica porque está asociada a planes indicativos activos."];
                        }else if($request === "no_existe"){
                            $arrResponse = ["status"=>false,"msg"=>"La línea estratégica no existe."];
                        }else if($request === "ya_inactivo"){
                            $arrResponse = ["status"=>false,"msg"=>"Esta línea estratégica ya se encuentra inactiva."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido inactivar, intente nuevamente."];
                        }
                    }catch(Exception $e){
                        error_log("LineasEstrategicas::eliminar error: ".$e->getMessage());
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrió un error al inactivar la línea estratégica. Intente nuevamente."];
                    }
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                }
            }else{
                echo json_encode(["status"=>false,"msg"=>"No tiene permisos para eliminar líneas estratégicas."], JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
