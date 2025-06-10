<?php
    class EgresoNomina extends Controllers{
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
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Egreso de nómina";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['modulo'] = "teso";
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "teso";
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "teso";
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearDescuentos(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/Pagos/nomina/descuentos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                ];
                $data['titulo_pagina'] = "Pago de descuentos egreso de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "teso";
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-descuentos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function verEmpleados($params){
            if(!empty($_SESSION)){
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = $arrParams[1];
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/crear"],
                    "guardar" => ["mostrar"=>false,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/ver/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/tesoreria/pagos/nomina/empleados/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "teso";
                $data['consecutivo'] = $intId;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-empleados-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function verPlanilla($params){
            if(!empty($_SESSION)){
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = $arrParams[1];
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/crear"],
                    "guardar" => ["mostrar"=>false,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/ver/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/tesoreria/pagos/nomina/planilla/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "teso";
                $data['consecutivo'] = $intId;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function verDescuentos($params){
            if(!empty($_SESSION)){
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = $arrParams[1];
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/crear"],
                    "guardar" => ["mostrar"=>false,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/ver/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/tesoreria/pagos/nomina/descuentos/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                ];
                $data['titulo_pagina'] = "Pago de descuentos egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "teso";
                $data['consecutivo'] = $intId;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-descuentos-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarEmpleados(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "teso";
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-empleados-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarPlanilla(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "teso";
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarDescuentos(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago de descuentos egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "teso";
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-descuentos-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function pdf($params){
            if(!empty($_SESSION)){
                $arrParams = explode(",",$params);
                $intTipoEgreso = intval($arrParams[0]);
                $intId = intval($arrParams[1]);
                $strTitulo = "";
                $strNombreArchivo="";
                if($intTipoEgreso== 1){
                    $strTitulo = "COMPROBANTE EMPLEADO EGRESO DE NOMINA";
                    $strNombreArchivo = "comprobante_empleado_egreso_nomina_";
                }else if($intTipoEgreso== 2){
                    $strTitulo = "COMPROBANTE PLANILLA EGRESO DE NOMINA";
                    $strNombreArchivo = "comprobante_planilla_egreso_nomina_";
                }else if($intTipoEgreso== 3){
                    $strTitulo = "COMPROBANTE DESCUENTOS EGRESO DE NOMINA";
                    $strNombreArchivo = "comprobante_descuentos_egreso_nomina_";
                }

                $data['tipo_egreso'] = $intTipoEgreso;
                $data['titulo_pagina'] = $strTitulo;
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] =$strNombreArchivo.rand()*1000;
                $data['data'] = $this->model->selectDatos($intId,$intTipoEgreso);
                $this->view->getView($this,"teso-egreso-nomina-pdf-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function excel($params){
            if(!empty($_SESSION)){
                $intTipoEgreso = intval($params);
                $strTitulo = "";
                $strNombreArchivo="";
                if($intTipoEgreso== 1){
                    $strTitulo = "REPORTE EMPLEADOS EGRESO DE NOMINA";
                    $strNombreArchivo = "reporte_empleado_egreso_nomina_";
                }else if($intTipoEgreso== 2){
                    $strTitulo = "REPORTE PLANILLA EGRESO DE NOMINA";
                    $strNombreArchivo = "reporte_planilla_egreso_nomina_";
                }else if($intTipoEgreso== 3){
                    $strTitulo = "REPORTE DESCUENTOS EGRESO DE NOMINA";
                    $strNombreArchivo = "reporte_descuentos_egreso_nomina_";
                }
                $data['titulo_pagina'] = $strTitulo;
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] =$strNombreArchivo.rand()*1000;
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
                    }else if($_POST['tipo_egreso'] != 1 && empty($_POST['tercero'])){
                        $arrResponse = array("status"=>false,"msg"=>"Debe seleccionar el tercero");
                    }else{
                        $arrNomina['tercero'] = strClean($_POST['tercero']);
                        $strFecha = strClean($_POST['fecha']);
                        $strFormaPago = strtolower(strClean($_POST['forma_pago']));
                        $strMedioPago = strtolower(strClean($_POST['medio_pago']));
                        $strTransferencia = strtoupper(strClean($_POST['numero_transferencia']));
                        $intVigencia = $arrNomina['vigencia'];
                        $intTipoEgreso = intval($_POST['tipo_egreso']);
                        //$intConsecutivo = intval($_POST['consecutivo']);
                        $intValorTotal = intval($_POST['total']);
                        if($intTipoEgreso != 2 ){
                            $request = $this->model->insertEgreso($arrNomina,$arrBanco,$strFecha,$strFormaPago,$strMedioPago,$strTransferencia,$intVigencia,$intTipoEgreso);
                        }else{
                            $request = $this->model->insertEgresoPlanilla($arrNomina,$arrBanco,$strFecha,$strFormaPago,$strMedioPago,$strTransferencia,$intVigencia,$intValorTotal);
                        }
                        if($request > 0){
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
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
            if(!empty($_SESSION)){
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
        public function getLiquidacion(){
            $intIdNomina = intval($_POST['id']);
            $intTipoEgreso = intval($_POST['tipo']);
            $arrConfig = configBasica();
            $arrNomina = $this->model->selectNomina($intIdNomina);
            $intIdAprobado = $arrNomina['id'];
            $intId = $arrNomina['nomina'];
            $intIdCdp = $arrNomina['cdp'];
            $intVigencia = $arrNomina['vigencia'];

            $request = $this->model->selectLiquidacion($intId,$intIdCdp,$intVigencia);
            $strMes = $request['id_mes'] < 10 ? "0".$request['id_mes']:$request['id_mes'];
            $strFecha = $request['vigencia']."-".$strMes;
            $arrLiquidacion = [];
            $arrDet = $request['detalle'];
            $arrTerceros = array_values(array_unique(array_column($arrDet,"documento")));
            $arrVariablesPara = getVariablesParafiscales();
            $arrParametros = getParametrosNomina();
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
            foreach ($arrTerceros as $tercero) {
                $detalle = array_values(array_filter($arrDet,function($e)use($tercero){return $tercero == $e['documento'];}));
                $totalValor = 0;
                $totalNeto = 0;
                $arrTemp = [];

                foreach ($detalle as $det) {
                    if($det['valor_neto'] > 0){
                        if($intTipoEgreso == 1 && !$this->model->validarEgresos($intTipoEgreso,$tercero,$intIdAprobado)){
                            $totalNeto += $det['valor_neto'];
                            $totalValor+=$det['total'];
                            $det['selected'] = 1;
                            $det['type']="det";
                            $det['nombre_tercero'] = $det['nombre'];
                            $det['nombre'] = $det['descripcion'];
                            array_push($arrLiquidacion,$det);
                        }else if($intTipoEgreso == 2 && !$this->model->validarEgresos($intTipoEgreso,$tercero,$intIdAprobado)){
                            $det['selected'] = 1;
                            $det['type']="det";
                            if($det['ptto_para'] == "I"){
                                $det['ptto_para'] = "IN";
                                $det['cod_pago'] = $det['inversion'];
                            }else if($det['ptto_para'] == "G"){
                                $det['ptto_para'] = "GP";
                                $det['cod_pago'] = $det['comercial'];
                            }else{
                                $det['cod_pago'] = $det['funcionamiento'];
                            }
                            //Salud empleado
                            if($det['valor_salud_empleado'] > 0){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrSaludEmpleado['inversion'] : $det['ptto_para'] =="F" ? $arrSaludEmpleado['funcionamiento'] : $arrSaludEmpleado['gastoscomerc'];
                                $det['nombre_entidad'] = $det['nombre_eps'];
                                $det['documento_entidad'] = $det['tercero_eps'];
                                $det['nombre_tipo'] = "SALUD EMPLEADO";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "SE";
                                $det['valor_neto'] = $det['valor_salud_empleado'];
                                array_push($arrTemp,$det);
                            }

                            //Salud empresa
                            if($det['valor_salud_empresa']){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrSaludEmpresa['inversion'] : $det['ptto_para'] =="F" ? $arrSaludEmpresa['funcionamiento'] : $arrSaludEmpresa['gastoscomerc'];
                                $det['nombre_entidad'] = $det['nombre_eps'];
                                $det['documento_entidad'] = $det['tercero_eps'];
                                $det['nombre_tipo'] = "SALUD EMPRESA";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "SR";
                                $det['valor_neto'] = $det['valor_salud_empresa'];
                                array_push($arrTemp,$det);
                            }

                            //Pension empleado
                            if($det['valor_pension_empleado'] > 0){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrPensionEmpleado['inversion'] : $det['ptto_para'] =="F" ? $arrPensionEmpleado['funcionamiento'] : $arrPensionEmpleado['gastoscomerc'];
                                $det['nombre_entidad'] = $det['nombre_afp'];
                                $det['documento_entidad'] = $det['tercero_afp'];
                                $det['nombre_tipo'] = "PENSION EMPLEADO";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "PE";
                                $det['valor_neto'] = $det['valor_pension_empleado'];
                                array_push($arrTemp,$det);
                            }

                            //Pension empresa
                            if($det['valor_pension_empresa']){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrPensionEmpresa['inversion'] : $det['ptto_para'] =="F" ? $arrPensionEmpresa['funcionamiento'] : $arrPensionEmpresa['gastoscomerc'];
                                $det['nombre_entidad'] = $det['nombre_afp'];
                                $det['documento_entidad'] = $det['tercero_afp'];
                                $det['nombre_tipo'] = "PENSION EMPRESA";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "PR";
                                $det['valor_neto'] = $det['valor_pension_empresa'];
                                array_push($arrTemp,$det);
                            }

                            //FONDO
                            if($det['valor_fondo']){
                                $det['nombre_entidad'] = $det['nombre_fondo'];
                                $det['documento_entidad'] = $det['tercero_fondo'];
                                $det['nombre_tipo'] = "FONDO DE SOLIDARIDAD";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "FS";
                                $det['valor_neto'] = $det['valor_fondo'];
                                array_push($arrTemp,$det);
                            }

                            //ARL
                            if($det['valor_arl']){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrArl['inversion'] : $det['ptto_para'] =="F" ? $arrArl['funcionamiento'] : $arrArl['gastoscomerc'];
                                $det['nombre_entidad'] = $arrConfig['arl_nombre'];
                                $det['documento_entidad'] = $arrConfig['arl_doc'];
                                $det['nombre_tipo'] = "ARL";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "F";
                                $det['valor_neto'] = $det['valor_arl'];
                                array_push($arrTemp,$det);
                            }

                            //SENA
                            if($det['valor_aporte_sena']){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrSena['inversion'] : $det['ptto_para'] =="F" ? $arrSena['funcionamiento'] : $arrSena['gastoscomerc'];
                                $det['nombre_entidad'] = $arrConfig['sena_nombre'];
                                $det['documento_entidad'] = $arrConfig['sena_doc'];
                                $det['nombre_tipo'] = "SENA";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "F";
                                $det['valor_neto'] = $det['valor_aporte_sena'];
                                array_push($arrTemp,$det);
                            }
                            //CCF
                            if($det['valor_aporte_ccf']){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrCcf['inversion'] : $det['ptto_para'] =="F" ? $arrCcf['funcionamiento'] : $arrCcf['gastoscomerc'];
                                $det['nombre_entidad'] = $arrConfig['cajac_nombre'];
                                $det['documento_entidad'] = $arrConfig['cajac_doc'];
                                $det['nombre_tipo'] = "CAJA DE COMPENSACIÓN FAMILIAR";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "F";
                                $det['valor_neto'] = $det['valor_aporte_ccf'];
                                array_push($arrTemp,$det);
                            }
                            //ICBF
                            if($det['valor_aporte_icbf']){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrIcbf['inversion'] : $det['ptto_para'] =="F" ? $arrIcbf['funcionamiento'] : $arrIcbf['gastoscomerc'];
                                $det['nombre_entidad'] = $arrConfig['icbf_nombre'];
                                $det['documento_entidad'] = $arrConfig['icbf_doc'];
                                $det['nombre_tipo'] = "ICBF";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "F";
                                $det['valor_neto'] = $det['valor_aporte_icbf'];
                                array_push($arrTemp,$det);
                            }
                            //INSTITUTOS
                            if($det['valor_aporte_inst']){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrInst['inversion'] : $det['ptto_para'] =="F" ? $arrInst['funcionamiento'] : $arrInst['gastoscomerc'];
                                $det['nombre_entidad'] = $arrConfig['istec_nombre'];
                                $det['documento_entidad'] = $arrConfig['istec_doc'];
                                $det['nombre_tipo'] = "INSTITUOS TÉCNICOS";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "F";
                                $det['valor_neto'] = $det['valor_aporte_inst'];
                                array_push($arrTemp,$det);
                            }
                            //ESAP
                            if($det['valor_aporte_esap']){
                                $det['cod_para'] = $det['ptto_para'] =="IN" ? $arrEsap['inversion'] : $det['ptto_para'] =="F" ? $arrEsap['funcionamiento'] : $arrEsap['gastoscomerc'];
                                $det['nombre_entidad'] = $arrConfig['esap_nombre'];
                                $det['documento_entidad'] = $arrConfig['esap_cod'];
                                $det['nombre_tipo'] = "ESAP";
                                $det['variable_pago'] = $det['tipo_pago'];
                                $det['tipo_pago'] = "F";
                                $det['valor_neto'] = $det['valor_aporte_esap'];
                                array_push($arrTemp,$det);
                            }
                        }else if($intTipoEgreso == 3){
                            $arrDescuentos = $det['descuentos'];
                            foreach ($arrDescuentos as $desc) {
                                $totalNeto += $desc['valor'];
                                $totalValor+=$desc['valor'];
                                array_push($arrLiquidacion,array(
                                    "id_descuento"=>$desc['id_descuento'],
                                    "nombre_tipo"=>$desc['detalle']['nombre'],
                                    "nombre_entidad"=>getNombreTercero($desc['detalle']['beneficiario']),
                                    "documento_entidad"=>$desc['detalle']['beneficiario'],
                                    "nombre"=>$det['nombre'],
                                    "documento"=>$det['documento'],
                                    "tipo_descuento"=>"DS",
                                    "tipo_pago"=>$desc['tipo_pago'],
                                    "tipo_retencion"=>$desc['tipo_retencion'],
                                    "valor_neto"=>$desc['valor'],
                                    "type"=>"det",
                                    "selected"=>1,
                                    "cuenta"=>$desc['detalle']['cuenta'],
                                    "presupuesto"=>$det['presupuesto'],
                                    "contabilidad"=>$det['contabilidad'],
                                    "id"=>$desc['contrato_id'],
                                    "mes"=>$strFecha,
                                ));
                            }
                        }
                    }
                }
                if($intTipoEgreso != 2 && $totalNeto > 0){
                    array_push($arrLiquidacion,array("type"=>"total","tercero"=>$tercero,"selected" => 1,"total_neto"=> $totalNeto,"total_valor"=> $totalValor));
                }else if($intTipoEgreso == 2){
                    foreach ($arrTemp as $data) {
                        $totalNeto+=$data['valor_neto'];
                        $total = count($arrLiquidacion);
                        if($total > 0){
                            $flag = true;
                            for ($i=0; $i <  $total; $i++) {
                                $e = $arrLiquidacion[$i];
                                if($data['documento_entidad'] == $e['documento_entidad'] && $data['tipo_pago'] == $e['tipo_pago']
                                && $data['type']== "det" && $e['type'] == "det" && $data['documento'] == $e['documento']){
                                    $arrLiquidacion[$i]['valor_neto'] += $arrLiquidacion[$i]['valor_neto'];
                                    $flag = false;
                                    break;
                                }
                            }
                            if($flag){
                                array_push($arrLiquidacion,$data);
                            }
                        }else{
                            array_push($arrLiquidacion,$data);
                        }
                    }
                    if($totalNeto > 0){
                        array_push($arrLiquidacion,array("type"=>"total","tercero"=>$tercero,"selected" => 1,"total_neto"=> $totalNeto,"total_valor"=> $totalValor));
                    }
                }
            }
            $arrResponse = array( "liquidacion"=>$arrLiquidacion, "mes"=>$request['mes']);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        public function setAnular(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intConsecutivo = intval($_POST['id']);
                    $request = $this->model->selectDatos($intConsecutivo);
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
