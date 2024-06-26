<?php
    trait ReciboTrait{
        public function insertReciboCaja($con,int $idAbono,int $id, string $concepto, string $cuenta,int $total,string $recaudado,array $arrAcuerdo){
            $anio = date("Y");
            $user=$_SESSION['nickusu'];
            $sql = "INSERT INTO tesoreciboscaja (fecha,vigencia,id_recaudo,recaudado,cuentabanco, valor,estado,tipo,descripcion,usuario)
            VALUES(NOW(),'$anio','$id','$recaudado','$cuenta','$total','S',1,'$concepto','$user')";
            mysqli_query($con,$sql);
            $idRecibo = mysqli_query($con,"SELECT MAX(id_recibos) as id FROM tesoreciboscaja")->fetch_assoc()['id'];
            $sqlAbono = "UPDATE tesoabono SET recibo = $idRecibo WHERE id_abono = $idAbono";
            mysqli_query($con,$sqlAbono);
            $this->updatePrediosAvaluos($con,$arrAcuerdo);
            return $idRecibo;
        }
        public function updatePrediosAvaluos($con,$arrAcuerdo){
            $arrVigencias = $arrAcuerdo['detalle'];
            $sql_predios = "SELECT id FROM predios WHERE codigo_catastro='$arrAcuerdo[codigo]'";
            $idPredio = mysqli_query($con,$sql_predios)->fetch_assoc()['id'];
            foreach ($arrVigencias as $d) {
                $sql = "UPDATE tesoprediosavaluos SET pago='S' WHERE codigocatastral= '$arrAcuerdo[codigo]' AND vigencia='$d[vigencia]'";
                mysqli_query($con,$sql);
                if($idPredio != null){
                    mysqli_query($con, "UPDATE predio_avaluos SET pagado = 1 WHERE predio_id = '$idPredio' AND vigencia = '$d[vigencia]'");
                }
            }
        }
    }
?>
