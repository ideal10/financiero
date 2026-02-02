<?php
    class RegistroPresupuestal extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function crearNomina(){
            if(checkPermiso("w", "ccp-rpbasico")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/registro-presupuestal/nomina"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/presupuesto/procesos/registro-presupuestal/menu"]
                ];
                $data['titulo_pagina'] = "Registro presupuestal de nómina";
                $data['nombre_tipo_pagina'] = "crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "/Presupuesto/Procesos/registro_presupuestal_nomina.js";
                $this->view->getView($this,"Presupuesto/Procesos/RegistroPresupuestal/registro-presupuestal-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function menu(){
            if(checkPermiso("r","ccp-rpbasico")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/registro-presupuestal/menu"],
                ];
                $data['titulo_pagina'] = "Registro presupuestal";
                $data['nombre_tipo_pagina'] ="Menú";
                $data['js'] = "menu.js";
                $this->view->getView($this,"Presupuesto/Procesos/RegistroPresupuestal/registro-presupuestal-menu",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getBuscar(){
            if(checkPermiso("r","ccp-rpbasico")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $strFecha = strClean($_POST['fecha']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                
                if($strTipoBusqueda == "cdps_nomina"){
                    $request = HelperPaginacion::cdpsNomina($intPaginas,$intPaginaNow,$strBuscar,$strFecha);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>