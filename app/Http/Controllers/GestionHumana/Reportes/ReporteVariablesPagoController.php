<?php
namespace App\Http\Controllers\GestionHumana\Reportes;

use App\Http\Controllers\Controller;
use Exception;


    class ReporteVariablesPagoController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:gestion-humana/reportes/reporte-variables-pago/reporte');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

        }

        public function ReporteVariablesPago(){
            
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/estado-comprobantes/estado-acuerdo-predial/reporte"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];

            $data['titulo_pagina'] = "Reporte por Variables de Pago";
            $data['tipo_pagina'] = "reporte_funcionario_variables_pago";
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Reportes/reporte_variables_pago.js";
            $this->view->getView($this,"GestionHumana/Reportes/reporte-variables-pagos",$data,true);
            
        }

        public function excelExportar(){

            $data['titulo_pagina'] = "Reporte por variables de pago";
            $data['nombre_archivo'] = "reporte_variables_pago";
            $data['data'] = $_POST['data'];

            $this->view->getView($this, "GestionHumana/Reportes/reporte-variables-pagos-excel", $data, true);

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
