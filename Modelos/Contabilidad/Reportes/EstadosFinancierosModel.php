<?php
    class EstadosFinancierosModel extends Mysql {

        function __construct(){
            parent::__construct();
        }

        public function selectDatos($data){
            $vigencia = explode("-",$data['fecha_final'])[0];
            $fechaInicial  = "$vigencia-01-01";
            $fechaFinal    = strClean($data['fecha_final']);
            $strFechaFinalAnterior = date("Y-m-d",strtotime($fechaInicial)-(24 * 60 * 60));
            $strCriterio = $this->selectCriterios();

            $centroCosto = $data['centro'] != "" ? "AND det.centrocosto ='".strClean($data['centro'])."'" : "";
            $tipoReporte = strClean($data['tipo_reporte']);
            $nivel = "";

            $filtroReporte="";
            if($tipoReporte=="situacion_financiera"){
                $nivel = 6;
                $filtroReporte = "(det.cuenta LIKE '1%' OR det.cuenta LIKE '2%' OR det.cuenta LIKE '31%'
                OR det.cuenta LIKE '8%' OR det.cuenta LIKE '9%')";
            }else if($tipoReporte =="resultados"){
                $nivel = 4;
                $filtroReporte = "(det.cuenta LIKE '4%' 
                OR det.cuenta LIKE '5%' 
                OR det.cuenta LIKE '6%')";
            }
            

            $sqlMovimientos ="SELECT
            det.cuenta,
            sum(det.valdebito) as debitos,
            sum(det.valcredito) as creditos
            FROM comprobante_det det
            RIGHT JOIN comprobante_cab cab ON cab.tipo_comp = det.tipo_comp
            AND det.numerotipo = cab.numerotipo
            WHERE cab.estado = 1
            AND (det.valdebito > 0 OR det.valcredito > 0)
            AND cab.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            AND det.tipo_comp NOT IN(7,100,102,101,103,19,104,13)
            AND $filtroReporte $centroCosto
            GROUP BY det.cuenta";

            $sqlSaldoInicial="SELECT
            det.cuenta,
            COALESCE((sum(det.valdebito)- sum(det.valcredito)),0) as saldo
            FROM comprobante_det det
            RIGHT JOIN comprobante_cab cab ON cab.tipo_comp = det.tipo_comp
            AND det.numerotipo = cab.numerotipo
            WHERE cab.estado = 1
            AND (det.valdebito > 0 OR det.valcredito > 0) AND det.tipo_comp = 102
            AND det.tipo_comp <> 19
            AND $filtroReporte $centroCosto $strCriterio 
            GROUP BY det.cuenta";


            $sqlAnterior="SELECT 
            det.cuenta,
            COALESCE((sum(det.valdebito)- sum(det.valcredito)),0) as saldo
            FROM comprobante_det det
            RIGHT JOIN comprobante_cab cab ON cab.tipo_comp = det.tipo_comp
            AND det.numerotipo = cab.numerotipo
            WHERE cab.estado = 1
            AND (det.valdebito > 0 OR det.valcredito > 0)
            AND det.tipo_comp NOT IN(100,101,103,104,102,7,19)
            AND cab.fecha BETWEEN '2018-01-01' AND '$strFechaFinalAnterior'
            AND $filtroReporte $centroCosto $strCriterio
            GROUP BY det.cuenta";


            $movimientos = $this->select_all($sqlMovimientos);
            $movimientosInicial = $this->select_all($sqlSaldoInicial);
            $movimientosAnterior = $this->select_all($sqlAnterior);
            
            
            $cuentasInicial = [];
            $cuentasAnterior = [];

            foreach ($movimientosInicial as $mov) { $cuentasInicial[$mov['cuenta']] = $mov['saldo']; }
            foreach ($movimientosAnterior as $mov) { $cuentasAnterior[$mov['cuenta']] = $mov['saldo']; }

            $reporte = $this->setReporte($movimientos,$tipoReporte,$nivel,$cuentasInicial,$cuentasAnterior);

            if($tipoReporte =="situacion_financiera"){
                $data['tipo_reporte'] = "resultados";
                $resultados = $this->selectDatos($data);

                $utilidad = $resultados['totales']['deficit_ejercicio_actual'];

                $reporte['patrimonio'][] = ["cuenta"=>32,"nombre"=>"Utilidad del ejercicio","saldo_final"=>$utilidad];
                $reporte['totales']['patrimonio']+=$utilidad;
                $reporte['totales']['patrimonio_formato']=formatNum(abs($reporte['totales']['patrimonio']),2);

                $totalPasivoPatrimonio = $reporte['totales']['patrimonio']+$reporte['totales']['total_pasivo'];
                $reporte['totales']['pasivo_patrimonio'] = $totalPasivoPatrimonio;
                $reporte['totales']['pasivo_patrimonio_formato'] = formatNum(abs($totalPasivoPatrimonio),2);
            }

            return $reporte;
        }

        private function buildCuentasMovimiento($data,$cuentasInicial,$cuentasAnterior){
            $rows = [];
            foreach ($data as $d) {
                $rows[$d['cuenta']] = [
                    'cuenta' => $d['cuenta'],
                    'debitos' => (float)$d['debitos'],
                    'creditos' => (float)$d['creditos'],
                ];
            }
            foreach ($cuentasInicial as $cuenta => $saldo) {
                if (!isset($rows[$cuenta])) {
                    $rows[$cuenta] = ['cuenta' => $cuenta, 'debitos' => 0, 'creditos' => 0];
                }
            }
            foreach ($cuentasAnterior as $cuenta => $saldo) {
                if (!isset($rows[$cuenta])) {
                    $rows[$cuenta] = ['cuenta' => $cuenta, 'debitos' => 0, 'creditos' => 0];
                }
            }
            return array_values($rows);
        }

        private function resolveParametroCuenta($cuenta,$cuentas,$nivel){
            $longitudes = array_unique([$nivel, 4, 2]);
            rsort($longitudes);
            foreach ($longitudes as $len) {
                if ($len > strlen($cuenta)) {
                    continue;
                }
                $codigo = substr($cuenta, 0, $len);
                if (isset($cuentas[$codigo])) {
                    return $cuentas[$codigo];
                }
            }
            return null;
        }

        private function sumarSaldoEnGrupo(&$reporte,$seccion,$grupo,$d){
            if (!isset($reporte[$seccion])) {
                $reporte[$seccion] = [];
            }
            if (isset($reporte[$seccion][$grupo])) {
                $reporte[$seccion][$grupo]['saldo_anterior'] += $d['saldo_anterior'];
                $reporte[$seccion][$grupo]['saldo_inicial'] += $d['saldo_inicial'];
                $reporte[$seccion][$grupo]['debitos'] += $d['debitos'];
                $reporte[$seccion][$grupo]['creditos'] += $d['creditos'];
                $reporte[$seccion][$grupo]['saldo_final'] += $d['saldo_final'];
            } else {
                $reporte[$seccion][$grupo] = $d;
            }
        }

        private function setReporte($data,$tipoReporte,$nivel,$cuentasInicial,$cuentasAnterior){

            $cuentas = $this->selectCuentas($tipoReporte);
            $nombresGrupo = $this->selectNombreCuentasGrupo();
            $data = $this->buildCuentasMovimiento($data,$cuentasInicial,$cuentasAnterior);

            $reporte = [];
            $totalCorrienteActual = 0;
            $totalNoCorrienteActual = 0;
            $totalIngresosOperacionalesActual = 0;
            $totalCostosVentaActual = 0;
            $totalGastosOperacionalesActual = 0;
            $totalIngresosNoOperacionalesActual = 0;
            $totalGastosNoOperacionalesActual = 0;
            $totalPatrimonio = 0;
            $totalDeudoras = 0;
            $totalAcreedoras = 0;

            foreach ($data as $d) {
                $clase = substr($d['cuenta'],0,1);
                $grupo = substr($d['cuenta'],0,2);

                $saldoInicial = $cuentasInicial[$d['cuenta']] ?? 0;
                $saldoAnterior = $cuentasAnterior[$d['cuenta']] ?? 0;
                $debitos = $d['debitos'];
                $creditos = $d['creditos'];
                $saldoFinal = ($saldoInicial + $saldoAnterior + $debitos) - $creditos;

                $d['saldo_anterior'] = $saldoAnterior;
                $d['saldo_inicial'] = $saldoInicial;
                $d['debitos'] = $debitos;
                $d['creditos'] = $creditos;
                $d['saldo_final'] = $saldoFinal;

                $parametro = $this->resolveParametroCuenta($d['cuenta'],$cuentas,$nivel);

                $d['cuenta'] = $grupo;
                $d['nombre'] = $nombresGrupo[$grupo] ?? '';
                
                if($grupo == 31){
                    
                    $totalPatrimonio += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'patrimonio',$grupo,$d);

                }else if($clase == 8){
                    $totalDeudoras += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'deudoras',$grupo,$d);

                }else if($clase == 9){
                    $totalAcreedoras += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'acreedoras',$grupo,$d);
                }else if ($parametro === null) {
                    continue;
                }


                if($parametro['corriente'] && $clase == 1){
                    $totalCorrienteActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'activo_corriente',$grupo,$d);

                }else if($parametro['no_corriente'] && $clase == 1){
                    $totalNoCorrienteActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'activo_no_corriente',$grupo,$d);

                }else if($parametro['corriente'] && $clase == 2){

                    $totalPasivoCorrienteActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'pasivo_corriente',$grupo,$d);

                }else if($parametro['no_corriente'] && $clase == 2){
                    $totalPasivoNoCorrienteActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'pasivo_no_corriente',$grupo,$d);

                }else if($parametro['ingresos_operacionales']){
                    $totalIngresosOperacionalesActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'ingresos_operacionales',$grupo,$d);

                }else if($parametro['ingresos_no_operacionales']){
                    $totalIngresosNoOperacionalesActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'ingresos_no_operacionales',$grupo,$d);

                }else if($parametro['gastos_operacionales']){
                    $totalGastosOperacionalesActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'gastos_operacionales',$grupo,$d);

                }else if($parametro['gastos_no_operacionales']){
                    $totalGastosNoOperacionalesActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'gastos_no_operacionales',$grupo,$d);

                }else if($parametro['costos_venta']){
                    $totalCostosVentaActual += $d['saldo_final'];
                    $this->sumarSaldoEnGrupo($reporte,'costos_venta',$grupo,$d);
                }
            }


            $reporte['totales']['activo_corriente_actual'] = $totalCorrienteActual; 
            $reporte['totales']['activo_no_corriente_actual'] = $totalNoCorrienteActual; 
            $reporte['totales']['pasivo_corriente_actual'] = $totalPasivoCorrienteActual; 
            $reporte['totales']['pasivo_no_corriente_actual'] = $totalPasivoNoCorrienteActual; 

            $reporte['totales']['activo_corriente_actual_formato'] = formatNum(abs($totalCorrienteActual),2); 
            $reporte['totales']['activo_no_corriente_actual_formato'] = formatNum(abs($totalNoCorrienteActual),2); 
            $reporte['totales']['pasivo_corriente_actual_formato'] = formatNum(abs($totalPasivoCorrienteActual),2); 
            $reporte['totales']['pasivo_no_corriente_actual_formato'] = formatNum(abs($totalPasivoNoCorrienteActual),2); 

            $reporte['totales']['total_activo'] = $totalCorrienteActual+$totalNoCorrienteActual;
            $reporte['totales']['total_pasivo'] = $totalPasivoCorrienteActual+$totalPasivoNoCorrienteActual;
            $reporte['totales']['total_activo_formato'] = formatNum(abs($totalCorrienteActual+$totalNoCorrienteActual),2);
            $reporte['totales']['total_pasivo_formato'] = formatNum(abs($totalPasivoCorrienteActual+$totalPasivoNoCorrienteActual),2);

            $reporte['totales']['total_acreedoras'] = $totalAcreedoras;
            $reporte['totales']['total_deudoras'] = $totalDeudoras;
            $reporte['totales']['total_acreedoras_formato'] = formatNum(abs($totalAcreedoras),2);
            $reporte['totales']['total_deudoras_formato'] = formatNum(abs($totalDeudoras),2);

            $reporte['totales']['patrimonio'] = $totalPatrimonio;
            $reporte['totales']['pasivo_patrimonio'] = $totalPatrimonio+$reporte['totales']['total_pasivo'];

            $reporte['totales']['ingresos_operacionales_actual'] = $totalIngresosOperacionalesActual; 
            $reporte['totales']['costos_venta_actual'] = $totalCostosVentaActual; 
            $reporte['totales']['gastos_operacionales_actual'] = $totalGastosOperacionalesActual; 
            $reporte['totales']['ingresos_no_operacionales_actual'] = $totalIngresosNoOperacionalesActual; 
            $reporte['totales']['gastos_no_operacionales_actual'] = $totalGastosNoOperacionalesActual; 

            $reporte['totales']['ingresos_operacionales_actual_formato'] = formatNum(abs($totalIngresosOperacionalesActual),2); 
            $reporte['totales']['costos_venta_actual_formato'] = formatNum(abs($totalCostosVentaActual)); 
            $reporte['totales']['gastos_operacionales_actual_formato'] = formatNum(abs($totalGastosOperacionalesActual),2); 
            $reporte['totales']['ingresos_no_operacionales_actual_formato'] = formatNum(abs($totalIngresosNoOperacionalesActual),2); 
            $reporte['totales']['gastos_no_operacionales_actual_formato'] = formatNum(abs($totalGastosNoOperacionalesActual),2); 
            
            $deficitOperacionalActual = $totalIngresosOperacionalesActual+$totalCostosVentaActual+$totalGastosOperacionalesActual;
            $deficitEjercicioActual = $deficitOperacionalActual+$totalIngresosNoOperacionalesActual+$totalGastosNoOperacionalesActual;

            $reporte['totales']['deficit_operacional_actual'] = $deficitOperacionalActual;
            $reporte['totales']['deficit_ejercicio_actual'] = $deficitEjercicioActual;

            $reporte['totales']['deficit_operacional_actual_formato'] = formatNum($deficitOperacionalActual*-1,2);
            $reporte['totales']['deficit_ejercicio_actual_formato'] = formatNum($deficitEjercicioActual*-1,2);

            return $reporte;
        }

        public function selectNombreCuentasGrupo(){
            $sql = "SELECT cuenta,nombre FROM cuentasnicsp WHERE LENGTH(cuenta) = 2";
            $request = $this->select_all($sql);
            $cuentas = [];

            foreach ($request as $req) {$cuentas[$req['cuenta']] = ucfirst(replaceChar(strtolower($req['nombre'])));}
            return $cuentas;
        }
        
        private function selectCuentas($reporte){
            $sql = "SELECT cuenta,
            corriente,
            no_corriente,
            ingresos_operacionales,
            ingresos_no_operacionales,
            gastos_operacionales,
            gastos_no_operacionales,
            costos_venta
            FROM param_cuentas_reporte 
            WHERE tipo_reporte = '$reporte'";

            $request = $this->select_all($sql);
            $cuentas = [];

            foreach ($request as $req) { $cuentas[$req['cuenta']] = $req;}

            return $cuentas;
        }

        private function selectCriterios(){
            $arrCriterio = [];
            $sql = "SELECT id_cc FROM centrocosto WHERE entidad='N'";
            $request = $this->select_all($sql);

            foreach ($request as $r) {
                array_push($arrCriterio,$r['id_cc']);
            }

            $strCriterio = implode(",",$arrCriterio);

            $strCriterio = $strCriterio != "" ? "AND det.centrocosto NOT IN ($strCriterio)" : "";

            return $strCriterio;
        }

    }
?>
