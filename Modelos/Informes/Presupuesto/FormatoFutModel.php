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

            $arrBases = getBases();
            $arrBasesTemp = [];
            $arrSecciones = $data['secciones'];
            if(!empty($arrSecciones)){
                foreach ($arrSecciones as $seccion) {
                    $base = array_values(array_filter($arrBases,function($e)use($seccion){ return $seccion == "'$e[codigo]'"; }))[0];
                    $con = connectBase($base['base'], $base['usuario']);
                    $base['conexion'] = $con;
                    array_push($arrBasesTemp,$base);
                }
                $arrBases = $arrBasesTemp;
            }else{
                foreach($arrBases as $base){
                    $con = connectBase($base['base'], $base['usuario']);
                    $base['conexion'] = $con;
                    array_push($arrBasesTemp,$base);
                }
                $arrBases = $arrBasesTemp;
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
                cab.vigencia,
                DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha_formato,
                DATE_FORMAT(cab.fecha,'%Y-%m-%d') as fecha,
                cab.fecha,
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
                    $arrRubro = HelperPresupuesto::orderRubro($req);
                    $req["nombre_fuente"] = $this->selectFuenteF05($req["fuente"]);
                    $req["valor"] = $this->selectRpSaldo($req,$con);
                    $req["nombre_rubro"] = $arrRubro["nombre"];
                    $req["rubro"] = $arrRubro["codigo"];
                    $info[] = $req;
                }
            }

            return $info;
        }

        private function selectRpSaldo($req,$con){
            $sql = "SELECT SUM(valor) as valor
            FROM ccpetrp_detalle 
            WHERE cuenta = '$req[cuenta]' 
            AND indicador_producto = '$req[indicador_producto]' 
            AND bpim = '$req[bpim]' 
            AND fuente = '$req[fuente]' 
            AND consvigencia = '$req[consvigencia]' 
            AND vigencia = '$req[vigencia]' 
            AND seccion_presupuestal = '$req[seccion_presupuestal]' 
            AND meta = '$req[meta]'
            AND tipo_mov LIKE '4%'";

            $valor =$req["valor"] - $con->select($sql)["valor"];
            return $valor;
        }

        private function selectFuenteF05($fuente){
            $sql = "SELECT fuentef05 as fuente FROM ccpet_homologarfuentesf05 WHERE fuenteCuipo = '$fuente'";
            $request = $this->select($sql);
            return !empty($request) ? $request["fuente"] : HelperPresupuesto::getNombreFuente($fuente);
        }

        private function selectNombreCuenta($codigo){
            $sql = "SELECT nombre FROM cuentasccpet WHERE codigo = '$codigo'";
            $request = $this->select($sql);
            return $request["nombre"];
        }
    }
?>
