<?php
namespace App\Http\Controllers\Informes\Tesoreria;

use App\Http\Controllers\Controller;
use Exception;


    class InformeCargueAdicController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:informes/tesoreria/informe-cargue-adic/reporte');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

        }

        public function InformeCargueAdic(){
            
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/informes/tesoreria/informe-cargue-adic/reporte"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];

            $data['titulo_pagina'] = "Planilla Cargue Adic";
            $data['tipo_pagina'] = "informe_cargue_adic";
            $data['modulo'] = "TESORERIA";
            $data['vue'] = 1;
            $data['js'] = "/Informes/Tesoreria/informe_cargue_adic.js";
            $this->view->getView($this,"Informes/Tesoreria/informe-cargue-adic",$data,true);
            
        }

        public function excelExportar(){

            $data['titulo_pagina'] = "Reporte Cargue Adic";
            $data['modulo'] = "Tesoreria";
            $data['nombre_archivo'] = "Plantilla_cargue_Adic - Municipios-ult";
            $data['data'] = $_POST['data'];

            $this->view->getView($this, "Informes/Tesoreria/informe-cargue-adic-excel", $data, true);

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
