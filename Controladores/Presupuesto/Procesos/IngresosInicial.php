<?php
class PresupuestoIngresosInicial extends Controllers{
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
        if(checkPermiso("w", "ccp-visualizarclasificadorpresupuestal")){
            $data['botones'] = [
                "guardar" => ["mostrar"=>false,"funcion"=>"save()"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/presu-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/herramientas/seleccion-cuentas-gastos/buscar"],
                "excel" => ["mostrar"=>true,"funcion"=>"cuentasSeleccionadas()"],
                "atras" => ["mostrar"=>true, "url"=>URL."/ccp-visualizarclasificadorpresupuestal"]
            ];
            $data['titulo_pagina'] = "Catalogo de cuentas de gastos para uso de la entidad";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "presu";
            $data['vue'] = true;
            $data['js'] = "/Presupuesto/Herramientas/seleccion_cuentas_gastos.js";
            $this->view->getView($this,"Presupuesto/Herramientas/SeleccionCuentasGastos/seleccion-cuentas-gastos-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar() {
        if(checkPermiso("r", "ccp-visualizarclasificadorpresupuestal")){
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

    
}