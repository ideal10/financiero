<?php
    require_once BASE_URL."/Modelos/GestionHumana/Procesos/Nomina/Aprobar/AprobarModel.php";
    class AprobarNomina extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
            $this->con = new AprobarModel();
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "reflejar" => ["mostrar"=>true,"funcion"=>"reflejar()","nombre"=>"Reflejar masivo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/cont-reflejardocsccpet.php"],
                ];
                $data['titulo_pagina'] = "Reflejar nóminas aprobadas";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "cont";
                $data['js'] = "/Contabilidad/Herramientas/Reflejar/aprobar_nomina.js";
                $this->view->getView($this,"aprobar-nomina-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){
                $intId = intval($params);
                $data['botones'] = [
                    "reflejar" => ["mostrar"=>true,"funcion"=>"reflejar($intId)"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/aprobar-nomina/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
                ];
                $data['titulo_pagina'] = "Reflejar nómina aprobada";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "cont";
                $data['consecutivo'] = $intId;
                $data['js'] = "/Contabilidad/Herramientas/Reflejar/aprobar_nomina.js";
                $this->view->getView($this,"aprobar-nomina-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function reflejar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['id']);
                    $intModo = intval($_POST['masivo']);
                    $arrResponse = $this->setReflejar($intId,$intModo);
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function setReflejar($intId,$intModo){
            if(!$intModo){
                $request = $this->con->selectEdit($intId);
                if(checkBlock($_SESSION['cedulausu'],$request['fecha'])){
                    if(!empty($request)){ 
                        $strFecha = strClean($request['fecha']);
                        $intMes = intval(explode("-",$strFecha)[1]);
                        $intMes = $intMes < 10 ? "0".$intMes : $intMes;
                        $strMes = getMeses()[$intMes];
                        $concepto = "CAUSACION $request[descripcion] MES $strMes";
                        $requestComp = setComprobanteCab($request['id'],$request['fecha'],$concepto,0,4,1,true);
                        if($requestComp > 0){
                            $detalle = $this->con->selectNominaDetalle($request['nomina'],$request['tipo'],$request['codigo']);
                            $detalle = $this->con->orderData($detalle,$strMes);
                            $this->con->insertComprobanteDet($request['id'],$detalle,$strFecha);
                            $arrResponse = array("status"=>true,"msg"=>"Se ha reflejado correctamente.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se reflejó la nómina, intente de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"La nómina no existe.");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"La fecha para la nómina ".$request['id']." está bloqueada");
                }
            }else{
                $request = $this->model->selectDatos();
                if(!empty($request)){
                    foreach ($request as $cab) {
                        if(checkBlock($_SESSION['cedulausu'],$cab['fecha'])){
                            $request = $this->con->selectEdit($cab['id']);
                            $strFecha = strClean($request['fecha']);
                            $intMes = intval(explode("-",$strFecha)[1]);
                            $intMes = $intMes < 10 ? "0".$intMes : $intMes;
                            $strMes = getMeses()[$intMes];
                            $concepto = "CAUSACION $request[descripcion] MES $strMes";
                            $requestComp = setComprobanteCab($request['id'],$cab['fecha'],$concepto,0,4,1,true);
                            if($requestComp > 0){
                                $detalle = $this->con->selectNominaDetalle($request['nomina'],$request['tipo'],$request['codigo']);
                                $detalle = $this->con->orderData($detalle,$strMes);
                                $this->con->insertComprobanteDet($request['id'],$detalle);
                                $arrResponse = array("status"=>true,"msg"=>"Se ha reflejado correctamente.");
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"No se reflejó la nómina ".$cab['id'].", intente de nuevo.");
                                break;
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"La fecha para la nómina ".$cab['id']." está bloqueada");
                            break;
                        }
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"La nómina no existe.");
                }
            }
            return $arrResponse;
        }
        public function getBuscar(){ 
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $strLiquidacion = strtoupper(strClean($_POST['liquidacion']));
                    $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getDatos(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->con->selectEdit($intId);
                    if(!empty($request)){
                        $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>$this->model->selectConsecutivos());
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("humnomina_aprobado ","id_aprob")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
