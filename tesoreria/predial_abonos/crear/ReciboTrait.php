<?php
    //teso-abonosPredialCrear.php already loads Librerias/vendor; AMS\ comes from the root autoloader
    require_once __DIR__ . '/../../../vendor/autoload.php';

    trait ReciboTrait{
        public function revertReciboCaja($con,int $id,array $arrAbono){
            $sql = "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = $id";
            mysqli_query($con,$sql);
            $sql = "SELECT descripcion,valor FROM tesoreciboscaja WHERE id_recibos = $id";
            $request = (($__q = mysqli_query($con, $sql)) ? $__q->fetch_assoc() : null);
            return $request;
        }
        public function insertReciboCaja($con,int $idAbono,int $id, string $concepto, string $cuenta,float $total,string $recaudado,array $arrAcuerdo){
            $anio = date("Y");
            $user=$_SESSION['nickusu'] ?? '';
            $sql = "INSERT INTO tesoreciboscaja (id_comp,fecha,vigencia,id_recaudo,recaudado,cuentacaja,cuentabanco, valor,estado,tipo,descripcion,usuario,tipo_mov)
            VALUES(0,NOW(),'$anio','$id','$recaudado','','$cuenta','$total','S',1,'$concepto','$user','101')";
            mysqli_query($con,$sql);
            $idRecibo = mysqli_insert_id($con);
            $sqlAbono = "UPDATE tesoabono SET recibo = $idRecibo WHERE id_abono = $idAbono AND tipomovimiento = '201'";
            mysqli_query($con,$sqlAbono);
            return $idRecibo;
        }
    }
?>
