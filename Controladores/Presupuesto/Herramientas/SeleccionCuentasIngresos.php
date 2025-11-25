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

    public function getCuentasAuxiliares() {
        if(!empty($_SESSION)) {
            $rubro = $_POST['rubro'];
            $codigoDependencia = $_POST['codigo_dependencia'];
            
            $requestCuentas = $this->model->getCuentasIngresosAuxiliaresByRubro($rubro, $codigoDependencia);
            $arrResponse = array("cuentas_auxiliares" => $requestCuentas);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function saveCuentasAuxiliares() {
        if(!empty($_SESSION)) {
            $rubro = $_POST['rubro'];
            $codigoDependencia = $_POST['codigo_dependencia'];
            $arrCuentasAuxiliares = json_decode($_POST['cuentas_auxiliares'], true);

            foreach ($arrCuentasAuxiliares as $cuenta) {
                $erroresCuentas = validator()->validate([
                    "nombre"=>"required|string; nombre",
                ],$cuenta)->getErrors();
            }

            if (!empty($erroresCuentas)) {
                error("Por favor, revise los campos", $erroresCuentas);
            }

            $this->model->eliminaAuxiliaresDeRubro($rubro, $codigoDependencia);

            $request = $this->model->insertCuentasAuxiliares($rubro, $codigoDependencia, $arrCuentasAuxiliares);

            $arrResponse = ["status" => true, "msg" => "Cuentas auxiliares guardadas con éxito"];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}