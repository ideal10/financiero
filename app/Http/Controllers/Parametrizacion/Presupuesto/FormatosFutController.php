<?php
namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Http\Controllers\Controller;

    class FormatosFutController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:parametrizacion/presupuesto/parametros/menu');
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
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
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

        public function verCodigo(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/codigos/ver/$consecutivo"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
                ];

                $data['titulo_pagina'] = "Código FUT";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $consecutivo;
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
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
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

        public function crearFuente(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/fuentes/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/fuentes/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
                ];

                $data['titulo_pagina'] = "Fuente FUT";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/fuentes_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/fuentes-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function verFuente(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/fuentes/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/fuentes/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/fuentes/ver/$consecutivo"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
                ];

                $data['titulo_pagina'] = "Fuente FUT";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Presupuesto/fuentes_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/fuentes-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscarFuente(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/fuentes/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/fuentes/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
                ];

                $data['titulo_pagina'] = "Fuente FUT";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/fuentes_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/fuentes-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crearFormato(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/formatos/buscar"], // @storage-path not-storage: route URL, not a file path
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/formatos/crear"], // @storage-path not-storage: route URL, not a file path
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
                ];

                $data['titulo_pagina'] = "Formatos FUT";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/formatos_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/formatos-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function verFormato(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/formatos/crear"], // @storage-path not-storage: route URL, not a file path
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/formatos/buscar"], // @storage-path not-storage: route URL, not a file path
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/formatos/ver/$consecutivo"], // @storage-path not-storage: route URL, not a file path
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
                ];

                $data['titulo_pagina'] = "Formatos FUT";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Presupuesto/formatos_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/formatos-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscarFormato(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/formatos/crear"], // @storage-path not-storage: route URL, not a file path
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/formatos/buscar"], // @storage-path not-storage: route URL, not a file path
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/formatos-fut/menu"],
                ];

                $data['titulo_pagina'] = "Formatos FUT";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/formatos_fut.js";

                $this->view->getView($this,"Parametrizacion/Presupuesto/FormatosFut/formatos-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
