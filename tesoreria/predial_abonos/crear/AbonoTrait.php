<?php
    /**
     * Abonos (agreement installment payments) recorded at the financiero cash desk.
     *
     * AMS owns the agreement: every abono is first recorded there as an
     * AgreementPayment, and its consecutive numbers the abono (`id_abono`) and
     * its comprobantes (type 34 and its reversal 2034). The DFU migration gave
     * every legacy abono the AMS consecutive `id_abono`, so one number links
     * both systems, and abonos booked from AMS (api/agreement-payment-voucher.php)
     * share the same type 34 series without colliding.
     *
     * Local writes run in one transaction. When they fail after AMS recorded the
     * payment, the AMS payment is reversed; a reversal reaches AMS last, so a
     * failure there leaves nothing changed locally.
     *
     * The using class provides $linkbd, the comprobante settings set by its
     * constructor, and the Contabilidad, Liquidacion and Recibo traits.
     */
    trait AbonoTrait{
        /**
         * Records an abono: the AMS payment, the abono and its fiscal years, the
         * receipt for the years it settles and both comprobantes.
         *
         * @return int the abono's consecutive (the AMS payment consecutive)
         */
        public function insertAbono(string $strUsuario,array $arrData,string $strMovimiento,string $strEstado,string $strFecha){
            $arrCuentasPuente = $this->selectCuentaPuente();
            $arrCuenta = $arrData['cuenta'];
            $arrAcuerdo = $arrData['acuerdo'];
            $arrAcuerdo['concepto'] = ucfirst($arrAcuerdo['concepto']);
            $intAbono = $arrData['abono'];
            $strRecaudado = $arrData['recaudado'];
            $strCodCatastral = $arrAcuerdo['codigo'];
            $strCuenta = $strRecaudado == "banco" ? $arrCuenta['cuenta'] : $arrCuentasPuente['cuentacaja'];
            $strCuentaPuente = (string)($arrCuentasPuente['cuentapuente'] ?? '');
            if($strCuentaPuente === '' || (string)$strCuenta === ''){
                throw new \Exception('Configure la cuenta puente y la cuenta de caja en los parámetros de tesorería.');
            }
            $arrAcuerdoDetalle = array_values(array_filter(is_array($arrAcuerdo['detalle'] ?? null) ? $arrAcuerdo['detalle'] : [],function($e){return $e['estado'] == "P" && $e['is_pago'] !=1;}));
            $arrAcuerdo['detalle'] = $arrAcuerdoDetalle;
            $totalValorCaja = 0;
            foreach ($arrAcuerdoDetalle as $k) {
                $totalValorCaja+=$k['total_liquidacion'];
            }

            //Asientos del recibo de caja: se arman antes de escribir nada, para poder rechazar el abono
            $arrAsientos = null;
            if(count($arrAcuerdoDetalle)>0){
                $arrAsientos = $this->construirAsientosCaja($this->linkbd,$strCodCatastral,$strCuentaPuente,$arrAcuerdoDetalle);
            }

            //PAGO EN AMS: su consecutivo numera el abono
            $arrLiquidacion = $this->insertLiquidacion($this->linkbd,$arrAcuerdo,(float)$intAbono);
            $intConsecutivo = (int)$arrLiquidacion['liquidacion'];

            $this->linkbd->begin_transaction();
            try {
                $sql = "SELECT COUNT(*) AS total FROM tesoabono WHERE id_abono = $intConsecutivo AND tipomovimiento = '201'";
                if((int)$this->linkbd->query($sql)->fetch_assoc()['total'] > 0){
                    throw new \Exception("Ya existe un abono con el número $intConsecutivo que AMS asignó al pago.");
                }
                //GUARDA EN ABONO
                $sql = "INSERT INTO tesoabono(id_abono,idacuerdo,fecha,tercero,valortotal,concepto,estado,tipomovimiento,cierre,recaudado,cuentacaja,cuentabanco,usuario,recibo)
                VALUES(
                    $intConsecutivo,
                    {$arrAcuerdo['id']},
                    '$strFecha',
                    '{$arrAcuerdo['documento']}',
                    $intAbono,
                    '{$arrAcuerdo['concepto']}',
                    '$strEstado',
                    '$strMovimiento',
                    $intConsecutivo,
                    '$strRecaudado',
                    '',
                    '$strCuenta',
                    '$strUsuario',
                    0
                )";
                mysqli_query($this->linkbd,$sql);
                $arrDataContable = array(
                    "id"=>$intConsecutivo,
                    "concepto"=>$arrAcuerdo['concepto'],
                    "abono"=>$intAbono,
                    "tipo_comp"=>$this->intTipoComp,
                    "diferencia"=>$this->intDiferencia,
                    "estado"=>$this->intEstadoCont,
                    "vigencia"=>$arrAcuerdo['vigencia'],
                    "cuenta"=>$arrCuenta['cuenta'],
                    "tercero"=>$arrAcuerdo['documento'],
                    "str_tipo_comp"=>$this->intTipoComp." ".$intConsecutivo,
                    "centro_costo"=>$this->chrCentroCosto,
                    "cuenta_puente"=>$strCuentaPuente
                );
                if($arrAsientos !== null){
                    $this->insertAbonoDet($intConsecutivo,$strCodCatastral,$arrAcuerdoDetalle,$arrAcuerdo['id']);
                    //GUARDA RECIBO DE CAJA
                    $idRecibo = $this->insertReciboCaja(
                        $this->linkbd,$intConsecutivo,
                        $intConsecutivo,
                        $arrLiquidacion['concepto'],
                        $strCuenta,
                        $totalValorCaja,
                        $strRecaudado,
                        $arrAcuerdo
                    );
                    //GUARDA RECIBO EN CONTABILIDAD
                    $this->insertContabilidadCaja($this->linkbd,$idRecibo,$arrLiquidacion['concepto'],$totalValorCaja,$arrAcuerdo['documento'],$arrAsientos);
                }
                //GUARDA ABONO EN CONTABILIDAD
                $this->insertContabilidadAbono($this->linkbd,$arrDataContable,$strFecha);
                $this->linkbd->commit();
            } catch (\Throwable $e) {
                $this->linkbd->rollback();
                try {
                    $this->propertyTax()->reverseAgreementPayment($intConsecutivo);
                } catch (\Throwable $r) {
                    throw new \Exception("No se guardó el abono ({$e->getMessage()}), y el pago $intConsecutivo que quedó registrado en AMS no se pudo reversar ({$r->getMessage()}). Reverse ese pago en AMS.", 0, $e);
                }
                throw $e;
            }
            insertAuditoria("teso_auditoria","teso_funciones_id",3,"Crear",$intConsecutivo);
            return $intConsecutivo;
        }
        /**
         * Reverses an abono: its fiscal years, receipt and comprobantes locally,
         * then its AMS payment.
         *
         * @return int the reversal's consecutive
         */
        public function revertAbono(int $intIdAbono,string $strUsuario,string $strMovimiento,string $strEstado,string $strDescripcion,string $strFechaRev){
            $arrAbono = $this->selectAbono($intIdAbono);
            if(empty($arrAbono['id_abono'])){
                throw new \Exception("El abono $intIdAbono no existe o ya fue reversado.");
            }
            $intPagoAms = $this->pagoAmsDeAbono($arrAbono);
            $arrCuentasPuente = $this->selectCuentaPuente();
            $strCuentaPuente = $arrCuentasPuente['cuentapuente'];
            $arrAbonoDet = $arrAbono['detalle'];
            $intConsecutivo = $this->selectConsecutivo()+1;

            $this->linkbd->begin_transaction();
            try {
                $sql = "UPDATE tesoabono SET estado = '$strEstado' WHERE tipomovimiento = '201' AND id_abono = $intIdAbono";
                mysqli_query($this->linkbd,$sql);

                //REVIERTE EL ABONO
                $sql = "INSERT INTO tesoabono(id_abono,idacuerdo,fecha,tercero,valortotal,concepto,estado,tipomovimiento,usuario,cierre,recaudado,cuentacaja,cuentabanco,recibo)
                VALUES(
                    $intConsecutivo,
                    {$arrAbono['idacuerdo']},
                    '$strFechaRev',
                    '{$arrAbono['tercero']}',
                    {$arrAbono['valortotal']},
                    '$strDescripcion',
                    'S',
                    '$strMovimiento',
                    '$strUsuario',
                    ".(int)$arrAbono['cierre'].",
                    '{$arrAbono['recaudado']}',
                    '',
                    '{$arrAbono['cuentabanco']}',
                    ".(int)$arrAbono['recibo']."
                )";
                mysqli_query($this->linkbd,$sql);
                $arrDataContable = array(
                    "id"=>$intIdAbono,
                    "numerotipo"=>$intConsecutivo,
                    "concepto"=>$strDescripcion,
                    "abono"=>$arrAbono['valortotal'],
                    "tipo_comp"=>$this->intTipoRevertComp,
                    "tipo_comp_abono"=>$this->intTipoComp,
                    "diferencia"=>$this->intDiferencia,
                    "estado"=>$this->intEstadoCont,
                    "vigencia"=>$arrAbono['vigencia'],
                    "cuenta"=>$arrAbono['cuentabanco'],
                    "tercero"=>$arrAbono['tercero'],
                    "str_tipo_comp"=>$this->intTipoRevertComp." ".$intConsecutivo,
                    "centro_costo"=>$this->chrCentroCosto,
                    "cuenta_puente"=>$strCuentaPuente
                );
                if(!empty($arrAbonoDet)){
                    $sqlAbonoDet ="UPDATE tesoabono_det SET estado = '$strEstado' WHERE tipomovimiento = '201' AND estado='S' AND id_abono = $intIdAbono";
                    mysqli_query($this->linkbd,$sqlAbonoDet);
                    foreach ($arrAbonoDet as $det) {
                        $sqlAbonoDet = "INSERT INTO tesoabono_det(id_abono,vigencia,codcatastral,valor,estado,tipomovimiento)
                        VALUES($intConsecutivo,'$det[vigencia]','$det[codcatastral]','$det[valor]','S','401')";
                        mysqli_query($this->linkbd,$sqlAbonoDet);
                        //Revertir vigencias pagas en acuerdo predial
                        $sqlAcuerdoDet = "UPDATE tesoacuerdopredial_det SET estado='S' WHERE idacuerdo='$arrAbono[idacuerdo]' AND vigencia='$det[vigencia]'";
                        mysqli_query($this->linkbd,$sqlAcuerdoDet);
                    }
                }
                if((int)$arrAbono['recibo'] > 0){
                    $arrRevRecibo = $this->revertReciboCaja($this->linkbd,(int)$arrAbono['recibo'],$arrAbono);
                    //REVIERTE RECIBO EN CONTABILIDAD
                    $this->revertContabilidadCaja($this->linkbd,(int)$arrAbono['recibo'],"Reversión de ".$arrRevRecibo['descripcion'],$arrRevRecibo['valor']);
                }
                //REVIERTE ABONO EN CONTABILIDAD
                $this->insertContabilidadAbono($this->linkbd,$arrDataContable,$strFechaRev,"401");
                //REVIERTE EL PAGO EN AMS: último paso, si falla no queda nada cambiado aquí
                $this->revertirPagoAcuerdo($intPagoAms);
                $this->linkbd->commit();
            } catch (\Throwable $e) {
                $this->linkbd->rollback();
                throw $e;
            }
            insertAuditoria("teso_auditoria","teso_funciones_id",3,"Reversar",$intConsecutivo);
            return $intConsecutivo;
        }
        /**
         * The AMS payment behind an abono. Abonos saved before this fix by the
         * v0.2 screen kept their own number and left `cierre` empty; their
         * receipt carries the AMS payment consecutive as `id_recaudo`. Every
         * other abono shares its number with its AMS payment.
         */
        public function pagoAmsDeAbono(array $arrAbono){
            if((int)$arrAbono['cierre'] === 0 && (int)$arrAbono['recibo'] > 0){
                $intRecibo = (int)$arrAbono['recibo'];
                $request = (($__q = mysqli_query($this->linkbd, "SELECT id_recaudo FROM tesoreciboscaja WHERE id_recibos = $intRecibo")) ? $__q->fetch_assoc() : null);
                if(empty($request['id_recaudo'])){
                    throw new \Exception("No se encontró el recibo de caja $intRecibo del abono {$arrAbono['id_abono']}.");
                }
                return (int)$request['id_recaudo'];
            }
            return (int)$arrAbono['id_abono'];
        }
        public function insertAbonoDet(int $intConsecutivo,string $strCodCatastral,array $arrData,int $intAcuerdo){
            foreach ($arrData as $det) {
                $sql="INSERT INTO tesoabono_det(id_abono,vigencia,codcatastral,valor,estado,tipomovimiento)
                VALUES($intConsecutivo,'$det[vigencia]','$strCodCatastral',$det[total_liquidacion],'S','201')";
                mysqli_query($this->linkbd,$sql);

                //Actualizo vigencias a pagas en detalle del acuerdo
                $sql_acuerdo_det="UPDATE tesoacuerdopredial_det SET estado = 'P' WHERE vigencia='$det[vigencia]' AND idacuerdo =$intAcuerdo";
                mysqli_query($this->linkbd,$sql_acuerdo_det);
            }
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(id_abono ) as id FROM tesoabono";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['id'] ?? null) : null);
            return $request;
        }
        public function selectAbono($id){
            $sql = "SELECT a.id_abono,a.idacuerdo,a.tercero,a.valortotal,a.cierre,a.recaudado,a.cuentabanco,a.recibo,ac.vigencia,ac.codcatastral
            FROM tesoabono a
            INNER JOIN tesoacuerdopredial ac ON a.idacuerdo = ac.idacuerdo
            WHERE a.tipomovimiento = '201' AND a.estado = 'S' AND a.id_abono = $id";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
            $sql_det = "SELECT * FROM tesoabono_det WHERE tipomovimiento = '201' AND estado = 'S' AND id_abono = $id";
            $request['detalle'] = (($__q = mysqli_query($this->linkbd, $sql_det)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            return $request;
        }
        public function selectCuentaPuente(){
            $sql = "SELECT cuentapuente,cuentacaja FROM tesoparametros";
            $request =(($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
            return $request;
        }
    }
?>
