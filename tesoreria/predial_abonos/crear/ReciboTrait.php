<?php
    /* require_once '../../../Librerias/vendor/autoload.php';
    require '../../../vendor/autoload.php'; */

    require '../../../vendor/autoload.php';


    use Laravel\Route;
    use Laravel\DB;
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
        public function updatePrediosAvaluos($con,$arrAcuerdo,$flag = true){

            $tenant_db = DB::connectWithDomain(Route::currentDomain());
                
            if (!$tenant_db) {
                throw new \Exception("Error de conexión con la base de datos");
            }

            // Iniciar transacción
            $tenant_db->begin_transaction();

            $arrVigencias = $arrAcuerdo['detalle'];
            /* $sql_predios = "SELECT id FROM predios WHERE codigo_catastro='$arrAcuerdo[codigo]'"; */

            $stmt = $tenant_db->prepare('SELECT `id` FROM `predios` WHERE `codigo_catastro` = ? LIMIT 1');
            $stmt->bind_param('s', $arrAcuerdo['codigo']);
            if (! $stmt->execute()) {
                echo($tenant_db->error);
            }
            $result = $stmt->get_result();
            $idPredio = $result->fetch_assoc()['id'];

            /* $idPredio = mysqli_query($con,$sql_predios)->fetch_assoc()['id']; */
            foreach ($arrVigencias as $d) {
                $estadoTesoAvaluos = " pago='S'";
                $estadoPredioAvaluos = " pagado=1";
                if(!$flag){
                    $estadoTesoAvaluos = " pago='N'";
                    $estadoPredioAvaluos = " pagado=0";
                }
                $sql = "UPDATE tesoprediosavaluos SET $estadoTesoAvaluos WHERE codigocatastral= '$arrAcuerdo[codigo]' AND vigencia='$d[vigencia]'";
                mysqli_query($con,$sql);
                if($idPredio != null){
                    $stmt = $tenant_db->prepare('UPDATE `predio_avaluos` SET `pagado` = 1 WHERE `predio_id` = ? AND `vigencia` = ?');
                    $stmt->bind_param('ii', $idPredio, $d['vigencia']);
                    if (! $stmt->execute()) {
                        echo($tenant_db->error);
                    }

                    /* mysqli_query($con, "UPDATE predio_avaluos SET $estadoPredioAvaluos WHERE predio_id = '$idPredio' AND vigencia = '$d[vigencia]'"); */
                }
            }
            $tenant_db->close();
        }
    }
?>
