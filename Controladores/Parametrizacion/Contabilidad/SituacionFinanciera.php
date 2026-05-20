<?php
    class SituacionFinanciera extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function situacionFinanciera(){
            if(!empty($_SESSION)){

                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"guardar()"],
                ];

                $data['titulo_pagina'] = "Configuración de cuentas estado de situación financiera";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Contabilidad/situacion_financiera.js";
                $this->view->getView($this,"Parametrizacion/Contabilidad/situacion-financiera",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            $data = json_decode(file_get_contents("php://input"),true);

            if(!empty($data)){
                try {
                    $this->model->beginTransaction();

                    $this->model->insertDatos($data);
                    $arrResponse = ["status"=>true,"msg"=>"Datos guardados"];

                    $this->model->commit();
                } catch (Exception $e) {
                    $this->model->rollback();
                    $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo.","error"=>$e->getMessage()];
                }
            }else{
                $arrResponse = ["status"=>false,"msg"=>"No ha marcado ninguna cuenta"];
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }

        public function getCuentas(){
            $request = $this->model->selectCuentas();
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
        }
    }
?>
