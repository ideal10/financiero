<?php
namespace App\Http\Controllers;

    class TransInteresesController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransIntereses/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIntereses/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransIntereses/buscar"],
                ];
                $data['titulo_pagina'] = "intereses";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "trans";
                $data['js'] = "trans_intereses.js";
                $this->view->getView($this,"trans-intereses-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransIntereses/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransIntereses/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIntereses/ver/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransIntereses/buscar"],
                ];
                $data['titulo_pagina'] = "intereses";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "trans";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_intereses.js";
                $this->view->getView($this,"trans-intereses-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransIntereses/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIntereses/buscar"],
                ];
                $data['titulo_pagina'] = "intereses";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "trans";
                $data['js'] = "trans_intereses.js";
                $this->view->getView($this,"trans-intereses-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    if(empty($_POST['mes']) || empty($_POST['vigencia'])){
                        $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                    }else{
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $intMes = intval($_POST['mes']);
                        $intVigencia = intval($_POST['vigencia']);
                        $floPorcentajeMoratorio = floatval($_POST['porcentaje_moratorio']);
                        $floPorcentajeCorriente = floatval($_POST['porcentaje_corriente']);
                        $opcion="";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $request = $this->model->insertData($intMes,$intVigencia,$floPorcentajeMoratorio,$floPorcentajeCorriente);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$intMes,$intVigencia,$floPorcentajeMoratorio,$floPorcentajeCorriente);
                        }
                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                insertAuditoria("trans_auditoria","trans_funciones_id",13,"Crear",$request,"Intereses","trans_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                            }else{
                                insertAuditoria("trans_auditoria","trans_funciones_id",13,"Editar",$intConsecutivo,"Intereses","trans_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request == "existe"){
                            $arrResponse = ["status"=>false,"msg"=>"Ya existe el interés para el mes y vigencia seleccionada."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "vigencias"=>$this->model->selectVigencias()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("interes","id")];
                }else{
                    $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("interes","id")-1];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intVigencia = strtolower(replaceChar(strClean($_POST['vigencia'])));
                $request = $this->model->selectSearch($intPaginas,$intPaginaNow, $intVigencia);
                $arrData = $request['data'];
                $totalPaginas = $request['total'];
                $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                    $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                $arrResponse = ["data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>
