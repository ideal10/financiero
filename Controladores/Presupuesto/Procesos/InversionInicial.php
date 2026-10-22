<?php
class InversionInicial extends Controllers{
    public function __construct(){
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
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

    public function getAllValoresPresupuesto() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $vigencia = isset($_POST['vigencia']) ? $_POST['vigencia'] : '';
            $checkIndicador = isset($_POST['check_indicador']) ? $_POST['check_indicador'] : '';
            $checkMeta = isset($_POST['check_meta']) ? $_POST['check_meta'] : '';
            $estructuraPresupuestal = json_decode($_POST['estructura_presupuestal'], true);

            $arrNewEstructuraPresupuestal = $this->model->getAllValoresPresupuestales($checkIndicador, $checkMeta, $estructuraPresupuestal, $vigencia);

            $arrResponse = array(
                "estructura_presupuestal" => $arrNewEstructuraPresupuestal
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function getSectores() 
    {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $filtroDetalleSectorial = $_POST['filtroDetalleSectorial'];
            $filtroGastoSectorial = $_POST['filtroGastoSectorial'];

            $arrResponse = array(
                "detalle_sectorial" => getDetalleSectorial($filtroDetalleSectorial),
                "sectorial_gasto" => getSectorialGastos($filtroGastoSectorial) 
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
            $checkMeta = $_POST['check_meta'];
            $meta = $_POST['meta'];

            $dataPresupuesto = $this->model->getValorPresupuestoInversion($bpin, $vigencia, $fuente, $indicadorProducto, $medioPago, $checkMeta, $meta);
            $arrResponse = array(
                "data_presupuesto" => $dataPresupuesto
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function saveAtributos() {
        if(checkPermiso("w", "ccp-capturapresupuestoinicial")) {
            $vigencia = $_POST['vigencia'];
            $medioPago = $_POST['medio_pago'];
            $valor = $_POST['valor'];
            $checkIndicador = $_POST['check_indicador'];
            $checkMeta = intval($_POST['check_meta']);
            $politicaPublica = $_POST['politica_publica'];
            $vigenciaGasto = $_POST['vigencia_gasto'];
            $detalleSectorial = $_POST['detalle_sectorial'];
            $gastoSectorial = $_POST['sectorial_gasto'];
            $arrItem = json_decode($_POST['arr_item'], true);

            $requestIdProyecto = $this->model->getCodProyecto($arrItem['dependencia'], $arrItem['bpin_proyecto'], $vigencia);
            if ($requestIdProyecto == NULL) {
                $requestIdProyecto = $this->model->insertCabProyecto($arrItem['dependencia'], $arrItem['bpin_proyecto'], $arrItem['nombre_proyecto'], $vigencia);
            }

            $arrDet = [
                "cod_proyecto" => $requestIdProyecto,
                "fuente" =>  $arrItem['codigo_fuente'],
                "medio_pago" => $medioPago,
                "valor" => $valor,
                "check_indicador" => $checkIndicador,
                "check_meta" => $checkMeta,
                "producto" => $arrItem['producto'],
                "indicador_producto" => $arrItem['indicador_producto'],
                "meta" => $arrItem['codigo_meta'],
                "politica_publica" => $politicaPublica,
                "vigencia_gasto" => $vigenciaGasto,
                "detalle_sectorial" => $detalleSectorial,
                "gasto_sectorial" => $gastoSectorial
            ];

            $requestDetalle = $this->model->insertPresupuestoProyecto($arrDet);

            if ($requestDetalle == 0) {
                error("Error al guardar el valor");
            }

            $requestProducto = $this->model->existeProductoEnProyecto($requestIdProyecto, $arrItem['indicador_producto']);
            
            if ($requestProducto == 0) {
                $this->model->insertProductoEnProyecto($requestIdProyecto, $arrItem);
            }

            $arrResponse = array(
                "status" => true
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }
}