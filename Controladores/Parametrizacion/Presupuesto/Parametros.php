<?php
    class Parametros extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function menu(){
            if(checkPermiso("r",'parametrizacion/presupuesto/parametros/menu')){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/parametros/menu"],
                ];
                $data['titulo_pagina'] = "Parámetros";
                $data['nombre_tipo_pagina'] = "menú";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/parametros.js";
                $this->view->getView($this,"Parametrizacion/Presupuesto/Parametros/parametros-menu",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function rubro(){
            if(checkPermiso("r",'parametrizacion/presupuesto/parametros/menu')){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w") || checkPermiso("u"),"funcion"=>"save()"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/parametros/rubro"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/parametros/menu"],
                ];
                $data['titulo_pagina'] = "Parámetros";
                $data['nombre_tipo_pagina'] = "visualización de rubro";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Parametrizacion/Presupuesto/parametros.js";
                $this->view->getView($this,"Parametrizacion/Presupuesto/Parametros/parametros-rubro",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("w",'parametrizacion/presupuesto/parametros/menu') || checkPermiso("u",'parametrizacion/presupuesto/parametros/menu')){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    $request = $this->model->updateDatos($arrData);
                    if($request > 0){
                        if($opcion == 1){
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.");
                        }else{
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.");
                    }
                    
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("pptoseccion_presupuestal","id"),
                            "secciones"=>$this->model->selectSecciones(),
                            "entidades"=>$this->model->selectAesgpriet()
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("pptoseccion_presupuestal ","id")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r")){
                $arrResponse = array(
                    "funcionamiento"=>$this->model->selectDatos('funcionamiento'),
                    "inversion"=>$this->model->selectDatos('inversion')
                );

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $intVigencia = strClean($_POST['vigencia']);
                $strSeccion = strClean($_POST['seccion']);
                $strNombre = strClean($_POST['buscar']);
                $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSeccion,$intVigencia,$strNombre);

                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
