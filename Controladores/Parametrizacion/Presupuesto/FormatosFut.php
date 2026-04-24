<?php
    class FormatosFut extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function menu(){
            if(checkPermiso("r",'parametrizacion/presupuesto/parametros/menu')){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
                ];
                $data['titulo_pagina'] = "Formatos FUT";
                $data['nombre_tipo_pagina'] = "menú";
                $data['tipo_pagina'] = 1;
                $data['js'] = "menu.js";
                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/formatos-fut-menu",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crearCodigo(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/crear"],
                ];

                $data['titulo_pagina'] = "Código FUT";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/codigos_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/codigos-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function verCodigo($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/ver/$params"],
                ];

                $data['titulo_pagina'] = "Código FUT";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Parametrizacion/Presupuesto/codigos_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/codigos-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscarCodigo(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/buscar"],
                ];

                $data['titulo_pagina'] = "Código FUT";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/codigos_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/codigos-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
