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
                "guardar" => ["mostrar"=>false,"funcion"=>"save()"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/presu-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/herramientas/seleccion-cuentas-ingresos/buscar"],
                "excel" => ["mostrar"=>true,"funcion"=>"cuentasSeleccionadas()"],
                "atras" => ["mostrar"=>true, "url"=>URL."/ccp-visualizarclasificadorpresupuestal"]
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

    public function excelBuscar() {
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "CATALOGO CUENTAS DE INGRESOS";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] ="catalogo_cuentas_ingresos_entidad";
            $data['data'] = [
                "data_cuentas" => $_POST['data_cuentas']
            ];
            
            $this->view->getView($this,"Presupuesto/Herramientas/SeleccionCuentasIngresos/seleccion-cuentas-ingresos-excel-buscar",$data,true);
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

            if (count($arrCuentasAuxiliares) > 0) {
                $this->model->insertCuentasAuxiliares($rubro, $codigoDependencia, $arrCuentasAuxiliares);
            }

            $arrResponse = ["status" => true, "msg" => "Cuentas auxiliares guardadas con éxito"];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function updateCuentaSeleccionada() {
        if (!empty($_SESSION)) {
            $checkCuenta = $_POST['check_cuenta'];
            $rubro = $_POST['rubro'];
            $nombre = $_POST['nombre'];
            $nivel = $_POST['nivel'];
            
            if ($checkCuenta == "S") {
                $requestId = $this->model->insertCuentaSeleccionada($rubro, $nombre, $nivel);
                if ($requestId < 0) {
                    error("Error al seleccionar cuenta");
                }
            } else {
                $this->model->deleteCuentaSeleccionada($rubro);
            }

            $arrResponse = ["status" => true];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getCuentasSeleccionadas() {
        if (!empty($_SESSION)) {
            $cuentasCaptura = $this->model->getAllCuentasSeleccionadas();
            $cuentasMayores = $this->model->getAllCuentasMayores();

            $arrResponse = array("cuentas_captura" => $cuentasCaptura, "cuentas_mayores" => $cuentasMayores);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }
}