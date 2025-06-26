<?php
    class EgresoNomina extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/reflejar/egreso-nomina/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/cont-reflejardocsccpet.php"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "teso";
                $data['js'] = "/Contabilidad/Herramientas/Reflejar/egreso_nomina.js";
                $this->view->getView($this,"egreso-nomina-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function reflejar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['id']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $requestComp = setComprobanteCab($intId,$request['fecha'],$request['concepto'],$request['valorpago'],17,1,true);
                        if($requestComp > 0){
                            $arrResponse = array("status"=>true,"msg"=>"Se ha reflejado correctamente.");
                            foreach ($request['detalle'] as $data) {
                                $requestDet = setComprobanteDet("",$data['centro_costo'],17,$intId,$data['valor'],$data['tercero'],$data['nombre_tipo'],$request['vigencia'],2,"",1,$data['conceptos']);
                                if($requestDet < 1){
                                    $arrResponse = array("status"=>false,"msg"=>"No se reflejó el detalle del egreso, intente de nuevo.");
                                    break;
                                }
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se reflejó el egreso, intente de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"El egreso no existe.");
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getBuscar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $intTipoEgreso = intval($_POST['tipo_egreso']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $strTercero = strtoupper(replaceChar(strClean($_POST['tercero'])));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    $strEstado = strtoupper(strClean($_POST['estado']));
                    $strLiquidacion = strtoupper(strClean($_POST['liquidacion']));
                    $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$intTipoEgreso,$strTercero,$strCodigo,$strEstado);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getDatos(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $intTipoEgreso = intval($_POST['tipo_egreso']);
                    $request = $this->model->selectDatos($intId,$intTipoEgreso);
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>$this->model->selectConsecutivos($intTipoEgreso)
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>$this->model->selectConsecutivos($intTipoEgreso)[0]['id']);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
