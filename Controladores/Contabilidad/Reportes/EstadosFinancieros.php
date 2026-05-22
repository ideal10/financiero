<?php

    class EstadosFinancieros extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

        }

        public function menu(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/menu"],
                ];
                $data['titulo_pagina'] = "Estados financieros";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['js'] = "menu.js";
                $this->view->getView($this,"estados-financieros-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function situacionFinanciera(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){

                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/situacion-financiera"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/menu"],
                ];

                $data['titulo_pagina'] = "Estado de situación financiera";
                $data['tipo_pagina'] = "situacion_financiera";
                $data['vue'] = 1;
                $data['js'] = "/Contabilidad/Reportes/situacion_financiera.js";
                $this->view->getView($this,"Contabilidad/Reportes/estados-situacion-financiera",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function resultados(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){

                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/resultados"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/reportes/estados-financieros/menu"],
                ];

                $data['titulo_pagina'] = "Estado de resultados";
                $data['tipo_pagina'] = "resultados";
                $data['vue'] = 1;
                $data['js'] = "/Contabilidad/Reportes/situacion_financiera.js";
                $this->view->getView($this,"Contabilidad/Reportes/estados-resultados",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){
                $request = getAllCentroCostos();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }

        public function getReporte(){
            if(checkPermiso("r","contabilidad/reportes/estados-financieros/menu")){
                $data = json_decode(file_get_contents("php://input"),true);
        
                if(!empty($data)){
                    try {
    
                        $request = $this->model->selectDatos($data);
                        $arrResponse = ["status"=>true,"data"=>$request];
    
                    } catch (Exception $e) {
                        $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo.","error"=>$e->getMessage()];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }
    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        
    }
?>
