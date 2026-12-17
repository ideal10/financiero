<?php
namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar\EgresoNomina;

use App\Http\Controllers\Controller;

    class EgresoNominaController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "reflejar" => ["mostrar"=>true,"funcion"=>"reflejar()","nombre"=>"Reflejar masivo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/egreso-nomina/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/cont-reflejardocsccpet.php"],
                ];
                $data['titulo_pagina'] = "Reflejar egresos de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "cont";
                $data['js'] = "/Contabilidad/Herramientas/Reflejar/egreso_nomina.js";
                $this->view->getView($this,"egreso-nomina-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $id = ''){
            if(!empty($_SESSION)){
                $intId = intval($id);
                $data['botones'] = [
                    "reflejar" => ["mostrar"=>true,"funcion"=>"reflejar($intId)"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/egreso-nomina/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal.php"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/egreso-nomina/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/herramientas/reflejar/egreso-nomina/buscar"],
                ];
                $data['titulo_pagina'] = "Reflejar egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "cont";
                $data['consecutivo'] = $intId;
                $data['js'] = "/Contabilidad/Herramientas/Reflejar/egreso_nomina.js";
                $this->view->getView($this,"egreso-nomina-ver",$data);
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
                $request = $this->model->selectDato($intId);
                if(checkBlock($_SESSION['cedulausu'],$request['fecha'])){
                    if(!empty($request)){
                        $requestComp = setComprobanteCab($intId,$request['fecha'],$request['concepto'],$request['valorpago'],17,1,true);
                        if($requestComp > 0){
                            $arrResponse = ["status"=>true,"msg"=>"Se ha reflejado correctamente."];
                            foreach ($request['detalle'] as $data) {
                                $requestDet = setComprobanteDet("",$data['cc'],17,$intId,$data['valor'],$data['tercero'],$data['nombre_tipo'],$request['vigencia'],2,"",1,$data['conceptos']);
                                if($requestDet < 1){
                                    $arrResponse = ["status"=>false,"msg"=>"No se reflejó el detalle del egreso, intente de nuevo."];
                                    break;
                                }
                            }
                            if($arrResponse['status']){
                                $arrGuardado = guardarComprobante(17,$intId);
                                if(!$arrGuardado['status']){
                                    $arrResponse = ["status"=>false,"msg"=>"No se reflejó el egreso ".$intId.": ".$arrGuardado['msg']];
                                }
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se reflejó el egreso, intente de nuevo."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"El egreso no existe."];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"La fecha para el egreso ".$request['id_egreso']." está bloqueada"];
                }
            }else{
                $request = $this->model->selectDatos();
                if(!empty($request)){
                    foreach ($request as $cab) {
                        if(checkBlock($_SESSION['cedulausu'],$cab['fecha'])){
                            // Each disbursement reflects its own voucher (this used the posted id, rewriting one voucher over and over).
                            $intEgreso = intval($cab['id_egreso']);
                            $requestComp = setComprobanteCab($intEgreso,$cab['fecha'],$cab['concepto'],$cab['valorpago'],17,1,true);
                            if($requestComp > 0){
                                $arrResponse = ["status"=>true,"msg"=>"Se ha reflejado correctamente."];
                                foreach ($cab['detalle'] as $det) {
                                    $requestDet = setComprobanteDet("",$det['centro_costo'],17,$intEgreso,$det['valor'],$det['tercero'],$det['nombre_tipo'],$cab['vigencia'],2,"",1,$det['conceptos']);
                                    if($requestDet < 1){
                                        $arrResponse = ["status"=>false,"msg"=>"No se reflejó el detalle del egreso, intente de nuevo."];
                                        break;
                                    }
                                }
                                if(!$arrResponse['status']){
                                    break;
                                }
                                $arrGuardado = guardarComprobante(17,$intEgreso);
                                if(!$arrGuardado['status']){
                                    $arrResponse = ["status"=>false,"msg"=>"No se reflejó el egreso ".$intEgreso.": ".$arrGuardado['msg']];
                                    break;
                                }
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"No se reflejó el egreso ".$cab['id_egreso'].", intente de nuevo."];
                                break;
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"La fecha para el egreso ".$cab['id_egreso']." está bloqueada"];
                            break;
                        }
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"El egreso no existe."];
                }
            }
            return $arrResponse;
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
                    $request = $this->model->selectDato($intId);
                    if(!empty($request)){
                        $arrResponse = [
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("tesoegresosnomina","id_egreso")
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("tesoegresosnomina","id_egreso")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
