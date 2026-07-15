<?php
    require_once '../../../Librerias/vendor/autoload.php';
    require '../../../vendor/autoload.php';

    trait ReciboTrait{
        public function revertReciboCaja($con,int $id,array $arrAbono){
            $arrAbono['codigo'] = $arrAbono['codcatastral'];
            $sql = "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = $id";
            mysqli_query($con,$sql);
            $this->updatePrediosAvaluos($con,$arrAbono,false);
            $sql = "SELECT descripcion,valor FROM tesoreciboscaja WHERE id_recibos = $id";
            $request = mysqli_query($con,$sql)->fetch_assoc();
            return $request;
        }
        public function insertReciboCaja($con,int $idAbono,int $id, string $concepto, string $cuenta,int $total,string $recaudado,array $arrAcuerdo){
            $anio = date("Y");
            $user=$_SESSION['nickusu'];
            $sql = "INSERT INTO tesoreciboscaja (fecha,vigencia,id_recaudo,recaudado,cuentabanco, valor,estado,tipo,descripcion,usuario)
            VALUES(NOW(),'$anio','$id','$recaudado','$cuenta','$total','S',1,'$concepto','$user')";
            mysqli_query($con,$sql);
            $idRecibo = mysqli_insert_id($con);
            $sqlAbono = "UPDATE tesoabono SET recibo = $idRecibo WHERE id_abono = $idAbono";
            mysqli_query($con,$sqlAbono);
            $this->updatePrediosAvaluos($con,$arrAcuerdo);
            return $idRecibo;
        }
        /**
         * No-op: AMS's Agreement/AgreementPayment already own this paid
         * state. `LiquidacionTrait::insertLiquidacion()`/`revertLiquidacion()`
         * (called before this, by both insertReciboCaja()/revertReciboCaja())
         * already flip it AMS-side via `recordAgreementPayment()`/
         * `annulAgreement()` — there is no separate `predio_avaluos.pagado`
         * flag left to update locally.
         */
        public function updatePrediosAvaluos($con,$arrAcuerdo,$flag = true){
        }
    }
?>
