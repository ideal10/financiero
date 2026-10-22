<?php
    class EgresoNominaModel extends Mysql {
        private $intInicio;
        private $intPaginas;
        private $intPaginaNow;
        private $strFechaInicial;
        private $strLiquidacion;
        private $strBuscar;
        private $strEstado;
        private $strFechaFinal;
        private $intConsecutivo;
        private $intIdOrden;
        private $intIdCdp;
        private $intIdEgreso;
        private $intVigencia;
        private $strFecha;
        private $strFormaPago;
        private $strMedioPago;
        private $strTransferencia;
        private $strCuentaContable;
        private $strCuentaBanco;
        private $strConcepto;
        private $strTercero;
        private $intValorTotal;
        private $intValorDevengado;
        function __construct(){
            parent::__construct();
        }
        public function selectBuscar($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$intTipoEgreso,$strTercero,$strCodigo,$strEstado){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $this->strBuscar = $strBuscar;
            $this->strTercero = $strTercero;
            $this->intConsecutivo = $strCodigo;
            $this->strEstado = $strEstado;
            $limit ="";
            $strTipoEgreso ="";
            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            if($this->strBuscar != ""){
                $this->strBuscar = " AND cab.id_orden = $this->strBuscar";
            }
            if ($this->intConsecutivo != ""){
                $this->intConsecutivo = " AND cab.id_egreso = '$this->intConsecutivo'";
            }
             if ($this->strTercero != ""){
                $this->strTercero = " AND cab.tercero = '$this->strTercero'";
            }

            $sql = "SELECT cab.*,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha FROM tesoegresosnomina cab
            INNER JOIN tesoegresosnomina_det det ON cab.id_egreso = det.id_egreso
            LEFT JOIN terceros t ON t.cedulanit = cab.tercero
            WHERE  cab.estado LIKE '$this->strEstado%' AND cab.estado = 'S' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            $this->strTercero $this->intConsecutivo $this->strBuscar 
            GROUP BY cab.id_egreso ORDER BY cab.id_egreso DESC $limit";

            $sqlTotal = "SELECT cab.*,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha FROM tesoegresosnomina cab
            INNER JOIN tesoegresosnomina_det det ON cab.id_egreso = det.id_egreso
            WHERE  cab.estado LIKE '$this->strEstado%' AND cab.estado = 'S' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            $this->strTercero $this->intConsecutivo $this->strBuscar
            GROUP BY cab.id_egreso ORDER BY cab.id_egreso DESC";

            $request = $this->select_all($sql);
            $requestFull = $this->select_all($sqlTotal);
            $totalRecords = count(is_array($requestFull ?? null) ? $requestFull : []);
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);


            if(!empty($request)){
                $total = count(is_array($request ?? null) ? $request : []);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['banco'] = getNombreBanco($request[$i]['cuentabanco']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                    $request[$i]['pago_format'] = formatNum($request[$i]['valorpago']);
                    $request[$i]['estado'] = getEstado($request[$i]['estado']);
                }
                for ($i=0; $i < $totalRecords; $i++) {
                    $requestFull[$i]['banco'] = getNombreBanco($requestFull[$i]['cuentabanco']);
                    $requestFull[$i]['nombre'] = getNombreTercero($requestFull[$i]['tercero']);
                    $requestFull[$i]['total_format'] = formatNum($requestFull[$i]['valortotal']);
                    $requestFull[$i]['pago_format'] = formatNum($requestFull[$i]['valorpago']);
                    $requestFull[$i]['estado'] = getEstado($requestFull[$i]['estado']);
                }
            }
            $arrResponse = array(
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "full_data"=>$requestFull,
                "total_records"=>$totalRecords,
                "estados"=>getFiltroEstados("tesoegresosnomina")
            );
            return $arrResponse;
        }
        public function selectDato(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesoegresosnomina WHERE id_egreso = $this->intConsecutivo";
            $request = $this->select($sql);

            if(!empty($request)){

                $sqlDesc =  "SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta
                FROM humvariablesretenciones AS T1
                INNER JOIN humvariablesretenciones_det AS T2 ON T1.codigo = T2.codigo
                WHERE T1.beneficiario = '$request[tercero]' AND T2.credito = 'S' ORDER BY T2.fechainicial LIMIT 1";
                $arrRetencion = $this->select($sqlDesc);
                $strCuenta = $arrRetencion['cuenta'];

                $sqlDet="SELECT det.*,ap.id_nom
                FROM tesoegresosnomina_det det
                INNER JOIN humnomina_aprobado ap ON det.id_orden = ap.id_aprob
                WHERE det.id_egreso = $this->intConsecutivo";
                $arrDetalle = $this->select_all($sqlDet);
                $totalPago = 0;

                foreach ($arrDetalle as &$data) {
                    $totalPago +=$data['valor'];
                    $sqlPtto = "SELECT ptto_salario,ptto_pago, ptto_para,cc as centro_costo 
                    FROM humnomina_det
                    WHERE id_nom = $data[id_nom] AND cedulanit = '$data[ntercero_det]'";
                    
                    $arrPtto = $this->select($sqlPtto);
                    $data['centro_costo'] = $arrPtto['centro_costo'];
                    if($arrPtto['ptto_para'] == "I"){
                        $arrPtto['ptto_para'] = "IN";
                    }else if($arrPtto['ptto_para'] == "G"){
                        $arrPtto['ptto_para'] = "CP";
                    }
                    $arrConceptos = [];
                    if($data['ndes']==0){

                        $sqlCont = "SELECT concepto_cont as concepto, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p = '{$data['cuentap']}' AND estado = 'S'";
                        $arrCont = $this->select($sqlCont);
                        $arrConceptos = getConceptoDet($arrCont['concepto'],2,$arrCont['tipo'],$data['centro_costo'],"","",false,"debito");
                        $arrConceptos[0]['debito'] = "S";
                        $arrConceptos[0]['cuenta'] = $arrConceptos[0]['asociado_a'];
                        $arrConceptos[0]['credito'] = "N";
                        $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$request['banco']];
                        $data['nombre_tipo'] = $this->select("SELECT nombre FROM ccpethumvariables WHERE codigo = '$data[tipo]'")['nombre'];

                    }else if($data['tipo'] == "DS"){

                        $arrConceptos[0] = array("debito"=>"S","credito"=>"N","cuenta"=>$strCuenta);
                        $arrConceptos[1] = array("debito"=>"N","credito"=>"S","cuenta"=>$request['banco']);
                        $data['nombre_tipo'] = $arrRetencion['nombre'];

                    }else if($data['tipo'] == "PE" || $data['tipo'] == "SE" || $data['tipo'] == "FS"){

                        $arrConceptos = getConceptoDet($data['ndes'],2,$arrPtto['ptto_para'],$data['centro_costo'],"","",false,"credito");
                        $arrConceptos[0]['debito'] = "S";
                        $arrConceptos[0]['credito'] = "N";
                        $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$request['banco']];
                        $data['nombre_tipo'] = $this->select("SELECT nombre FROM humparafiscalesccpet WHERE codigo = '$data[ndes]'")['nombre'];

                    }else{

                        $arrConcepto = getConceptoDet($data['ndes'], 2, $arrPtto['ptto_para'], $data['centro_costo'], "")[0];
                        $arrDebito = $arrConcepto;
                        $arrDebito['cuenta'] = $arrDebito['asociado_a'];
                        $arrConceptos[0] = $arrDebito;
                        $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$request['banco']];
                        $data['nombre_tipo'] = $this->select("SELECT nombre FROM humparafiscalesccpet WHERE codigo = '$data[ndes]'")['nombre'];
                        
                    }
                    $data['conceptos'] = $arrConceptos;
                }
                $request['valorpago'] = $totalPago;
                $request['detalle'] = $arrDetalle;
            }
            return $request;
        }
        public function selectDatos(){
            $sql = "SELECT * FROM tesoegresosnomina WHERE estado = 'S'";
            $request = $this->select_all($sql);

            if(!empty($request)){
                foreach ($request as &$cab) {
                    $totalPago = 0;
                    $sqlDesc =  "SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta
                    FROM humvariablesretenciones AS T1
                    INNER JOIN humvariablesretenciones_det AS T2 ON T1.codigo = T2.codigo
                    WHERE T1.beneficiario = '$cab[tercero]' AND T2.credito = 'S' ORDER BY T2.fechainicial LIMIT 1";
                    $arrRetencion = $this->select($sqlDesc);

                    $strCuenta = $arrRetencion['cuenta'];
                    $sqlDet="SELECT det.*,ap.id_nom FROM tesoegresosnomina_det det
                    INNER JOIN humnomina_aprobado ap ON det.id_orden = ap.id_aprob
                    WHERE id_egreso = $cab[id_orden]";
                    $arrDetalle = $this->select_all($sqlDet);

                    foreach ($arrDetalle as &$data) {
                        $totalPago +=$data['valor'];
                        $sqlPtto = "SELECT ptto_salario,ptto_pago, ptto_para,cc as centro_costo 
                        FROM humnomina_det 
                        WHERE id_nom = $data[id_nom] AND cedulanit = '$data[ntercero_det]'";
                        $arrPtto = $this->select($sqlPtto);
                        $data['centro_costo'] = $arrPtto['centro_costo'];

                        if($arrPtto['ptto_para'] == "I"){
                            $arrPtto['ptto_para'] = "IN";
                        }else if($arrPtto['ptto_para'] == "G"){
                            $arrPtto['ptto_para'] = "GP";
                        }
                        
                        $arrConceptos = [];
                        if($data['ndes']==0){

                            $sqlCont = "SELECT concepto_cont as concepto, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p = '{$data['cuentap']}' AND estado = 'S'";
                            $arrCont = $this->select($sqlCont);
                            $arrConceptos = getConceptoDet($arrCont['concepto'],2,$arrCont['tipo'],$data['centro_costo'],"","",false,"credito");
                            $arrConceptos[0]['debito'] = "S";
                            $arrConceptos[0]['credito'] = "N";
                            $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$cab['banco']];
                            $data['nombre_tipo'] = $this->select("SELECT nombre FROM ccpethumvariables WHERE codigo = '$data[tipo]'")['nombre'];

                        }else if($data['tipo'] == "DS"){

                            $arrConceptos[0] = array("debito"=>"S","credito"=>"N","cuenta"=>$strCuenta);
                            $arrConceptos[1] = array("debito"=>"N","credito"=>"S","cuenta"=>$cab['banco']);
                            $data['nombre_tipo'] = $arrRetencion['nombre'];

                        }else if($data['tipo'] == "PE" || $data['tipo'] == "SE" ){

                            $arrConceptos = getConceptoDet($data['ndes'],2,$arrPtto['ptto_para'],$data['centro_costo'],"","",false,"credito");
                            $arrConceptos[0]['debito'] = "S";
                            $arrConceptos[0]['credito'] = "N";
                            $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$cab['banco']];
                            $data['nombre_tipo'] = $this->select("SELECT nombre FROM humparafiscalesccpet WHERE codigo = '$data[ndes]'")['nombre'];

                        }else{

                            $arrConcepto = getConceptoDet($data['ndes'], 2, $arrPtto['ptto_para'], $data['centro_costo'], "")[0];
                            $arrDebito = $arrConcepto;
                            $arrDebito['cuenta'] = $arrDebito['asociado_a'];
                            $arrConceptos[0] = $arrDebito;
                            $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$cab['banco']];
                            $data['nombre_tipo'] = $this->select("SELECT nombre FROM humparafiscalesccpet WHERE codigo = '$data[ndes]'")['nombre'];

                        }
                        $data['conceptos'] = $arrConceptos;
                    }
                    $cab['valorpago'] = $totalPago;
                    $cab['detalle'] = $arrDetalle;
                }
                unset($cab,$data);
            }
            return $request;
        }

    }
?>
