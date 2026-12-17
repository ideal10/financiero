<?php
namespace App\Http\Controllers\Parametrizacion\Planeacion;

use App\Http\Controllers\Controller;
use Exception;
use HelperVarios;

    class PeriodosGobiernoController extends Controller{
        private const RUTA_NUEVA = "parametrizacion/planeacion/periodos-gobierno/buscar";
        private const RUTA_LEGACY = "para-buscaPeriodoGobiernos";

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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/buscar"],
                ];
                $data['titulo_pagina'] = "Periodos de gobierno";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Planeacion/periodos_gobierno.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/PeriodosGobierno/periodos-gobierno-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/ver/$params"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/buscar"],
                ];
                $data['titulo_pagina'] = "Periodos de gobierno";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Parametrizacion/Planeacion/periodos_gobierno.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/PeriodosGobierno/periodos-gobierno-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r", $this->resolverRutaPermiso())){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/planeacion/periodos-gobierno/buscar"],
                ];
                $data['titulo_pagina'] = "Periodos de gobierno";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Planeacion/periodos_gobierno.js";
                $this->view->getView($this,"Parametrizacion/Planeacion/PeriodosGobierno/periodos-gobierno-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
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
                        "vigencia_inicial" => $arrData['vigencia_inicial'] ?? '',
                        "vigencia_final" => $arrData['vigencia_final'] ?? '',
                    ];

                    $errores = validator()->validate([
                        "vigencia_inicial" => "required|numeric;Vigencia inicial",
                        "vigencia_final" => "required|numeric;Vigencia final",
                    ], $arrValid)->getErrors();

                    $vigIni = intval($arrValid['vigencia_inicial']);
                    $vigFin = intval($arrValid['vigencia_final']);

                    if(empty($errores)){
                        if($vigIni < 2000 || $vigIni > 2096){
                            $errores['vigencia_inicial'][] = "La vigencia inicial debe estar entre 2000 y 2096.";
                        }
                        if($vigFin < 2003 || $vigFin > 2099){
                            $errores['vigencia_final'][] = "La vigencia final debe estar entre 2003 y 2099.";
                        }
                        if(($vigFin - $vigIni) !== 3){
                            $errores['vigencia_final'][] = "Un periodo de gobierno debe comprender exactamente 4 años (ej. {$vigIni} - ".($vigIni + 3).").";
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
                                    $request = $this->model->insertDatos($vigIni, $vigFin);
                                }
                            }else{
                                if(checkPermiso("u")){
                                    $autorizado = true;
                                    $opcion = 2;
                                    $request = $this->model->updateDatos($intConsecutivo, $vigIni, $vigFin);
                                }
                            }

                            if(!$autorizado){
                                $arrResponse = ["status"=>false,"msg"=>"No tiene permisos para realizar esta acción."];
                            }else if($request === "traslape"){
                                $arrResponse = ["status"=>false,"msg"=>"Las vigencias se cruzan con otro periodo de gobierno activo. Verifique el rango."];
                            }else if($request === "no_existe"){
                                $arrResponse = ["status"=>false,"msg"=>"El periodo de gobierno seleccionado no existe."];
                            }else if($request > 0 || $request === true){
                                if($opcion == 1){
                                    HelperVarios::auditoria($request, 'crear');
                                    $arrResponse = ["status"=>true,"msg"=>"Periodo de gobierno guardado correctamente.","id"=>$request];
                                }else{
                                    HelperVarios::auditoria($intConsecutivo, 'editar');
                                    $arrResponse = ["status"=>true,"msg"=>"Periodo de gobierno actualizado correctamente."];
                                }
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, intente nuevamente."];
                            }
                        }catch(Exception $e){
                            error_log("PeriodosGobierno::guardar error: ".$e->getMessage());
                            $arrResponse = ["status"=>false,"msg"=>"Ocurrió un error al guardar el periodo de gobierno. Intente nuevamente."];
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
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("para_periodos_gobierno","id"),
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>max(0, searchConsec("para_periodos_gobierno","id")-1)];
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
                $strEstado = strClean($_POST['estado'] ?? '');

                $request = $this->model->selectBuscar($intPaginas, $intPaginaNow, $strCodigo, $strBuscar, $strEstado);
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function changeEstado(){
            if(checkPermiso("u", $this->resolverRutaPermiso())){
                if($_POST){
                    $intId = intval($_POST['id'] ?? 0);
                    $strEstadoActual = strClean($_POST['estado'] ?? '');
                    $strNuevoEstado = $strEstadoActual === 'S' ? 'N' : 'S';

                    try{
                        $request = $this->model->updateEstado($intId, $strNuevoEstado);
                        if($request === true){
                            HelperVarios::auditoria($intId, 'editar');
                            $arrResponse = [
                                "status"=>true,
                                "estado"=>$strNuevoEstado,
                                "msg"=>$strNuevoEstado === 'S' ? "Periodo activado correctamente." : "Periodo inactivado correctamente."
                            ];
                        }else if($request === "en_uso"){
                            $arrResponse = ["status"=>false,"msg"=>"No es posible inactivar este periodo porque tiene planes de desarrollo activos asociados."];
                        }else if($request === "traslape"){
                            $arrResponse = ["status"=>false,"msg"=>"No es posible activar este periodo porque sus vigencias se cruzan con otro periodo activo."];
                        }else if($request === "no_existe"){
                            $arrResponse = ["status"=>false,"msg"=>"El periodo de gobierno seleccionado no existe."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se pudo cambiar el estado, intente nuevamente."];
                        }
                    }catch(Exception $e){
                        error_log("PeriodosGobierno::changeEstado error: ".$e->getMessage());
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrió un error al actualizar el estado. Intente nuevamente."];
                    }
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                }
            }else{
                echo json_encode(["status"=>false,"msg"=>"No tiene permisos para modificar el estado."], JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
