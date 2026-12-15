<?php
    class EgresoCajaMenor extends Controllers{
        public function __construct()
        {
            session_start();
            parent::__construct();
            if (empty($_SESSION)) {
                header("location: " . URL);
                die();
            }
        }

        public function buscar(){
            if(true){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true, "evento" => "@click", "funcion"=>"abrirModalCrear()"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/tesoreria/pagos/egreso-caja-menor/buscar"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/teso-gestioncajamenor"],
                   
                ];
                $data['titulo_pagina'] = "Egresos Caja Menor";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Pagos/egreso_caja_menor.js";
                $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/egreso-caja-menor", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }




    }
?>