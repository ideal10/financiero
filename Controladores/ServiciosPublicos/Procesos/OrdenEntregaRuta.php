<?php
class OrdenEntregaRuta extends Controllers{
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
                "buscar" => ["mostrar"=>false,"url"=>URL."/servicios-publicos/procesos/usuarios/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/orden-entrega-ruta/crear"],
            ];
            $data['titulo_pagina'] = "Orden de entrega ruta";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/orden_entrega_ruta.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/OrdenEntregaRuta/orden-entrega-ruta-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar() {
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "USUARIOS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] ="listado_usuarios";
            $data['data'] = [
                "data_usuarios" => $_POST['data_usuarios']
            ];
            
            $this->view->getView($this,"ServiciosPublicos/Procesos/Usuarios/usuarios-excel-buscar",$data,true);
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
                "rutas" => selectAllRutas(),
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getUsuariosRuta() {
        if(!empty($_SESSION)) {

            $rutaId = $_POST['ruta_id'];
            $arrResponse = array(
                "listado_usuarios" => $this->model->getUsuariosPorRuta($rutaId),
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}