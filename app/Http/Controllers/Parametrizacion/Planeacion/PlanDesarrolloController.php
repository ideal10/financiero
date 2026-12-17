<?php
namespace App\Http\Controllers\Parametrizacion\Planeacion;

use App\Http\Controllers\Controller;
use Exception;
use HelperVarios;

    class PlanDesarrolloController extends Controller{
        private const RUTA_NUEVA = "parametrizacion/planeacion/plan-desarrollo/buscar";
        private const RUTA_LEGACY = "plan-buscaPdt";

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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/buscar"],
                ];
                $data['titulo_pagina'] = "Plan de desarrollo territorial";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Planeacion/plan_desarrollo.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/PlanDesarrollo/plan-desarrollo-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/ver/$params"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/buscar"],
                ];
                $data['titulo_pagina'] = "Plan de desarrollo territorial";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Parametrizacion/Planeacion/plan_desarrollo.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/PlanDesarrollo/plan-desarrollo-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/plan-desarrollo/buscar"],
                ];
                $data['titulo_pagina'] = "Plan de desarrollo territorial";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Planeacion/plan_desarrollo.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/PlanDesarrollo/plan-desarrollo-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                $arrResponse = [
                    "status" => true,
                    "representante" => $this->model->selectRepresentante(),
                    "periodos" => $this->model->selectPeriodosActivos(),
                ];
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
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

                    $objetivos = isset($arrData['objetivos']) && is_array($arrData['objetivos'])
                        ? array_values(array_filter(array_map('trim', $arrData['objetivos']), fn($v) => $v !== ''))
                        : [];

                    $arrValid = [
                        "nombre_pdt" => trim((string)($arrData['nombre_pdt'] ?? '')),
                        "periodo" => $arrData['periodo'] ?? '',
                        "representante" => trim((string)($arrData['representante'] ?? '')),
                        "fecha_inicio" => trim((string)($arrData['fecha_inicio'] ?? '')),
                        "fecha_final" => trim((string)($arrData['fecha_final'] ?? '')),
                        "vision" => trim((string)($arrData['vision'] ?? '')),
                        "objetivos" => $objetivos,
                    ];

                    $errores = validator()->validate([
                        "nombre_pdt" => "required;Nombre del PDT",
                        "periodo" => "required|numeric;Periodo de gobierno",
                        "representante" => "required;Mandatario electo",
                        "fecha_inicio" => "required;Fecha de inicio",
                        "fecha_final" => "required;Fecha de fin",
                        "vision" => "required;Visión",
                        "objetivos" => "required|array|min:1;Objetivos",
                    ], $arrValid)->getErrors();

                    if(empty($errores) && $arrValid['fecha_inicio'] > $arrValid['fecha_final']){
                        $errores['fecha_final'][] = "La fecha de fin no puede ser anterior a la fecha de inicio.";
                    }

                    if(empty($errores)){
                        $arrData['objetivos'] = $objetivos;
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
                            }else if($request === "periodo_invalido"){
                                $arrResponse = ["status"=>false,"msg"=>"El periodo de gobierno seleccionado no existe o está inactivo."];
                            }else if($request === "fechas_fuera_periodo"){
                                $arrResponse = ["status"=>false,"msg"=>"Las fechas de inicio y fin deben estar dentro del rango de vigencias del periodo de gobierno seleccionado."];
                            }else if($request === "existe"){
                                $arrResponse = ["status"=>false,"msg"=>"Ya existe un Plan de Desarrollo activo para el periodo de gobierno seleccionado."];
                            }else if($request === "no_existe"){
                                $arrResponse = ["status"=>false,"msg"=>"El Plan de Desarrollo que intenta actualizar no existe."];
                            }else if($request > 0 || $request === true){
                                if($opcion == 1){
                                    HelperVarios::auditoria($request, 'crear');
                                    $arrResponse = ["status"=>true,"msg"=>"Plan de desarrollo guardado correctamente.","id"=>$request];
                                }else{
                                    HelperVarios::auditoria($intConsecutivo, 'editar');
                                    $arrResponse = ["status"=>true,"msg"=>"Plan de desarrollo actualizado correctamente."];
                                }
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, intente nuevamente."];
                            }
                        }catch(Exception $e){
                            error_log("PlanDesarrollo::guardar error: ".$e->getMessage());
                            $arrResponse = ["status"=>false,"msg"=>"Ocurrió un error al guardar el plan de desarrollo. Intente nuevamente."];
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
                            "periodos" => $this->model->selectPeriodosActivos(intval($request['periodo_gobierno_id'])),
                            "resumen" => $this->model->selectResumenReal($intId),
                            "consecutivos" => $this->model->selectConsecutivos(),
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>max(0, searchConsec("plan_pdt","id")-1)];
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
                $strBuscar = strClean($_POST['buscar'] ?? '');
                $strEstado = strClean($_POST['estado'] ?? 'S');

                $request = $this->model->selectBuscar($intPaginas, $intPaginaNow, $strCodigo, $strBuscar, $strEstado);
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
                            $arrResponse = ["status"=>true,"msg"=>"Plan de desarrollo inactivado correctamente."];
                        }else if(is_array($request) && ($request['error'] ?? '') === 'en_uso'){
                            $arrResponse = ["status"=>false,"msg"=>$request['msg']];
                        }else if($request === "no_existe"){
                            $arrResponse = ["status"=>false,"msg"=>"El Plan de Desarrollo no existe."];
                        }else if($request === "ya_inactivo"){
                            $arrResponse = ["status"=>false,"msg"=>"Este Plan de Desarrollo ya se encuentra inactivo."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido inactivar, intente nuevamente."];
                        }
                    }catch(Exception $e){
                        error_log("PlanDesarrollo::eliminar error: ".$e->getMessage());
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrió un error al inactivar el plan de desarrollo. Intente nuevamente."];
                    }
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                }
            }else{
                echo json_encode(["status"=>false,"msg"=>"No tiene permisos para eliminar planes de desarrollo."], JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
