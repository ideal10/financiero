<?php
    class Retroactivos extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retroactivos"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Retroactivos";
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/retroactivos.js";
                $this->view->getView($this,"retroactivos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getData(){
            if(!empty($_SESSION)){
                if($_POST){
                    $request = $this->model->selectLiquidaciones();
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getLiquidacion(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intCodigo = intval($_POST['codigo']);
                    $arrGenerales = $this->model->selectVariablesGenerales();
                    $arrVariablesPago = $this->model->selectVariablesPago();
                    $arrDetalle = $this->model->selectNominaDetalle($intCodigo);
                    foreach ($arrDetalle as &$det) {
                        $arrProvisiones = array_values(array_filter($arrVariablesPago,function($e) use($det){return $e['codigo'] == $det['tipo_pago'];}))[0]['provisiones'];
                        if($det['total'] > 0 && $det['tipo_pago'] != "01" && $det['tipo_pago'] != "04" && $det['tipo_pago'] != "05"){
                            if(!empty($arrProvisiones)){
                                $arrPagos = array_filter($arrDetalle,function($e) use($det){return $e['documento'] == $det['documento'];});
                                $resultado = getProvisionesNomina($det['fecha_ingreso'],$det['tipo_pago'],$arrProvisiones,$arrPagos,$arrGenerales,$det['salario']);
                            }
                        }
                    }
                    dep($arrDetalle);exit;
                }
            }
            die();
        }
    }
?>
