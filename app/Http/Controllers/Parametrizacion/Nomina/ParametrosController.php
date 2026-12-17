<?php
namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Http\Controllers\Controller;

    class ParametrosController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:parametrizacion/nomina/parametros');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function parametros(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parametros"],
                ];
                $data['titulo_pagina'] = "Parámetros";
                $data['nombre_tipo_pagina'] = "";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Nomina/parametros.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Parametros/parametros",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function setData(){
            if(!empty($_SESSION)){
                if(empty($_POST['data'])){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }else{
                    $arrData = json_decode($_POST['data'],true);
                    if(!is_array($arrData)){
                        $arrResponse = ["status"=>false,"msg"=>"Todos los campos con (*) son obligatorios."];
                    }else{
                        $request = $this->model->insertData($arrData);
                        if(is_numeric($request) && $request> 0 ){
                            $arrResponse = ["status"=>true,"msg"=>"Datos guardados."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo."];
                        }
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = [
                    "variables_pago"=>$this->model->selectVariables(),
                    "variables_parafiscales"=>$this->model->selectParafiscales(),
                    "terceros" =>$this->model->selectTerceros(),
                    "horas"=>$this->model->selectHorasMensuales(),
                    "data"=>$this->model->selectData(),
                    "variables_Retencion"=>$this->model->selectRetenciones()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        
    }
?>
