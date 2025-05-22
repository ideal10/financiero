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
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = $arrParams[1];
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crearEmpleados"],
                    "guardar" => ["mostrar"=>false,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarEmpleados"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/verEmpleados/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/TesoEgresoNomina/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarEmpleados"],
                ];
                $data['titulo_pagina'] = "Pago a empleados egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "teso";
                $data['consecutivo'] = $intId;
                $data['js'] = "teso_egreso_nomina.js";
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
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crearPlanilla"],
                    "guardar" => ["mostrar"=>false,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarPlanilla"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/verEmpleados/$intTipoEgreso/$intId"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/TesoEgresoNomina/pdf/$intTipoEgreso/$intId"."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarPlanilla"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "teso";
                $data['consecutivo'] = $intId;
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-ver",$data);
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
        public function buscarPlanilla(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/crearPlanilla"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/buscarPlanilla"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/menu"],
                ];
                $data['titulo_pagina'] = "Pago de planilla egreso de nómina";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "teso";
                $data['js'] = "teso_egreso_nomina.js";
                $this->view->getView($this,"teso-egreso-nomina-planilla-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function pdf($params){
            if(!empty($_SESSION)){
                $arrParams = explode(",",$params);
                $intTipoEgreso = $arrParams[0];
                $intId = $arrParams[1];
                $data['tipo_egreso'] = $intTipoEgreso;
                $data['titulo_pagina'] = "COMPROBANTE EGRESO DE NOMINA";
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] ="comprobante_egreso_nomina_".rand()*1000;
                $data['data'] = $this->model->selectDatos($intId,$intTipoEgreso);
                $this->view->getView($this,"teso-egreso-nomina-pdf-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function excel(){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "EGRESOS DE NOMINA";
                $data['modulo'] = "TESORERÍA";
                $data['nombre_archivo'] ="egresos_nomina_".rand()*1000;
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
                        $request = $this->model->insertEgreso($arrNomina,$arrBanco,$strFecha,$strFormaPago,$strMedioPago,$strTransferencia,$intVigencia,$intTipoEgreso);
                        if($request > 0){
                            $requestComp = setComprobanteCab($request,$strFecha,$arrNomina['descripcion'],$intValorTotal,17);
                            if($requestComp > 0){
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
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
                        $arrConfig = configBasica();
                        if($strBuscar != ""){$strCodigo = $strBuscar;}
                        $request = getPaginacionNominasAprobadas($intPaginas,$intPaginaNow, $strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                        $arrData = $request['data'];
                        $total = count($arrData);
                        for ($i=0; $i < $total ; $i++) {
                            $arrData[$i]['detalle'] = $this->getLiquidacion($arrData[$i],$intTipoEgreso,$arrConfig);
                        }
                        $request['data'] = $arrData;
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
        public function getLiquidacion(array $arrNomina,int $intTipoEgreso,array $arrConfig){
            $intId = $arrNomina['nomina'];
            $intIdCdp = $arrNomina['cdp'];
            $intVigencia = $arrNomina['vigencia'];
            $request = $this->model->selectLiquidacion($intId,$intIdCdp,$intVigencia);
            $arrLiquidacion = [];
            $arrDet = $request['detalle'];
            $arrTerceros = array_values(array_unique(array_column($arrDet,"documento")));
            foreach ($arrTerceros as $tercero) {
                $detalle = array_values(array_filter($arrDet,function($e)use($tercero){return $tercero == $e['documento'];}));
                $totalValor = 0;
                $totalNeto = 0;
                foreach ($detalle as $det) {
                    if($intTipoEgreso == 1){
                        $totalNeto += $det['valor_neto'];
                        $totalValor+=$det['total'];
                        $det['selected'] = 1;
                        $det['type']="det";
                        $det['nombre_tercero'] = $det['nombre'];
                        $det['nombre'] = $det['descripcion'];
                        array_push($arrLiquidacion,$det);
                    }else if($intTipoEgreso == 2){
                        $det['selected'] = 1;
                        $det['type']="det";
                        //Salud empleado
                        if($det['valor_salud_empleado'] > 0){
                            $det['nombre_entidad'] = $det['nombre_eps'];
                            $det['documento_entidad'] = $det['tercero_eps'];
                            $det['nombre_tipo'] = "SALUD EMPLEADO";
                            $det['tipo_pago'] = "SE";
                            $det['valor_neto'] = $det['valor_salud_empleado'];
                            array_push($arrLiquidacion,$det);
                        }

                        //Salud empresa
                        if($det['valor_salud_empresa']){
                            $det['nombre_entidad'] = $det['nombre_eps'];
                            $det['documento_entidad'] = $det['tercero_eps'];
                            $det['nombre_tipo'] = "SALUD EMPRESA";
                            $det['tipo_pago'] = "SR";
                            $det['valor_neto'] = $det['valor_salud_empresa'];
                            array_push($arrLiquidacion,$det);
                        }

                        //Pension empleado
                        if($det['valor_pension_empleado'] > 0){
                            $det['nombre_entidad'] = $det['nombre_afp'];
                            $det['documento_entidad'] = $det['tercero_afp'];
                            $det['nombre_tipo'] = "PENSION EMPLEADO";
                            $det['tipo_pago'] = "PE";
                            $det['valor_neto'] = $det['valor_pension_empleado'];
                            array_push($arrLiquidacion,$det);
                        }

                        //Pension empresa
                        if($det['valor_pension_empresa']){
                            $det['nombre_entidad'] = $det['nombre_afp'];
                            $det['documento_entidad'] = $det['tercero_afp'];
                            $det['nombre_tipo'] = "PENSION EMPRESA";
                            $det['tipo_pago'] = "PR";
                            $det['valor_neto'] = $det['valor_pension_empresa'];
                            array_push($arrLiquidacion,$det);
                        }

                        //FONDO
                        if($det['valor_salud_empresa']){
                            $det['nombre_entidad'] = $det['nombre_fondo'];
                            $det['documento_entidad'] = $det['tercero_fondo'];
                            $det['nombre_tipo'] = "FONDO DE SOLIDARIDAD";
                            $det['tipo_pago'] = "FS";
                            $det['valor_neto'] = $det['valor_pension_empresa'];
                            array_push($arrLiquidacion,$det);
                        }

                        //ARL
                        if($det['valor_arl']){
                            $det['nombre_entidad'] = $arrConfig['arl_nombre'];
                            $det['documento_entidad'] = $arrConfig['arl_doc'];
                            $det['nombre_tipo'] = "PARAFISCALES";
                            $det['tipo_pago'] = "F";
                            $det['valor_neto'] = $det['valor_arl'];
                            array_push($arrLiquidacion,$det);
                        }

                        //SENA
                        if($det['valor_aporte_sena']){
                            $det['nombre_entidad'] = $arrConfig['sena_nombre'];
                            $det['documento_entidad'] = $arrConfig['sena_doc'];
                            $det['nombre_tipo'] = "PARAFISCALES";
                            $det['tipo_pago'] = "F";
                            $det['valor_neto'] = $det['valor_aporte_sena'];
                            array_push($arrLiquidacion,$det);
                        }
                        //CCF
                        if($det['valor_aporte_ccf']){
                            $det['nombre_entidad'] = $arrConfig['cajac_nombre'];
                            $det['documento_entidad'] = $arrConfig['cajac_doc'];
                            $det['nombre_tipo'] = "PARAFISCALES";
                            $det['tipo_pago'] = "F";
                            $det['valor_neto'] = $det['valor_aporte_ccf'];
                            array_push($arrLiquidacion,$det);
                        }
                        //ICBF
                        if($det['valor_aporte_icbf']){
                            $det['nombre_entidad'] = $arrConfig['icbf_nombre'];
                            $det['documento_entidad'] = $arrConfig['icbf_doc'];
                            $det['nombre_tipo'] = "PARAFISCALES";
                            $det['tipo_pago'] = "F";
                            $det['valor_neto'] = $det['valor_aporte_icbf'];
                            array_push($arrLiquidacion,$det);
                        }
                        //INSTITUTOS
                        if($det['valor_aporte_inst']){
                            $det['nombre_entidad'] = $arrConfig['istec_nombre'];
                            $det['documento_entidad'] = $arrConfig['istec_doc'];
                            $det['nombre_tipo'] = "PARAFISCALES";
                            $det['tipo_pago'] = "F";
                            $det['valor_neto'] = $det['valor_aporte_inst'];
                            array_push($arrLiquidacion,$det);
                        }
                        //ESAP
                        if($det['valor_aporte_esap']){
                            $det['nombre_entidad'] = $arrConfig['esap_nombre'];
                            $det['documento_entidad'] = $arrConfig['esap_cod'];
                            $det['nombre_tipo'] = "PARAFISCALES";
                            $det['tipo_pago'] = "F";
                            $det['valor_neto'] = $det['valor_aporte_esap'];
                            array_push($arrLiquidacion,$det);
                        }
                    }
                }
                if($intTipoEgreso == 1){
                    array_push($arrLiquidacion,array("type"=>"total","tercero"=>$tercero,"selected" => 1,"total_neto"=> $totalNeto,"total_valor"=> $totalValor));
                }else if($intTipoEgreso == 2){
                    foreach ($arrLiquidacion as $data) {$totalNeto+=$data['valor_neto'];}
                    array_push($arrLiquidacion,array("type"=>"total","tercero"=>$tercero,"selected" => 1,"total_neto"=> $totalNeto,"total_valor"=> $totalValor));
                }
            }
            return array(
                "liquidacion"=>$arrLiquidacion,
                "mes"=>$request['mes'],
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
