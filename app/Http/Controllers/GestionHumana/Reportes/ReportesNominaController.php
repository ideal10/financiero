<?php
namespace App\Http\Controllers\GestionHumana\Reportes;

use App\Http\Controllers\Controller;
use HelperVarios;
use LiquidacionModel;

    HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/LiquidacionModel");

    class ReportesNominaController extends Controller{
        private $liquidacion;

        public function __construct(){
            $this->liquidacion = new LiquidacionModel();

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:gestion-humana/reportes/reportes-nomina');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function index(){
            if(checkPermiso("r","gestion-humana/reportes/reportes-nomina")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/reportes/reportes-nomina"],
                ];
                $data['titulo_pagina'] = "Reporte de nómina";
                $data['js'] = "/GestionHumana/Reportes/reportes_nomina.js";
                $this->view->getView($this,"reporte-nomina",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(string $id = ''){
            if(checkPermiso("r","gestion-humana/reportes/reportes-nomina")){
                $intTipo = intval($_POST['tipo']);
                $intId = intval($id);

                $request = $this->liquidacion->selectLiquidacion($intId);
                $liquidacion = $this->liquidacion->ordenarLiquidacion($request);
                
                $data['liquidacion'] = $liquidacion;
                $data['modulo'] = "GESTIÓN HUMANA";
                if($intTipo == 1){
                    $data['titulo_pagina'] = "PAGO EMPLEADOS Y DESCUENTOS";
                    $data['nombre_archivo'] ="liquidacion_pago_empleados_descuentos_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"GestionHumana/Procesos/Nomina/Liquidacion/pagos-excel",$data,true);
                }else{
                    $data['titulo_pagina'] = "PLANILLA";
                    $data['nombre_archivo'] ="liquidacion_planilla_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"GestionHumana/Procesos/Nomina/Liquidacion/planilla-excel",$data,true);
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf(string $id = ''){
            if(checkPermiso("r","gestion-humana/reportes/reportes-nomina")){
                $intTipo = intval($_POST['tipo']);
                $intId = intval($id);

                $request = $this->liquidacion->selectLiquidacion($intId);
                $liquidacion = $this->liquidacion->ordenarLiquidacion($request);

                $data['liquidacion'] = $liquidacion;
                $data['modulo'] = "GESTIÓN HUMANA";

                if($intTipo == 1){
                    $data['titulo_pagina'] = "PAGO EMPLEADOS Y DESCUENTOS";
                    $data['nombre_archivo'] ="liquidacion_pago_empleados_descuentos_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"GestionHumana/Procesos/Nomina/Liquidacion/pagos-pdf",$data,true);
                }else{
                    $data['titulo_pagina'] = "PLANILLA";
                    $data['nombre_archivo'] ="liquidacion_planilla_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"GestionHumana/Procesos/Nomina/Liquidacion/planilla-pdf",$data,true);
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getBuscar(){
            if(checkPermiso("r","gestion-humana/reportes/reportes-nomina")){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $request = $this->model->selectLiquidaciones($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
