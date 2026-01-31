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
                    }else if($_POST['tipo_egreso'] == 2 && empty($_POST['tercero'])){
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
                        $request = getPaginacionNominasAprobadas($intPaginas,$intPaginaNow, $strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion,$intTipoEgreso);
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
            $arrDescuentosLiquidacion = [];

            $arrDet = $request['detalle'];
            $arrTerceros = array_values(array_unique(array_column($arrDet,"documento")));
            if($intTipoEgreso == 2){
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
            }
            foreach ($arrTerceros as $tercero) {
                $detalle = array_values(array_filter($arrDet,function($e)use($tercero){return $tercero == $e['documento'];}));
                $arrTemp = [];

                $totalValor = 0;
                $totalNeto = 0;
                foreach ($detalle as $det) {
                    if($intTipoEgreso != 3 && !$this->model->validarEgresos($intTipoEgreso,$tercero,$intIdAprobado)){
                        if($intTipoEgreso == 1 && $det['valor_neto'] > 0){
                            
                            $arr = $det;
                            $tipoPtto = $det['tipo_pago'] == "01" ? $arr['ptto_salario'] : $arr['ptto_pago'];
                            $arrPtto = $det['presupuesto'];
                            $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$tipoPtto){
                                return $tipoPtto == $e['tipoGasto'] && $arr['tipo_pago'] == $e['tipoPago'];
                            }));
                            
                            if(count($arrPtto) == 1){
                                $arrPtto = $arrPtto[0];
                            }
                            $totalNeto += $arr['valor_neto'];
                            $totalValor+=$arr['total'];
                            $arr['selected'] = 1;
                            $arr['type']="det";
                            $arr['nombre_tercero'] = $arr['nombre'];
                            $arr['nombre'] = $arr['descripcion'];
                            $arr['presupuesto']= $arrPtto;
                            array_push($arrLiquidacion,$arr);
                        }else if($intTipoEgreso == 2){
                            $det['selected'] = 1;
                            $det['type']="det";
                            $pttoPara = $det['ptto_para'];
                            if($det['ptto_para'] == "I"){
                                $det['ptto_para'] = "IN";
                                $det['cod_pago'] = $det['inversion'];
                            }else if($det['ptto_para'] == "G"){
                                $det['ptto_para'] = "CP";
                                $det['cod_pago'] = $det['comercial'];
                            }else{
                                $det['cod_pago'] = $det['funcionamiento'];
                            }
                            //Salud empleado
                            if($det['valor_salud_empleado'] > 0){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrSaludEmpleado['inversion'] : ($arr['ptto_para'] =="F" ? $arrSaludEmpleado['funcionamiento'] : $arrSaludEmpleado['comercial']);
                                $arr['nombre_entidad'] = $arr['nombre_eps'];
                                $arr['documento_entidad'] = $arr['tercero_eps'];
                                $arr['nombre_tipo'] = "SALUD EMPLEADO";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "SE";
                                $arr['valor_neto'] = $arr['valor_salud_empleado'];
                                $arr['presupuesto'] = [];
                                array_push($arrTemp,$arr);
                            }

                            //Salud empresa
                            if($det['valor_salud_empresa']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrSaludEmpresa['inversion'] : ($arr['ptto_para'] =="F" ? $arrSaludEmpresa['funcionamiento'] : $arrSaludEmpresa['comercial']);
                                $arr['nombre_entidad'] = $arr['nombre_eps'];
                                $arr['documento_entidad'] = $arr['tercero_eps'];
                                $arr['nombre_tipo'] = "SALUD EMPRESA";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "SR";
                                $arr['valor_neto'] = $arr['valor_salud_empresa'];
                                $arrPtto = $det['presupuesto'];
                                $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$pttoPara){
                                    return $pttoPara == $e['tipoGasto'] && "S".$arr['cod_para'] == $e['tipoPago'];
                                }));

                                if(count($arrPtto) == 1){
                                    $arrPtto = $arrPtto[0];
                                }

                                $arr['presupuesto'] = $arrPtto;
                                array_push($arrTemp,$arr);
                            }

                            //Pension empleado
                            if($det['valor_pension_empleado'] > 0){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrPensionEmpleado['inversion'] : ($arr['ptto_para'] =="F" ? $arrPensionEmpleado['funcionamiento'] : $arrPensionEmpleado['comercial']);
                                $arr['nombre_entidad'] = $arr['nombre_afp'];
                                $arr['documento_entidad'] = $arr['tercero_afp'];
                                $arr['nombre_tipo'] = "PENSION EMPLEADO";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "PE";
                                $arr['valor_neto'] = $arr['valor_pension_empleado'];
                                $arr['presupuesto'] = [];

                                array_push($arrTemp,$arr);
                            }

                            //Pension empresa
                            if($det['valor_pension_empresa']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrPensionEmpresa['inversion'] : ($arr['ptto_para'] =="F" ? $arrPensionEmpresa['funcionamiento'] : $arrPensionEmpresa['comercial']);
                                $arr['nombre_entidad'] = $arr['nombre_afp'];
                                $arr['documento_entidad'] = $arr['tercero_afp'];
                                $arr['nombre_tipo'] = "PENSION EMPRESA";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "PR";
                                $arr['valor_neto'] = $arr['valor_pension_empresa'];

                                $arrPtto = $det['presupuesto'];
                                $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$pttoPara){
                                    return $pttoPara == $e['tipoGasto'] && "P".$arr['cod_para'] == $e['tipoPago'];
                                }));
                                
                                if(count($arrPtto) == 1){
                                    $arrPtto = $arrPtto[0];
                                }
                                
                                $arr['presupuesto'] = $arrPtto;
                                array_push($arrTemp,$arr);
                            }
                            //FONDO
                            if($det['valor_fondo']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrPensionEmpleado['inversion'] : ($arr['ptto_para'] =="F" ? $arrPensionEmpleado['funcionamiento'] : $arrPensionEmpleado['comercial']);
                                $arr['nombre_entidad'] = $arr['nombre_fondo'];
                                $arr['documento_entidad'] = $arr['tercero_fondo'];
                                $arr['nombre_tipo'] = "FONDO DE SOLIDARIDAD";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "FS";
                                $arr['valor_neto'] = $arr['valor_fondo'];
                                $arr['presupuesto'] = [];
                                array_push($arrTemp,$arr);
                            }

                            //ARL
                            if($det['valor_arl']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrArl['inversion'] : ($arr['ptto_para'] =="F" ? $arrArl['funcionamiento'] : $arrArl['comercial']);
                                $arr['nombre_entidad'] = $arrConfig['arl_nombre'];
                                $arr['documento_entidad'] = $arrConfig['arl_doc'];
                                $arr['nombre_tipo'] = "ARL";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "F";
                                $arr['valor_neto'] = $arr['valor_arl'];
                                $arrPtto = $det['presupuesto'];
                                $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$pttoPara){
                                    return $pttoPara == $e['tipoGasto'] && "F".$arr['cod_para'] == $e['tipoPago'];
                                }));

                                if(count($arrPtto) == 1){
                                    $arrPtto = $arrPtto[0];
                                }

                                $arr['presupuesto'] = $arrPtto;
                                array_push($arrTemp,$arr);
                            }

                            //SENA
                            if($det['valor_aporte_sena']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrSena['inversion'] : ($arr['ptto_para'] =="F" ? $arrSena['funcionamiento'] : $arrSena['comercial']);
                                $arr['nombre_entidad'] = $arrConfig['sena_nombre'];
                                $arr['documento_entidad'] = $arrConfig['sena_doc'];
                                $arr['nombre_tipo'] = "SENA";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "F";
                                $arr['valor_neto'] = $arr['valor_aporte_sena'];
                                $arrPtto = $arr['presupuesto'];
                                $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$pttoPara){
                                    return $pttoPara == $e['tipoGasto'] && "F".$arr['cod_para'] == $e['tipoPago'];
                                }));

                                if(count($arrPtto) == 1){
                                    $arrPtto = $arrPtto[0];
                                }
                                $arr['presupuesto'] = $arrPtto;
                                array_push($arrTemp,$arr);
                            }
                            //CCF
                            if($det['valor_aporte_ccf']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrCcf['inversion'] : ($arr['ptto_para'] =="F" ? $arrCcf['funcionamiento'] : $arrCcf['comercial']);
                                $arr['nombre_entidad'] = $arrConfig['cajac_nombre'];
                                $arr['documento_entidad'] = $arrConfig['cajac_doc'];
                                $arr['nombre_tipo'] = "CAJA DE COMPENSACIÓN FAMILIAR";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "F";
                                $arr['valor_neto'] = $arr['valor_aporte_ccf'];
                                $arrPtto = $arr['presupuesto'];
                                $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$pttoPara){
                                    return $pttoPara == $e['tipoGasto'] && "F".$arr['cod_para'] == $e['tipoPago'];
                                }));

                                if(count($arrPtto) == 1){
                                    $arrPtto = $arrPtto[0];
                                }

                                $arr['presupuesto'] = $arrPtto;
                                array_push($arrTemp,$arr);
                            }
                            //ICBF
                            if($det['valor_aporte_icbf']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrIcbf['inversion'] : ($arr['ptto_para'] =="F" ? $arrIcbf['funcionamiento'] : $arrIcbf['comercial']);
                                $arr['nombre_entidad'] = $arrConfig['icbf_nombre'];
                                $arr['documento_entidad'] = $arrConfig['icbf_doc'];
                                $arr['nombre_tipo'] = "ICBF";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "F";
                                $arr['valor_neto'] = $arr['valor_aporte_icbf'];
                                $arrPtto = $arr['presupuesto'];
                                $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$pttoPara){
                                    return $pttoPara == $e['tipoGasto'] && "F".$arr['cod_para'] == $e['tipoPago'];
                                }));

                                if(count($arrPtto) == 1){
                                    $arrPtto = $arrPtto[0];
                                }

                                $arr['presupuesto'] = $arrPtto;
                                array_push($arrTemp,$arr);
                            }
                            //INSTITUTOS
                            if($det['valor_aporte_inst']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrInst['inversion'] : ($arr['ptto_para'] =="F" ? $arrInst['funcionamiento'] : $arrInst['comercial']);
                                $arr['nombre_entidad'] = $arrConfig['istec_nombre'];
                                $arr['documento_entidad'] = $arrConfig['istec_doc'];
                                $arr['nombre_tipo'] = "INSTITUOS TÉCNICOS";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "F";
                                $arr['valor_neto'] = $arr['valor_aporte_inst'];
                                $arrPtto = $arr['presupuesto'];
                                $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$pttoPara){
                                    return $pttoPara == $e['tipoGasto'] && "F".$arr['cod_para'] == $e['tipoPago'];
                                }));

                                if(count($arrPtto) == 1){
                                    $arrPtto = $arrPtto[0];
                                }

                                $arr['presupuesto'] = $arrPtto;
                                array_push($arrTemp,$arr);
                            }
                            //ESAP
                            if($det['valor_aporte_esap']){
                                $arr = $det;
                                $arr['cod_para'] = $arr['ptto_para'] =="IN" ? $arrEsap['inversion'] : ($arr['ptto_para'] =="F" ? $arrEsap['funcionamiento'] : $arrEsap['comercial']);
                                $arr['nombre_entidad'] = $arrConfig['esap_nombre'];
                                $arr['documento_entidad'] = $arrConfig['esap_cod'];
                                $arr['nombre_tipo'] = "ESAP";
                                $arr['variable_pago'] = $arr['tipo_pago'];
                                $arr['tipo_pago'] = "F";
                                $arr['valor_neto'] = $arr['valor_aporte_esap'];
                                $arrPtto = $arr['presupuesto'];
                                $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$pttoPara){
                                    return $pttoPara == $e['tipoGasto'] && "F".$arr['cod_para'] == $e['tipoPago'];
                                }));

                                if(count($arrPtto) == 1){
                                    $arrPtto = $arrPtto[0];
                                }
                                
                                $arr['presupuesto'] = $arrPtto;
                                array_push($arrTemp,$arr);
                            }
                        }
                    }
                    if($intTipoEgreso == 3){
                        $arrDescuentos = $det['descuentos'];
                        foreach ($arrDescuentos as $desc) {
                            array_push($arrDescuentosLiquidacion,array(
                                "id_descuento"=>$desc['id_descuento'],
                                "nombre_tipo"=>$desc['detalle']['nombre'],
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
                                "presupuesto"=>[],
                                "contabilidad"=>$det['contabilidad'],
                                "id"=>$desc['contrato_id'],
                                "mes"=>$strFecha,
                                "centro_costo"=>$det['centro_costo'],
                            ));
                        }
                    }
                }
                if($intTipoEgreso == 1 && $totalNeto > 0){
                    array_push($arrLiquidacion,array("type"=>"total","tercero"=>$tercero,"selected" => 1,"total_neto"=> $totalNeto,"total_valor"=> $totalValor));
                }else if($intTipoEgreso == 2){
                    $arrEntidadesTemp = [];
                    foreach ($arrTemp as $temp) {
                        if(!empty($arrEntidadesTemp)){
                            $flag = empty(array_filter($arrEntidadesTemp,function($e)use($temp){
                                return $temp['documento_entidad'] == $e['documento_entidad'] && $temp['tipo_pago'] == $e['tipo_pago'];})
                            );
                            if($flag){
                                array_push($arrEntidadesTemp,["documento_entidad"=>$temp['documento_entidad'], "tipo_pago"=>$temp['tipo_pago']]);
                            }
                        }else{
                            array_push($arrEntidadesTemp,["documento_entidad"=>$temp['documento_entidad'], "tipo_pago"=>$temp['tipo_pago']]);
                        }
                    }
                    //Asigno los valores neto de parafiscales por entidad
                    $arrEntidades = $arrEntidadesTemp;
                    foreach ($arrEntidades as $entidad) {
                        $totalEntidad = 0;
                        $detEntidad = array_values(array_filter($arrTemp,function($e)use($entidad){
                            return $e['documento_entidad'] == $entidad['documento_entidad'] && $e['tipo_pago'] == $entidad['tipo_pago'];
                        }));
                        foreach ($detEntidad as $ent) {
                            $totalEntidad+=$ent['valor_neto'];
                            $totalNeto+=$ent['valor_neto'];
                        }
                        $arrEntidad = $detEntidad[0];
                        $arrEntidad['valor_neto'] = $totalEntidad;
                        array_push($arrLiquidacion,$arrEntidad);
                    }
                    if($totalNeto > 0){
                        array_push($arrLiquidacion,array("type"=>"total","tercero"=>$tercero,"selected" => 1,"total_neto"=> $totalNeto,"total_valor"=> $totalValor));
                    }
                }
            }
            if($intTipoEgreso == 3){
                $arrLiquidacion = $this->orderDescuentos($arrDescuentosLiquidacion,$intTipoEgreso,$intIdAprobado);
            }
            $arrResponse = array( "liquidacion"=>$arrLiquidacion, "mes"=>$request['mes']);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        public function orderDescuentos($arrData,$intTipoEgreso,$intIdAprobado){
            $arrTerceros = array_values(array_unique(array_column($arrData,"documento_entidad")));
            $arrLiquidacion = [];
            foreach ($arrTerceros as $tercero) {
                $totalNeto = 0;
                $totalValor = 0;
                $detalle = array_values(array_filter($arrData,function($e)use($tercero){return $tercero == $e['documento_entidad'];}));
                foreach ($detalle as $det) {
                    if(!$this->model->validarEgresos($intTipoEgreso,$det['documento'],$intIdAprobado,$det['documento_entidad'])){
                        $totalNeto += $det['valor_neto'];
                        $totalValor+=$det['valor_neto'];
                        $det['selected'] = 1;
                        $det['nombre_entidad'] = getNombreTercero($det['documento_entidad']);
                        array_push($arrLiquidacion,$det);
                    }
                }
                if($totalNeto > 0){
                    array_push($arrLiquidacion,array("type"=>"total","tercero"=>$tercero,"selected" => 1,"total_neto"=> $totalNeto,"total_valor"=> $totalValor));
                }
            }
            return $arrLiquidacion;
        }
        public function setAnular(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intConsecutivo = intval($_POST['id']);
                    $request = $this->model->selectId($intConsecutivo);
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
