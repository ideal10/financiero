<?php
    class Principal extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        public function inicio(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['publicaciones'] = $this->model->selectPublicaciones();
                $data['tareas'] = $this->model->selectTareas();
                $data['js'] = "inicio.js";
                $this->view->getView($this,"inicio",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function contabilidad(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                ];
                $data['modulo'] = "cont";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"contabilidad",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function contratacion(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contra-principal"],
                ];
                $data['modulo'] = "contra";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"contratacion",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function gestionHumana(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                ];
                $data['modulo'] = "hum";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"gestion-humana",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function planeacion(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/plan-principal"],
                ];
                $data['modulo'] = "plan";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"planeacion",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function presupuesto(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                ];
                $data['modulo'] = "ccpet";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"presupuesto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function mipg(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/meci-principal"],
                ];
                $data['modulo'] = "meci";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"mipg",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function tesoreria(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                ];
                $data['modulo'] = "teso";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"tesoreria",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function activosFijos(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/acti-principal"],
                ];
                $data['modulo'] = "acti";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"activos-fijos",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function almacen(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                ];
                $data['modulo'] = "inve";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"almacen",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function parametrizacion(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                ];
                $data['modulo'] = "para";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"parametrizacion",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function administracion(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/adm-principal"],
                ];
                $data['modulo'] = "adm";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"administracion",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function informes(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/info-principal"],
                ];
                $data['modulo'] = "info";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"informes",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function serviciosPublicos(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                ];
                $data['modulo'] = "serv";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"servicios-publicos",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function transporte(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                ];
                $data['modulo'] = "trans";
                $data['js'] = "modulo.js";
                $this->view->getView($this,"transporte",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
