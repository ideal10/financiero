<?php
    trait ContabilidadTrait{
        private $intTipoComprobanteCaja = 5;
        private $intVigenciaActual = date("Y");
        public function insertContabilidadAbono($con,$data){
            $sql="INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
            VALUES (
            '$data[id]',
            '$data[tipo_comp]',
            NOW(),
            '$data[concepto]',
            '$data[abono]',
            '$data[abono]',
            '$data[abono]',
            '$data[diferencia]',
            '$data[estado]')";
            $request = intval(mysqli_query($con,$sql));
            $this->inserContabilidadAbonoDet($con,$data,"debito");
            $this->inserContabilidadAbonoDet($con,$data,"credito");
            return $request;
        }
        public function inserContabilidadAbonoDet($con,$data,$type){
            $debito = $type=="debito" ? $data['abono'] : 0;
            $credito = $type=="debito" ? 0 : $data['abono'];
            $sql="INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo)
            VALUES (
            '$data[str_tipo_comp]',
            '$data[cuenta]',
            '$data[tercero]',
            '$data[centro_costo]',
            '$data[concepto]',
            '$debito',
            '$credito',
            '$data[estado]',
            '$data[vigencia]',
            '$data[tipo_comp]',
            '$data[id]')";
            $request = intval(mysqli_query($con,$sql));
            return $request;
        }
        public function insertContabilidadCaja($con,$idRecibo,$concepto,$total,$idLiquidacion,$cedulaCatastral,$arrTesoParametros,$strCuenta,$strTercero){

            $sql="INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito, total_credito, diferencia,estado)
            values ($idRecibo,$this->intTipoComprobanteCaja,NOW(),'$concepto',0, '$total','$total',0,1)";
            $request = intval(mysqli_query($con,$sql));
            $arrPredialDet = $this->selectLiquidaPredialDet($con,$idLiquidacion);
            $intValorCredito = 0;
            $intValorDebito = 0;
            $intValorPptto = 0;
            $strCuentaCredito = "";
            $strCuentaDebito =$strCuenta;
            $strDetalle = "";
            foreach ($arrPredialDet as $d) {
                $intPredial = $d['predial'];
                $intAmbiental = $d['medioambiente'];
                $intVigenciaLiquidada = $d['vigliquidada'];
                $intDescuento = $d['descuentos'];
                $flagVigencia = $intVigenciaLiquidada == $this->intVigenciaActual ? true : false;
                $arrTipoPredio = $this->selectTipoPredio($con,$cedulaCatastral,$flagVigencia);
                $arrIngresos = $arrTipoPredio['ingresos'];
                $strCodigo = $arrTipoPredio['codigo'];
                if($flagVigencia){
                    foreach ($arrIngresos as $k) {
                        $arrCuentasContables = $this->selectCuentasContables($con,$k['concepto']);
                        if($k['concepto'] == "21" || $k['concepto'] == "20"){
                            $intValorCredito = $intPredial+$intDescuento;
                            $intValorDebito = $intPredial;
                            $strDetalle = 'Ingreso Impuesto Predial Vigente '.$intVigenciaLiquidada;
                            if($arrTesoParametros['cobro_ambiental'] =="S"){
                                $intValorPptto = $intValorCredito-$intAmbiental;
                            }
                            foreach ($arrCuentasContables as $cuenta) {
                                if($cuenta['debito']=="S"){
                                    //Crédito
                                    $this->insertContabilidadCajaDet($con,$idRecibo,$cuenta['cuenta'],$strTercero,$strDetalle,0,$intValorCredito);
                                    //Débito
                                    $this->insertContabilidadCajaDet($con,$idRecibo,$strCuentaDebito,$strTercero,$strDetalle,$intValorDebito,0);
                                }

                            }
                        }else if($k['concepto'] == "24" || $k['concepto'] == "25"){
                            $intValorCredito = $intAmbiental;
                            $intValorDebito = $intAmbiental;
                            $intValorPptto = $intAmbiental;
                            $strDetalle = 'Ingreso sobretasa ambiental '.$intVigenciaLiquidada;
                            foreach ($arrCuentasContables as $cuenta) {
                                $inicioCuenta = substr($cuenta['cuenta'], 0, 1);
                                if($inicioCuenta){
                                    if($cuenta['credito']=="S"){
                                        //Crédito
                                        $this->insertContabilidadCajaDet($con,$idRecibo,$cuenta['cuenta'],$strTercero,$strDetalle,0,$intValorCredito);
                                        //Débito
                                        $this->insertContabilidadCajaDet($con,$idRecibo,$strCuentaDebito,$strTercero,$strDetalle,$intValorDebito,0);
                                    }
                                }else{

                                }

                            }
                        }
                        $this->insertPresupuesto($con,$arrIngresos['cuentapres'],$idRecibo,$intValorPptto,$this->intVigenciaActual,$strCodigo,$arrIngresos['fuente']);
                    }
                }
            }
            return $request;
        }
        public function insertContabilidadCajaDet($con,$idRecibo,$cuenta,$tercero,$detalle,$debito,$credito){
            $sql="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia)
            values (
                '5 $idRecibo',
                '$cuenta',
                '$tercero',
                '01',
                '$detalle',
                '$debito',
                '$credito',
                '1',
                '$this->intVigenciaActual'
            )";
		    mysqli_query($con,$sql);
        }
        public function insertPresupuesto($con,$cuenta,$idRecibo,$valor,$vigencia,$ingreso,$fuente){
            $sql="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia,tipo,ingreso,fuente, seccion_presupuestal, medio_pago, vigencia_gasto)
            values('$cuenta',$idRecibo,'$valor','$vigencia','N','$ingreso', '$fuente', '16', 'CSF', '1')";
			mysqli_query($con,$sql);
        }
        public function selectTipoPredio($con,$cedulaCatastral,$actual){
            $tipoPredio = substr($cedulaCatastral,0,2);
            $codigo ="";
            if($actual){
                $codigo = $tipoPredio=="00" ? "03" : "01";
            }else{
                $codigo = $tipoPredio=="00" ? "04" : "02";
            }
            $sql="SELECT * FROM tesoingresos_predial_det WHERE codigo='$codigo' AND
            vigencia=(SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = '$codigo') GROUP BY concepto ORDER BY concepto ASC";
            $request_ingresos = mysqli_fetch_all(mysqli_query($con,$sql),MYSQLI_ASSOC);
            return array("codigo"=>$codigo,"ingresos"=>$request_ingresos);
        }
        public function selectLiquidaPredialDet($con,$id){
            $sql = "SELECT * FROM tesoliquidapredial_det WHERE idpredial=$id AND estado ='S'";
            $request = mysqli_fetch_all(mysqli_query($con,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectCuentasContables($con,$codigo){
            $sql = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo = '$codigo' AND tipo='PR'
            AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det where estado='S' and modulo='4' AND codigo = '21' and tipo='PR')";
            $request = mysqli_fetch_all(mysqli_query($con,$sql),MYSQLI_ASSOC);
            return $request;
        }
    }
?>
