<?php
namespace App\Http\Controllers\Administracion\Reportes;

use App\Http\Controllers\Controller;

    class AuditoriaController extends Controller{
        public function __construct()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:administracion/reportes/auditoria');
            if (empty($_SESSION)) {
                header("location: " . URL);
                die();
            }
        }

        public function index(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/administracion/reportes/auditoria"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData()"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportPdf()"],
                ];
                $data['titulo_pagina'] = "Reporte Auditoria";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Administracion/Reportes/auditoria.js";
                $this->view->getView($this, "Administracion/Reportes/auditoria-reporte", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function pdf(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
                $data['titulo_pagina'] = "REPORTE AUDITORIA";
                $data['modulo'] = "ADMINISTRACION";
                $data['nombre_archivo'] ="reporte_auditoria_".random_int(0, mt_getrandmax())*1000;

                $this->view->getView($this,"auditoria-pdf",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
                $data['titulo_pagina'] = "REPORTE AUDITORIA";
                $data['modulo'] = "ADMINISTRACION";
                $data['nombre_archivo'] ="reporte_auditoria_".random_int(0, mt_getrandmax())*1000;
                $this->view->getView($this,"auditoria-excel",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }                              
        


        public function getReporteAuditoria(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
                $intPaginas = $_POST['paginas'];
                $intPaginaNow = $_POST['pagina'];
                $strBuscar = $_POST['buscar'];
                $strTipo = $_POST['tipo'];
                $modulo = $_POST['modulo'];
                $strFechaInicial = $_POST['fecha_inicial'];
                $strFechaFinal = $_POST['fecha_final'];
                //$accion = $_POST['accion'];
                $funcion = $_POST['funcion'];
                $usuario = $_POST['usuario'];
                $consecutivo = $_POST['consecutivo'];
                $Filtros= [
                    "fecha_inicial" => $strFechaInicial,
                    "fecha_final" => $strFechaFinal,
                    "modulo" => $modulo,
                    //"accion" => $accion,
                    "funcion" => $funcion,
                    "usuario" => $usuario,
                    "consecutivo" => $consecutivo
                ];

                $request = $this->model->reporteAuditoria($intPaginas,$intPaginaNow,$strBuscar, $Filtros); 
                
                if(!empty($request)){
                    $arrResponse =  [
                        "status" => true,
                        "data" =>$request
                    ];
                
                }else{
                    $arrResponse =  [
                    "status" => false,
                    "msg"=> "No se encontro la información"
                    ];
                }   

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            
            }
            die();

        }

        public function getDetalle($id){
            if(checkPermiso("r","administracion/reportes/auditoria")){
                $id = intval($id);
                $request = $this->model->selectDetalle($id);
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }

            die();
        }

        public function getModulos(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
            
                $request = $this->model->getModulos(); 
                
                $arrResponse =  [
                    "status" => true,
                    "data" =>$request
                ];
                
                
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getAcciones(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
            
                $request = $this->model->getAcciones(); 
                
                echo json_encode([
                    'status'=>true, 
                    'data'=>$request
                ]);
            }
            die();
        }

        public function getFunciones(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
                $modulo = $_POST['modulo'];
                $request = $this->model->getFunciones($modulo); 
                
                echo json_encode([
                    'status'=>true, 
                    'data'=>$request
                ]);
            }
            die();
        }


        
    }
?>
