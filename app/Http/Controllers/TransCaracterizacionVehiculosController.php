<?php
namespace App\Http\Controllers;

    class TransCaracterizacionVehiculosController extends Controller{
        private $arrOpciones = [
            1=>["nombre"=>"Caracterizacion de vehiculo - tipo de servicio","tabla"=>"trans_caracterizacion_servicio"],
            2=>['nombre'=>"Caracterizacion de vehiculo - clase","tabla"=>"trans_caracterizacion_clase"],
            3=>['nombre'=>"Caracterizacion de vehiculo - tipo de combustible","tabla"=>"trans_caracterizacion_combustible"],
            4=>["nombre"=>"Caracterizacion de vehiculo - cilindraje","tabla"=>"trans_caracterizacion_cilindraje"],
            5=>["nombre"=>"Caracterizacion de vehiculo - publico","tabla"=>"trans_caracterizacion_publico"],
            6=>["nombre"=>"Caracterizacion de vehiculo - ocupantes","tabla"=>"trans_caracterizacion_ocupantes"],
            7=>["nombre"=>"Caracterizacion de vehiculo - capacidad","tabla"=>"trans_caracterizacion_capacidad"],
            8=>["nombre"=>"Caracterizacion de vehiculo - potencia HP","tabla"=>"trans_caracterizacion_potencia"],
            9=>["nombre"=>"Caracterizacion de vehiculo - marca","tabla"=>"trans_caracterizacion_marca"],
            10=>["nombre"=>"Caracterizacion de vehiculo - color","tabla"=>"trans_caracterizacion_color"],
            11=>["nombre"=>"Caracterizacion de vehiculo - linea","tabla"=>"trans_caracterizacion_linea"],
            12=>["nombre"=>"Caracterizacion de vehiculo - carroceria","tabla"=>"trans_caracterizacion_carroceria"],
        ];
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
        }
        //Vistas
        public function buscarServicio(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearServicio"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarServicio"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de servicio";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['tipo_opcion'] = 1;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-servicio-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function editarServicio(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearServicio"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarServicio"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/editarServicio/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarServicio"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de servicio";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['tipo_opcion'] = 1;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-servicio-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearServicio(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarServicio"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearServicio"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarServicio"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de servicio";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['tipo_opcion'] = 1;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-servicio-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarCombustible(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCombustible"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCombustible"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de combustible";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['tipo_opcion'] = 3;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-combustible-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function editarCombustible(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCombustible"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCombustible"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/editarCombustible/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCombustible"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de combustible";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['tipo_opcion'] = 3;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-combustible-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearCombustible(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCombustible"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCombustible"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCombustible"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de combustible";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['tipo_opcion'] = 3;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-combustible-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarPublico(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearPublico"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarPublico"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de publico";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['tipo_opcion'] = 5;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-publico-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function editarPublico(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearPublico"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarPublico"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/editarPublico/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarPublico"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de publico";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['tipo_opcion'] = 5;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-publico-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearPublico(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarPublico"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearPublico"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarPublico"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de publico";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['tipo_opcion'] = 5;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-publico-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarCarroceria(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCarroceria"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCarroceria"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - carroceria";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['tipo_opcion'] = 12;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-carroceria-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function editarCarroceria(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCarroceria"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCarroceria"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/editarCarroceria/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCarroceria"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - carroceria";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['tipo_opcion'] = 12;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-carroceria-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearCarroceria(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCarroceria"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCarroceria"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCarroceria"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - carroceria";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['tipo_opcion'] = 12;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-carroceria-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarCilindraje(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCilindraje"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCilindraje"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - cilindraje";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['tipo_opcion'] = 4;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-cilindraje-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function editarCilindraje(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCilindraje"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCilindraje"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/editarCilindraje/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCilindraje"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - cilindraje";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['tipo_opcion'] = 4;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-cilindraje-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearCilindraje(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCilindraje"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearCilindraje"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarCilindraje"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - cilindraje";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['tipo_opcion'] = 4;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-cilindraje-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarMarca(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearMarca"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarMarca"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - marca";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['tipo_opcion'] = 9;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-marca-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function editarMarca(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearMarca"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarMarca"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/editarMarca/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarMarca"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - marca";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['tipo_opcion'] = 9;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-marca-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearMarca(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarMarca"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearMarca"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarMarca"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - marca";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['tipo_opcion'] = 9;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-marca-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarLinea(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearLinea"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarLinea"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - linea";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['tipo_opcion'] = 11;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-linea-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function editarLinea(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearLinea"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarLinea"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/editarLinea/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarLinea"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - linea";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['tipo_opcion'] = 11;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-linea-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearLinea(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarLinea"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearLinea"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarLinea"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - linea";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['tipo_opcion'] = 11;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-linea-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function menu(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "caracterización de vehículos";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Métodos
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['nombre'])){
                    $arrResponse = ["status"=>false,"msg"=>"El nombre no puede estar vacío"];
                }else if(!empty($_POST['opcion']) && $_POST['opcion'] == 9 && (empty($_POST['tipo']) || empty($_POST['clase']))){
                    $arrResponse = ["status"=>false,"msg"=>"Debe seleccionar tipo y clase."];
                }else{
                    $strNombre = ucfirst(strtolower(strClean(replaceChar($_POST['nombre']))));
                    $intTipoOpcion = intval($_POST['opcion']);
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $intClase = strClean($_POST['clase']);
                    $intMarca = strClean($_POST['marca']);
                    $intTipo = strClean($_POST['tipo']);
                    $opcion="";
                    if($intConsecutivo == 0){
                        $opcion = 1;
                        $request = $this->model->insertData($strNombre,$this->arrOpciones[$intTipoOpcion]['tabla'],$intMarca,$intClase,$intTipo);
                    }else{
                        $opcion = 2;
                        $request = $this->model->updateData($intConsecutivo,$strNombre,$this->arrOpciones[$intTipoOpcion]['tabla'],$intMarca,$intClase,$intTipo);
                    }
                    if($request !== "existe" && $request > 0){
                        if($opcion == 1){
                            insertAuditoria("trans_auditoria","trans_funciones_id",$intTipoOpcion,"Crear",$request,$this->arrOpciones[$intTipoOpcion]['nombre'],"trans_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                        }else{
                            insertAuditoria("trans_auditoria","trans_funciones_id",$intTipoOpcion,"Editar",$intConsecutivo,$this->arrOpciones[$intTipoOpcion]['nombre'],"trans_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                        }
                    }else if($request =="existe"){
                        $arrResponse = ["status"=>false,"msg"=>"Este nombre ya existe, pruebe con otro."];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $intTipoOpcion = intval($_POST['opcion']);
                $request = $this->model->selectEdit($intId,$this->arrOpciones[$intTipoOpcion]['tabla'],$intTipoOpcion);
                if(!empty($request)){
                    $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos($this->arrOpciones[$intTipoOpcion]['tabla'],"id")];
                }else{
                    $arrResponse = ["status"=>false,"consecutivo"=>searchConsec($this->arrOpciones[$intTipoOpcion]['tabla'],"id")-1];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $intTipoOpcion = intval($_POST['opcion']);
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $intClase = strClean($_POST['clase']);
                $intMarca = strClean($_POST['marca']);
                $intTipo = strClean($_POST['tipo']);
                $intLinea = strClean($_POST['linea']);
                $request = $this->model->selectSearch($this->arrOpciones[$intTipoOpcion]['tabla'],$intTipoOpcion,$intPaginas,$intPaginaNow,$strBuscar,$intClase,$intMarca,$intTipo,$intLinea);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "tipos"=>$this->model->selectTipos(),
                    "clases"=>$this->model->selectClases(),
                    "marcas"=>$this->model->selectMarcas(),
                    "lineas"=>$this->model->selectLineas()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $estado = $_POST['estado'];
                $intTipoOpcion = intval($_POST['opcion']);
                $request = $this->model->updateStatus($id,$estado,$this->arrOpciones[$intTipoOpcion]['tabla']);
                if($request == 1){
                    insertAuditoria("trans_auditoria","trans_funciones_id",$intTipoOpcion,"Editar estado",$id,$this->arrOpciones[$intTipoOpcion]['nombre'],"trans_funciones");
                    $arrResponse = ["status"=>true];
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Error"];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
