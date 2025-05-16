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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscar"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "teso";
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function verEmpleados($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscar"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "teso";
                $data['consecutivo'] = $params;
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarEmpleados(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/TesoEgresoNomina/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscar"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "teso";
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-buscar",$data);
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
                        //$intConsecutivo = intval($_POST['consecutivo']);
                        $intValorTotal = intval($_POST['total']);
                        $request = $this->model->insertEgreso($arrNomina,$arrBanco,$strFecha,$strFormaPago,$strMedioPago,$strTransferencia);
                        if($request > 0){
                            $requestComp = setComprobanteCab($request,$strFecha,$arrNomina['descripcion'],$intValorTotal,17);
                            if($requestComp > 0){
                                $strMes = $arrNomina['detalle']['mes'];
                                $arrDetalle = $this->orderData($arrNomina['detalle']['liquidacion'],$strMes);
                                $this->insertComprobanteDet($arrLiquidacion['nomina'],$detalle);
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
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $strLiquidacion = strtoupper(replaceChar(strClean($_POST['liquidacion'])));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    if($strTipo == "buscar"){
                        //$request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$strPlaca,$strTercero,$strCodigo,$strEstado);
                    }else if($strTipo == "nominas"){
                        if($strBuscar != ""){$strCodigo = $strBuscar;}
                        $request = getPaginacionNominasAprobadas($intPaginas,$intPaginaNow, $strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                        $arrData = $request['data'];
                        $total = count($arrData);
                        for ($i=0; $i < $total ; $i++) {
                            $arrData[$i]['detalle'] = $this->getLiquidacion($arrData[$i]['nomina']);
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
        public function getLiquidacion(int $intId){
            $request = $this->model->selectLiquidacion($intId);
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
        public function orderData(array $detalle,string $strMes){
            $detalle = array_values(array_filter($detalle,function($e){return $e['type'] != "total";}));
            $total = count($detalle);
            $arrCuentas = [];
            if($total > 0){
                $arrVariablesPago = $this->model->selectVariablesPago();
                $arrSectores = $this->model->selectCuentasSectores();
                $arrParametros = $this->model->selectParametrosNomina();
                $arrVariablesPara = $this->model->selectVariablesPara();

                $arrSueldo = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sueldo'];}))[0];
                $arrTransporte = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['aux_transporte'];}))[0];
                $arrAlimento = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sub_alimentacion'];}))[0];
                $arrPensionEmpresa = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['pension_empleador'] && $e['sector']=="privado";}))[0];
                $arrPensionEmpleado = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['pension_empleado'];}))[0];
                $arrSaludEmpresa = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['salud_empleador'];}))[0];
                $arrSaludEmpleado = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['salud_empleado'];}))[0];
                $arrCcf = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['cajacompensacion'];}))[0];
                $arrArl = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['arp'];}))[0];
                $arrIcbf = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['icbf'];}))[0];
                $arrSena = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sena'];}))[0];
                $arrEsap = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['esap'];}))[0];
                $arrInst = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['iti'];}))[0];
                for ($i=0; $i < $total ; $i++) {
                    $det = $detalle[$i];
                    $det['cuenta_sector'] ="";
                    if($det['indicador_producto'] != ""){
                        $sector = substr($det['indicador_producto'],0,2);
                        $cuenta = array_values(array_filter($arrSectores,function($e) use($sector){return $e['id_sector'] == $sector;}))[0];
                        $det['cuenta_sector'] = $cuenta['id_cuenta'];
                    }
                    if($det['ptto_salario'] == "I"){
                        $det['ptto_salario'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_salario'] == "G"){
                        $det['ptto_salario'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }
                    if($det['ptto_para'] == "I"){
                        $det['ptto_para'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_para'] == "G"){
                        $det['ptto_para'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }
                    if($det['ptto_pago'] == "I"){
                        $det['ptto_pago'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_pago'] == "G"){
                        $det['ptto_pago'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }

                    /********************************Salarios y otros pagos*********************************** */
                    //Salarios
                    if($det['total'] > 0 && $det['tipo_pago'] == "01"){
                        $tipo = $det['ptto_para'] =="IN" ? $arrSueldo['inversion'] : $det['ptto_para'] =="F" ? $arrSueldo['funcionamiento'] : $arrSueldo['gastoscomerc'];
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                            "sector"=>$det['cuenta_sector'],
                        ];
                        array_push($arrCuentas,$data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes);}
                    }
                    //Transporte
                    if($det['total'] > 0 && $det['tipo_pago'] == "05"){
                        $tipo = $det['ptto_para'] =="IN" ? $arrTransporte['inversion'] : $det['ptto_para'] =="F" ? $arrTransporte['funcionamiento'] : $arrTransporte['gastoscomerc'];
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                            "sector"=>$det['cuenta_sector'],
                        ];
                        array_push($arrCuentas, $data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes);}
                    }
                    //Alimentación
                    if($det['total'] > 0 && $det['tipo_pago'] == "04"){
                        $tipo = $det['ptto_para'] =="IN" ? $arrAlimento['inversion'] : $det['ptto_para'] =="F" ? $arrAlimento['funcionamiento'] : $arrAlimento['gastoscomerc'];
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                            "sector"=>$det['cuenta_sector'],
                        ];
                        array_push($arrCuentas, $data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes);}
                    }
                    //Otros pagos
                    if($det['total'] > 0 && $det['tipo_pago'] != "01" && $det['tipo_pago'] != "04" && $det['tipo_pago'] != "05"){
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_pago'],
                            "cod_pago"=>$det['cod_pago'],
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                            "sector"=>$det['cuenta_sector'],
                        ];
                        array_push($arrCuentas,$data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes);}
                    }
                    /********************************Seguridad social*********************************** */
                    //Pension empresa
                    if($det['valor_pension_empresa'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrPensionEmpresa['inversion'] : $det['ptto_para'] =="F" ? $arrPensionEmpresa['funcionamiento'] : $arrPensionEmpresa['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_pension_empresa'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte pensión empleador mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //Pension empleado
                    if($det['valor_pension_empleado'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrPensionEmpleado['inversion'] : $det['ptto_para'] =="F" ? $arrPensionEmpleado['funcionamiento'] : $arrPensionEmpleado['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_pension_empleado'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte pensión empleado mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //Salud empresa
                    if($det['valor_salud_empresa'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrSaludEmpresa['inversion'] : $det['ptto_para'] =="F" ? $arrSaludEmpresa['funcionamiento'] : $arrSaludEmpresa['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_salud_empresa'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte salud empleador mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //Salud empleado
                    if($det['valor_salud_empleado'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrSaludEmpleado['inversion'] : $det['ptto_para'] =="F" ? $arrSaludEmpleado['funcionamiento'] : $arrSaludEmpleado['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_salud_empleado'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte salud empleado mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    /********************************Parafiscales*********************************** */
                    //CCF
                    if($det['valor_aporte_ccf'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrCcf['inversion'] : $det['ptto_para'] =="F" ? $arrCcf['funcionamiento'] : $arrCcf['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_ccf'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte caja compensación mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //ARL
                    if($det['valor_arl'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrArl['inversion'] : $det['ptto_para'] =="F" ? $arrArl['funcionamiento'] : $arrArl['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_arl'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ARL mes de ".$strMes,
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //ICBF
                    if($det['valor_aporte_icbf'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrIcbf['inversion'] : $det['ptto_para'] =="F" ? $arrIcbf['funcionamiento'] : $arrIcbf['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_icbf'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ICBF mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //SENA
                    if($det['valor_aporte_sena'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrSena['inversion'] : $det['ptto_para'] =="F" ? $arrSena['funcionamiento'] : $arrSena['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_sena'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte SENA mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //ESAP
                    if($det['valor_aporte_esap'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrEsap['inversion'] : $det['ptto_para'] =="F" ? $arrEsap['funcionamiento'] : $arrEsap['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_esap'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ESAP mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                    //Institutos
                    if($det['valor_aporte_esap'] > 0){
                        $tipo = $det['ptto_para'] =="IN" ? $arrInst['inversion'] : $det['ptto_para'] =="F" ? $arrInst['funcionamiento'] : $arrInst['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_aporte_esap'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte institutos técnicos mes de ".$strMes,
                                "sector"=>$det['cuenta_sector'],
                                "cod_para"=>$tipo
                            ]
                        );
                    }
                }
            }
            return $arrCuentas;
        }
        public function setDescuentos($arrData,$arrDescuentos,$det,$strMes){
            foreach ($arrDescuentos as $desc) {
                $documento = $det['documento'];
                $cuenta="";
                $tipoRetencion = $desc['tipo_retencion'];
                if($desc['tipo_descuento'] =="DE"){
                    $arrCuenta = $this->model->selectCuentaDescuento($desc['tipo_retencion']);
                    $cuenta = $arrCuenta['cuenta'];
                    $documento = $arrCuenta['beneficiario'];
                }else{
                    $tipoRetencion = $this->model->selectCuentaRetencion($tipoRetencion);
                }
                array_push($arrData,[
                        "centro_costo"=>$det['centro_costo'],
                        "documento"=>$documento,
                        "total"=>$desc['valor'],
                        "tipo"=>$det['tipo'],
                        "cod_pago"=>$det['cod_pago'],
                        "detalle"=>$desc['descripcion']." mes de ".$strMes,
                        "sector"=>"",
                        "tipo_descuento"=>$desc['tipo_descuento'],
                        "tipo_retencion"=>$tipoRetencion,
                        "cuenta"=>$cuenta
                    ]
                );
            }
            return $arrData;
        }
    }
?>
