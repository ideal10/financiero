<?php
namespace App\Http\Controllers\GestionHumana\Reportes;

use App\Http\Controllers\Controller;

    class DesprendibleNominaController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:gestion-humana/reportes/reportes-nomina');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        public function reporte(){
            if(checkPermiso("r","gestion-humana/reportes/desprendible")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/reportes/desprendible"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportarDatos()"],
                ];
                $data['titulo_pagina'] = "Desprendible de nómina";
                $data['nombre_tipo_pagina'] = "Reporte";
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Reportes/desprendible_nomina.js";
                $this->view->getView($this,"desprendible-nomina",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function pdf(string $id = '', string $fechaInicial = '', string $fechaFinal = '', string $codigo = '', string $mes = ''){
            if(checkPermiso("r","gestion-humana/reportes/desprendible")){
                $intId = intval($id);
                $strFechaInicial = strClean($fechaInicial);
                $strFechaFinal = strClean($fechaFinal);
                $intMes = strClean($mes);
                $strCodigo = strClean($codigo);
                $request = $this->calcularReporte($intId,$strFechaInicial,$strFechaFinal,$intMes,$strCodigo);
                $data['fecha_inicial'] =!empty($strFechaInicial) && ($legacyDate = date_create($strFechaInicial)) instanceof \DateTimeInterface ? date_format($legacyDate,"d/m/Y") : "";
                $data['fecha_final'] =!empty($strFechaFinal) && ($legacyDate = date_create($strFechaFinal)) instanceof \DateTimeInterface ? date_format($legacyDate,"d/m/Y") : "";
                $data['titulo_pagina'] = "DESPRENDIBLE DE NÓMINA";
                $data['modulo'] = "GESTIÓN HUMANA";
                $data['nombre_archivo'] ="desprendible_nomina_".random_int(0, mt_getrandmax())*1000;
                $data['data'] = $request;
                $this->view->getView($this,"desprendible-nomina-pdf",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getData(){
            if(checkPermiso("r","gestion-humana/reportes/desprendible")){
                echo json_encode(getMeses(false),JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getBuscar(){
            if(checkPermiso("r","gestion-humana/reportes/desprendible")){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                    $strCodigo = strClean($_POST['codigo']);
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    if($strTipo == "contratos_laborales"){
                        $strTercero = strtoupper(replaceChar(strClean($_POST['tercero'])));
                        $strTipoContrato = strClean($_POST['tipo_contrato']);
                        $request = getPaginacionContratos($intPaginas,$intPaginaNow,$strBuscar,$strCodigo,$strTercero,$strTipoContrato);
                    }else if($strTipo == "variables_de_pago"){
                        $request = getPaginacionVariablesPagoNomina($intPaginas,$intPaginaNow,$strBuscar,$strCodigo);
                    }
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getDesprendible(){
            if(checkPermiso("r","gestion-humana/reportes/desprendible")){
                if($_POST){
                    $intId = intval($_POST['id']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $intMes = strClean($_POST['mes']);
                    $strCodigo = strClean($_POST['codigo']);
                    $request = $this->calcularReporte($intId,$strFechaInicial,$strFechaFinal,$intMes,$strCodigo);
                    if(!empty($request)){
                        $arrResponse = ["status"=>true,"data"=>$request];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No hay datos"];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        private function calcularReporte($intId,$strFechaInicial,$strFechaFinal,$intMes,$strCodigo){
            $arrResponse = [];
            $request = $this->model->selectLiquidacion($intId,$strFechaInicial,$strFechaFinal,$intMes,$strCodigo);
            if(!empty($request)){
                $arrLiquidacion = [];
                $totalDias = 0;
                $totalGeneralIngresos = 0;
                $totalGeneralDescuentos = 0;
                $arrNominas = array_values(array_unique(array_column($request,"id_nom")));
                foreach ($arrNominas as $nomina) {
                    $totalDescuentos = 0;
                    $totalPension=0;
                    $totalSalud=0;
                    $totalRetencion=0;
                    $totalIngresos=0;
                    $totalFondo=0;
                    $arrIngresos = [];
                    $detalle = array_values(is_array($request) ? array_filter($request,fn($e) => $nomina == $e['id_nom']) : []);
                    
                    $arrDescuentos = $this->model->selectDescuentos($intId,$nomina);
                    foreach ($arrDescuentos as $desc) {$totalDescuentos+=$desc['total'];}

                    foreach ($detalle as $det) {
                        $totalFondo +=$det['valor_fondo'];
                        $totalSalud +=$det['valor_salud_empleado'];
                        $totalPension +=$det['valor_pension_empleado'];
                        $totalRetencion+=$det['valor_retencion'];
                        $totalIngresos+=$det['total'];
                        if($det['tipo_pago'] == "01"){$totalDias+=$det['dias'];}
                        if($det['total'] > 0){
                            array_push($arrIngresos,[
                                "nombre"=>$det['descripcion'],
                                "total"=>$det['total'],
                            ]);
                        }
                    }
                    if($totalSalud > 0){
                        array_push($arrDescuentos,[
                            "nombre"=>"APORTE A SALUD",
                            "total"=>$totalSalud,
                        ]);
                    }
                    if($totalPension > 0){
                        array_push($arrDescuentos,[
                            "nombre"=>"APORTE A PENSIÓN",
                            "total"=>$totalPension,
                        ]);
                    }
                    if($totalFondo > 0){
                        array_push($arrDescuentos,[
                            "nombre"=>"FSP",
                            "total"=>$totalFondo,
                        ]);
                    }
                    /* if($totalRetencion > 0){
                        array_push($arrDescuentos,array(
                            "nombre"=>"RETENCIÓN EN LA FUENTE",
                            "total"=>$totalRetencion,
                        ));
                    } */
                    $totalDescuentos+=$totalRetencion+$totalPension+$totalSalud+$totalFondo;
                    $totalGeneralIngresos +=$totalIngresos;
                    $totalGeneralDescuentos +=$totalDescuentos;

                    array_push($arrLiquidacion,[
                        "titulo"=>"Nómina No. ".$detalle[0]['id_nom']." mes de ".$detalle[0]['mes']." del ".$detalle[0]['vigencia'],
                        "descripcion"=>$detalle[0]['concepto'],
                        "ingresos"=>is_array($arrIngresos) ? $arrIngresos : [],
                        "descuentos"=>is_array($arrDescuentos) ? $arrDescuentos: [],
                        "total_descuentos"=>$totalDescuentos,
                        "total_ingresos"=>$totalIngresos,
                        "total_neto"=>$totalIngresos-$totalDescuentos,
                    ]);
                }
                $arrTercero = [
                    "nombre"=>$request[0]['documento'],
                    "tercero"=>$request[0]['nombre'],
                    "cargo"=>$request[0]['nombre_cargo'],
                    "dias"=>$totalDias,
                    "total_ingresos"=>$totalGeneralIngresos,
                    "total_descuentos"=>$totalGeneralDescuentos,
                    "neto"=>$totalGeneralIngresos-$totalGeneralDescuentos
                ];
                $arrResponse = ["data"=>$arrLiquidacion,"tercero"=>$arrTercero];
            }
            return $arrResponse;
        }
    }
?>
