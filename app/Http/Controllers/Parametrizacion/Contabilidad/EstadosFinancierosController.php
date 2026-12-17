<?php
namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Http\Controllers\Controller;
use Exception;

    class EstadosFinancierosController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:parametrizacion/contabilidad/estados-financieros/menu');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function menu(){
            if(checkPermiso("r","parametrizacion/contabilidad/estados-financieros/menu")){

                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/contabilidad/estados-financieros/menu"],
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
            if(checkPermiso("r","parametrizacion/contabilidad/estados-financieros/menu")){

                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w","parametrizacion/contabilidad/estados-financieros/menu"),"funcion"=>"guardar()"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/contabilidad/estados-financieros/situacion-financiera"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/contabilidad/estados-financieros/menu"],
                ];

                $data['titulo_pagina'] = "Configuración de cuentas estado de situación financiera";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Contabilidad/situacion_financiera.js";
                $this->view->getView($this,"Parametrizacion/Contabilidad/estados-situacion-financiera",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function resultados(){
            if(checkPermiso("r","parametrizacion/contabilidad/estados-financieros/menu")){

                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w","parametrizacion/contabilidad/estados-financieros/menu"),"funcion"=>"guardar()"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/contabilidad/estados-financieros/resultados"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/contabilidad/estados-financieros/menu"],
                ];

                $data['titulo_pagina'] = "Configuración de cuentas estado de resultados";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Contabilidad/situacion_financiera.js";
                $this->view->getView($this,"Parametrizacion/Contabilidad/estados-resultados",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("w","parametrizacion/contabilidad/estados-financieros/menu")){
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
        }

        public function getCuentas($tipoReporte){
            if(checkPermiso("r","parametrizacion/contabilidad/estados-financieros/menu")){
                $tipoReporte = intval($tipoReporte);
                $request = $this->model->selectDatos($tipoReporte);
    
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }
    }
?>
