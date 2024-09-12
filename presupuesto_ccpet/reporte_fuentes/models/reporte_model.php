<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class ReporteModel extends Mysql{
        private $strFechaInicial;
        private $strFechaFinal;
        private $strGasto;
        function __construct(){
            parent::__construct();
        }

        public function selectInicial($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $fuente = $arrFuentes[$i]['codigo'];

                $sqlGastos = "SELECT COALESCE(SUM(pp.valorcsf)+SUM(pp.valorssf),0)  as total,
                pp.vigencia_gasto
                FROM ccpproyectospresupuesto p
                INNER JOIN ccpproyectospresupuesto_presupuesto pp ON p.id = pp.codproyecto
                WHERE p.estado = 'S' AND p.vigencia BETWEEN YEAR('$this->strFechaInicial') AND YEAR('$this->strFechaFinal')
                AND pp.vigencia_gasto like '$this->strGasto%' AND pp.id_fuente = '$fuente'";

                $sqlGastos2 = "SELECT COALESCE(SUM(valor),0) as total,vigencia_gasto
                FROM ccpetinicialgastosfun
                WHERE vigencia BETWEEN YEAR('$this->strFechaInicial') AND YEAR('$this->strFechaFinal')
                AND vigencia_gasto like '$strGasto%' AND fuente = '$fuente'";

                $sqlIngresos = "SELECT COALESCE(SUM(valor),0) as total,vigencia_gasto
                FROM ccpetinicialing
                WHERE vigencia BETWEEN YEAR('$this->strFechaInicial') AND YEAR('$this->strFechaFinal')
                AND vigencia_gasto like '$strGasto%' AND fuente = '$fuente'";

                $arrGastos = $this->select($sqlGastos);
                $arrGastos2 = $this->select($sqlGastos2);
                $arrIngresos = $this->select($sqlIngresos);

                $gastos = $arrGastos['total']+$arrGastos2['total'];
                $ingresos = $arrIngresos['total'];

                $vigencia = "";
                if($arrGastos['vigencia_gasto'] != ""){
                    $vigencia = $arrGastos['vigencia_gasto'];
                }else if($arrGastos2['vigencia_gasto'] != ""){
                    $vigencia = $arrGastos2['vigencia_gasto'];
                }else if($arrIngresos['vigencia_gasto'] != ""){
                    $vigencia = $arrIngresos['vigencia_gasto'];
                }

                $arrFuentes[$i]['vigencia'] = $vigencia;
                $arrFuentes[$i]['inicial_gastos'] = $gastos;
                $arrFuentes[$i]['inicial_ingresos'] = $ingresos;
                $arrFuentes[$i]['inicial_estado'] = $gastos == $ingresos ? 1 : 0;
            }
            return $arrFuentes;
        }
        public function selectAdiciones($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $fuente = $arrFuentes[$i]['codigo'];

                $sqlGastos = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_adiciones
                WHERE estado='S'  AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente = '$fuente' AND tipo_cuenta='I'";

                $sqlIngresos = "SELECT COALESCE(SUM(valor),0) as total
                FROM ccpet_adiciones
                WHERE estado='S'  AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente = '$fuente' AND tipo_cuenta='G'";

                $arrGastos = $this->select($sqlGastos);
                $gastos = $arrGastos['total'];
                $ingresos = $this->select($sqlIngresos)['total'];
                $vigencia = $arrGastos['vigencia'];

                $arrFuentes[$i]['vigencia'] = $vigencia;
                $arrFuentes[$i]['adiciones_gastos'] = $gastos;
                $arrFuentes[$i]['adiciones_ingresos'] = $ingresos;
                $arrFuentes[$i]['adiciones_estado'] = $gastos == $ingresos ? 1 : 0;
            }
            return $arrFuentes;
        }
        public function selectReducciones($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $fuente = $arrFuentes[$i]['codigo'];

                $sqlGastos = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_reducciones
                WHERE estado='S'  AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente = '$fuente' AND tipo_cuenta='I'";

                $sqlIngresos = "SELECT COALESCE(SUM(valor),0) as total
                FROM ccpet_reducciones
                WHERE estado='S'  AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente = '$fuente' AND tipo_cuenta='G'";

                $arrGastos = $this->select($sqlGastos);
                $gastos = $arrGastos['total'];

                $ingresos = $this->select($sqlIngresos)['total'];
                $vigencia = $arrGastos['vigencia'];

                $arrFuentes[$i]['vigencia'] = $vigencia;
                $arrFuentes[$i]['reducciones_gastos'] = $gastos;
                $arrFuentes[$i]['reducciones_ingresos'] = $ingresos;
                $arrFuentes[$i]['reducciones_estado'] = $gastos == $ingresos ? 1 : 0;
            }
            return $arrFuentes;
        }
        public function selectTraslados($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $fuente = $arrFuentes[$i]['codigo'];

                $sqlCredito = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_traslados
                WHERE estado='S'  AND tipo = 'C' AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente = '$fuente'";

                $sqlContracredito = "SELECT COALESCE(SUM(valor),0) as total
                FROM ccpet_traslados
                WHERE estado='S'  AND tipo = 'R' AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente = '$fuente'";

                $arrCredito = $this->select($sqlCredito);
                $credito = $arrCredito['total'];
                $contraCredito = $this->select($sqlContracredito)['total'];
                $vigencia = $arrCredito['vigencia'];

                $arrFuentes[$i]['vigencia'] = $vigencia;
                $arrFuentes[$i]['traslados_credito'] = $credito;
                $arrFuentes[$i]['traslados_contracredito'] = $contraCredito;
                $arrFuentes[$i]['traslados_estado'] = $credito == $contraCredito ? 1 : 0;
            }
            return $arrFuentes;
        }
        public function selectRecaudos($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $fuente = $arrFuentes[$i]['codigo'];

                $sqlRecibo = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesoreciboscaja cab
                INNER JOIN pptorecibocajappto det ON cab.id_recibos = det.idrecibo
                WHERE NOT(cab.estado='N' OR cab.estado='R') AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlSinRecibo = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesosinreciboscaja cab
                INNER JOIN pptosinrecibocajappto det ON cab.id_recibos = det.idrecibo
                WHERE NOT(cab.estado='N' OR cab.estado='R')  AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlNotasBancarias = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesonotasbancarias_cab cab
                INNER JOIN pptonotasbanppto det ON cab.id_comp=det.idrecibo
                WHERE NOT(cab.estado='N' OR cab.estado='R')  AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlRecaudoTransferencia = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesorecaudotransferencia cab
                INNER JOIN pptoingtranppto det ON det.idrecibo=cab.id_recaudo
                WHERE NOT(cab.estado='N' OR cab.estado='R')  AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlRetencionEgresos = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesoegresos cab
                INNER JOIN pptoretencionpago det ON cab.id_egreso=det.idrecibo
                WHERE cab.estado!='N' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND cab.tipo_mov='201'
                AND det.tipo='egreso' AND NOT EXISTS (SELECT 1 FROM tesoegresos tra WHERE tra.id_egreso=cab.id_egreso  AND tra.tipo_mov='401')
                AND det.fuente = '$fuente'";

                $sqlSuperavit = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesosuperavit cab
                INNER JOIN tesosuperavit_det det ON cab.id=det.id_tesosuperavit
                WHERE cab.estado ='S' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlRetencionOtrosEgresos = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesopagotercerosvigant cab
                INNER JOIN pptoretencionotrosegresos det ON cab.id_pago=det.idrecibo
                WHERE cab.estado !='N' AND det.tipo='egreso' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlRetencionPago = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesoordenpago cab
                INNER JOIN pptoretencionpago det ON cab.id_orden=det.idrecibo
                WHERE cab.estado !='N' AND det.tipo='orden' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente' AND cab.tipo_mov='201'
                AND NOT EXISTS (SELECT 1 FROM tesoordenpago tca WHERE tca.id_orden=cab.id_orden  AND tca.tipo_mov='401')";

                $sqlRecaudoFactura = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM srv_recaudo_factura cab
                INNER JOIN srv_recaudo_factura_ppto det ON cab.codigo_recaudo=det.codigo_recaudo
                WHERE cab.estado !='REVERSADO' AND cab.fecha_recaudo BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlRecaudoFacturaAcuerdo = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM srv_acuerdo_cab cab
                INNER JOIN srv_acuerdo_ppto det ON cab.codigo_acuerdo=det.codigo_acuerdo
                WHERE cab.estado_acuerdo !='Reversado' AND cab.fecha_acuerdo BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.vigencia_gasto like '$this->strGasto%' AND det.fuente = '$fuente'";

                $arrRecibo = $this->select($sqlRecibo);
                $arrSinRecibo = $this->select($sqlSinRecibo);
                $arrNotasBancarias = $this->select($sqlNotasBancarias);
                $arrRecaudoTransferencia = $this->select($sqlRecaudoTransferencia);
                $arrRetencionEgresos = $this->select($sqlRetencionEgresos);
                $arrSuperavit = $this->select($sqlSuperavit);
                $arrRetencionOtrosEgresos = $this->select($sqlRetencionOtrosEgresos);
                $arrRetencionPago = $this->select($sqlRetencionPago);
                $arrRecaudoFactura = $this->select($sqlRecaudoFactura);
                $arrRecaudoFacturaAcuerdo = $this->select($sqlRecaudoFacturaAcuerdo);

                $recibo = $arrRecibo['total'];
                $sinRecibo = $arrSinRecibo['total'];
                $notasBancarias = $arrNotasBancarias['total'];
                $recaudoTransferencia = $arrRecaudoTransferencia['total'];
                $retencionEgresos = $arrRetencionEgresos['total'];
                $superavit = $arrSuperavit['total'];
                $retencionOtrosEgresos = $arrRetencionOtrosEgresos['total'];
                $retencionPago = $arrRetencionPago['total'];
                $recaudoFactura = $arrRecaudoFactura['total'];
                $recaudoFacturaAcuerdo = $arrRecaudoFacturaAcuerdo['total'];

                $totalRecaudos = $recibo+$sinRecibo+$notasBancarias+$recaudoTransferencia+
                $retencionEgresos+$superavit+$retencionOtrosEgresos+$retencionPago+$recaudoFactura+$recaudoFacturaAcuerdo;

                $vigencia = "";
                if($arrRecibo['vigencia'] != ""){
                    $vigencia = $arrRecibo['vigencia'];
                }else if($arrSinRecibo['vigencia'] != ""){
                    $vigencia = $arrSinRecibo['vigencia'];
                }else if($arrNotasBancarias['vigencia'] != ""){
                    $vigencia = $arrNotasBancarias['vigencia'];
                }else if($arrRecaudoTransferencia['vigencia'] != ""){
                    $vigencia = $arrRecaudoTransferencia['vigencia'];
                }else if($arrRetencionEgresos['vigencia'] != ""){
                    $vigencia = $arrRetencionEgresos['vigencia'];
                }else if($arrSuperavit['vigencia'] != ""){
                    $vigencia = $arrSuperavit['vigencia'];
                }else if($arrRetencionOtrosEgresos['vigencia'] != ""){
                    $vigencia = $arrRetencionOtrosEgresos['vigencia'];
                }else if($arrRetencionPago['vigencia'] != ""){
                    $vigencia = $arrRetencionPago['vigencia'];
                }else if($arrRecaudoFactura['vigencia'] != ""){
                    $vigencia = $arrRecaudoFactura['vigencia'];
                }else if($arrRecaudoFacturaAcuerdo['vigencia'] != ""){
                    $vigencia = $arrRecaudoFacturaAcuerdo['vigencia'];
                }

                $arrFuentes[$i]['vigencia'] = $vigencia;
                $arrFuentes[$i]['recaudo'] = $totalRecaudos;
            }
            return $arrFuentes;
        }
        public function selectPagos($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $fuente = $arrFuentes[$i]['codigo'];

                $sqlEgresos = "SELECT COALESCE(SUM(det.valor),0) as total,COALESCE(det.codigo_vigenciag,'') as vigencia
                FROM tesoegresos cab
                INNER JOIN  tesoordenpago_det det ON cab.id_orden =det.id_orden
                WHERE det.tipo_mov='201' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' AND cab.tipo_mov = '201'
                AND det.codigo_vigenciag like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlEgresos2 = "SELECT COALESCE(SUM(det.valor),0) as total
                FROM tesoegresos cab
                INNER JOIN  tesoordenpago_det det ON cab.id_orden =det.id_orden
                WHERE det.tipo_mov='401' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' AND cab.tipo_mov = '401'
                AND det.codigo_vigenciag like '$this->strGasto%' AND det.fuente = '$fuente'";

                $sqlEgresoNomina = "SELECT COALESCE(SUM(det.valordevengado),0) as total,COALESCE(det.vigencia_gasto,'') as vigencia
                FROM tesoegresosnomina cab
                INNER JOIN  tesoegresosnomina_det det ON cab.id_egreso =det.id_egreso
                WHERE det.tipo_mov='201' AND cab.tipo_mov = '201'
                AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
                AND det.vigencia_gasto like '$this->strGasto%' AND
                cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' AND det.fuente = '$fuente'";

                $sqlEgresoNomina2 = "SELECT COALESCE(SUM(det.valordevengado),0) as total
                FROM tesoegresosnomina cab
                INNER JOIN  tesoegresosnomina_det det ON cab.id_egreso =det.id_egreso
                WHERE det.tipo_mov='401' AND cab.tipo_mov = '401'
                AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
                AND det.vigencia_gasto like '$this->strGasto%' AND
                cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' AND det.fuente = '$fuente'";

                $arrEgresos = $this->select($sqlEgresos);
                $arrEgresosNomina = $this->select($sqlEgresoNomina);

                $egresos = $arrEgresos['total'] - $this->select($sqlEgresos2)['total'];
                $egresosNomina = $arrEgresosNomina['total'] - $this->select($sqlEgresoNomina2)['total'];
                $totalPagos = $egresos+$egresosNomina;

                $vigencia = "";
                if($arrEgresos['vigencia'] != ""){
                    $vigencia = $arrEgresos['vigencia'];
                }else if($arrEgresosNomina['vigencia'] != ""){
                    $vigencia = $arrEgresosNomina['vigencia'];
                }
                $arrFuentes[$i]['vigencia'] = $vigencia;
                $arrFuentes[$i]['pago'] = $totalPagos;
            }
            return $arrFuentes;
        }
        public function selectFuentes(){
            $sql="SELECT codigo_fuente as codigo, nombre
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' ORDER BY codigo_fuente ASC";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['is_checked'] = 1;
                }
            }
            return $request;
        }
    }
?>
