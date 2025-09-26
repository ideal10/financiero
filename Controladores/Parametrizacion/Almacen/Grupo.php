<?php
    class Grupo extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        //VISTAS
     
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/grupo-inventario/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/InveGrupo/crear"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/parametrizacion/almacen/grupo-inventario/buscar/"],
                ];
                $data['titulo_pagina'] = "Grupos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Almacen/grupo.js";
                $this->view->getView($this,"Parametrizacion/Almacen/Grupo/grupo-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/grupo-inventario/crear/"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/grupo-inventario/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/parametrizacion/almacen/grupo-inventario/buscar/"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/grupo-inventario/buscar/"],
                ];
                $data['titulo_pagina'] = "Grupos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['consecutivo'] = $params;
                $data['js'] = "/Parametrizacion/Almacen/grupo.js";
                $this->view->getView($this,"Parametrizacion/Almacen/Grupo/grupo-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/grupo-inventario/crear/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/parametrizacion/almacen/grupo-inventario/buscar/"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Grupos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Almacen/grupo.js";
                $this->view->getView($this,"Parametrizacion/Almacen/Grupo/grupo-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //MÉTODOS

        public function getInitialData() {
            if(!empty($_SESSION)){
                $codigo = searchConsec('alm_grupo', 'codigo');
                $codigo = $codigo == 1 ? 1000 : $codigo;
                $arrResponse = array(
                    "codigo" => $codigo,
                    "conceptos_entrada" => $this->model->selectAllConceptosContables(5, "AE"),
                    "conceptos_salida" => $this->model->selectAllConceptosContables(5, "AT"),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getEdit() {
            if(!empty($_SESSION)){
                if ($_POST) {
                    $id = $_POST["id"];
                    $request = $this->model->selectGrupoEdit($id);

                    if (!empty($request)) {
                        $arrResponse = array(
                            "status" => true,
                            "data" => $request,
                            "consecutivos" => getConsecutivos('alm_grupo', 'id')
                        );
                    } else {
                        $arrResponse = array("status"=>false,"msg"=>"Información no encontrada");
                    }
                    
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getSearch() {
            if(!empty($_SESSION)){
                $arrResponse = array(
                   "arr_data" => $this->model->selectAllGrupo(),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function saveGrupo() {
            if(!empty($_SESSION)){
                if($_POST){
                    $params = [
                        "codigo" => (int) $_POST["codigo"],
                        "nombre" => strClean(replaceChar($_POST["nombre"])),
                        "concepto_entrada" => $_POST["concepto_entrada"],
                        "concepto_salida" => $_POST["concepto_salida"],
                    ];

                    $request = $this->model->insertGrupo($params);

                    if ($request > 0) {
                        $arrResponse = array("status"=>true,"msg"=>"Proceso guardado con exito","id"=>$request);
                    } else {
                        $arrResponse = array("status"=>false,"msg"=>"Ocurrio un error al guardar");
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function updateGrupo() {
            if(!empty($_SESSION)){
                if($_POST){
                    $params = [
                        "id" => (int) $_POST["id"],
                        "codigo" => (int) $_POST["codigo"],
                        "nombre" => strClean(replaceChar($_POST["nombre"])),
                        "concepto_entrada" => $_POST["concepto_entrada"],
                        "concepto_salida" => $_POST["concepto_salida"]
                    ];

                    $request = $this->model->updateGrupo($params);

                    if ($request) {
                        $arrResponse = array("status"=>true,"msg"=>"Proceso actualizado con exito");
                    } else {
                        $arrResponse = array("status"=>false,"msg"=>"Ocurrio un error al actualizar");
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function deleteGrupo() {
            if(!empty($_SESSION)){
                if($_POST){
                    $id = (int) $_POST["id"];
                    $grupo = (int) $_POST["grupo"];

                    if ($this->model->existGrupo($grupo) == false) {
                        if ($this->model->deleteGrupo($id) == "ok") {
                            $arrResponse = array("status"=>true,"msg"=>"Grupo ha sido eliminado");
                        } else {
                            $arrResponse = array("status"=>false,"msg"=>"Ocurrio un error al eliminar");
                        }
                    } else {
                        $arrResponse = array("status"=>false,"msg"=>"Ya existen articulos creados con este grupo");    
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }

?>
