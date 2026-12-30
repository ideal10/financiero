<?php
    HelperVarios::getFile("/Modelos/Tesoreria/Pagos/EgresoNomina/NominaModel");

    class EgresoNomina extends Controllers{
        private $nomina;

        public function __construct(){
            session_start();
            $this->nomina = new NominaModel();

            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function menu(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Egreso de nómina";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crearEmpleados(){
            if(checkPermiso("w","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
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
            if(checkPermiso("w","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crearDescuentos(){
            if(checkPermiso("w","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/Pagos/nomina/descuentos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                ];
                $data['titulo_pagina'] = "Pago de descuentos egreso de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-descuentos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        private function puedeAnular(int $intId){
            $request = $this->model->selectId($intId);
            return !empty($request) && $request['estado'] == 'S' && checkPermiso("d","tesoreria/pagos/nomina/menu");
        }

        public function verEmpleados($params){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = intval($arrParams[1]);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/nomina/menu"),"url"=>URL."/tesoreria/pagos/nomina/empleados/crear"],
                    "anular" => ["mostrar"=>$this->puedeAnular($intId),"funcion"=>"anular($intId)"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/ver/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/tesoreria/pagos/nomina/empleados/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $intId;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-empleados-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function verPlanilla($params){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = intval($arrParams[1]);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/nomina/menu"),"url"=>URL."/tesoreria/pagos/nomina/planilla/crear"],
                    "anular" => ["mostrar"=>$this->puedeAnular($intId),"funcion"=>"anular($intId)"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/ver/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/tesoreria/pagos/nomina/planilla/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $intId;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function verDescuentos($params){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = intval($arrParams[1]);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/nomina/menu"),"url"=>URL."/tesoreria/pagos/nomina/descuentos/crear"],
                    "anular" => ["mostrar"=>$this->puedeAnular($intId),"funcion"=>"anular($intId)"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/ver/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/tesoreria/pagos/nomina/descuentos/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                ];
                $data['titulo_pagina'] = "Pago de descuentos egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $intId;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-descuentos-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscarEmpleados(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/nomina/menu"),"url"=>URL."/tesoreria/pagos/nomina/empleados/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/empleados/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-empleados-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscarPlanilla(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/nomina/menu"),"url"=>URL."/tesoreria/pagos/nomina/planilla/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/planilla/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscarDescuentos(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/pagos/nomina/menu"),"url"=>URL."/tesoreria/pagos/nomina/descuentos/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/descuentos/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago de descuentos egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['js'] = "/Tesoreria/Pagos/teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-descuentos-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf($params){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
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
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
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
            if(checkPermiso("w","tesoreria/pagos/nomina/menu")){
                $data = json_decode(file_get_contents("php://input"),true);
                if(!empty($data)){

                    $arrBanco = $data['banco'];
                    $arrNomina = $data['nomina'];
                    $fechaAprobar = $arrNomina["fecha_n"];
                    $fecha = $data["fecha"];

                    if(HelperVarios::compararFechas($fecha,$fechaAprobar,">=")){
                        if(empty($data['forma_pago']) || empty($data['medio_pago']) || ($arrBanco['cuenta_banco'] == "" && $data['forma_pago'] != "caja") || $arrNomina['id'] == "" ||  $arrNomina['descripcion'] == ""){
                            $arrResponse = array("status"=>false,"msg"=>"Todos los campos con (*) son obligatorios");
                        }else if(empty($arrNomina['detalle']['liquidacion'])){
                            $arrResponse = array("status"=>false,"msg"=>"Debe pagar al menos un tercero");
                        }else if($data['tipo_egreso'] == 2 && empty($data['tercero'])){
                            $arrResponse = array("status"=>false,"msg"=>"Debe seleccionar el tercero");
                        }else{
                            $arrNomina['tercero'] = strClean($data['tercero']);
                            $strFecha = strClean($data['fecha']);
                            $strFormaPago = strtolower(strClean($data['forma_pago']));
                            $strMedioPago = strtolower(strClean($data['medio_pago']));
                            $strTransferencia = strtoupper(strClean($data['numero_transferencia'] ?? $data['numero_transfrencia'] ?? ""));
                            $intVigencia = $arrNomina['vigencia'];
                            $intTipoEgreso = intval($data['tipo_egreso']);
                            $intValorTotal = intval($data['total']);
                            try {
                                $this->model->beginTransaction();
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
                                $this->model->commit();
                            } catch (DomainException $e) {
                                $this->model->rollback();
                                $arrResponse = array(
                                    "status"=>false,
                                    "msg"=>$e->getMessage(),
                                );
                            } catch (Exception $e) {
                                $this->model->rollback();
                                error_log("Error al guardar egreso de nómina: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
                                $arrResponse = array(
                                    "status"=>false,
                                    "msg"=>"Ha ocurrido un error. Por favor, comuniquese con soporte.",
                                );
                            }
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"La fecha no puede ser menor a la fecha de la nòmina aprobada.");
                    }
                    
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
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
                        $request = $this->nomina->selectNominasAprobadas([
                            "paginas"=>$intPaginas,
                            "pagina"=>$intPaginaNow, 
                            "fecha_inicial"=>$strFechaInicial,
                            "fecha_final"=>$strFechaFinal,
                            "codigo"=>$strCodigo,
                            "liquidacion"=>$strLiquidacion,
                            "tipo_egreso"=>$intTipoEgreso
                        ]);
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
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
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
            if(checkPermiso("r","tesoreria/pagos/nomina/menu")){
                $intTipoEgreso = intval($_POST['tipo']);
                $arrConfig = configBasica();
                $arrNomina = json_decode($_POST['data'],true);
                $intIdAprobado = $arrNomina['id'];
                $intId = $arrNomina['nomina'];
                $intIdCdp = $arrNomina['cdp'];
                $intTipo = $arrNomina['tipo'];
                $intVigencia = $arrNomina['vigencia'];
                $strTercero = $arrNomina['codigo'];
    
                $request = $this->nomina->selectNomina([
                    "id"=>$intId,
                    "cdp"=>$intIdCdp,
                    "tipo"=>$intTipo,
                    "vigencia"=>$intVigencia,
                    "tercero"=>$strTercero,
                    "tipo_egreso"=>$intTipoEgreso
                ]);

                $strMes = $request['id_mes'] < 10 ? "0".$request['id_mes']:$request['id_mes'];
                $strFecha = $request['vigencia']."-".$strMes;
                $arrLiquidacion = [];
                $arrDescuentosLiquidacion = [];
    
                $arrDet = $request['detalle'];
                $arrTerceros = array_values(array_unique(array_column($arrDet,"documento")));

                $arrParametros = getParametrosNomina();
                $arrCambioVariables = [
                    "01",
                    $arrParametros['salario_retroactivo'],
                ];

                if($intTipoEgreso == 2){
                    $arrVariablesPara = getVariablesParafiscales();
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
                    $arrDetEmpleado = [];
    
                    $totalValor = 0;
                    $totalNeto = 0;

                    if($intTipoEgreso == 1){
                        $arrEmpleado = $this->armarDetalleEmpleado($detalle, $arrCambioVariables);
                        $arrDetEmpleado = $arrEmpleado['filas'];
                        $totalNeto = $arrEmpleado['total_neto'];
                        $totalValor = $arrEmpleado['total_valor'];
                    }else{
                    foreach ($detalle as $det) {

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
                                    "modo_pago"=>$desc["modo_pago"],
                                    "nomina"=>$intId
                                ));
                            }
                        }else{
                            if($intTipoEgreso == 2){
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
                    }
                    }

                    if($intTipoEgreso == 1 && $totalNeto > 0){
                        foreach ($arrDetEmpleado as $filaEmpleado) {
                            array_push($arrLiquidacion, $filaEmpleado);
                        }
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
                    $arrLiquidacion = $this->orderDescuentos($arrDescuentosLiquidacion,$intTipoEgreso);
                }

                $arrResponse = array( "liquidacion"=>$arrLiquidacion, "mes"=>$request['mes']);
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function armarDetalleEmpleado(array $detalle, array $arrCambioVariables){
            $arrFilas = [];
            $totalNeto = 0;
            $totalValor = 0;

            foreach ($detalle as $det) {
                if(floatval($det['valor_neto']) != 0){
                    $arr = $det;
                    $tipoPtto = in_array($det['tipo_pago'],$arrCambioVariables) ? $arr['ptto_salario'] : $arr['ptto_pago'];
                    $arrPtto = isset($det['presupuesto']) && is_array($det['presupuesto']) ? $det['presupuesto'] : [];
                    $arrPtto = array_values(array_filter($arrPtto,function($e)use($arr,$tipoPtto){
                        return $tipoPtto == $e['tipoGasto'] && $arr['tipo_pago'] == $e['tipoPago'];
                    }));

                    if(count($arrPtto) == 1){
                        $arrPtto = $arrPtto[0];
                    }

                    $totalNeto += floatval($arr['valor_neto']);
                    $totalValor += floatval($arr['total']);
                    $arr['selected'] = 1;
                    $arr['type'] = "det";
                    $arr['nombre_tercero'] = $arr['nombre'];
                    $arr['nombre'] = $arr['descripcion'];
                    $arr['presupuesto'] = $arrPtto;
                    array_push($arrFilas,$arr);
                }
            }

            return [
                "filas" => $arrFilas,
                "total_neto" => $totalNeto,
                "total_valor" => $totalValor,
            ];
        }

        public function orderDescuentos($arrData,$intTipoEgreso){
            $arrTerceros = array_values(array_unique(array_column($arrData,"documento_entidad")));
            $arrLiquidacion = [];
            foreach ($arrTerceros as $tercero) {
                $totalNeto = 0;
                $totalValor = 0;
                $detalle = array_values(array_filter($arrData,function($e)use($tercero){return $tercero == $e['documento_entidad'];}));
                foreach ($detalle as $det) {
                    $det['obligacion'] = $this->nomina->selectAprobado($det['nomina'],$det['documento']);
                    $totalNeto += $det['valor_neto'];
                    $totalValor+=$det['valor_neto'];
                    $det['selected'] = 1;
                    $det['nombre_entidad'] = $det['documento_entidad'] != "" ? getNombreTercero($det['documento_entidad']) : "";
                    array_push($arrLiquidacion,$det);
                }
                if($totalNeto > 0){
                    array_push($arrLiquidacion,array("type"=>"total","tercero"=>$tercero,"selected" => 1,"total_neto"=> $totalNeto,"total_valor"=> $totalValor));
                }
            }
            return $arrLiquidacion;
        }

        public function setAnular(){
            if(checkPermiso("d","tesoreria/pagos/nomina/menu")){
                if($_POST){
                    $intConsecutivo = intval($_POST['id']);
                    $request = $this->model->selectId($intConsecutivo);
                    if(!empty($request)){
                        if(checkBlock($_SESSION['cedulausu'],$request['fecha'] )){
                            try {
                                $this->model->beginTransaction();
                                $arrDatosAuditoria = $this->model->selectDatos($intConsecutivo, 1);
                                $resAnular = $this->model->updateAnular($intConsecutivo);
                                if($resAnular>0){
                                    $infoDetalle = [];
                                    if(!empty($arrDatosAuditoria['detalle'])){
                                        foreach ($arrDatosAuditoria['detalle'] as $det) {
                                            $infoDetalle[] = ($det['tipo'] ?? '') . "|" . ($det['tercero'] ?? '') . "|" . ($det['cuentap'] ?? '') . "|" . formatNum($det['valor'] ?? 0, 2);
                                        }
                                    }
                                    $info = [
                                        "cabecera" => [
                                            "Consecutivo|" . $intConsecutivo,
                                            "Nómina aprobada|" . ($request['id_orden'] ?? ''),
                                            "Fecha|" . HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$request['fecha']]),
                                            "Tercero|" . ($request['tercero'] ?? '') . "-" . ($arrDatosAuditoria['nombre_tercero'] ?? ''),
                                            "Concepto|" . ($request['concepto'] ?? ''),
                                            "Total|" . formatNum($arrDatosAuditoria['valorpago'] ?? ($request['valorpago'] ?? 0), 2),
                                        ],
                                        "detalle" => [
                                            "columnas" => ["Tipo", "Tercero", "Cuenta presupuestal", "Valor"],
                                            "contenido" => $infoDetalle,
                                        ],
                                    ];
                                    HelperVarios::auditoria($intConsecutivo, "anular", "Egreso nomina", $info);
                                    $this->model->commit();
                                    $arrResponse = array("status"=>true,"msg"=>"El egreso se anuló correctamente.");
                                }else{
                                    $this->model->rollback();
                                    $arrResponse = array("status"=>false,"msg"=>"El egreso no se ha podido anular, intente de nuevo.");
                                }
                            } catch (Exception $e) {
                                $this->model->rollback();
                                error_log("Error al anular egreso de nómina: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
                                $arrResponse = array("status"=>false,"msg"=>"No se pudo anular el egreso. Por favor, comuníquese con soporte.");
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
