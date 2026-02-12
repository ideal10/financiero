<?php
    getTraits("GestionHumana",["LiquidacionTrait"]);
    class Liquidacion extends Controllers{
        use LiquidacionTrait;
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function buscarPlanilla(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/planilla/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['vue'] =true;
                $data['titulo_pagina'] = "Planilla";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"planilla-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crearPlanilla(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                ];
                $data['vue'] =true;
                $data['titulo_pagina'] = "Planilla";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"planilla-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function verPlanilla($params){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($params);
                $request = $this->model->selectLiquidacion($intId);
                $estado = $request['estado'];
                $flag = false;
                if($estado == "S" && $request['solicitud'] =='' && $request['tipo'] == 2 && checkPermiso("u")){
                    $flag = true;
                }
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/planilla/crear"],
                    "guardar" => ["mostrar"=>$flag ,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/ver/$intId"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData()"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                ];
                $data['vue'] =true;
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Planilla";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"planilla-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/pagos/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['vue'] =true;
                $data['titulo_pagina'] = "Pago empleados y descuentos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"pagos-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                ];
                $data['vue'] =true;
                $data['titulo_pagina'] = "Pago empleados y descuentos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"pagos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($params);
                $request = $this->model->selectLiquidacion($intId);
                $estado = $request['estado'];
                $flag = false;
                if($estado == "S" && $request['solicitud'] =='' && !$request['planilla'] && checkPermiso("u")){
                    $flag = true;
                }
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/pagos/crear"],
                    "guardar" => ["mostrar"=>$flag,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/ver/$intId"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData()"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                ];
                $data['vue'] =true;
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Pago empleados y descuentos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"pagos-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intTipo = intval($_POST['tipo']);
                $data['modulo'] = "GESTIÓN HUMANA";
                if($intTipo == 1){
                    $data['titulo_pagina'] = "PAGO EMPLEADOS Y DESCUENTOS";
                    $data['nombre_archivo'] ="liquidacion_pago_empleados_descuentos_".rand()*1000;
                    $this->view->getView($this,"pagos-excel",$data);
                }else{
                    $data['titulo_pagina'] = "PLANILLA";
                    $data['nombre_archivo'] ="liquidacion_planilla_".rand()*1000;
                    $this->view->getView($this,"planilla-excel",$data);
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getData(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $intTipo = intval($_POST['tipo']);
                    $intRetroactivo = intval($_POST['retroactivo']);
                    if($intTipo == 1 || $intRetroactivo == 1){
                        $request = $this->model->selectNovedades($intRetroactivo);
                    }else{
                        $request = $this->model->selectLiquidaciones();
                    }
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function save(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $arrData = json_decode($_POST['data'],true);
                $arrNovedad = json_decode($_POST['novedad'],true);
                $arrLiquidaciones = json_decode($_POST['liquidaciones'],true);
                
                if( empty($arrData)){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    try {
                        $this->model->beginTransaction();
                        $this->model->commit();
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $strFecha = strClean($_POST['fecha']);
                        $intMes = intval($arrNovedad['mes']);
                        $intVigencia = intval($arrNovedad['vigencia']);
                        $intRetroactivo = intval($_POST['retroactivo']);
                        $strDescripcion ="";
                        $intTipo = intval($_POST['tipo_pago']);
                        $intIdNovedad = intval($arrNovedad['id']);
                        $arrDescuentos = json_decode($_POST['descuentos'],true);
                        $arrRetenciones = json_decode($_POST['retenciones'],true);
                        $opcion = 2;
                        if($intConsecutivo == 0 ){
                            $opcion = 1;
                            if($intTipo == 1){
                                $strDescripcion = strClean($arrNovedad['descripcion']);
                            }else if($intTipo == 2){
                                $fecha = date_create($strFecha);
                                $intVigencia = date_format($fecha,"Y");
                                $intMes = date_format($fecha,"m");
                                $intMes = substr($intMes,0,1) == 0 ? substr($intMes,1,1) : $intMes;
                                $intIdNovedad = 0;
                                $strDescripcion = "Planilla para pagos ".implode(",",array_column($arrLiquidaciones,"id"));
                            }
                            $strDescripcion = $intRetroactivo ? "Retroactivos - ".$strDescripcion : $strDescripcion;
                            $request = $this->model->insertLiquidacion($strFecha,$intMes,$intVigencia,$intIdNovedad,$strDescripcion,$intRetroactivo,$intTipo,$arrLiquidaciones);
                        }

                        if($opcion == 1){
                            $this->model->insertLiquidacionDet($request,$arrData,$arrDescuentos,$arrRetenciones,$intTipo);
                            insertAuditoria("hum_auditoria","hum_funciones_id",4,"Crear",$request,"Liquidaciones de nomina","hum_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            $this->model->updateLiquidacionDet($intConsecutivo,$arrData,$intTipo);
                            insertAuditoria("hum_auditoria","hum_funciones_id",4,"Editar",$intConsecutivo,"Liquidaciones de nomina","hum_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.");
                        } 

                        if($request > 0 || $intConsecutivo > 0){
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                        }
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.","error"=>$e->getMessage());
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getEdit(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($_POST['codigo']);
                $intTipo = intval($_POST['tipo']);
                $request = $this->model->selectLiquidacion($intId);
                if(!empty($request)){
                    $arrLiquidacion = [];
                    $arrDet = $request['detalle'];
                    $arrTerceros = array_values(array_unique(array_column($arrDet,"documento")));
                    $netoAporteCcf = 0;
                    $netoAporteArl = 0;
                    $netoAporteIcbf = 0;
                    $netoAporteSena = 0;
                    $netoAporteEsap = 0;
                    $netoAporteIns = 0;
                    $netoValor = 0;
                    $netoFsp = 0;
                    $netoSaludEmpleado = 0;
                    $netoSaludEmpresa = 0;
                    $valorNetoSalud = 0;
                    $valorNetoPension=0;
                    $valorNetoSaludEmpleado = 0;
                    $valorNetoPensionEmpleado=0;
                    $valorNetoFondoEmpleado = 0;
                    $netoTotalSalud = 0;
                    $netoPensionEmpleado = 0;
                    $netoPensionEmpresa = 0;
                    $netoPensionTotal = 0;
                    $netoRetencion = 0;
                    $netoOtrosDescuentos = 0;
                    $netoTotalDescuentos = 0;
                    $netoTotalPagado = 0;
                    $netoTotalEmpleado = 0;
                    $netoTotalResultado = 0;
                    foreach ($arrTerceros as $tercero) {
                        $detalle = array_values(array_filter($arrDet,function($e)use($tercero){return $tercero == $e['documento'];}));
                        $totalValor = 0;
                        $totalBaseIBC = 0;
                        $totalBasePara = 0;
                        $totalBaseArl = 0;
                        $totalSaludEmpleado = 0;
                        $totalSaludEmpresa = 0;
                        $totalPensionEmpleado = 0;
                        $totalPensionEmpresa = 0;
                        $valorTotalPensionEmpleado = 0;
                        $valorTotalSaludEmpleado = 0;
                        $valorTotalFondoEmpleado = 0;
                        $totalSalud = 0;
                        $totalPension = 0;
                        $totalFondoSolidario = 0;
                        $totalArl = 0;
                        $totalRetencion = 0;
                        $totalOtroDesc = 0;
                        $totalDescuentos = 0;
                        $totalNeto = 0;
                        $totalAporteCcf=0;
                        $totalAporteSena = 0;
                        $totalAporteIcbf = 0;
                        $totalAporteInst = 0;
                        $totalAporteEsap = 0;
                        $totalEmpleado = 0;
                        $totalResultado = 0;
                        foreach ($detalle as $det) {
                            $valorTotalPensionEmpleado +=$det['pension_empleado'];
                            $valorTotalSaludEmpleado +=$det['salud_empleado'];
                            $valorTotalFondoEmpleado +=$det['fondo_empleado'];
                            $totalBaseIBC+=$det['valor_ibc'];
                            $totalBasePara +=$det['valor_ibc_para'];
                            $totalBaseArl +=$det['valor_ibc_arl'];
                            $totalSaludEmpleado +=$det['valor_salud_empleado'];
                            $totalSaludEmpresa +=$det['valor_salud_empresa'];
                            $totalPensionEmpleado +=$det['valor_pension_empleado'];
                            $totalPensionEmpresa +=$det['valor_pension_empresa'];
                            $totalSalud +=$det['valor_total_salud'];
                            $totalPension +=$det['valor_total_pension'];
                            $totalFondoSolidario +=$det['valor_fondo'];
                            $totalArl+=$det['valor_arl'];
                            $totalOtroDesc+=$det['valor_descuento'];
                            $totalRetencion+=$det['valor_retencion'];
                            $totalDescuentos+=$det['valor_total_descuentos'];
                            $totalAporteCcf+=$det['valor_aporte_ccf'];
                            $totalAporteEsap+=$det['valor_aporte_esap'];
                            $totalAporteIcbf+=$det['valor_aporte_icbf'];
                            $totalAporteInst+=$det['valor_aporte_inst'];
                            $totalAporteSena+=$det['valor_aporte_sena'];
                            $totalResultado +=$det['resultado'];
                            $totalEmpleado +=$det['valor_empleado'];
                            $totalNeto += $det['valor_neto'];
                            $totalValor+=$det['total'];
                            array_push($arrLiquidacion,array(
                                "type"=>"det",
                                "tipo_pago"=>$det['tipo_pago'],
                                "id"=>$det['id'],
                                "nombre"=>$det['descripcion'],
                                "nombre_tercero"=>$det['nombre'],
                                "documento"=>$det['documento'],
                                "salario"=>$det['salario'],
                                "dias"=>$det['dias'],
                                "total"=>$det['total'],
                                "valor_ibc"=>$det['valor_ibc'],
                                "valor_ibc_para"=>$det['valor_ibc_para'],
                                "valor_ibc_arl"=>$det['valor_ibc_arl'],
                                "valor_arl"=>$det['valor_arl'],
                                "valor_salud_empleado"=>$det['valor_salud_empleado'],
                                "valor_salud_empresa"=>$det['valor_salud_empresa'],
                                "valor_total_salud"=>$det['valor_total_salud'],
                                "valor_pension_empleado"=>$det['valor_pension_empleado'],
                                "valor_pension_empresa"=>$det['valor_pension_empresa'],
                                "valor_total_pension"=>$det['valor_total_pension'],
                                "valor_fondo"=>$det['valor_fondo'],
                                "valor_retencion"=>$det['valor_retencion'],
                                "valor_descuento"=>$det['valor_descuento'],
                                "valor_total_descuentos"=>$det['valor_total_descuentos'],
                                "valor_neto"=>$det['valor_neto'],
                                "valor_aporte_ccf"=>$det['valor_aporte_ccf'],
                                "valor_aporte_sena"=>$det['valor_aporte_sena'],
                                "valor_aporte_icbf"=>$det['valor_aporte_icbf'],
                                "valor_aporte_inst"=>$det['valor_aporte_inst'],
                                "valor_aporte_esap"=>$det['valor_aporte_esap'],
                                "valor_empleado"=>$det['valor_empleado'],
                                "pension_empleado"=>$det['pension_empleado'],
                                "salud_empleado"=>$det['salud_empleado'],
                                "fondo_empleado"=>$det['fondo_empleado'],
                                "pension"=>$det['pension_empleado']+$det['valor_pension_empresa'],
                                "salud"=>$det['salud_empleado']+$det['valor_salud_empresa'],
                                "resultado"=>$det['resultado'],
                                "descuentos"=>$det['descuentos'],
                                "sector"=>$det['sector'],
                                "cargo"=>$det['nombre_cargo'],
                                "vinculacion"=>$det['vinculacion'],
                                "ptto_salario"=>$det['ptto_salario'],
                                "ptto_pago"=>$det['ptto_pago'],
                                "ptto_para"=>$det['ptto_para'],
                                "bpin"=>$det['bpin'],
                                "meta"=>$det['meta'],
                                "indicador"=>$det['indicador'],
                                "fuente"=>$det['fuente'],
                                "cesantias"=>$det['cesantias'],
                                "tercero_eps"=>$det['tercero_eps'],
                                "tercero_arl"=>$det['tercero_arl'],
                                "tercero_afp"=>$det['tercero_afp'],
                                "tercero_fondo"=>$det['tercero_fondo'],
                                "seccion"=>$det['seccion'],
                                "tipo_contrato"=>$det['tipo_contrato'],
                                "tipo_fondo"=>$det['tipo_fondo'],
                                "centro"=>$det['centro'],

                                "valor_arl_formato"=>formatNum($det['valor_arl'],0,",","."),
                                "valor_salud_empleado_formato"=>formatNum($det['valor_salud_empleado'],0,",","."),
                                "valor_salud_empresa_formato"=>formatNum($det['valor_salud_empresa'],0,",","."),
                                "valor_pension_empleado_formato"=>formatNum($det['valor_pension_empleado'],0,",","."),
                                "valor_pension_empresa_formato"=>formatNum($det['valor_pension_empresa'],0,",","."),
                                "valor_fondo_formato"=>formatNum($det['valor_fondo'],0,",","."),
                                "valor_aporte_ccf_formato"=>formatNum($det['valor_aporte_ccf'],0,",","."),
                                "valor_aporte_sena_formato"=>formatNum($det['valor_aporte_sena'],0,",","."),
                                "valor_aporte_icbf_formato"=>formatNum($det['valor_aporte_icbf'],0,",","."),
                                "valor_aporte_inst_formato"=>formatNum($det['valor_aporte_inst'],0,",","."),
                                "valor_aporte_esap_formato"=>formatNum($det['valor_aporte_esap'],0,",","."),
                            ));
                        }
                        $valorNetoSaludEmpleado+= $valorTotalSaludEmpleado;
                        $valorNetoPensionEmpleado+=$valorTotalPensionEmpleado;
                        $valorNetoFondoEmpleado+=$valorTotalFondoEmpleado;
                        $netoAporteCcf += $totalAporteCcf;
                        $netoAporteArl += $totalArl;
                        $netoAporteIcbf += $totalAporteIcbf;
                        $netoAporteSena += $totalAporteSena;
                        $netoAporteEsap += $totalAporteEsap;
                        $netoAporteIns += $totalAporteInst;
                        $netoValor += $totalValor;
                        $netoSaludEmpleado += $totalSaludEmpleado;
                        $netoSaludEmpresa += $totalSaludEmpresa;
                        $netoTotalSalud += $totalSalud;
                        $netoPensionEmpleado += $totalPensionEmpleado;
                        $netoPensionEmpresa += $totalPensionEmpresa;
                        $netoPensionTotal += $totalPension;
                        $netoRetencion += $totalRetencion;
                        $netoOtrosDescuentos += $totalOtroDesc;
                        $netoTotalDescuentos += $totalDescuentos;
                        $netoTotalPagado += $totalNeto;
                        $netoFsp += $totalFondoSolidario;
                        $netoTotalEmpleado+=$totalEmpleado;
                        $netoTotalResultado+=$totalResultado;
                        array_push($arrLiquidacion,array(
                            "type"=>"total",
                            "total"=> array(
                                'total_valor' =>$totalValor,
                                'total_base_ibc' => $totalBaseIBC,
                                'total_base_para' => $totalBasePara,
                                'total_base_arl' => $totalBaseArl,
                                'total_arl' => $totalArl,
                                'total_salud_empleado' => $totalSaludEmpleado,
                                'total_salud_empresa' => $totalSaludEmpresa,
                                'total_salud' => $totalSalud,
                                'total_pension_empleado' => $totalPensionEmpleado,
                                'total_pension_empresa' => $totalPensionEmpresa,
                                'total_pension' => $totalPension,
                                'total_fondo' => $totalFondoSolidario,
                                'total_retencion' => $totalRetencion,
                                'total_otros_desc' => $totalOtroDesc,
                                'total_descuentos' => $totalDescuentos,
                                'total_neto' => $totalNeto,
                                'total_aporte_ccf' => $totalAporteCcf,
                                'total_aporte_sena' => $totalAporteSena,
                                'total_aporte_icbf' => $totalAporteIcbf,
                                'total_aporte_inst' => $totalAporteInst,
                                'total_aporte_esap' => $totalAporteEsap,
                                "total_empleado"=>$totalEmpleado,
                                "total_resultado"=>$totalResultado,
                                "valor_total_pension_empleado"=>$valorTotalPensionEmpleado,
                                "valor_total_salud_empleado"=>$valorTotalSaludEmpleado,
                                "valor_total_fondo_empleado"=>$valorTotalFondoEmpleado,
                                "valor_total_pension"=>($valorTotalPensionEmpleado+$totalPensionEmpresa),
                                "valor_total_salud"=>($valorTotalSaludEmpleado+$totalSaludEmpresa)
                            )
                        ));
                    }
                    $arrResponse = array(
                        "status"=>true,
                        "data"=>array(
                            "id"=>$request['id_nom'],
                            "mes"=>$request['mes'],
                            "fecha"=>$request['fecha'],
                            "estado"=>$request['estado'],
                            "vigencia"=>$request['vigencia'],
                            "detalle"=>array(
                                "liquidacion"=>$arrLiquidacion,
                                "neto"=>[
                                    "neto_ccf"=>$netoAporteCcf,
                                    "neto_arl"=>$netoAporteArl,
                                    "neto_icbf"=>$netoAporteIcbf,
                                    "neto_sena"=>$netoAporteSena,
                                    "neto_esap"=>$netoAporteEsap,
                                    "neto_inst"=>$netoAporteIns,
                                    "neto_devengado"=>$netoValor,
                                    "neto_salud_empleado"=>$netoSaludEmpleado,
                                    "neto_salud_empresa"=>$netoSaludEmpresa,
                                    "neto_total_salud"=>$netoTotalSalud,
                                    "neto_pension_empleado"=>$netoPensionEmpleado,
                                    "neto_pension_empresa"=>$netoPensionEmpresa,
                                    "neto_total_pension"=>$netoPensionTotal,
                                    "neto_fsp"=>$netoFsp,
                                    "neto_retencion"=>$netoRetencion,
                                    "neto_otros_descuentos"=>$netoOtrosDescuentos,
                                    "neto_total_descuentos"=>$netoTotalDescuentos,
                                    "neto_total_pagado"=>$netoTotalPagado,
                                    "neto_empleado"=>$netoTotalEmpleado,
                                    "neto_resultado"=>$netoTotalResultado,
                                    "valor_neto_salud_empleado"=>$valorNetoSaludEmpleado,
                                    "valor_neto_pension_empleado"=>$valorNetoPensionEmpleado,
                                    "valor_neto_fondo_empleado"=>$valorNetoFondoEmpleado,
                                    "valor_neto_salud"=>$valorNetoSaludEmpleado+$netoSaludEmpresa,
                                    "valor_neto_pension"=>$valorNetoPensionEmpleado+$netoPensionEmpresa
                                ],
                            ),
                        ),
                        "consecutivos"=>$this->model->selectConsecutivos($intTipo),
                    );
                }else{
                    $consecutivo = $this->model->selectConsecutivos($intTipo);
                    $consecutivo = $consecutivo[count($consecutivo)-1]['id'];
                    $arrResponse = array("status"=>false,"consecutivo"=>$consecutivo);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSearch(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $intTipo = intval($_POST['tipo']);
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $request = $this->model->selectLiquidacionesSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$intTipo);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function changeData(){
            if(checkPermiso("d","gestion-humana/procesos/nomina/menu")){
                $id = intval($_POST['id']);
                $intModo = intval($_POST['modo']);
                $intTipo = intval($_POST['tipo']);
                $request = $this->model->updateLiquidacion($id,$intModo,$intTipo);
                if($request == 1){
                    insertAuditoria("hum_auditoria","hum_funciones_id",4,"Anular",$id,"Liquidaciones de nomina","hum_funciones");
                    $arrResponse = array("status"=>true,"msg"=>$intModo ? "Liquidacion eliminada con éxito" : "Liquidación anulada con éxito");
                }else if($request == "existe"){
                    $arrResponse = array("status"=>false,"msg"=>"La liquidación ya tiene solicitud de cdp, deberá anularlo.");
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, inténtelo de nuevo.");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSelectNov(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $intTipo = intval($_POST['tipo']);
                    $intCodigo = intval($_POST['codigo']);
                    $intRetroactivo = intval($_POST['retroactivo']);
                    $arrLiquidaciones = json_decode($_POST['liquidaciones'],true);
                    if(empty($arrLiquidaciones)){
                        $arrNovedades = $this->model->selectNovedad($intCodigo,$intRetroactivo);
                        $arrNovedades = $this->getCalcNovedadesT($arrNovedades,$intRetroactivo,$intTipo);
                        $arrData = $this->getDataT($arrNovedades);
                    }else{
                        $arrPlanillas = [];
                        foreach ($arrLiquidaciones as $cab) {
                            $arrNovedades = $this->model->selectNovedad($cab['novedad_id'],$intRetroactivo);
                            $arrNovedades = $this->getCalcNovedadesT($arrNovedades,$intRetroactivo,$intTipo);
                            $arrData = $this->getDataT($arrNovedades,$intTipo);
                            
                            array_push($arrPlanillas,[
                                "liquidacion"=>$arrData['liquidacion'],
                                "neto"=>$arrData['neto'],
                                "id"=>$cab['novedad_id']
                            ]);
                        }
                        $arrTempData = [];
                        foreach ($arrPlanillas as $cab) {
                            $liquidacion = $cab['liquidacion'];
                            foreach ($liquidacion as $det) {
                                if($det['type'] !="total"){
                                    $total = count($arrTempData);
                                    if($total > 0){
                                        $flag = true;
                                        for ($i=0; $i < $total; $i++) { 
                                            $data = $arrTempData[$i];
                                            if($data['documento'] == $det['documento'] && $data['tipo_pago'] == $det['tipo_pago'] && 
                                            $data['nombre']==$det['nombre']){
                                                $data['valor_arl']+=$det['valor_arl'];
                                                $data['valor_salud_empresa']+=$det['valor_salud_empresa'];
                                                $data['valor_pension_empresa']+=$det['valor_pension_empresa'];
                                                $data['valor_salud_empleado']+=$det['valor_salud_empleado'];
                                                $data['valor_pension_empleado']+=$det['valor_pension_empleado'];
                                                $data['valor_aporte_ccf']+=$det['valor_aporte_ccf'];
                                                $data['valor_aporte_sena']+=$det['valor_aporte_sena'];
                                                $data['valor_aporte_icbf']+=$det['valor_aporte_icbf'];
                                                $data['valor_aporte_inst']+=$det['valor_aporte_inst'];
                                                $data['valor_aporte_esap']+=$det['valor_aporte_esap'];
                                                $arrTempData[$i] = $data;
                                                $flag = false;
                                                break;
                                            }
                                            
                                        }
                                        if($flag){array_push($arrTempData,$det); }
                                    }else{
                                        array_push($arrTempData,$det);
                                    }
                                }
                            }
                        }
                        $arrTerceros = array_unique(array_column($arrTempData,"documento"));
                        $arrData = [];
                        $netoTotalAporteCcf = 0;
                        $netoTotalAporteEsap = 0;
                        $netoTotalAporteIcbf = 0;
                        $netoTotalAporteInst = 0;
                        $netoTotalAporteSena = 0;
                        $netoTotalArl = 0;
                        $netoTotalPensionEmpresa = 0;
                        $netoTotalSaludEmpresa = 0;
                        $netoTotalPensionEmpleado = 0;
                        $netoTotalSaludEmpleado = 0;
                        $netoTotalFondo = 0;
                        $netoPago = 0;
                        $netoTotalValor = 0;
                        $netoTotalEmpleado = 0;
                        $netoTotalResultado = 0;
                        foreach ($arrTerceros as $tercero) {
                            $arr = array_filter($arrTempData,function($e)use($tercero){ return $tercero == $e['documento'];});
                            $totalAporteCcf = 0;
                            $totalAporteEsap = 0;
                            $totalAporteIcbf = 0;
                            $totalAporteInst = 0;
                            $totalAporteSena = 0;
                            $totalArl = 0;
                            $totalPensionEmpresa = 0;
                            $totalPensionEmpleado = 0;
                            $totalSaludEmpresa = 0;
                            $totalSaludEmpleado = 0;
                            $totalPago = 0;
                            $totalValor = 0;
                            $totalEmpleado = 0;
                            $totalResultado = 0;
                            $totalFondo = 0;
                            $arrPagoSalario = array_filter($arr,function($e){return $e['tipo_pago'] == "01";});
                            if(count($arrPagoSalario) > 0){
                                $keys = array_keys($arrPagoSalario);
                                $diasSalario = $arrPagoSalario[$keys[1]]['dias'];
                                $diasNovedad = $arrPagoSalario[$keys[0]]['dias'];
                                $totalDias = $diasNovedad+$diasSalario;
                                if($totalDias > 30){
                                    $arr[$keys[1]]['dias'] = $diasSalario-1;
                                }
                            }
                            foreach ($arr as $det) {
                                if($det['tipo_pago'] != 40){
                                    $valorNeto = $det['valor_aporte_ccf']+$det['valor_aporte_esap']+$det['valor_aporte_icbf']+$det['valor_aporte_inst']
                                    +$det['valor_aporte_sena']+$det['valor_arl']+$det['valor_pension_empresa']+$det['valor_salud_empresa'];
                                    $valorNetoEmpleado = $det['valor_fondo']+$det['valor_pension_empleado']+$det['valor_salud_empleado'];
                                    $resultado = $valorNeto+$valorNetoEmpleado;
                                    $totalPago +=$valorNeto;
                                    $totalFondo +=$det['valor_fondo'];
                                    $totalAporteCcf += $det['valor_aporte_ccf'];
                                    $totalAporteEsap += $det['valor_aporte_esap'];
                                    $totalAporteIcbf += $det['valor_aporte_icbf'];
                                    $totalAporteInst += $det['valor_aporte_inst'];
                                    $totalAporteSena += $det['valor_aporte_sena'];
                                    $totalArl += $det['valor_arl'];
                                    $totalPensionEmpresa += $det['valor_pension_empresa'];
                                    $totalSaludEmpresa += $det['valor_salud_empresa'];
                                    $totalPensionEmpleado += $det['valor_pension_empleado'];
                                    $totalSaludEmpleado += $det['valor_salud_empleado'];
                                    $totalValor += $det['total'];
                                    $totalEmpleado+=$valorNetoEmpleado;
                                    $totalResultado+=$resultado;
                                    $det['valor_neto'] = $valorNeto;
                                    $det['valor_empleado'] = $valorNetoEmpleado;
                                    $det['resultado'] = $resultado;
    
                                    $det["valor_arl_formato"]=formatNum($det['valor_arl'],0,",",".");
                                    $det["valor_salud_empleado_formato"]=formatNum($det['valor_salud_empleado'],0,",",".");
                                    $det["valor_salud_empresa_formato"]=formatNum($det['valor_salud_empresa'],0,",",".");
                                    $det["valor_pension_empleado_formato"]=formatNum($det['valor_pension_empleado'],0,",",".");
                                    $det["valor_pension_empresa_formato"]=formatNum($det['valor_pension_empresa'],0,",",".");
                                    $det["valor_fondo_formato"]=formatNum($det['valor_fondo'],0,",",".");
                                    $det["valor_aporte_ccf_formato"]=formatNum($det['valor_aporte_ccf'],0,",",".");
                                    $det["valor_aporte_sena_formato"]=formatNum($det['valor_aporte_sena'],0,",",".");
                                    $det["valor_aporte_icbf_formato"]=formatNum($det['valor_aporte_icbf'],0,",",".");
                                    $det["valor_aporte_inst_formato"]=formatNum($det['valor_aporte_inst'],0,",",".");
                                    $det["valor_aporte_esap_formato"]=formatNum($det['valor_aporte_esap'],0,",",".");
                                    array_push($arrData,$det);
                                }
                            }
                            $netoTotalAporteCcf += $totalAporteCcf;
                            $netoTotalAporteEsap += $totalAporteEsap;
                            $netoTotalAporteIcbf += $totalAporteIcbf;
                            $netoTotalAporteInst += $totalAporteInst;
                            $netoTotalAporteSena += $totalAporteSena;
                            $netoTotalArl += $totalArl;
                            $netoTotalFondo += $totalFondo;
                            $netoTotalPensionEmpresa += $totalPensionEmpresa;
                            $netoTotalSaludEmpresa += $totalSaludEmpresa;
                            $netoTotalPensionEmpleado += $totalPensionEmpleado;
                            $netoTotalSaludEmpleado += $totalSaludEmpleado;
                            $netoTotalEmpleado+=$totalEmpleado;
                            $netoTotalResultado+=$totalResultado;
                            $netoPago +=$totalPago;
                            $netoTotalValor +=$totalValor;
                            array_push($arrData,[
                                "type"=>"total",
                                "total"=>[
                                    "total_aporte_ccf"=>$totalAporteCcf,
                                    "total_aporte_esap"=>$totalAporteEsap,
                                    "total_aporte_icbf"=>$totalAporteIcbf,
                                    "total_aporte_inst"=>$totalAporteInst,
                                    "total_aporte_sena"=>$totalAporteSena,
                                    "total_arl"=>$totalArl,
                                    "total_fondo"=>$totalFondo,
                                    "total_pension_empresa"=>$totalPensionEmpresa,
                                    "total_salud_empresa"=>$totalSaludEmpresa,
                                    "total_pension_empleado"=>$totalPensionEmpleado,
                                    "total_salud_empleado"=>$totalSaludEmpleado,
                                    "total_salud"=>$totalSaludEmpresa+$totalSaludEmpleado,
                                    "total_pension"=>$totalPensionEmpresa+$totalPensionEmpleado,
                                    "total_neto"=>$totalPago,
                                    "total_valor"=>$totalValor,
                                    "total_base_ibc"=>0,
                                    "total_base_para"=>0,
                                    "total_base_arl"=>0,
                                    "total_empleado"=>$totalEmpleado,
                                    "total_resultado"=>$totalResultado,
                                ]
                            ]);
                        }
                        $data['liquidacion'] = $arrData;
                        $data['descuentos'] = [];
                        $data['retenciones'] = [];
                        $data['neto'] = [
                            "neto_devengado"=>$netoTotalValor,
                            "neto_ccf"=>$netoTotalAporteCcf,
                            "neto_esap"=>$netoTotalAporteEsap,
                            "neto_icbf"=>$netoTotalAporteIcbf,
                            "neto_inst"=>$netoTotalAporteInst,
                            "neto_sena"=>$netoTotalAporteSena,
                            "neto_arl"=>$netoTotalArl,
                            "neto_pension_empresa"=>$netoTotalPensionEmpresa,
                            "neto_pension_empleado"=>$netoTotalPensionEmpleado,
                            "neto_fondo"=>$netoTotalFondo,
                            "neto_pension"=>$netoTotalPensionEmpresa+$netoTotalPensionEmpleado,
                            "neto_salud_empresa"=>$netoTotalSaludEmpresa,
                            "neto_salud_empleado"=>$netoTotalSaludEmpleado,
                            "neto_salud"=>$netoTotalSaludEmpleado+$netoTotalSaludEmpresa,
                            "neto_pago"=>$netoPago,
                            "neto_empleado"=>$netoTotalEmpleado,
                            "neto_resultado"=>$netoTotalResultado,
                        ] ;
                        $arrData = $data;
                    }
                    echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
