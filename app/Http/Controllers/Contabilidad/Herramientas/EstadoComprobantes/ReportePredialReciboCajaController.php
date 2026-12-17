<?php
namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use Exception;


    class ReportePredialReciboCajaController extends Controller{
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

        public function reportePredialReciboCaja(){
            
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/informes/informe-ica-actividad/reporte"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];

            $data['titulo_pagina'] = "Reporte Liquidaciones de predial pagas sin recibo de caja";
            $data['tipo_pagina'] = "reporte-predial-recibo-caja";
            $data['modulo'] = "CONTABILIDAD";
            $data['vue'] = 1;
            $data['js'] = "/Contabilidad/Herramientas/EstadoComprobantes/reporte_predial_recibo_caja.js";
            $this->view->getView($this,"Contabilidad/Herramientas/EstadoComprobantes/reporte-predial-recibo-caja",$data,true);
            
        }

        public function excelExportar(){

            $data['titulo_pagina'] = "Reporte Liquidaciones de predial pagas sin recibo de caja";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] = "reporte_predial_recibo_caja";
            $data['data'] = $_POST['data'];

            $this->view->getView($this, "Contabilidad/Herramientas/EstadoComprobantes/reporte-predial-recibo-caja-excel", $data, true);

        }

        public function getReporte(){
            $data = json_decode(file_get_contents("php://input"),true);

            if(!empty($data)){
                try {
                    $infoReporte = $this->model->selectReporte($data);

                    $arrResponse = [
                        "status"=>true,
                        "reporte"=>$infoReporte
                    ];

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
