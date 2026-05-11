<?php
    class auditoria extends Controllers{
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
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/tesoreria/traslados/auditoria"],
                ];
                $data['titulo_pagina'] = "Reporte Auditoria";
                $data['nombre_tipo_pagina'] = "auditoria";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Traslados/auditoria.js";
                $this->view->getView($this, "Tesoreria/Traslados/auditoria", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }
        


        public function getreporteauditoria(){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
                $intPaginas=$_POST['paginas'];
                $intPaginaNow=$_POST['pagina'];
                $strBuscar=$_POST['buscar'];
                $strTipo=$_POST['tipo'];
                $modulo=$_POST['modulo'];
                $strFechaInicial =$_POST['fechainicial'];
                $strFechaFinal=$_POST['fechafinal'];
                $accion=$_POST['accion'];
                $usuario=$_POST['usuario'];
                $rol=$_POST['rol'];
                $Filtros= [
                    "fechainicial" => $strFechaInicial,
                    "fechafinal" => $strFechaFinal,
                    "modulo" => $modulo,
                    "accion" => $accion,
                    "usuario" => $usuario,
                    "rol" => $rol
                ];

                $request = $this->model->reporteauditoria($intPaginas,$intPaginaNow,$strBuscar, $Filtros); 
                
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

        public function getUsuarios(){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
               
                $request = $this->model->getUsuarios(); 
                $arrResponse = array (
                    "status" => true,
                    "data" =>$request
                );
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();

        }

        public function getRoles(){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
               
                $request = $this->model->getRoles(); 
                $arrResponse = array (
                    "status" => true,
                    "data" =>$request
                );
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getAcciones(){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
               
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
