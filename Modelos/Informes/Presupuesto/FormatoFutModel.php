<?php
    class FormatoFutModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function selectRp(array $data){
            $vigencias = "";
            $pago = $data["pago"] != "" ? " AND det.medio_pago = '$data[pago]'" : "";
            if(!empty($data['vigencias'])){
                $datos = implode(",",$data['vigencias']);
                $vigencias = " AND det.codigo_vigenciag IN ($datos)";
            }

            $bases = getBases();
            $info = [];

            foreach($bases as &$base){
                $con = connectBase($base['base'], $base['usuario']);

                $sql = "SELECT DISTINCT 
                cab.consvigencia as rp,
                cab.idcdp as cdp,
                cab.detalle as objeto,
                cab.tercero,
                CASE 
                    WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                        THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                    ELSE t.razonsocial 
                END AS nombre_tercero,
                cab.contrato, 
                det.cuenta,
                det.bpim,
                det.indicador_producto as indicador, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE 
                    WHEN det.area IS NULL 
                        THEN '' 
                END as area,
                det.meta,
                sum(det.valor) as valor 
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp cab 
                    ON cab.consvigencia = det.consvigencia 
                    AND cab.vigencia = det.vigencia 
                INNER JOIN terceros t ON t.cedulanit = cab.tercero
                WHERE cab.fecha  BETWEEN '$data[fecha_inicial]' AND '$data[fecha_final]'
                AND cab.tipo_mov='201' 
                AND det.tipo_mov='201'
                $vigencias $pago
                GROUP BY det.bpim,
                det.indicador_producto, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag, 
                det.medio_pago,
                det.meta,
                det.cuenta";

                $request = $con->select_all($sql);
                foreach($request as $req){
                    $nombreRubro = "";
                    $rubro = "";
                    if($req["bpim"] !=""){

                    }else{
                        $rubro = "$req[cuenta]-$req[fuente]-$req[seccion_presupuestal]-$req[vigencia_gasto]-$req[medio_pago]";
                        $nombreRubro = $this->selectNombreCuenta($req["cuenta"]);
                    }

                    $req["nombre_rubro"] = $nombreRubro;
                    $req["rubro"] = $rubro;
                    $info[] = $req;
                }
            }

            return $info;
        }

        private function selectRpReversado(){
            $sqlrRev = "SELECT SUM(valor) 
            FROM ccpetrp_detalle 
            WHERE cuenta = '$row[cuenta]' 
            AND indicador_producto = '$row[indicador_producto]' 
            AND bpim = '$row[bpim]' AND fuente = '$row[fuente]' 
            AND consvigencia = '$row[consvigencia]' 
            AND vigencia = '$row[vigencia]' AND SUBSTRING(tipo_mov, 1, 1) LIKE '4%'";
            $resRev = mysqli_query($linkmulti, $sqlrRev);
            $rowRev = mysqli_fetch_assoc($resRev);
        }

        private function selectNombreCuenta($codigo){
            $sql = "SELECT nombre FROM cuentasccpet WHERE codigo = '$codigo'";
            $request = $this->select($sql);
            return $request["nombre"];
        }
    }
?>
