<?php
class IngresosInicial extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }

    /* Vistas */
    public function buscar(){
        if(checkPermiso("w", "ccp-capturapresupuestoinicial")){
            $data['botones'] = [
                "ventana" => ["mostrar"=>true],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/captura-presupuesto-inicial/buscar"],
                "excel" => ["mostrar"=>false,"funcion"=>"cuentasSeleccionadas()"],
                "atras" => ["mostrar"=>true, "url"=>URL."/ccp-capturapresupuestoinicial"]
            ];
            $data['titulo_pagina'] = "Captura de presupuesto inicial de ingresos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "presu";
            $data['vue'] = true;
            $data['js'] = "/Presupuesto/Procesos/ingresos_inicial.js";
            $this->view->getView($this,"Presupuesto/Procesos/IngresosInicial/ingresos-inicial",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")){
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

    public function getDatosIniciales() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $arrResponse = array(
                "dependencias" => getAllDependencias(),
                "vigencias_gasto" => getVigenciasDeGasto(),
                "vigencias" => getVigencias("N"),   
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getCatalogoCuentas() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $codigoDependencia = $_POST['codigo_dependencia'];
            $cuentasAuxiliares = getCuentasAuxiliaresSeleccionadas('Ingresos', $codigoDependencia);
            $cuentasMayores = getCuentasMayores('Ingresos');
            $arrResponse = array(
                "cuentas_auxiliares" => $cuentasAuxiliares,
                "cuentas_mayores" => $cuentasMayores
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getPresupuestoInicialIngresos() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $codigoDependencia = $_POST['codigo_dependencia'];
            $situacionFondo = $_POST['situacion_fondo'];
            $codigoVigenciaGasto = $_POST['codigo_vigencia_gasto'];
            $vigencia = $_POST['vigencia'];
            $arrCuentas = json_decode($_POST['arr_cuentas'], true);
            
            $arrCuentasConValores = $this->model->getValoresCuentas($arrCuentas, $codigoDependencia, $situacionFondo, $codigoVigenciaGasto, $vigencia);
            $arrResponse = array(
                "arr_cuentas" => $arrCuentasConValores
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}