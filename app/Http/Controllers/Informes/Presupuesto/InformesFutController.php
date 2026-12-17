<?php
namespace App\Http\Controllers\Informes\Presupuesto;

use App\Http\Controllers\Controller;

    class InformesFutController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:informes/presupuesto/fut/formato-05');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function registroPresupuestal(){
            if(true){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/dependencias/buscar"],
                ];
                $data['titulo_pagina'] = "FUT - Registro presupuestal";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Informes/Presupuesto/fut_registro_presupuestal.js";
                $this->view->getView($this,"Informes/Presupuesto/fut-registro-presupuestal",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getRegistroPresupuestal(){
            if($_POST){
                $vigencia = intval($_POST['vigencia']);
                $periodo = intval($_POST['periodo']);
                $request = $this->model->selectRegistroPresupuestal($vigencia,$periodo); 
            }
            die();
        }
    }
?>
