<?php
class SeccionesPresupuestales extends Controllers{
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
                "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/secciones-presupuestales/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/secciones-presupuestales/crear"],
            ];
            $data['titulo_pagina'] = "Secciones presupuestales";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "para";
            $data['vue'] = true;
            $data['js'] = "/Parametrizacion/Presupuesto/secciones_presupuestales.js";
            $this->view->getView($this,"Parametrizacion/Presupuesto/SeccionesPresupuestales/secciones-presupuestales-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/secciones-presupuestales/crear"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/secciones-presupuestales/buscar"],
            ];
            $data['titulo_pagina'] = "Secciones presupuestales";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "para";
            $data['vue'] = true;
            $data['js'] = "/Parametrizacion/Presupuesto/secciones_presupuestales.js";
            $this->view->getView($this,"Parametrizacion/Presupuesto/SeccionesPresupuestales/secciones-presupuestales-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/secciones-presupuestales/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/presupuesto/secciones-presupuestales/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
            ];
            $data['titulo_pagina'] = "Secciones presupuestales";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "para";
            $data['vue'] = true;
            $data['consecutivo'] = $params;
            $data['js'] = "/Parametrizacion/Presupuesto/secciones_presupuestales.js";
            $this->view->getView($this,"Parametrizacion/Presupuesto/SeccionesPresupuestales/secciones-presupuestales-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function save() {
        if(!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);
    
            $errores = validator()->validate([
                "codigo"=>"required|string;codigo cuipo",
                "nombre"=>"required|string;nombre",
                "tipo_entidad"=>"required|string;tipo de entidad",
                "estado"=>"required|string;estado",
            ],$data)->getErrors();

            if(!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            if ($this->model->existeCodigoCuipo($data['codigo']) <> 0) {
                error("El código CUIPO ya esta en uso en una sección presupuestal");
            } 

            $data['nombre'] = replaceChar(strClean($data['nombre']));
            $requestId = $this->model->insertSeccionPresupuestal($data);
    
            if ($requestId < 0) {
                error("Ocurrió un error al guardar la información.");
            }

            $arrResponse = array("status"=>true,"msg"=>"La sección presupuestal se ha guardado correctamente.", "id" => $requestId);        
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataSearch() {
        if(!empty($_SESSION)) {
            $filtro = strClean($_POST['filtro_busqueda']);
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = $this->model->getAllSeccionesPresupuestales($filtro, $limitePagina, $paginaActual);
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

    public function getDataVer() {
        if(!empty($_SESSION)) {
            $id = $_POST['id'];

            $requestSeccion = $this->model->getSeccionPresupuestalById($id);

            $arrResponse = array("seccion" => $requestSeccion, "consecutivos" => getConsecutivos('pptouniejecu', 'id'));
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update() {
        if(!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);
    
            $errores = validator()->validate([
                "id"=>"required;id",
                "codigo"=>"required|string;codigo cuipo",
                "nombre"=>"required|string;nombre",
                "tipo_entidad"=>"required|string;tipo de entidad",
                "estado"=>"required|string;estado",
            ],$data)->getErrors();

            if(!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            if ($this->model->existeCodigoCuipo($data['codigo'], $data['id']) <> 0) {
                error("El código CUIPO ya esta en uso en una sección presupuestal");
            } 

            $data['nombre'] = replaceChar(strClean($data['nombre']));
            $requestId = $this->model->updateSeccionPresupuestal($data['id'], $data);
    
            if ($requestId < 0) {
                error("Ocurrió un error al guardar la información.");
            }

            $arrResponse = array("status"=>true,"msg"=>"La sección presupuestal se ha actualizado correctamente.");        
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}