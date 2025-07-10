<?php
    class Articulo extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        /* Vistas */
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/articulo/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/Aalmacen/recursos/articulo/crear/"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/almacen/recursos/articulo/buscar/"],
                ];
                $data['titulo_pagina'] = "Articulos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Recursos/articulo.js";
                $this->view->getView($this,"Almacen/Recursos/Articulo/articulo-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){  
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/Aalmacen/recursos/articulo/crear/"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/articulo/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/almacen/recursos/articulo/buscar/"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/articulo/buscar/"],
                ];
                $data['titulo_pagina'] = "Articulos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "inve";
                $data['consecutivo'] = $params;
                $data['js'] = "/Almacen/Recursos/articulo.js";
                $this->view->getView($this,"Almacen/Recursos/Articulo/articulo-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/Aalmacen/recursos/articulo/crear/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/almacen/recursos/articulo/buscar/"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Articulos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Recursos/articulo.js";
                $this->view->getView($this,"Almacen/Recursos/Articulo/articulo-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Metodos
        public function getInitialData() {
            if(!empty($_SESSION)){
                $arrResponse = array(     
                    "arr_grupo" => $this->model->selectAllGrupo(),
                    "arr_unidad" => $this->model->selectAllUnidad(),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getCpc() {
            if(!empty($_SESSION)) {
                if($_POST) {
                    $txt_search = $_POST["txt_search"];
                    $limitePagina = $_POST["limite_pagina"];
                    $paginaActual = $_POST["pagina_actual"];
                    $request = $this->model->selectAllCpc($txt_search, $limitePagina, $paginaActual);
                    $total_paginas = $request['total'];
                    $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
                    if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                        $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                    }
                    $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
                    $arrResponse = array(
                        "data" => $request["data"],
                        "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
                    );
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
        }

        public function getCodigo() {
            if(!empty($_SESSION)) {
                if($_POST) {
                    $grupo = (int) $_POST["grupo"];
                    $arrResponse = array(     
                        "codigo_articulo" => $this->model->selectCodArticulo($grupo), 
                    );

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function saveArticulo() {
            if(!empty($_SESSION)){
                if ($_POST) {
                    $params = [
                        "grupo" =>  (int) $_POST["grupo"],
                        "cod_art" => (int) $_POST["cod_articulo"],
                        "nombre" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["nombre"])))),
                        "unidad_id" => (int) $_POST["unidad"],
                        "cpc" => strClean(replaceChar($_POST["cpc"]))
                    ];
                   
                    $request = $this->model->insertArticulo($params);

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

        public function getView() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $id = (int) $_POST["id"];
                    $request = $this->model->selectArticuloView($id);

                    if (!empty($request)) {
                        $arrResponse = array(     
                            "status" => true,
                            "arr_data" => $this->model->selectArticuloView($id),
                            "consecutivos" => getConsecutivos('alm_articulo', 'id')
                        );
                    } else {
                        $arrResponse = array(
                            "status" => false,
                            "msg" => "Información no encontrada"
                        );
                    }
                    
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function updateArticulo() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $params = [
                        "id" => $_POST["id"],
                        "nombre" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["nombre"])))),
                        "unidad_id" => (int) $_POST["unidad"],
                        "cpc" => strClean(replaceChar($_POST["cpc"]))
                    ];

                    $request = $this->model->updateArticulo($params);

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

        public function getSearch() {
            if(!empty($_SESSION)){
                $request = $this->model->selectAllGrupo();
                $arrResponse = array(
                    "arr_grupos" => $request
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getArticulos() {
            if(!empty($_SESSION)) {
                $data = [
                    "searchCodigo" => (int) $_POST["search_codigo"],
                    "searchNombre" => strClean(replaceChar($_POST["search_nombre"])),
                    "searchGrupo" => (int) $_POST["search_grupo"],
                    "limitePagina" => $_POST["limite_pagina"],
                    "paginaActual" => $_POST["pagina_actual"]
                ];

                $request = $this->model->selectAllArticulos($data);
                $totalPaginas = $request["total"];
                $paginaInicial = max(1, $data["paginaActual"] - floor(CANT_BTNS / 2));
                if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                    $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
                }
                $limitePagina = min($paginaInicial + CANT_BTNS, $totalPaginas+1);

                $arrResponse = array(
                    "data" => $request["data"],
                    "start_page"=>$paginaInicial,"limit_page"=>$limitePagina,"total_pages"=>$totalPaginas
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>
