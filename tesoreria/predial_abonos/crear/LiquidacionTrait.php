<?php
    //teso-abonosPredialCrear.php already loads Librerias/vendor; AMS\ comes from the root autoloader
    require_once __DIR__ . '/../../../vendor/autoload.php';

    use AMS\PropertyTax;

    trait LiquidacionTrait{
        /* public function revertLiquidacion($con,$id){
            //ANULO FACTURA
            $sql = "UPDATE factura_predials SET data = (SELECT JSON_REPLACE(data, '$.factura_pagada', false) FROM factura_predials WHERE id =$id),
            deleted_at=NOW() WHERE id =$id";
            mysqli_query($con,$sql);
            //ANULO LIQUIDACIÓN
            $sql = "UPDATE tesoliquidapredial SET estado = 'N' WHERE idpredial = $id";
            mysqli_query($con,$sql);
            $sql = "UPDATE tesoliquidapredial_det SET estado = 'N' WHERE idpredial = $id";
            mysqli_query($con,$sql);
            $sql = "UPDATE tesoliquidapredial_desc SET estado = 'N' WHERE id_predial = $id";
            mysqli_query($con,$sql);

            $sql = "SELECT data FROM factura_predials WHERE id = $id";
            $factura = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['data'] ?? null) : null);
            $factura = json_decode($factura,true);
            $vigencias = $factura['liquidacion']['vigencias'];
            return $vigencias;
        } */

        /**
         * The AMS property-tax client. Kept apart so tests can stand in for AMS.
         */
        public function propertyTax(){
            return new PropertyTax();
        }

        /**
         * Reverses one AMS AgreementPayment. A payment AMS does not know (a
         * legacy abono the DFU migration could not apply to any installment)
         * has nothing to reverse there.
         */
        public function revertirPagoAcuerdo(int $intPago): void
        {
            try {
                $this->propertyTax()->reverseAgreementPayment($intPago);
            } catch (\AMS\ApiException $e) {
                if ($e->statusCode !== 404) {
                    throw $e;
                }
            }
        }

        /**
         * Records an abono (installment payment) against the AMS Agreement
         * backing this acuerdo. $arrAcuerdo['id'] is the financiero idacuerdo
         * (= Agreement consecutive); $arrAcuerdo['cuotas'] is the payment
         * schedule and $arrAcuerdo['abono'] what earlier abonos already paid,
         * both as selectAcuerdos() loads them.
         *
         * AMS records the money collected, $abonoTotal, the way the DFU
         * migration recorded legacy abonos: it is applied to the cuotas in
         * order, each up to what is still owed on it.
         *
         * Unlike the pre-AMS-0.2 version, this does not recompute
         * predial/bomberil/ambiental/interest totals itself — those are
         * already computed by AMS's Assessment model; AMS's Agreement model
         * is the single place that now owns this liquidación.
         */
        public function insertLiquidacion($con,array $arrData,float $abonoTotal){
            if ($abonoTotal <= 0) {
                throw new \Exception('El valor del abono debe ser mayor a cero.');
            }

            $pagado = (float) ($arrData['abono'] ?? 0);
            $acumulado = 0.0;
            $installments = [];
            $running = 0.0;
            foreach ($arrData['cuotas'] ?? [] as $cuota) {
                $valor = (float) $cuota['valor'];
                $saldo = max(0.0, min($valor, $acumulado + $valor - $pagado));
                $acumulado += $valor;

                if ($saldo <= 0 || $running >= $abonoTotal) {
                    continue;
                }

                $amount = round(min($saldo, $abonoTotal - $running), 2);
                $installments[] = ['number' => (int) $cuota['cuota'], 'amount' => $amount];
                $running += $amount;
            }

            if (empty($installments)) {
                throw new \Exception('No hay cuotas pendientes para aplicar el abono.');
            }

            if (round($running, 2) < round($abonoTotal, 2)) {
                throw new \Exception("El abono ({$abonoTotal}) supera lo que se debe en las cuotas del acuerdo ({$running}).");
            }

            $payment = $this->propertyTax()->recordAgreementPayment((int) $arrData['id'], $installments);

            if (! isset($payment['consecutive'])) {
                throw new \Exception('AMS no devolvió un consecutivo válido para el pago del acuerdo.');
            }

            return [
                'liquidacion' => $payment['consecutive'],
                'concepto' => $arrData['concepto'],
            ];
        }
        public function insertLiquidaPredial($con,array $data,int $idLiquidacion){
            $arrLiquidacion = $data['liquidacion'];
            $arrVigencias = $arrLiquidacion['vigencias'];
            usort($arrVigencias,function($a,$b){return $a['vigencia'] > $b['vigencia']; });
            $strPeriodos = "";
            foreach ($arrVigencias as $e) {
                $strPeriodos.=" ".$e['vigencia'];
            }
            //Cabecera
            $strConcepto = "Años liquidados: ".$strPeriodos;
            $sql = "INSERT INTO tesoliquidapredial(idpredial,codigocatastral,fecha,vigencia,tercero,tasamora,descuento,tasapredial,totaliquida,totalpredial,totalbomb,
            totalmedio,totalinteres,intpredial,intbomb,intmedio,totaldescuentos,concepto,estado,ord,tot)
            VALUES ('$idLiquidacion',
            '{$data['codigo_catastro']}',
            NOW(),
            '{$data['vigencia']}',
            '{$data['documento']}',
            '{$data['interes_vigente']}',
            '{$data['descuento_vigente']}',
            '{$data['tasa']}',
            '{$arrLiquidacion['total_liquidacion']}',
            '{$arrLiquidacion['total_predial']}',
            '{$arrLiquidacion['total_bomberil']}',
            '{$arrLiquidacion['total_ambiental']}',
            '{$arrLiquidacion['total_intereses']}',
            '{$arrLiquidacion['total_predial_intereses']}',
            '{$arrLiquidacion['total_bomberil_intereses']}',
            '{$arrLiquidacion['total_ambiental_intereses']}',
            '{$arrLiquidacion['total_predial_descuento']}',
            '$strConcepto',
            'P',
            '{$data['orden']}',
            '{$data['total']}')";
            mysqli_query($con,$sql);
            //Detalle
            foreach ($arrVigencias as $e) {
                $sql_det = "INSERT INTO tesoliquidapredial_det(idpredial,vigliquidada,avaluo,tasav,predial,intpredial,bomberil,
                intbomb,medioambiente,intmedioambiente,descuentos,totaliquidavig,estado)
                VALUES('$idLiquidacion','{$e['vigencia']}','{$e['valor_avaluo']}','{$e['tasa_por_mil']}','{$e['predial']}',
                '{$e['predial_intereses']}','{$e['bomberil']}','{$e['bomberil_intereses']}','{$e['ambiental']}','{$e['ambiental_intereses']}',
                '{$e['predial_descuento']}','{$e['total_liquidacion']}','S')";
                mysqli_query($con,$sql_det);

                $sql_det = "INSERT INTO tesoliquidapredial_desc(id_predial,cod_catastral,vigencia,descuentointpredial,descuentointbomberil,
                descuentointambiental,val_alumbrado,estado,user)
                VALUES('$idLiquidacion','{$data['codigo_catastro']}','{$e['vigencia']}','{$e['predial_descuento_intereses']}',
                '{$e['bomberil_descuento_intereses']}','{$e['ambiental_descuento_intereses']}',
                '{$e['alumbrado']}','S','$_SESSION[cedulausu]')";
                mysqli_query($con,$sql_det);
            }
            return $strConcepto;
        }

        public function selectInfoPredio($con,$codcatastral,$tercero){
            $property = (new PropertyTax())->lookupProperty($codcatastral, $tercero);

            if (!$property) {
                return null;
            }

            return [
                'id' => $property['id'],
                'codigo_catastro' => $property['cadastral_code'],
                'documento' => $property['identification_number'] ?? null,
                'nombrepropietario' => $property['owner_name'] ?? null,
                'tasa' => $property['rate_per_mille'] ?? null,
                'vigencia' => $property['fiscal_year'] ?? null,
                'destino' => $property['economic_destination'] ?? null,
                'tipopredio' => $property['property_type'] ?? null,
            ];
        }

    }
?>
