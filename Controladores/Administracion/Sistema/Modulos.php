<?php
    class Modulos extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
				header('Location: '.URL);
				die();
			}
        }
        public function buscar(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"isModalModulos=true"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/modulos/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['titulo_pagina'] = "Módulos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/Administracion/Sistema/modulos.js";
                $this->view->getView($this,"modulos-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getBuscar(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>