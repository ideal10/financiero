<?php
namespace App\Http\Controllers;

    class TesoImprimirLegalizacionesController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        /* Vistas */
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>false,"url"=>URL."/TesoImprimirLegalizaciones/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoImprimirLegalizaciones/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf')"],
                ];
                $data['titulo_pagina'] = "Legalizaciones";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "teso";
                $data['js'] = "teso_imprimir_legalizaciones.js";
                $this->view->getView($this,"teso-imprimir-legalizaciones-buscar",$data);
                
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdfBuscar(){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "LEGALIZACIONES DE COMISIÓN";
                $data['modulo'] = "TESORERIA";
                $data['nombre_archivo'] ="legalizacion_comision";
                $data['data'] = $_POST['data'];
                $this->view->getView($this,"teso-imprimir-legalizaciones-buscar-pdf",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Metodos
        public function getLegalizaciones() {
            if(!empty($_SESSION)){
                $params = [
                    "conseIni" => (int) $_POST["consec_ini"],
                    "conseFin" => (int) $_POST["consec_fin"],
                    "fechaIni" => strClean($_POST["fecha_ini"]),
                    "fechaFin" => strClean($_POST["fecha_fin"]),
                    "search" => replaceChar(strClean($_POST["search"])),

                ];

                $request = $this->model->getLegalizaciones($params);
                $arrResponse = [     
                    "data" => $request
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>
