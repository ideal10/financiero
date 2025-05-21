<?php
    class TesoEgresoNomina extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function menu(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/menu"],
                ];
                $data['titulo_pagina'] = "Egreso de nómina";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['modulo'] = "teso";
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearEmpleados(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarEmpleados"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crearEmpleados"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarEmpleados"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "teso";
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-empleados-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearPlanilla(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarPlanilla"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crearPlanilla"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarPlanilla"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "teso";
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function verEmpleados($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crearEmpleados"],
                    "guardar" => ["mostrar"=>false,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarEmpleados"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/verEmpleados/".$params],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/TesoEgresoNomina/pdf/".$params."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarEmpleados"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "teso";
                $data['consecutivo'] = $params;
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-empleados-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarEmpleados(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crearEmpleados"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarEmpleados"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "teso";
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-empleados-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function pdf($params){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "COMPROBANTE EGRESO DE NOMINA";
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] ="comprobante_egreso_nomina_".rand()*1000;
                $data['data'] = $this->model->selectDatos($params);
                $this->view->getView($this,"teso-egreso-nomina-pdf-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function excel(){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "PAGO A EMPLEADOS EGRESOS DE NOMINA";
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] ="pago_empleados_egreso_nomina_".rand()*1000;
                $this->view->getView($this,"teso-egreso-nomina-excel-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function setEgreso(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrBanco = json_decode($_POST['banco'],true);
                    $arrNomina = json_decode($_POST['nomina'],true);
                    if(empty($_POST['forma_pago']) || empty($_POST['medio_pago']) || $arrBanco['cuenta_banco'] == "" || $arrNomina['id'] == "" ||  $arrNomina['descripcion'] == ""){
                        $arrResponse = array("status"=>false,"msg"=>"Todos los campos con (*) son obligatorios");
                    }else if(empty($arrNomina['detalle']['liquidacion'])){
                        $arrResponse = array("status"=>false,"msg"=>"Debe pagar al menos un tercero");
                    }else{
                        $strFecha = strClean($_POST['fecha']);
                        $strFormaPago = strtolower(strClean($_POST['forma_pago']));
                        $strMedioPago = strtolower(strClean($_POST['medio_pago']));
                        $strTransferencia = strtoupper(strClean($_POST['numero_transferencia']));
                        $intVigencia = $arrNomina['vigencia'];
                        $intTipoEgreso = intval($_POST['tipo_egreso']);
                        //$intConsecutivo = intval($_POST['consecutivo']);
                        $intValorTotal = intval($_POST['total']);
                        $request = $this->model->insertEgreso($arrNomina,$arrBanco,$strFecha,$strFormaPago,$strMedioPago,$strTransferencia,$intVigencia,$intTipoEgreso);
                        if($request > 0){
                            $requestComp = setComprobanteCab($request,$strFecha,$arrNomina['descripcion'],$intValorTotal,17);
                            if($requestComp > 0){
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.");
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"Error al guardar en contabilidad.");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.");
                        }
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
                    if($strTipo == "buscar"){
                        $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$intTipoEgreso,$strTercero,$strCodigo,$strEstado);
                    }else if($strTipo == "nominas"){
                        if($strBuscar != ""){$strCodigo = $strBuscar;}
                        $request = getPaginacionNominasAprobadas($intPaginas,$intPaginaNow, $strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                        $arrData = $request['data'];
                        $total = count($arrData);
                        for ($i=0; $i < $total ; $i++) {
                            $arrData[$i]['detalle'] = $this->getLiquidacion($arrData[$i]);
                        }
                        $request['data'] = $arrData;
                    }else if($strTipo == "bancos"){
                        $request = getPaginacionCuentasBancarias($intPaginas,$intPaginaNow,$strBuscar);
                    }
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
                    $request = $this->model->selectDatos($intId);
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
        public function getLiquidacion(array $arrNomina){
            $intId = $arrNomina['nomina'];
            $intIdCdp = $arrNomina['cdp'];
            $intVigencia = $arrNomina['vigencia'];
            $request = $this->model->selectLiquidacion($intId,$intIdCdp,$intVigencia);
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
            $netoTotalSalud = 0;
            $netoPensionEmpleado = 0;
            $netoPensionEmpresa = 0;
            $netoPensionTotal = 0;
            $netoRetencion = 0;
            $netoOtrosDescuentos = 0;
            $netoTotalDescuentos = 0;
            $netoTotalPagado = 0;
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
                foreach ($detalle as $det) {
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
                    $totalNeto += $det['valor_neto'];
                    $totalValor+=$det['total'];
                    $det['selected'] = 1;
                    $det['type']="det";
                    $det['nombre_tercero'] = $det['nombre'];
                    $det['nombre'] = $det['descripcion'];
                    array_push($arrLiquidacion,$det);
                }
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
                array_push($arrLiquidacion,array(
                    "type"=>"total",
                    "tercero"=>$tercero,
                    "selected" => 1,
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
                        )
                ));
            }
            return array(
                "liquidacion"=>$arrLiquidacion,
                "mes"=>$request['mes'],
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
                    "neto_total_pagado"=>$netoTotalPagado
                ],
            );
        }
        public function setAnular(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intConsecutivo = intval($_POST['id']);
                    $request = $this->model->selectEdit($intConsecutivo);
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
