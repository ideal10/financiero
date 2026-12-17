<?php
namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Vacaciones;

use App\Http\Controllers\Controller;

    class VacacionesController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:gestion-humana/procesos/nomina/menu');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Vacaciones";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['js'] = "/GestionHumana/Procesos/Nomina/vacaciones.js";
                $this->view->getView($this,"vacaciones-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
                ];
                $data['titulo_pagina'] = "Vacaciones";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/GestionHumana/Procesos/Nomina/vacaciones.js";
                $this->view->getView($this,"vacaciones-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $id = ''){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = $id;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/vacaciones/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Vacaciones";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['js'] = "/GestionHumana/Procesos/Nomina/vacaciones.js";
                $this->view->getView($this,"vacaciones-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        
        public function getData(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $arrResponse = [
                    "meses"=>$this->model->selectMeses(),
                    "contratos"=>$this->model->selectContratos()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }

        public function save(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    $arrContrato = json_decode($_POST['contrato'],true);
                    if( empty($_POST['fecha_final'])  || empty($arrData)|| empty($arrContrato)){
                        $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                    }else{
                        $strFecha = strClean($_POST['fecha']);
                        $strFechaInicial = strClean($_POST['fecha_inicial']);
                        $strFechaFinal = strClean($_POST['fecha_final']);
                        $strCheckArl = strClean($_POST['check_arl']);
                        $strCheckEps = strClean($_POST['check_eps']);
                        $strCheckPara = strClean($_POST['check_para']);
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $strResolucion = strClean($_POST['resolucion']);
                        $intVigencia = explode("-",$strFecha)[0];
                        $arrMeses = [];
                        $totalValor = 0;
                        $totalVacaciones = 0;
                        foreach ($arrData as $data) {
                            array_push($arrMeses,$data['nombre']);
                            $totalValor+=$data['valor_total'];
                            $totalVacaciones+=$data['dias'];
                        }
                        $strMeses = implode(" - ",array_unique($arrMeses));
                        $strMeses = ucwords(strtolower($strMeses));
                        $opcion="";
                        if($intConsecutivo == 0){
                            if(checkPermiso("w")){
                                $opcion = 1;
                                $request = $this->model->insertData(
                                    $strFecha,
                                    $strFechaInicial,
                                    $strFechaFinal,
                                    $strCheckArl,
                                    $strCheckEps,
                                    $strCheckPara,
                                    $strMeses,
                                    $totalValor,
                                    $totalVacaciones,
                                    $arrContrato,
                                    $strResolucion,
                                    $intVigencia
                                );
                                $id = $request;
                            }
                        }else{
                            if(checkPermiso("u")){
                                $opcion = 2;
                                $id = $intConsecutivo;
                                $request = $this->model->updateData(
                                    $intConsecutivo,
                                    $strFecha,
                                    $strFechaInicial,
                                    $strFechaFinal,
                                    $strCheckArl,
                                    $strCheckEps,
                                    $strCheckPara,
                                    $strMeses,
                                    $totalValor,
                                    $totalVacaciones,
                                    $arrContrato,
                                    $strResolucion,
                                    $intVigencia
                                );
                            }
                        }
                        if($request !== "existe" && $request > 0){
                            $this->model->insertDet($id,$arrData,$arrContrato);
                            if($opcion == 1){
                                insertAuditoria("hum_auditoria","hum_funciones_id",6,"Crear",$request,"Novedad de vacaciones","hum_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                            }else{
                                insertAuditoria("hum_auditoria","hum_funciones_id",6,"Editar",$intConsecutivo,"Novedad de vacaciones","hum_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request =="existe"){
                            $arrResponse = ["status"=>false,"msg"=>"El contrato ya tiene este descuento asignado, debe pagarlo por completo o desactivarlo para crear uno nuevo."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getEdit(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectEdit($intId);
                    if(!empty($request)){
                        $arrContratos = $this->model->selectContratos();
                        $arrMeses = $this->model->selectMeses();
                        $arrDet = $request['det'];
                        $totalDet = count(is_countable($arrDet) ? $arrDet : (array) $arrDet);
                        $contrato = array_first(is_array($arrContratos) ? array_filter($arrContratos,fn($e) => $request['doc_funcionario'] == $e['tercero']) : []);
                        $contrato['salario'] = $request['salario'];
                        $request['contrato'] = $contrato;
                        $request['paga_ibc'] = $request['paga_ibc'] == "S" ? 1 : 0;
                        $request['paga_arl'] = $request['paga_arl'] == "S" ? 1 : 0;
                        $request['paga_para'] = $request['paga_para'] == "S" ? 1 : 0;
                        for ($i=0; $i < $totalDet ; $i++) {
                            $e = $arrDet[$i];
                            $e['mes'] = array_first(is_array($arrMeses) ? array_filter($arrMeses,fn($f) => $f['id'] == $e['mes']) : []);
                            $e['valor_dia'] = intval($e['valor_dia']);
                            $e['valor_total'] = intval($e['valor_total']);
                            $arrDet[$i] = $e;
                        }
                        $request['det'] = $arrDet;
                        $arrResponse = [
                        "data" => $request,
                        "status"=>true,
                        "meses"=>$arrMeses,
                        "contratos"=>$arrContratos,
                        "consecutivos"=>getConsecutivos("hum_vacaciones","num_vaca")];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("hum_vacaciones ","num_vaca")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getSearch(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $strTercero = strClean($_POST['tercero']);
                    $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strTercero);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function changeData(){
            if(checkPermiso("u","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $id = intval($_POST['id']);
                    $estado = $_POST['estado'];
                    $request = $this->model->updateStatus($id,$estado);
                    if($request == 1){
                        insertAuditoria("hum_auditoria","hum_funciones_id",6,"Editar estado",$id,"Novedad de vacaciones","hum_funciones");
                        $arrResponse = ["status"=>true];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Error"];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
