<?php
    trait ReciboTrait{
        public function revertReciboCaja($con,int $id,array $arrAbono){
            $arrAbono['codigo'] = $arrAbono['codcatastral'];
            $this->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = $id");
            $this->updatePrediosAvaluos($con,$arrAbono,false);
            $sql = "SELECT descripcion,valor FROM tesoreciboscaja WHERE id_recibos = $id";
            $request = mysqli_query($con,$sql)->fetch_assoc();
            return $request;
        }
        public function insertReciboCaja($con,int $idAbono,int $id, string $concepto, string $cuenta,int $total,string $recaudado,array $arrAcuerdo){
            $anio = date("Y");
            $user=$_SESSION['nickusu'];
            $this->query("INSERT INTO tesoreciboscaja (fecha,vigencia,id_recaudo,recaudado,cuentabanco, valor,estado,tipo,descripcion,usuario)
            VALUES(NOW(),'$anio','$id','$recaudado','$cuenta','$total','S',1,'$concepto','$user')");
            $idRecibo = mysqli_insert_id($con);
            (new \Modules\Tesoreria\ReciboCaja\OrigenRecibo(\Modules\Tesoreria\ReciboCaja\OrigenRecibo::AGREEMENT_PAYMENT, (string) $idAbono))->save($con, (int) $idRecibo);
            $this->query("UPDATE tesoabono SET recibo = $idRecibo WHERE id_abono = $idAbono");
            $this->updatePrediosAvaluos($con,$arrAcuerdo);
            return $idRecibo;
        }
        /**
         * Marks the years paid (or owed again) in financiero's own appraisals.
         * AMS's copy (v0.1's `predio_avaluos.pagado`) follows the payment of
         * the AMS invoice instead, see SettledYearsInvoice.
         */
        public function updatePrediosAvaluos($con,$arrAcuerdo,$flag = true){
            $estadoTesoAvaluos = $flag ? "pago='S'" : "pago='N'";
            foreach ($arrAcuerdo['detalle'] as $d) {
                $this->query("UPDATE tesoprediosavaluos SET $estadoTesoAvaluos WHERE codigocatastral= '$arrAcuerdo[codigo]' AND vigencia='$d[vigencia]'");
            }
        }
    }
?>
