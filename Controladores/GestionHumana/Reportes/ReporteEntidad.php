<?php
    class ReporteEntidad extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function nominas(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/reportes/nomina-entidad"],
                ];
                $data['titulo_pagina'] = "Reporte de nómina por entidad";
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Reportes/reporte_nomina_entidad.js";
                $this->view->getView($this,"reporte-nomina-entidad",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function pdf($params){
            if(!empty($_SESSION)){
                $intId = strClean($params);
                $request = $this->getLiquidacion($intId);
                $data['titulo_pagina'] = "REPORTE NÓMINA POR ENTIDAD";
                $data['modulo'] = "GESTIÓN HUMANA";
                $data['nombre_archivo'] ="reporte_nomina_entidad_".rand()*1000;
                $data['data'] = $request;
                $this->view->getView($this,"reporte-nomina-entidad-pdf",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getLiquidacion($intId){
            $arrConfig = configBasica();
            $arrCab = $this->model->selectLiquidacion($intId);
            $arrDescuentos = $this->model->selectDescuentos($intId);
            $tipoLiquidacion = $arrCab['tipo'];
            $arrDet = $arrCab['detalle'];
            $arrTempDet = [];
            $arrParafiscales = [];
            $arrSeguridadSocial = [];
            $arrSalarios = [];
            foreach ($arrDet as $det) {
                $total = count($arrTempDet);
                if($total > 0){
                    $flag = true;
                    for ($i=0; $i < $total ; $i++) {
                        $temp = $arrTempDet[$i];
                        if($det['documento'] == $temp['documento'] && $det['tipo_pago'] == $temp['tipo_pago']){
                            $temp['valor_neto'] =$det['valor_neto'] + $temp['valor_neto'];
                            $temp['valor_salud_empleado']+=$det['valor_salud_empleado'];
                            $temp['valor_pension_empleado']+=$det['valor_pension_empleado']+$det['valor_fondo'];
                            $temp['valor_salud_empresa']+=$det['valor_salud_empresa'];
                            $temp['valor_pension_empresa']+=$det['valor_pension_empresa'];
                            $temp['valor_aporte_sena']+=$det['valor_aporte_sena'];
                            $temp['valor_aporte_ccf']+=$det['valor_aporte_ccf'];
                            $temp['valor_aporte_icbf']+=$det['valor_aporte_icbf'];
                            $temp['valor_aporte_inst']+=$det['valor_aporte_inst'];
                            $temp['valor_aporte_esap']+=$det['valor_aporte_esap'];
                            $arrTempDet[$i] = $temp;
                            $flag = false;
                            break;
                        }
                    }
                    if($flag){
                        array_push($arrTempDet,$det);
                    }
                }else{
                    array_push($arrTempDet,$det);
                }
            }
            $arrDet = $arrTempDet;
            foreach ($arrDet as $det) {
                //Salario neto
                if($tipoLiquidacion== 1){
                    if($det['valor_neto'] > 0){
                        $det['tipo'] = "salario";
                        array_push($arrSalarios,$det);
                    }
                    //Salud empleado
                    if($det['valor_salud_empleado'] > 0){
                        $det['nombre_entidad'] = $det['tercero_eps'] != "" ? getNombreTercero($det['tercero_eps']):"";
                        $det['documento_entidad'] = $det['tercero_eps'];
                        $det['tipo'] = "seguridad";
                        $det['valor_neto'] = $det['valor_salud_empleado'];
                        array_push($arrSeguridadSocial,$det);
                    }
    
                    //Pension empleado
                    if($det['valor_pension_empleado'] > 0){
                        $det['nombre_entidad'] = $det['tercero_afp'] != "" ? getNombreTercero($det['tercero_afp']) : "";
                        $det['documento_entidad'] = $det['tercero_afp'];
                        $det['tipo'] = "seguridad";
                        $det['valor_neto'] = $det['valor_pension_empleado'];
                        array_push($arrSeguridadSocial,$det);
                    }
                }else{
                    //Salud empresa
                    if($det['valor_salud_empresa'] > 0){
                        $det['nombre_entidad'] = $det['tercero_eps'] != "" ? getNombreTercero($det['tercero_eps']):"";
                        $det['documento_entidad'] = $det['tercero_eps'];
                        $det['tipo'] = "seguridad";
                        $det['valor_neto'] = $det['valor_salud_empresa'];
                        array_push($arrSeguridadSocial,$det);
                    }
    
                    //Pension empresa
                    if($det['valor_pension_empresa'] > 0){
                        $det['nombre_entidad'] = $det['tercero_afp'] != "" ? getNombreTercero($det['tercero_afp']) : "";
                        $det['documento_entidad'] = $det['tercero_afp'];
                        $det['tipo'] = "seguridad";
                        $det['valor_neto'] = $det['valor_pension_empresa'];
                        array_push($arrSeguridadSocial,$det);
                    }
                }
                 //ARL
                if($det['valor_arl']){
                    $det['nombre_entidad'] = $arrConfig['arl_nombre'];
                    $det['documento_entidad'] = $arrConfig['arl_doc'];
                    $det['tipo'] = "seguridad";
                    $det['valor_neto'] = $det['valor_arl'];
                    array_push($arrSeguridadSocial,$det);
                }

                //Parafiscales

                //SENA
                if($det['valor_aporte_sena']){
                    $det['nombre_entidad'] = $arrConfig['sena_nombre'];
                    $det['documento_entidad'] = $arrConfig['sena_doc'];
                    $det['tipo'] = "parafiscal";
                    $det['valor_neto'] = $det['valor_aporte_sena'];
                    array_push($arrParafiscales,$det);
                }
                //CCF
                if($det['valor_aporte_ccf']){
                    $det['nombre_entidad'] = $arrConfig['cajac_nombre'];
                    $det['documento_entidad'] = $arrConfig['cajac_doc'];
                    $det['tipo'] = "parafiscal";
                    $det['valor_neto'] = $det['valor_aporte_ccf'];
                    array_push($arrParafiscales,$det);
                }
                //ICBF
                if($det['valor_aporte_icbf']){
                    $det['nombre_entidad'] = $arrConfig['icbf_nombre'];
                    $det['documento_entidad'] = $arrConfig['icbf_doc'];
                    $det['tipo'] = "parafiscal";
                    $det['valor_neto'] = $det['valor_aporte_icbf'];
                    array_push($arrParafiscales,$det);
                }
                //INSTITUTOS
                if($det['valor_aporte_inst']){
                    $det['nombre_entidad'] = $arrConfig['istec_nombre'];
                    $det['documento_entidad'] = $arrConfig['istec_doc'];
                    $det['tipo'] = "parafiscal";
                    $det['valor_neto'] = $det['valor_aporte_inst'];
                    array_push($arrParafiscales,$det);
                }
                //ESAP
                if($det['valor_aporte_esap']){
                    $det['nombre_entidad'] = $arrConfig['esap_nombre'];
                    $det['documento_entidad'] = $arrConfig['esap_cod'];
                    $det['tipo'] = "parafiscal";
                    $det['valor_neto'] = $det['valor_aporte_esap'];
                    array_push($arrParafiscales,$det);
                }
            }

            //Se discrimina los pagos de salario por tipo de pago
           /*  $arrTipoSalarios = array_column($arrSalarios,"tipo");
            rsort($arrTipoSalarios);
            $arrTempSalarios = [];
            foreach ($arrTipoSalarios as $tipo) { array_push($arrTempSalarios,$this->orderData($arrSalarios,'documento',$tipo));}
            $arrSalarios = [];
            foreach ($arrTempSalarios as $cab) { foreach ($cab as $det) { array_push($arrSalarios,$det); } } */
            //Se re ordena los parafiscaules, seguridad social y descuentos por entidad
            $arrSalarios = $this->orderData($arrSalarios,'documento',"salario");
            $arrParafiscales = $this->orderData($arrParafiscales,'documento_entidad',"parafiscal");
            $arrSeguridadSocial = $this->orderData($arrSeguridadSocial,'documento_entidad',"seguridad");
            $arrDescuentos = $this->orderData($arrDescuentos,'documento_entidad',"descuento");
            return ["salarios"=>$arrSalarios,"seguridad"=>$arrSeguridadSocial,"parafiscales"=>$arrParafiscales,"descuentos"=>$arrDescuentos];
        }
        public function orderData($arrData,$columna,$tipo){
            $arrNewData = [];
            $arrTercero = array_unique(array_column($arrData,$columna));
            $arrTipoPagos = array_unique(array_column($arrData,"tipo_pago"));
            sort($arrTipoPagos);
            $totalNeto = 0;
            if($tipo == "salario"){
                foreach ($arrTipoPagos as $tipo_pago) {
                     $total = 0;
                    $arrDet = array_values(array_filter($arrData,function($e)use($tercero,$columna,$tipo_pago){return $e["tipo_pago"] == $tipo_pago;}));
                    if(!empty($arrDet)){
                        array_push($arrNewData,array("tipo"=>"cab","tercero"=>$tercero,"nombre"=> $arrDet[0]['nombre_entidad'],"tipo_dato"=>$arrDet[0]['nombre_variable']));
                    }
                    foreach ($arrDet as $det) {
                        $total +=$det['valor_neto'];
                        $det['tipo'] = "det";
                        array_push($arrNewData,$det);
                    }
                    $totalNeto+=$total;
                    if($total > 0){
                        array_push($arrNewData,array(
                            "tipo"=>"total",
                            "tercero"=>$tercero,
                            "total_neto"=> $total,
                            "tipo_dato"=>$tipo,
                            "nombre"=>$arrDet[0]['nombre'])
                        );
                    }
                }
            }else{
                foreach ($arrTercero as $tercero) {
                   
                    if($tipo == "salario"){
                    }else{
                        $arrDet = array_values(array_filter($arrData,function($e)use($tercero,$columna,$tipo){return $e[$columna] == $tercero && $e["tipo"] == $tipo ;}));
                        if(!empty($arrDet)){
                            array_push($arrNewData,array("tipo"=>"cab","tercero"=>$tercero,"nombre"=> $arrDet[0]['nombre_entidad'],"tipo_dato"=>$tipo));
                        }
                        foreach ($arrDet as $det) {
                            $total +=$det['valor_neto'];
                            $det['tipo'] = "det";
                            array_push($arrNewData,$det);
                        }
                        $totalNeto+=$total;
                        if($total > 0){
                            array_push($arrNewData,array(
                                "tipo"=>"total",
                                "tercero"=>$tercero,
                                "total_neto"=> $total,
                                "tipo_dato"=>$tipo,
                                "nombre"=>$arrDet[0]['nombre'])
                            );
                        }
                    }
                }
            }
            if($totalNeto > 0){array_push($arrNewData,array("tipo"=>"neto","total_neto"=>$totalNeto,"tipo_dato"=>$tipo));}
            return $arrNewData;
        }
        public function getBuscar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $request = $this->model->selectLiquidaciones($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
