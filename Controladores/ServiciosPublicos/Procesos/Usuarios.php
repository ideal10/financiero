<?php
class Usuarios extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(empty($_SESSION)){
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear(){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/usuarios/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/usuarios/crear"],
            ];
            $data['titulo_pagina'] = "Usuarios";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/usuarios.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/Usuarios/usuarios-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/usuarios/crear"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/usuarios/buscar"],
            ];
            $data['titulo_pagina'] = "Servicios";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/usuarios.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/Usuarios/usuarios-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/usuarios/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/usuarios/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
            ];
            $data['titulo_pagina'] = "Servicios";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $params;
            $data['js'] = "/ServiciosPublicos/Procesos/usuarios.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/Usuarios/usuarios-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getDataCrear() {
        if(!empty($_SESSION)) {
            $arrResponse = array(
                "codigo_usuario" => searchConsec('srvclientes', 'cod_usuario'),
                "estratos" => selectAllEstratos(),
                "clases" => selectAllClasesUso(),
                "barrios" => selectAllBarrios(),
                "rutas" => selectAllRutas(),
                "servicios" => $this->model->getAsignacionServicios(),
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataTercero() {
        if(!empty($_SESSION)) {
            $search = strClean($_POST['search']);
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = getAllTercerosPaginacion($search, $limitePagina, $paginaActual);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas+1);
            $arrResponse = array(
                "data" => $request["data"],
                "start_page"=>$paginaInicial,"limit_page"=>$limitePaginas,"total_pages"=>$totalPaginas
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}