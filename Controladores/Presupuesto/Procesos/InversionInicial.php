<?php
class InversionInicial extends Controllers{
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
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/captura-presupuesto-inicial-inversion/buscar"],
                "excel" => ["mostrar"=>false,"funcion"=>"cuentasSeleccionadas()"],
                "atras" => ["mostrar"=>true, "url"=>URL."/ccp-capturapresupuestoinicial"]
            ];
            $data['titulo_pagina'] = "Captura inicial del presupuesto de inversión";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "presu";
            $data['vue'] = true;
            $data['js'] = "/Presupuesto/Procesos/inversion_inicial.js";
            $this->view->getView($this,"Presupuesto/Procesos/InversionInicial/inversion-inicial",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }
 
    public function getDatosIniciales() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $arrResponse = array(
                "pdts" => $this->model->getAllPdtActivos(),
                "vigencias" => getVigencias("N"),
                "dependencias" => getAllDependencias(),
                "secciones_presupuestales" => getAllSeccionesPresupuestales(),
                "vigencias_gasto" => getVigenciasDeGasto(),
                "politicas_publicas" => getAllPoliticasPublicas(),
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getEstructuraPresupuestalPoai() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $pdtId = isset($_POST['pdt_id']) ? $_POST['pdt_id'] : '';
            $vigencia = isset($_POST['vigencia']) ? $_POST['vigencia'] : '';
            $seccionPresuestal = isset($_POST['seccion_presupuestal']) ? $_POST['seccion_presupuestal'] : '';
            $dependencia = isset($_POST['dependencia']) ? $_POST['dependencia'] : '';
            
            $request = $this->model->getEstructuraPresupuestalPoai($pdtId, $vigencia, $seccionPresuestal, $dependencia);
            $arrResponse = array(
                "estructura_presupuestal" => $request
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function getValorPresupuesto() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $bpin = $_POST['bpin'];
            $vigencia = $_POST['vigencia'];
            $fuente = $_POST['fuente'];
            $indicadorProducto = $_POST['indicador_producto'];
            $medioPago = $_POST['medio_pago'];

            $dataPresupuesto = $this->model->getValorPresupuestoInversion($bpin, $vigencia, $fuente, $indicadorProducto, $medioPago);
            $arrResponse = array(
                "data_presupuesto" => $dataPresupuesto
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function saveAtributos() {
        if(checkPermiso("w", "ccp-capturapresupuestoinicial")) {
            $bpin = $_POST['bpin'];
            $dependencia = $_POST['dependencia'];
            $vigencia = $_POST['vigencia'];
            $nombreProyecto = $_POST['nombre_proyecto'];
            $fuente = $_POST['fuente'];
            $medioPago = $_POST['medio_pago'];
            $valor = $_POST['valor'];
            $indicadorProducto = $_POST['indicador_producto'];
            $subPrograma = $_POST['sub_programa'];
            $meta = $_POST['meta'];
            $politicaPublica = $_POST['politica_publica'];
            $vigenciaGasto = $_POST['vigencia_gasto'];

            $requestIdProyecto = $this->model->getCodProyecto($dependencia, $bpin, $vigencia);
            
            if ($requestIdProyecto == NULL) {
                $requestIdProyecto = $this->model->insertCabProyecto($dependencia, $bpin, $nombreProyecto, $vigencia);
            }

            
        }
    }
}