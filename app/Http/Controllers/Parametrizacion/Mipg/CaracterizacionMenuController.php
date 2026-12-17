<?php
namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Http\Controllers\Controller;

    class CaracterizacionMenuController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:parametrizacion/mipg/caracterizacion/menu');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function menu(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/menu"],
                ];
                $data['titulo_pagina'] = "Caracterización de cargos";
                $data['nombre_tipo_pagina'] ="Menú";
                $data['modulo'] = "hum";
                $data['js'] = "menu.js";
                $this->view->getView($this,"/Parametrizacion/Mipg/Caracterizacion/caracterizacion-menu",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
