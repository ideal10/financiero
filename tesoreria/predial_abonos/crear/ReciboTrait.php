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
         * @throws \Exception This backs payment agreements/installments
         *         (predial_acuerdos/predial_abonos), a domain with no AMS 0.2
         *         model yet (no Agreement/PaymentPlan concept exists) —
         *         needs its own domain design before it can be bridged.
         */
        public function updatePrediosAvaluos($con,$arrAcuerdo,$flag = true){
            throw new \Exception("updatePrediosAvaluos: no AMS API endpoint exists yet for payment agreements/installments.");
        }
    }
?>
