<?php
    class TransCaracterizacionVehiculos extends Controllers{
        private $arrOpciones = [
            1=>["nombre"=>"Caracterizacion de vehiculo - tipo de servicio","tabla"=>"trans_caracterizacion_servicio"],
            2=>['nombre'=>"Caracterizacion de vehiculo - clase","tabla"=>"trans_caracterizacion_clase"],
            3=>['nombre'=>"Caracterizacion de vehiculo - tipo de combustible","tabla"=>"trans_caracterizacion_combustible"],
            4=>["nombre"=>"Caracterizacion de vehiculo - cilindraje","tabla"=>"trans_caracterizacion_cilindraje"],
            5=>["nombre"=>"Caracterizacion de vehiculo - publico","tabla"=>"trans_caracterizacion_publico"],
            6=>["nombre"=>"Caracterizacion de vehiculo - ocupantes","tabla"=>"trans_caracterizacion_ocupantes"],
            7=>["nombre"=>"Caracterizacion de vehiculo - capacidad","tabla"=>"trans_caracterizacion_capacidad"],
            8=>["nombre"=>"Caracterizacion de vehiculo - potencia HP","tabla"=>"trans_caracterizacion_potencia"],
            9=>["nombre"=>"Caracterizacion de vehiculo - marca","tabla"=>"trans_caracterizacion_marca"],
            10=>["nombre"=>"Caracterizacion de vehiculo - color","tabla"=>"trans_caracterizacion_color"],
            11=>["nombre"=>"Caracterizacion de vehiculo - linea","tabla"=>"trans_caracterizacion_linea"],
            12=>["nombre"=>"Caracterizacion de vehiculo - carroceria","tabla"=>"trans_caracterizacion_carroceria"],
        ];
        public function __construct(){
            session_start();
            parent::__construct();
        }
        //Vistas
        public function buscarServicio(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearServicio"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarServicio"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de servicio";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['tipo_opcion'] = 1;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-servicio-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function editarServicio($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/crearServicio"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarServicio"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscarServicio"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/buscar"],
                ];
                $data['titulo_pagina'] = "Caracterizacion de vehiculo - tipo de servicio";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['tipo_opcion'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-servicio-editar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearServicio(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                ];
                $data['titulo_pagina'] = "liquidación de trámites";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['js'] = "trans_liquidacion_tramite.js";
                $this->view->getView($this,"trans-liquidacion-tramite-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function menu(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "caracterización de vehículos";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Métodos
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['nombre'])){
                    $arrResponse = array("status"=>false,"msg"=>"El nombre no puede estar vacío");
                }else if(!empty($_POST['opcion']) && $_POST['opcion'] == 9 && (empty($_POST['tipo']) || empty($_POST['clase']))){
                    $arrResponse = array("status"=>false,"msg"=>"Debe seleccionar tipo y clase.");
                }else{
                    $strNombre = ucfirst(strtolower(strClean(replaceChar($_POST['nombre']))));
                    $intTipoOpcion = intval($_POST['opcion']);
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $intClase = strClean($_POST['clase']);
                    $intMarca = strClean($_POST['marca']);
                    $intTipo = strClean($_POST['tipo']);
                    $opcion="";
                    if($intConsecutivo == 0){
                        $opcion = 1;
                        $request = $this->model->insertData($strNombre,$this->arrOpciones[$intTipoOpcion]['tabla'],$intMarca,$intClase,$intTipo);
                    }else{
                        $opcion = 2;
                        $request = $this->model->updateData($intConsecutivo,$strNombre,$this->arrOpciones[$intTipoOpcion]['tabla'],$intMarca,$intClase,$intTipo);
                    }
                    if($request > 0){
                        if($opcion == 1){
                            insertAuditoria("trans_auditoria","trans_funciones_id",$intTipoOpcion,"Crear",$request,$this->arrOpciones[$intTipoOpcion]['nombre'],"trans_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            insertAuditoria("trans_auditoria","trans_funciones_id",$intTipoOpcion,"Editar",$intConsecutivo,$this->arrOpciones[$intTipoOpcion]['nombre'],"trans_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
                    }else if($request =="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"Este nombre ya existe, pruebe con otro.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $intTipoOpcion = intval($_POST['opcion']);
                $request = $this->model->selectEdit($intId,$this->arrOpciones[$intTipoOpcion]['tabla'],$intTipoOpcion);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos($this->arrOpciones[$intTipoOpcion]['tabla'],"id"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec($this->arrOpciones[$intTipoOpcion]['tabla'],"id")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $intTipoOpcion = intval($_POST['opcion']);
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $intClase = strClean($_POST['clase']);
                $intMarca = strClean($_POST['marca']);
                $intTipo = strClean($_POST['tipo']);
                $intLinea = strClean($_POST['linea']);
                $request = $this->model->selectSearch($this->arrOpciones[$intTipoOpcion]['tabla'],$intTipoOpcion,$intPaginas,$intPaginaNow,$strBuscar,$intClase,$intMarca,$intTipo,$intLinea);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $estado = $_POST['estado'];
                $intTipoOpcion = intval($_POST['opcion']);
                $request = $this->model->updateStatus($id,$estado,$this->arrOpciones[$intTipoOpcion]['tabla']);
                if($request == 1){
                    insertAuditoria("trans_auditoria","trans_funciones_id",$intTipoOpcion,"Editar estado",$id,$this->arrOpciones[$intTipoOpcion]['nombre'],"trans_funciones");
                    $arrResponse = array("status"=>true);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Error");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
