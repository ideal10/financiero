<?php
    class MenuMovimientos extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        /* Vistas */
        public function menu(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>false,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>false,"url"=>URL."/Parametrizacion/Almacen/Bodega/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/MenuMovimientos/menu"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/Parametrizacion/Almacen/Bodega/buscar"],
                ];
                $data['titulo_pagina'] = "Movimientos";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Movimientos/menu_movimientos.js";
                $this->view->getView($this,"Almacen/Movimientos/MenuMovimientos/menu-movimientos",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function menuIngresos() {
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>false,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>false,"url"=>URL."/Parametrizacion/Almacen/Bodega/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/MenuMovimientos/menuIngresos"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/MenuMovimientos/menu"],
                ];
                $data['titulo_pagina'] = "Ingresos";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Movimientos/menu_movimientos.js";
                $this->view->getView($this,"Almacen/Movimientos/MenuMovimientos/menu-ingresos",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function menuSalidas() {
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>false,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>false,"url"=>URL."/Parametrizacion/Almacen/Bodega/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/MenuMovimientos/menuSalidas"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/MenuMovimientos/menu"],
                ];
                $data['titulo_pagina'] = "Salidas";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Movimientos/menu_movimientos.js";
                $this->view->getView($this,"Almacen/Movimientos/MenuMovimientos/menu-salidas",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        /* Metodos */
    }

?>
