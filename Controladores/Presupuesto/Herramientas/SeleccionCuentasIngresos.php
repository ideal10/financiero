<?php
class SeleccionCuentasIngresos extends Controllers{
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
    public function buscar(){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/presu-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/herramientas/seleccion-cuentas-ingresos/buscar"],
            ];
            $data['titulo_pagina'] = "Catalogo de cuentas de ingresos para uso de la entidad";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "presu";
            $data['vue'] = true;
            $data['js'] = "/Presupuesto/Herramientas/seleccion_cuentas_ingresos.js";
            $this->view->getView($this,"Presupuesto/Herramientas/SeleccionCuentasIngresos/seleccion-cuentas-ingresos-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getDataInitial() {
        if(!empty($_SESSION)) {
            $arrResponse = array("dependencias" => getAllDependencias());
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataCuentas() {
        if(!empty($_SESSION)) {
            $filtro = strClean($_POST['filtro_busqueda']);
            $codigoDependencia = $_POST['codigo_dependencia'];
           
            $request = $this->model->getCuentasIngresos($codigoDependencia, $filtro);

            $arrResponse = array("cuentas" => $request);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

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
}