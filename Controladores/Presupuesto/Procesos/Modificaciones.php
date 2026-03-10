<?php
    class Modificaciones extends Controllers{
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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/modificacion-programacion-presupuestal/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
                ];
                $data['titulo_pagina'] = "Modificación a la programación presupuestal";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Procesos/modificaciones.js";
                $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        } 

        public function ver($params){
            if(!empty($_SESSION)){
                $id = intval($params);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/modificaciones/adicion/ver/$id"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/buscar"],
                ];
                $data['titulo_pagina'] = "Adición";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Modificaciones/adicion.js";
                $this->view->getView($this,"Presupuesto/Modificaciones/Adicion/adicion-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        } 

        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/crear"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/modificaciones/adicion/buscar"],
                ];
                $data['titulo_pagina'] = "Adición";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Modificaciones/adicion.js";
                $this->view->getView($this,"Presupuesto/Modificaciones/Adicion/adicion-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "dependencias"=>getSeccionesPresupuestales("",getVigenciaActual()),
                    "vigencias"=>getVigenciasGasto(),
                    "areas"=>getAreasPlaneacion(),
                    "funcionamiento"=>HelperPresupuesto::getParametroRubro('funcionamiento'),
                    "inversion"=>HelperPresupuesto::getParametroRubro('inversion')
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getActos(){
            if($_POST){
                $intTipo = intval($_POST['tipo']);
                $request = $this->model->selectActosAdministrativos($intTipo);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strSector = strClean($_POST['buscar_sector']);
                $strPrograma = strClean($_POST['buscar_programa']);
                $strProducto = strClean($_POST['buscar_producto']);
                $strBpin = strClean($_POST['buscar_bpin']);
                $strRubro = strClean($_POST['rubro']);
                if($strTipo=="rubro_ingreso"){
                    if($strRubro != ""){
                        $arrRubro = explode("-",$strRubro);
                        $filtros['cuenta'] = $arrRubro[0];
                        $filtros['fuente'] = $arrRubro[1];
                    }
                    $request = HelperPaginacion::rubrosIngresos($intPaginas,$intPaginaNow,$strBuscar,$filtros);
                }else if($strTipo=="rubro_gasto"){
                    if($strRubro != ""){
                        $params = HelperPresupuesto::getParametroRubro('funcionamiento');
                        $arrRubro = explode("-",$strRubro);
                        $filtros['cuenta'] = $arrRubro[0];
                        $filtros['fuente'] = $arrRubro[1];
                        if($params['dependencia'] == 1){
                            $filtros['dependencia'] = $arrRubro[2];
                        }
                        if($params['vigencia'] == 1){
                            $filtros['vigencia'] = $arrRubro[3];
                        }
                        if($params['medio_pago'] == 1){
                            $filtros['medio_pago'] = $arrRubro[4];
                        }
                    }
                    $request = HelperPaginacion::rubrosGastos($intPaginas,$intPaginaNow,$strBuscar,$filtros);
                }else if($strTipo=="proyecto_bpin"){
                    if($strRubro != ""){
                        $params = HelperPresupuesto::getParametroRubro('inversion');
                        $arrRubro = explode("-",$strRubro);
                        $arrIndicador = explode(".",$arrRubro[0]);
                        $indicador = $arrIndicador[0].$arrIndicador[1].$arrIndicador[2].$arrIndicador[3];
                        $filtros['indicador'] = $indicador;
                        $filtros['bpin'] = $arrRubro[1];
                        $filtros['fuente'] = $arrRubro[2];
                        $filtros['dependencia'] = $arrRubro[3];
                        $filtros['vigencia'] = $arrRubro[4];
                        $filtros['medio_pago'] = $arrRubro[5];
                        if($params['subprograma']==1){
                            $indicador = $arrIndicador[0].$arrIndicador[1].$arrIndicador[3].$arrIndicador[4];
                            $filtros['indicador'] = $indicador;
                        }

                        if($params['meta'] == 1 && $filtros['meta'] != ""){
                            $filtros['meta'] = $arrRubro[2];
                            $filtros['fuente'] = $arrRubro[3];
                            $filtros['dependencia'] = $arrRubro[4];
                            $filtros['vigencia'] = $arrRubro[5];
                            $filtros['medio_pago'] = $arrRubro[6];
                        }
                    }
                    $request = HelperPaginacion::rubrosInversion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar,$filtros);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function guardar(){
            $data = json_decode(file_get_contents("php://input"),true);
            $diferenciaFuente = intval($data['diferencia_fuente']);
            $diferenciaDetalle = intval($data['diferencia_detalle']);
            $modificacion = intval($data['modificacion']);
            $arrDetalle = $data['detalle'];
            $arrValid = [
                "acto_id"=>$data['acto_id'],
                "modificacion"=>$data['modificacion'],
                "fecha"=>$data['fecha'],
                "detalle"=>$arrDetalle
            ];

            $arrCampos = [
                "acto_id"=>"required;acto administrativo",
                "modificacion"=>"required;tipo de modificación",
                "fecha"=>"required",
                "detalle"=>"required;detalle de modificación"
            ];

            $arrErrores = [];
            $errores = validator()->validate($arrCampos,$arrValid)->getErrors();

            if($diferenciaFuente){
                $errores['diferencia_fuente'][] = "No puede haber diferencias en las fuentes";
            }

            if($diferenciaDetalle){
                $errores['detalle'][] = "No puede haber diferencias en los rubros";
            }

            if(!empty($errores)){
                $arrErrores[] = $errores;
            }

            foreach ($arrDetalle as &$det) {
                $tipoCuenta = $det['tipo_cuenta'];
                $saldo = $det['saldo'];
                $ingreso = $det['ingreso']['valor'];
                $gasto = $det['gasto']['valor'];
                if($modificacion !=  1){
                    if($tipoCuenta == "I" && $ingreso > $saldo || ($tipoCuenta == "G" || $tipoCuenta == "R") && $gasto > $saldo){
                        $det['errores'][] = "El valor no puede ser mayor al saldo";
                        $arrErrores[] = "El valor no puede ser mayor al saldo";
                    }
                }
            } 
            
            if(!empty($arrErrores)){
                $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores,"detalle"=>$arrDetalle);
            }else{
                try {
                    $this->model->beginTransaction();
                    $request = $this->model->insertDatos($data);
                    $arrResponse = array("status"=>true,"msg"=>"Datos guardados.");
                    $this->model->commit();
                } catch (Exception $e) {
                    $this->model->rollback();
                    $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getMessage());
                }
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
    }
?>
