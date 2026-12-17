<?php
namespace App\Http\Controllers\GestionHumana\Procesos\Contratos;

use App\Http\Controllers\Controller;

    class ContratosMenuController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:gestion-humana/procesos/contratos/menu');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        public function menu(){
            if(checkPermiso("r","gestion-humana/procesos/contratos/menu")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/menu"],
                ];
                $data['titulo_pagina'] = "Contratos laborales";
                $data['nombre_tipo_pagina'] ="Menú";
                $data['js'] = "menu.js";
                $this->view->getView($this,"contratos-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
