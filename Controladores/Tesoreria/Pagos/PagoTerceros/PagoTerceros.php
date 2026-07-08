<?php
    class PagoTerceros extends Controllers{

        public function __construct(){
            session_start();

            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        

        public function crear(){
            if(checkPermiso("w","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                ];
                $data['titulo_pagina'] = "Pago terceros";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "/Tesoreria/Pagos/pago_terceros.js";
                $this->view->getView($this,"pago-terceros-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = $arrParams[1];
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/nomina/menu"),"url"=>URL."/tesoreria/pagos/nomina/empleados/crear"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/ver/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/tesoreria/pagos/nomina/empleados/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                ];
                $data['titulo_pagina'] = "Pago terceros";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['vue'] = true;
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $intId;
                $data['js'] = "/Tesoreria/Pagos/pago_terceros.js";
                $this->view->getView($this,"pago-terceros-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/nomina/menu"),"url"=>URL."/tesoreria/pagos/nomina/empleados/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago terceros";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['vue'] = true;
                $data['tipo_pagina'] = 3;
                $data['js'] = "/Tesoreria/Pagos/pago_terceros.js";
                $this->view->getView($this,"pago-terceros-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            $data = json_decode(file_get_contents("php://input"),true);
            //dep($data);exit;
            $arrValidaciones = [
                "concepto"=>"required",
                "mes"=>"required",
                "tercero"=>"required",
                "fecha"=>"required",
                "retenciones"=>"required;retenciones/ingresos"
            ];
            
            $arrCampos = [
                "concepto"=>$data['concepto'],
                "mes"=>$data['mes'],
                "tercero"=>$data['tercero']["cedulanit"],
                "fecha"=>$data['fecha'],
                "retenciones"=>$data['retenciones']
            ];

            if($data['forma'] != "caja"){
                $arrValidaciones['cuenta_banco'] = "required;cuenta bancaria";
                $arrCampos["cuenta_banco"] = $data['banco']["cuenta_banco"];
            }

            $errores = validator()->validate($arrValidaciones,$arrCampos)->getErrors();
            if(empty($errores)){
                try{
                    $this->model->beginTransaction();

                    $request = $this->model->insertDatos($data);
                    $arrResponse  = array("status"=>true,"msg"=>"Datos guardados.","consecutivo"=>$request);

                    $this->model->commit();

                }catch(Exception $e){
                    $this->model->rollback();
                    $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo.","error"=>$e->getMessage());
                }
            }else{
                $arrResponse = array("status"=>false,"errores"=>$errores);
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $arrRetenciones = $this->model->selectRetenciones();
                $arrIngresos = $this->model->selectIngresos();
                $retenciones = array_merge($arrRetenciones,$arrIngresos);

                echo json_encode([
                    "retenciones"=>$retenciones,
                    "meses"=>getMeses(false)
                ],JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function calcular(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $data = json_decode(file_get_contents("php://input"),true);
                if(!empty($data)){
                    $retenciones = $data['retenciones'];
                    $vigencia = $data['vigencia'];
                    $mes = $data['mes'];

                    $parametros = $this->model->selectParametros();
                    $retencionNomina = HelperNomina::getParametrosNomina()['retencion'];
                    $arrInfo = [];

                    foreach ($retenciones as $d) {
                        $detalle = [];
                        $filtros = [
                            "mes"=>$mes,
                            "vigencia"=>$vigencia,
                            "data"=>$d,
                            "parametros"=>$parametros
                        ];

                        if($d['sigla']=="R"){
                            if($d['id']== $retencionNomina){
                                $filtros['retencion'] = $retencionNomina;
                                $rete = $this->model->selectRetencion($filtros);
                                if(!empty($rete) && $rete['valor'] > 0){
                                    $detalle[] = $rete;
                                }
                                
                            }
                            
                            $arrPagoTerceros = $this->model->selectPagoTerceros($filtros);
                            $arrOrden = $this->model->selectOrdenPago($filtros);

                            foreach ($arrPagoTerceros as $k) {
                                $detalle[] = $k;
                            }

                            foreach ($arrOrden as $k) {
                                $detalle[] = $k;
                            }
                        }else if($data['sigla']=="I"){
                            $arrRecaudo = $this->model->selectRecaudos($filtros);
                            $arrRecaudoPropio = $this->model->selectRecaudosPropios($filtros);
                            $arrRecaudoTransferencia = $this->model->selectRecaudosTransferencias($filtros);

                            foreach ($arrRecaudo as $k) {
                                $detalle[] = $k;
                            }

                            foreach ($arrRecaudoPropio as $k) {
                                $detalle[] = $k;
                            }

                            foreach ($arrRecaudoTransferencia as $k) {
                                $detalle[] = $k;
                            }
                        }

                        $d['detalle'] = $detalle;
                        if(!empty($d['detalle'])){
                            $arrInfo[] = $d;
                        }
                    }

                    echo json_encode($arrInfo,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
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

                    if($strTipo == "buscar"){
                        $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$intTipoEgreso,$strTercero,$strCodigo,$strEstado);
                    }else if($strTipo == "nominas"){
                        if($strBuscar != ""){$strCodigo = $strBuscar;}
                        $request = $this->nomina->selectNominasAprobadas([
                            "paginas"=>$intPaginas,
                            "pagina"=>$intPaginaNow, 
                            "fecha_inicial"=>$strFechaInicial,
                            "fecha_final"=>$strFechaFinal,
                            "codigo"=>$strCodigo,
                            "liquidacion"=>$strLiquidacion,
                            "tipo_egreso"=>$intTipoEgreso
                        ]);
                    }else if($strTipo == "bancos"){
                        $request = getPaginacionCuentasBancarias($intPaginas,$intPaginaNow,$strBuscar);
                    }else if($strTipo == "terceros"){
                        $request = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                    }

                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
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

        public function setAnular(){
            if(checkPermiso("d","tesoreria/pagos/nomina/menu")){
                if($_POST){
                    $intConsecutivo = intval($_POST['id']);
                    $request = $this->model->selectId($intConsecutivo);
                    if(!empty($request)){
                        if(checkBlock($_SESSION['cedulausu'],$request['fecha'] )){
                            $request = $this->model->updateAnular($intConsecutivo);
                            if($request>0){
                                insertAuditoria("teso_auditoria","teso_funciones_id",1,"Anular",$intConsecutivo,"Egreso nomina","teso_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"El egreso se anuló correctamente.");
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"El egreso no se ha podido anular, intente de nuevo.");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No existe el egreso.");
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
