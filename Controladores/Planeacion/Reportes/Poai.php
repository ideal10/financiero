<?php
class Poai extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function buscar(){
        if(checkPermiso("r",)){
            $data['botones'] = [
                "ventana" => ["mostrar"=>true],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/reportes/poai/buscar"],
                "excel" => ["mostrar"=>false,"funcion"=>""],
            ];
            $data['titulo_pagina'] = "POAI";
            $data['nombre_tipo_pagina'] = "";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "plan";
            $data['vue'] = true;
            $data['js'] = "/Planeacion/Reportes/poai.js";
            $this->view->getView($this,"Planeacion/Reportes/Poai/poai-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar() {
        if(checkPermiso("r")){
            $data['titulo_pagina'] = "CATALOGO CUENTAS DE GASTOS";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] ="catalogo_cuentas_gastos_entidad";
            $data['data'] = [
                "data_cuentas" => $_POST['data_cuentas']
            ];
            
            $this->view->getView($this,"Presupuesto/Herramientas/SeleccionCuentasIngresos/seleccion-cuentas-gastos-excel-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    /* METODOS BUSCAR */
    public function getDatosInicialBuscar() {
        if(checkPermiso("r")) {
            $pdts = $this->model->getAllPdtActivos();
            $arrResponse = array("pdts" => $pdts);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function getInformeSgp() {
        if(checkPermiso("r")) {
            $pdtId = $_POST['pdt_id'];
            $vigencia = $_POST['vigencia'];
            $request = $this->model->getDataInforme($pdtId, $vigencia);
            $arrResponse = array("datos_reporte" => $request);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        } else{
            header("location: ".URL);
            die();
        }
    }
}