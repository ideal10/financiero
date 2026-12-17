<?php
namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use Exception;


    class LiquidacionesSinRecaudoController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

        }

        public function liquidacionSinRecaudo(){
            
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/estado-comprobantes/liquidaciones-sin-recaudo/reporte"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
                "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/estado-comprobantes/comparacion"],
            ];

            $data['titulo_pagina'] = "Reporte liquidaciones sin recaudo";
            $data['tipo_pagina'] = "liquidaciones_sin_recaudo";
            $data['modulo'] = "CONTABILIDAD";
            $data['vue'] = 1;
            $data['js'] = "/Contabilidad/Herramientas/EstadoComprobantes/liquidaciones_sin_recaudo.js";
            $this->view->getView($this,"Contabilidad/Herramientas/EstadoComprobantes/liquidaciones-sin-recaudo",$data,true);
            
        }

        public function excelExportar(){

            $data['titulo_pagina'] = "Reporte liquidaciones sin recaudo";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] = "reporte_liquidaciones_sin_recaudo";
            $data['data'] = $_POST['data'];

            $this->view->getView($this, "Contabilidad/Herramientas/EstadoComprobantes/liquidaciones-sin-recaudo-excel", $data, true);

        }

        public function getReporte(){
            $data = json_decode(file_get_contents("php://input"),true);

            if(!empty($data)){
                try {
                    if(strClean($data['tipo_reporte']) != ''){
                        $infoReporte = $this->model->selectReporte($data);

                        $arrResponse = [
                            "status"=>true,
                            "reporte"=>$infoReporte
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Error, se debe seleccinar una opción"];
                    }

                } catch (Exception $e) {
                    $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo.","error"=>$e->getMessage()];
                }
            } else {
                $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
            }
    
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }

        
    }
?>
