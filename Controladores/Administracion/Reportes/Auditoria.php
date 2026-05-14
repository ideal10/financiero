<?php
    class Auditoria extends Controllers{
        public function __construct()
        {
            session_start();
            parent::__construct();
            if (empty($_SESSION)) {
                header("location: " . URL);
                die();
            }
        }

        public function auditoria(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/administracion/reportes/auditoria"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                ];
                $data['titulo_pagina'] = "Reporte Auditoria";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Administracion/Reportes/auditoria.js";
                $this->view->getView($this, "Administracion/Reportes/Auditoria", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function pdf(){
            if($_POST){
                
                $data['titulo_pagina'] = "REPORTE AUDITORIA";
                $data['modulo'] = "ADMINISTRACION";
                $data['nombre_archivo'] ="reporte_auditoria_".rand()*1000;
                $data['data'] = $this->model->reporteAuditoriaPDF($_POST);
                $this->view->getView($this,"AuditoriaPdf",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if($_POST){
                $data['titulo_pagina'] = "REPORTE AUDITORIA";
                $data['modulo'] = "ADMINISTRACION";
                $data['nombre_archivo'] ="reporte_auditoria_".rand()*1000;
                $this->view->getView($this,"AuditoriaExcel",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }                              
        


        public function getReporteAuditoria(){
            if(checkPermiso("r","administracion/reportes/auditoria")){
                $intPaginas=$_POST['paginas'];
                $intPaginaNow=$_POST['pagina'];
                $strBuscar=$_POST['buscar'];
                $strTipo=$_POST['tipo'];
                $modulo=$_POST['modulo'];
                $strFechaInicial =$_POST['fecha_inicial'];
                $strFechaFinal=$_POST['fecha_final'];
                $accion=$_POST['accion'];
                $usuario=$_POST['usuario'];
                $Filtros= [
                    "fecha_inicial" => $strFechaInicial,
                    "fecha_final" => $strFechaFinal,
                    "modulo" => $modulo,
                    "accion" => $accion,
                    "usuario" => $usuario
                ];

                $request = $this->model->reporteAuditoria($intPaginas,$intPaginaNow,$strBuscar, $Filtros); 
                
                if(!empty($request)){
                    $arrResponse = array (
                        "status" => true,
                        "data" =>$request
                    );
                
                }else{
                    $arrResponse = array (
                    "status" => false,
                    "msg"=> "No se encontro la información"
                    );
                }   

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
              
            }
            die();

        }

        public function getModulos(){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
               
                $request = $this->model->getModulos(); 
                
                $arrResponse = array (
                    "status" => true,
                    "data" =>$request
                );
                
                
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


        
    }
?>
