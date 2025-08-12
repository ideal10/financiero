<?php
    require_once BASE_URL."/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/LiquidacionModel.php";
    getTraits("GestionHumana",["LiquidacionTrait"]);
    class Retenciones extends Controllers{
        use LiquidacionTrait;
        private $liquidacion;
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
            $this->liquidacion = new LiquidacionModel();
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Retenciones";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/retenciones.js";
                $this->view->getView($this,"retenciones-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                ];
                $data['titulo_pagina'] = "Retenciones";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/retenciones.js";
                $this->view->getView($this,"retenciones-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){
                $intId = $params;
                $request = $this->liquidacion->selectRetencionEdit($intId);
                $btnGuardar = false;
                if($request['estado'] == "S" && $request['id_nom']==0){
                    $btnGuardar = true;
                }else if($request['estado'] == "P" || $request['id_nom'] > 0 && $request['estado'] == "S"){
                    $btnGuardar = false;
                }
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                    "guardar" => ["mostrar"=>$btnGuardar,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Retenciones";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/retenciones.js";
                $this->view->getView($this,"retenciones-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request = $this->liquidacion->selectNovedades();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(empty($arrData) || empty($_POST['fecha']) || empty($_POST['novedad'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else if($this->liquidacion->selectCodigoRetencion() ==""){
                    $arrResponse = array("status"=>false,"msg"=>"No existe ninguna retención para nómina, por favor crearla.");
                }else{
                    $strFecha = strClean($_POST['fecha']);
                    $arrNovedad = json_decode($_POST['novedad'],true);
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $intTotal = intval($_POST['total']);
                    $opcion="";
                    if($intConsecutivo == 0){
                        $opcion = 1;
                        $request = $this->liquidacion->insertRetencion($strFecha,$arrNovedad,$intTotal);
                        $id = $request;
                    }else{
                        $opcion = 2;
                        $id = $intConsecutivo;
                        $request = $this->liquidacion->updateRetencion($intConsecutivo,$strFecha,$intTotal);
                    }
                    if($request > 0){
                        $this->liquidacion->insertRetencionDet($id,$arrData);
                        if($opcion == 1){
                            insertAuditoria("hum_auditoria","hum_funciones_id",3,"Crear",$request,"Retenciones de nomina","hum_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            insertAuditoria("hum_auditoria","hum_funciones_id",3,"Editar",$intConsecutivo,"Retenciones de nomina","hum_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $request = $this->liquidacion->selectRetencionEdit($intId);
                if(!empty($request)){
                    $arrData = $this->getSelectNov($request['novedad_id']);
                    $dataNovedad = $arrData;
                    $total = count($dataNovedad);
                    for ($i=0; $i < $total ; $i++) {
                        $e=$dataNovedad[$i];
                        $arrRet = array_values(array_filter($request['detalle'],function($r) use($e){return $r['cod_funcionario'] == $e['id'];}));
                        $e['retencion'] = $arrRet[0]['retencion'];
                        $e['tipo_pago'] = $arrRet[0]['tipo_pago'];
                        $dataNovedad[$i] = $e;
                    }
                    $arrResponse = array(
                        "status"=>true,
                        "data"=>array(
                            "id"=>$request['id'],
                            "novedad_id"=>$request['novedad_id'],
                            "fecha"=>$request['fecha'],
                            "detalle"=>$dataNovedad,
                            "estado"=>$request['estado'],
                            "id_nom"=>$request['id_nom']
                        ),
                        "novedades"=>$this->liquidacion->selectNovedades(),
                        "consecutivos"=>getConsecutivos("hum_retencionesfun_cab","id")
                    );
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("hum_retencionesfun_cab ","id")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $request = $this->liquidacion->selectRetencionesSearch($strFechaInicial,$strFechaFinal,$strCodigo);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $estado = $_POST['estado'];
                $request = $this->liquidacion->updateRetencionesStatus($id,$estado);
                if($request == 1){
                    insertAuditoria("hum_auditoria","hum_funciones_id",3,"Editar estado",$id,"Retenciones de nomina","hum_funciones");
                    $arrResponse = array("status"=>true);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Error");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSelectNov($intCodigo =""){
            if(!empty($_SESSION)){
                $codigo = $intCodigo != "" ? $intCodigo : intval($_POST['codigo']);
                $intUvt = $this->liquidacion->selectGenerales()['uvt'];
                $arrNovedades = $this->liquidacion->selectNovedad($codigo);
                $arrNovedades = $this->getCalcNovedadesT($arrNovedades);
                $arrData = $this->getCalcRetencionesT($arrNovedades,$intUvt);
                if($intCodigo ==""){
                    echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
                }else{
                    return $arrData;
                }
            }
            die();
        }
    }
?>
