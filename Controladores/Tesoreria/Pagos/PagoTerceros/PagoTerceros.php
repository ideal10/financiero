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
            if(checkPermiso("w","tesoreria/pagos/terceros/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/terceros/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/terceros/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/terceros/buscar"],
                ];
                $data['titulo_pagina'] = "Pago recaudo a terceros";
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
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                $arrParams = explode(",",$params);
                $intId = $arrParams[0];

                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/terceros/buscar"),"url"=>URL."/tesoreria/pagos/terceros/crear"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/terceros/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/terceros/ver/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"pdf($intId)"],
                    "anular" => ["mostrar"=>true,"funcion"=>"del($intId)"],
                ];
                $data['titulo_pagina'] = "Pago recaudo a terceros";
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
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/terceros/buscar"),"url"=>URL."/tesoreria/pagos/terceros/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/terceros/buscar"],
                ];
                $data['titulo_pagina'] = "Pago recaudo a terceros";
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

        public function pdf($params){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                $intId = intval($params);
                $request = $this->model->selectDato($intId);
                if(!empty($request)){
                    $data['titulo_pagina'] = "COMPROBANTE PAGO RECAUDO A TERCEROS No.$intId";
                    $data['modulo'] = "TESORERIA";
                    $data['nombre_archivo'] ="comprobante_pago_recaudo_terceros_$intId";
                    $data['data'] = $request;
                    $this->view->getView($this,"pago-terceros-pdf",$data);
                }else{
                    echo "Error de datos";
                }

            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("w","tesoreria/pagos/terceros/buscar")){
                $data = json_decode(file_get_contents("php://input"),true);
                $arrValidaciones = [
                    "concepto"=>"required",
                    "fecha_inicial"=>"required;fecha inicial",
                    "fecha_final"=>"required;fecha final",
                    "tercero"=>"required",
                    "fecha"=>"required",
                    "retenciones"=>"required;retenciones/ingresos"
                ];
                
                $arrCampos = [
                    "concepto"=>$data['concepto'],
                    "fecha_inicial"=>$data['fecha_inicial'],
                    "fecha_final"=>$data['fecha_final'],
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
                    if(checkBlock($_SESSION['cedulausu'],$data['fecha'] )){
                       try{
                            $this->model->beginTransaction();
                            $data["ajustes"] = boolval($data["ajustes"]);
                            $request = $this->model->insertDatos($data);
                            $arrResponse  = array("status"=>true,"msg"=>"Datos guardados.","id"=>$request);
                            
                            $infoDetalle = [];
                            foreach($data["retenciones"] as $ret){
                                $detalle = $ret["detalle"];
                                $destino = ( ($ret["destino"] == "" ? "Otros" : $ret["destino"] == "N") ? "Nacional" : $ret["destino"] == "D" ) ? "Departamental" : "Municipal";

                                foreach($detalle as $det){
                                    $infoDetalle[] = $det["consecutivo"].
                                    "|".$det["sigla"]."-".$det["codigo"].
                                    "|".$destino.
                                    "|".$det["nombre"].
                                    "|".$det["cuenta"].
                                    "|".formatNum($det["valor"],2);
                                }
                            }

                            $banco = $data['forma'] != "caja" ? $data["banco"]["cuenta_banco"].'-'.$data["banco"]["nombre"] : "Caja";
                            $ajustes = $data["ajustes"] ? "Sí" : "No";
                            $info = [
                                "cabecera"=>[
                                    "Consecutivo|".$request,
                                    "Fecha de documento|".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$data["fecha"]]),
                                    "Rango de fechas|".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$data["fecha_inicial"]])."-".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$data["fecha_final"]]),
                                    "Forma de pago|".$data["forma"],
                                    "Ajustes a miles|".$ajustes,
                                    "Banco|".$banco,
                                    "Tercero|".$data["tercero"]["codigo"]."-".$data["tercero"]["nombre"],
                                    "Concepto|".$data["concepto"]
                                ],
                                "detalle"=>[
                                    "columnas"=>["Consecutivo","Tipo","Destino","Retencion/Ingreso","Cuenta contable","Valor"],
                                    "contenido"=>$infoDetalle,
                                ]
                            ];
                            
                            HelperVarios::auditoria($request, 'crear',"",$info);
    
                            $this->model->commit();
                            
                        }catch(\Throwable $th){
                            $this->model->rollback();
                            $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo.");
                            throw $th;
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No es posible guardar, la fecha está bloqueada.");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos obligatorios","errores"=>$errores);
                }
    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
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
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                $data = json_decode(file_get_contents("php://input"),true);
                if(!empty($data)){
                    $retenciones = $data['retenciones'];
                    $vigencia = $data['vigencia'];
                    $ajustes = boolval($data["ajustes"]);
                    $mes = $data['mes'];

                    $parametros = $this->model->selectParametros();
                    $retencionNomina = HelperNomina::getParametrosNomina()['retencion'];
                    $arrInfo = [];
                    $totalPago = 0;
                    $totalDiferencia = 0;
                    $totalPagoMiles = 0;

                    foreach ($retenciones as $d) {
                        /*
                         * Se descarta el resultado de cálculos anteriores. Cada fila del detalle se construye copiando $d,
                         * por lo que si $d trae su "detalle" previo, cada fila lo arrastra anidado y el tamaño crece
                         * exponencialmente con cada recálculo (al agregar ítems uno por uno).
                         */
                        unset($d['detalle'],$d['total'],$d['valor'],$d['cuenta'],$d['cc'],$d['consecutivo']);
                        $detalle = [];
                        $total = 0;
                        $filtros = [
                            "fecha_inicial"=>$data["fecha_inicial"],
                            "fecha_final"=>$data["fecha_final"],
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
                                    $rete["valor"] = round($rete["valor"],2);
                                    $total+=$rete["valor"];
                                    $detalle[] = $rete;
                                }
                                
                            }
                            
                            $arrPagoTerceros = $this->model->selectPagoTerceros($filtros);
                            $arrOrden = $this->model->selectOrdenPago($filtros);

                            foreach ($arrPagoTerceros as $k) {
                                $k["valor"] = round($k["valor"],2);
                                $total+=$k["valor"];
                                $detalle[] = $k;
                            }

                            foreach ($arrOrden as $k) {
                                $k["valor"] = round($k["valor"],2);
                                $total+=$k["valor"];
                                $detalle[] = $k;
                            }
                        }else if($d['sigla']=="I"){
                            $d["id"] = $d["codigo"];
                            $arrRecaudo = $this->model->selectRecaudos($filtros);
                            $arrRecaudoPropio = $this->model->selectRecaudosPropios($filtros);
                            $arrRecaudoTransferencia = $this->model->selectRecaudosTransferencias($filtros);

                            foreach ($arrRecaudo as $k) {
                                $k["valor"] = round($k["valor"],2);
                                $total+=$k["valor"];
                                $detalle[] = $k;
                            }

                            foreach ($arrRecaudoPropio as $k) {
                                $k["valor"] = round($k["valor"],2);
                                $total+=$k["valor"];
                                $detalle[] = $k;
                            }

                            foreach ($arrRecaudoTransferencia as $k) {
                                $k["valor"] = round($k["valor"],2);
                                $total+=$k["valor"];
                                $detalle[] = $k;
                            }
                        }
                        
                        $d['detalle'] = $detalle;
                        $d["total"] = $total;
                        $totalPago +=$total;
                        if(!empty($d['detalle'])){
                            $arrInfo[] = $d;
                        }
                    }

                    if($ajustes){
                        $totalPagoMiles = round($totalPago, -3);
                    }
                    $totalPagoMiles = $ajustes ? round($totalPago, -3) : $totalPago;
                    $totalDiferencia = $totalPagoMiles - $totalPago;

                    echo json_encode([
                        "info"=>$arrInfo,
                        "total_pago"=>$totalPago,
                        "total_diferencia"=>$totalDiferencia,
                    ],JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $strTercero = strtoupper(replaceChar(strClean($_POST['tercero'])));
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));

                    if($strTipo == "buscar"){
                        $request = $this->model->selectDatos(
                            [
                                "paginas"=>$intPaginas,
                                "pagina"=>$intPaginaNow,
                                "fecha_inicial"=>$strFechaInicial,
                                "fecha_final"=>$strFechaFinal,
                                "codigo"=>$strCodigo,
                                "tercero"=>$strTercero,
                                "buscar"=>$strBuscar
                            ]
                        );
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
            if(checkPermiso("r","tesoreria/pagos/terceros/buscar")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $intTipoEgreso = intval($_POST['tipo_egreso']);
                    $request = $this->model->selectDato($intId,$intTipoEgreso);
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$request,
                            "meses"=>getMeses(false),
                            "consecutivos"=>getConsecutivos("tesopagoterceros","id_pago"),
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("tesopagoterceros ","id_pago")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function delDatos(){
            if(checkPermiso("d","tesoreria/pagos/terceros/buscar")){
                if($_POST){
                    $intConsecutivo = intval($_POST['id']);
                    $request = $this->model->selectDato($intConsecutivo);

                    if(checkBlock($_SESSION['cedulausu'],$request['fecha'] )){
                        try{
                            $this->model->beginTransaction();

                            $this->model->delDatos($intConsecutivo);
                            $arrResponse  = array("status"=>true,"msg"=>"Se ha anulado correctamente.");

                            $infoDetalle = [];
                            foreach($request["retenciones"] as $ret){
                                $detalle = $ret["detalle"];
                                
                                foreach($detalle as $det){
                                    $destino = ( ($det["destino"] == "" ? "Otros" : $det["destino"] == "N") ? "Nacional" : $det["destino"] == "D" ) ? "Departamental" : "Municipal";
                                    $infoDetalle[] = $det["consecutivo"].
                                    "|".$det["tipo"]."-".$det["movimiento"].
                                    "|".$destino.
                                    "|".$det["nombre"].
                                    "|".$det["cuenta"].
                                    "|".formatNum($det["valor"],2);
                                }
                            }

                            $banco = $request['forma'] != "caja" ? $request["banco"]["cuenta_banco"].'-'.$request["banco"]["nombre"] : "Caja";
                            $info = [
                                "cabecera"=>[
                                    "Consecutivo|".$request["consecutivo"],
                                    "Fecha de documento|".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$request["fecha"]]),
                                    "Rango de fechas|".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$request["desde"]])."-".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$request["hasta"]]),
                                    "Forma de pago|".$request["forma"],
                                    "Banco|".$banco,
                                    "Tercero|".$request["tercero"]["cedulanit"]."-".$request["tercero"]["nombre"],
                                    "Concepto|".$request["concepto"]
                                ],
                                "detalle"=>[
                                    "columnas"=>["Consecutivo","Tipo","Destino","Retencion/Ingreso","Cuenta contable","Valor"],
                                    "contenido"=>$infoDetalle,
                                ]
                            ];
                            
                            HelperVarios::auditoria($request["consecutivo"], 'anular',"",$info);

                            $this->model->commit();
                        }catch(Exception $e){
                            $this->model->rollback();
                            $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo.","error"=>$e->getMessage());
                        }

                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada.");
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
