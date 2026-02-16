<?php 
    class RegistroPresupuestalModel extends Mysql {
        private $arrData;
        private $intId;
        private $intVigencia;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){
            $this->arrData = $data;
            $this->intVigencia = $this->arrData['cdp_vigencia'];

            $sql = "SELECT cdprp.cdp 
            FROM hum_nom_cdp_rp cdprp
            INNER JOIN humnomina hum ON cdprp.nomina = hum.id_nom
            WHERE cdprp.cdp = {$this->arrData['cdp']} 
            AND cdprp.vigencia = $this->intVigencia AND hum.tipo = 2";

            $result ="";
            if(empty($this->select($sql))){
                try {
                    $this->beginTransaction();
                    $sql = "UPDATE ccp_registro_contrato SET estado = ? WHERE codigo = '$this->arrData[contrato]'";
                    $request = $this->update($sql,["A"]);
    
                    /* $sql ="UPDATE hum_nom_cdp_rp SET rp=? WHERE cdp='$this->arrData[cdp]' AND vigencia='$this->intVigencia'";
                    $request = $this->update($sql,[$this->intId]); */
                    $this->insertDatosDetalle();
                    $this->intId = getConsecutivoVigencia("ccpetrp","consvigencia")-1;
                    $result = $this->intId;
                    $this->commit();
                } catch (Exception $e) {
                    $this->rollBack();
                    $result = $e->getMessage();
                }
            }else{
                $result = "existe";
            }
            
            return $result;
        }

        public function insertDatosDetalle(){
            $terceros = $this->arrData['detalle'];
            $cdp = $this->arrData['cdp'];
            $usuario = $_SESSION['info']['usuario'];
            $id = getConsecutivoVigencia("ccpetrp","consvigencia");
            $sql = "SELECT * FROM hum_nom_cdp_rp WHERE cdp='$cdp' AND vigencia='$this->intVigencia'";
            $arrHumNomina = $this->select($sql);
            $this->delete("DELETE FROM hum_nom_cdp_rp WHERE cdp='$cdp' AND vigencia='$this->intVigencia'");

            $nomina = $arrHumNomina['nomina'];
            $solicitud = $arrHumNomina['solicitud'];
            foreach ($terceros as $tercero) {
                $detalle = $tercero['detalle'];
                $sql = "INSERT INTO ccpetrp (vigencia, consvigencia, idcdp, estado, fecha, tercero, valor, saldo, 
                contrato, vigenciacdp, tipo_mov, detalle, user,supervisor) 
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $this->insert($sql,[
                    $this->intVigencia,
                    $id,
                    $cdp,
                    "S",
                    $this->arrData['fecha'],
                    $tercero['codigo'],
                    $tercero['total'],
                    $this->arrData['cdp_saldo'],
                    $this->arrData['contrato'],
                    $this->arrData['cdp_vigencia'],
                    "201",
                    $this->arrData['objeto'],
                    $usuario,
                    ""
                ]);

                $sql = "INSERT INTO ccpetrp_banco(vigencia, consvigencia, banco, estado) VALUES(?,?,?,?)";
                $this->insert($sql,[$this->intVigencia,$id,$tercero['banco']['cuenta'],'S']);

                foreach ($detalle as $det) {                     
                    $sql = "INSERT INTO ccpetrp_detalle(vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, tipo_mov, 
                    indicador_producto, medio_pago, codigo_vigenciag, bpim, seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta) 
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $this->insert($sql,[
                        $this->intVigencia,
                        $id,
                        $det['cuenta'],
                        $det['cpc'],
                        $det['fuente'],
                        $det['valor'],
                        "S",
                        $this->arrData['cdp_saldo'],
                        "201",
                        $det['indicador'],
                        $det['medio_pago'],
                        $det['vigencia_gasto'],
                        $det['bpim'],
                        $det['dependencia'],
                        $det['tipo_gasto'],
                        $det['divipola'],
                        $det['chip'],
                        $det['area'],
                        $det['detalle_sectorial'],
                        $det['meta'],
                    ]);
                }
                
                $sql = "INSERT INTO hum_nom_cdp_rp(nomina,rp,cdp,solicitud,vigencia,estado) VALUES(?,?,?,?,?,?)";
                $this->insert($sql,[$nomina,$id,$cdp,$solicitud,$this->intVigencia,"S"]);
                insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Crear",$sql,"Cdp","ccpet_funciones");
                $id++;
            }
        }

        public function selectBloqueoFecha($strFecha){
            $sql = "SELECT restriccion_fechas FROM configbasica";
            $restriccionFechas = $this->select($sql)['restriccion_fechas'];
            $flag = false;
            if($restriccionFechas == 'S'){
                $sql = "SELECT MAX(fecha) as fecha FROM ccpetrp 
                WHERE vigencia = '$this->intVigencia' AND tipo_mov = '201' 
                AND estado != 'N' AND estado != 'R'";

                $strFechaMaxima = $this->select($sql)['fecha'];
                $strFechaMaxima = date("Y-m-d", strtotime($strFechaMaxima));
                $flag = $strFecha < $strFechaMaxima ? true : false;
            }
            return $flag;
        }

    }

?>