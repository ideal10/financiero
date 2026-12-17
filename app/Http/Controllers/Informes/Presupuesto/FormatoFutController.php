<?php
namespace App\Http\Controllers\Informes\Presupuesto;

use App\Http\Controllers\Controller;
use HelperVarios;

    class FormatoFutController extends Controller{
        private $data;

        public function __construct(){
            $this->data = json_decode(file_get_contents("php://input"),true);
            
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:informes/presupuesto/fut/formato-05');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function formato5(){
            if(checkPermiso("r","informes/presupuesto/fut/formato-05")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/informes/presupuesto/fut/formato-05"],
                    "csv" => ["mostrar"=>true,"funcion"=>"exportar('csv')"],
                ];
                $data['titulo_pagina'] = "Formato FUT 05";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Informes/Presupuesto/formato_fut_05.js";
                $this->view->getView($this,"Informes/Presupuesto/formato-fut-05",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","informes/presupuesto/fut/formato-05")){
                echo json_encode([
                    "secciones"=>getBases(),
                ],JSON_UNESCAPED_UNICODE);
            }
        }

        public function exportarFormato5(){
            if(checkPermiso("r","informes/presupuesto/fut/formato-05")){
                $this->data = json_decode($_POST["data"],true);
                $arrFecha = explode("-",$this->data["fecha_final"]);
                $strFecha = $arrFecha[0].$arrFecha[1];
                $request = $this->model->selectRp($this->data)["detalle"];

                foreach($request as &$req){
                    $req["nombre_rubro"] = str_replace([",",";"]," ",$req["nombre_rubro"]);
                    $req["nombre_fuente"] = str_replace([",",";"]," ",$req["nombre_fuente"]);
                    $req["nombre_tercero"] = str_replace([",",";"]," ",$req["nombre_tercero"]);
                    $req["objeto"] = str_replace([",",";",'"']," ",$req["objeto"]);
                    $req["contrato"] = str_replace([",",";"]," ",$req["contrato"]);
                }

                HelperVarios::exportarCsv([
                    "columnas"=>[
                        "rp",
                        "rubro",
                        "nombre_rubro",
                        "nombre_fuente",
                        "fecha",
                        "valor",
                        "cdp",
                        "contrato",
                        "objeto",
                        "nombre_tercero",
                        "tercero"
                    ],
                    "datos"=>$request,
                    "nombre"=>"FORMATO_{$strFecha}_F05A_CDM",
                    "codificar_a"=>"ISO-8859-1"
                ]);

            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getFormato05(){
            if(checkPermiso("r","informes/presupuesto/fut/formato-05")){
                $request = $this->model->selectRp($this->data);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
