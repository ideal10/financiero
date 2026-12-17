<?php
namespace App\Http\Controllers\Tesoreria\Informes;

use App\Http\Controllers\Controller;
use Exception;


    class InformeIcaActividadController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:tesoreria/informes/informe-ica-actividad/reporte');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

        }

        public function informeIcaActividad(){
            
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/informes/informe-ica-actividad/reporte"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];

            $data['titulo_pagina'] = "Reporte Actividades ICA";
            $data['tipo_pagina'] = "informe_ica_actividad";
            $data['modulo'] = "TESORERIA";
            $data['vue'] = 1;
            $data['js'] = "/Tesoreria/Informes/informe_ica_actividad.js";
            $this->view->getView($this,"Tesoreria/Informes/informe-ica-actividad",$data,true);
            
        }

        public function excelExportar(){

            $data['titulo_pagina'] = "Reporte Actividad ICA";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] = "informe_ica_actividad";
            $data['data'] = $_POST['data'];

            $this->view->getView($this, "Tesoreria/Informes/informe-ica-actividad-excel", $data, true);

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
