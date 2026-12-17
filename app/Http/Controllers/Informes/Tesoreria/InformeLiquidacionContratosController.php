<?php
namespace App\Http\Controllers\Informes\Tesoreria;

use App\Http\Controllers\Controller;
use Exception;


    class InformeLiquidacionContratosController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:informes/tesoreria/informe-liquidacion-contratos/reporte');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

        }

        public function InformeLiquidacionContratos(){
            
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/informes/tesoreria/informe-liquidacion-contratos/reporte"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];

            $data['titulo_pagina'] = "Planilla Liquidación de Contratos";
            $data['tipo_pagina'] = "informe_liquidacion_contratos";
            $data['modulo'] = "INFORMES";
            $data['vue'] = 1;
            $data['js'] = "/Informes/Tesoreria/informe_liquidacion_contratos.js";
            $this->view->getView($this,"Informes/Tesoreria/informe-liquidacion-contratos",$data,true);
            
        }

        public function excelExportar(){

            $data['titulo_pagina'] = "Reporte Liquidación de contratos";
            $data['modulo'] = "Informes";
            $data['nombre_archivo'] = "Plantilla de cargue Liquidaciones - Municipios";
            $data['data'] = $_POST['data'];
            $this->view->getView($this, "Informes/Tesoreria/informe-liquidacion-contratos-excel", $data, true);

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
