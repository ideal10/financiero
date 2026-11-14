<?php
    require_once __DIR__ . '/../../../Modelos/Tesoreria/Predial/ContabilidadPredialShared.php';

    trait ContabilidadTrait{
        private $intTipoComprobanteCaja = 5;
        private $intVigenciaActual;
        public function insertContabilidadAbono($con,$data,$strFecha,$movimiento = null){
            $numerotipo = $data['id'];
            $flag = true;
            if($movimiento != null){
                mysqli_query($this->linkbd,"UPDATE comprobante_cab SET estado = 0 WHERE tipo_comp='$data[tipo_comp_abono]' AND numerotipo = '$data[id]'");
                $numerotipo = $data['numerotipo'];
                $flag = false;
            }
            $sql="INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
            VALUES (
            '$numerotipo',
            '$data[tipo_comp]',
            '$strFecha',
            '$data[concepto]',
            '$data[abono]',
            '$data[abono]',
            '$data[abono]',
            '$data[diferencia]',
            '$data[estado]')";
            $request = intval(mysqli_query($con,$sql));
            $this->inserContabilidadAbonoDet($con,$data,"debito",$numerotipo,$flag);
            $this->inserContabilidadAbonoDet($con,$data,"credito",$numerotipo,$flag);
            return $request;
        }
        public function inserContabilidadAbonoDet($con,$data,$type,$numerotipo,$flag=true){
            $cuenta = $type=="debito" ? $data['cuenta'] : $data['cuenta_puente'];
            if($flag){
                $debito = $type=="debito" ? $data['abono'] : 0;
                $credito = $type=="debito" ? 0 : $data['abono'];
            }else{
                $debito = $type=="debito" ? 0 : $data['abono'];
                $credito = $type=="debito" ? $data['abono'] : 0;
            }
            $sql="INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,numacti,cantarticulo,cedula_catastral)
            VALUES (
            '$data[str_tipo_comp]',
            '$cuenta',
            '$data[tercero]',
            '$data[centro_costo]',
            '$data[concepto]',
            '',
            '$debito',
            '$credito',
            '$data[estado]',
            '$data[vigencia]',
            '$data[tipo_comp]',
            '$numerotipo',
            0,
            0,
            '')";
            $request = intval(mysqli_query($con,$sql));
            return $request;
        }
        /**
         * Builds the receipt's accounting, budget and receipt-detail lines with the
         * shared predial rules (ContabilidadPredialShared.php), the same ones the
         * electronic and AMS agreement receipts use. Nothing is written, so this
         * runs before the abono is recorded anywhere and can still refuse it.
         *
         * $arrPredialDet are the fiscal years the abono settles, as
         * selectDetalleAcuerdo() returns them; $strCuenta is the account the
         * receipt collects on (the bridge account).
         */
        public function construirAsientosCaja($con,$cedulaCatastral,$strCuenta,$arrPredialDet){
            $arrVigencias = [];
            foreach ($arrPredialDet as $d) {
                $intAmbiental = (float)($d['ambiental'] ?? 0);
                array_push($arrVigencias,array(
                    "vigencia"=>(int)$d['vigencia'],
                    "predial"=>(float)($d['predial'] ?? 0),
                    "predial_descuento"=>(float)($d['predial_descuento'] ?? 0),
                    "predial_intereses"=>(float)($d['predial_intereses'] ?? 0),
                    "ambiental"=>$intAmbiental,
                    "ambiental_intereses"=>(float)($d['ambiental_intereses'] ?? 0),
                    //El acuerdo guarda valores, no el estatuto: una vigencia cobró sobretasa ambiental si la trae
                    "ambiental_cobrado"=>$intAmbiental > 0,
                    "bomberil"=>(float)($d['bomberil'] ?? 0),
                    "bomberil_intereses"=>(float)($d['bomberil_intereses'] ?? 0),
                    "alumbrado"=>(float)($d['alumbrado'] ?? 0),
                    "cargo_administrativo"=>0.0,
                    "total_liquidacion"=>(float)$d['total_liquidacion']
                ));
            }
            $arrAsientos = predial_construir_asientos($con,(string)$cedulaCatastral,$arrVigencias,(string)$strCuenta,(int)date("Y"));
            predial_verificar_balance($arrAsientos['lineas']);
            return $arrAsientos;
        }
        /**
         * Writes the receipt's comprobante (type 5), budget and receipt-detail
         * lines built by construirAsientosCaja().
         */
        public function insertContabilidadCaja($con,$idRecibo,$concepto,$total,$strTercero,$arrAsientos){
            $this->intVigenciaActual = date("Y");
            $sql="INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito, total_credito, diferencia,estado)
            values ($idRecibo,$this->intTipoComprobanteCaja,NOW(),'$concepto',0, '$total','$total',0,1)";
            $request = intval(mysqli_query($con,$sql));
            foreach ($arrAsientos['lineas'] as $linea) {
                $this->insertContabilidadCajaDet($con,$idRecibo,$linea['cuenta'],$strTercero,$linea['detalle'],$linea['debito'],$linea['credito']);
            }
            foreach ($arrAsientos['presupuesto'] as $linea) {
                $this->insertPresupuesto($con,$linea['cuenta'],$idRecibo,$linea['valor'],$linea['vigencia'],$linea['ingreso'],$linea['fuente']);
            }
            $this->insertReciboCajaDet($con,$idRecibo,$arrAsientos['recibo_det']);
            return $request;
        }
        /**
         * Reverses a receipt's comprobante by mirroring the lines it actually
         * booked, so the receipt is undone exactly whatever rules or amounts
         * produced it, and drops its budget lines.
         */
        public function revertContabilidadCaja($con,$idRecibo,$concepto,$total){
            $this->intVigenciaActual = date("Y");
            $sql = "SELECT cuenta,tercero,detalle,valdebito,valcredito FROM comprobante_det
            WHERE id_comp = '$this->intTipoComprobanteCaja $idRecibo' AND estado = '1' ORDER BY id_det ASC";
            $arrLineas = (($__q = mysqli_query($con, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $sql="INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito, total_credito, diferencia,estado)
            values ($idRecibo,$this->intTipoComprobanteCaja,NOW(),'$concepto',0, '$total','$total',0,1)";
            $request = intval(mysqli_query($con,$sql));
            foreach ($arrLineas as $linea) {
                $this->insertContabilidadCajaDet($con,$idRecibo,$linea['cuenta'],$linea['tercero'],$linea['detalle'],$linea['valcredito'],$linea['valdebito']);
            }
            mysqli_query($con,"DELETE FROM pptorecibocajappto WHERE idrecibo = $idRecibo");
            return $request;
        }
        public function insertContabilidadCajaDet($con,$idRecibo,$cuenta,$tercero,$detalle,$debito,$credito){
            $tercero = mysqli_real_escape_string($con,(string)$tercero);
            $detalle = mysqli_real_escape_string($con,(string)$detalle);
            $sql="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,numacti,cantarticulo,cedula_catastral)
            values (
                '5 $idRecibo',
                '$cuenta',
                '$tercero',
                '01',
                '$detalle',
                '',
                '$debito',
                '$credito',
                '1',
                '$this->intVigenciaActual',
                5,
                $idRecibo,
                0,
                0,
                ''
            )";
		    mysqli_query($con,$sql);
        }
        public function insertPresupuesto($con,$cuenta,$idRecibo,$valor,$vigencia,$ingreso,$fuente){
            $sql="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia,tipo,ingreso,fuente,productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
            values('$cuenta',$idRecibo,'$valor','$vigencia','N','$ingreso', '$fuente', '', '16', 'CSF', '1')";
			mysqli_query($con,$sql);
        }
        public function insertReciboCajaDet($con,$idRecibo,$data){
            foreach ($data as $d) {
                $sql="INSERT INTO tesoreciboscaja_det (id_recibos,ingreso,valor,estado)
                VALUES($idRecibo,'$d[codigo]','$d[valor]','S')";
                mysqli_query($con,$sql);
            }
        }
    }
?>
