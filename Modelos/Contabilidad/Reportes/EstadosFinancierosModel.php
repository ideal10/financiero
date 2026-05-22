<?php
    class EstadosFinancierosModel extends Mysql {

        function __construct(){
            parent::__construct();
        }

        public function selectDatos($data){
            $vigencia = explode("-",$data['fecha_final'])[0];
            $fechaInicial  = "$vigencia-01-01";
            $fechaFinal    = strClean($data['fecha_final']);
            $centroCosto = $data['centro'] != "" ? "AND det.centrocosto ='".strClean($data['centro'])."'" : "";
            $tipoReporte = strClean($data['tipo_reporte']);
            $nivel = "";

            $filtroReporte="";
            if($tipoReporte=="situacion_financiera"){
                $nivel = 6;
                $filtroReporte = "(det.cuenta LIKE '1%' 
                OR det.cuenta LIKE '2%' 
                OR det.cuenta LIKE '3%')";
            }else if($tipoReporte =="resultados"){
                $nivel = 4;
                $filtroReporte = "(det.cuenta LIKE '4%' 
                OR det.cuenta LIKE '5%' 
                OR det.cuenta LIKE '6%')";
            }
            

            $sql = "SELECT det.cuenta,
            SUM(CASE WHEN cab.fecha < '$fechaInicial' THEN det.valdebito - det.valcredito ELSE 0 END) AS saldo_anterior,
            SUM(CASE WHEN cab.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' THEN det.valdebito ELSE 0 END) AS debitos,
            SUM(CASE WHEN cab.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' THEN det.valcredito ELSE 0 END) AS creditos
            FROM comprobante_det det
            INNER JOIN comprobante_cab cab ON cab.numerotipo = det.numerotipo AND cab.tipo_comp = det.tipo_comp
            WHERE cab.estado = 1 AND det.tipo_comp NOT IN(7,100,102,101,103,19,104)
            AND $filtroReporte
            $centroCosto
            GROUP BY det.cuenta";

            $request = $this->select_all($sql);
            $request = $this->setReporte($request,$tipoReporte,$nivel);
            return ["data"=>$request,"vigencia_actual"=>$vigencia,"vigencia_anterior"=>$vigencia-1];
        }

        private function setReporte($data,$tipoReporte,$nivel){
            $cuentas = $this->selectCuentas($tipoReporte);
            $nombresGrupo = $this->selectNombreCuentasGrupo();
            
            $reporte = [];
            $totalCorrienteAnterior = 0;
            $totalCorrienteActual = 0;

            $totalNoCorrienteAnterior = 0;
            $totalNoCorrienteActual = 0;

            $totalPasivoCorrienteAnterior = 0;
            $totalPasivoCorrienteActual = 0;

            $totalPasivoNoCorrienteAnterior = 0;
            $totalPasivoNoCorrienteActual = 0;

            $totalIngresosOperacionalesActual = 0;
            $totalIngresosOperacionalesAnterior = 0;

            $totalCostosVentaActual = 0;
            $totalCostosVentaAnterior = 0;

            $totalGastosOperacionalesActual = 0;
            $totalGastosOperacionalesAnterior = 0;

            $totalIngresosNoOperacionalesActual = 0;
            $totalIngresosNoOperacionalesAnterior = 0;

            $totalGastosNoOperacionalesActual = 0;
            $totalGastosNoOperacionalesAnterior = 0;

            foreach ($data as &$d) {

                $codigo = substr($d['cuenta'],0,$nivel);
                $clase = substr($d['cuenta'],0,1);
                $grupo = substr($d['cuenta'],0,2);

                $d['saldo_anterior'] = round($d['saldo_anterior']);
                $d['saldo_final'] = round($d['saldo_anterior']+$d['debitos']-$d['creditos']);

                if($cuentas[$codigo]){
                    $parametro = $cuentas[$codigo];
                    $d['cuenta'] = $grupo;
                    $d['nombre'] = $nombresGrupo[$grupo];

                    if($parametro['corriente'] && $clase == 1){
                        $totalCorrienteAnterior += $d['saldo_anterior'];
                        $totalCorrienteActual += $d['saldo_final'];

                        if(isset($reporte['activo_corriente'][$grupo])){
                            $reporte['activo_corriente'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['activo_corriente'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['activo_corriente'][$grupo] = $d;
                        }

                    }else if($parametro['no_corriente'] && $clase == 1){
                        $totalNoCorrienteAnterior += $d['saldo_anterior'];
                        $totalNoCorrienteActual += $d['saldo_final'];

                        if(isset($reporte['activo_no_corriente'][$grupo])){
                            $reporte['activo_no_corriente'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['activo_no_corriente'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['activo_no_corriente'][$grupo] = $d;
                        }

                    }else if($parametro['corriente'] && $clase == 2){
                        $totalPasivoCorrienteAnterior += $d['saldo_anterior'];
                        $totalPasivoCorrienteActual += $d['saldo_final'];


                        if(isset($reporte['pasivo_corriente'][$grupo])){
                            $reporte['pasivo_corriente'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['pasivo_corriente'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['pasivo_corriente'][$grupo] = $d;
                        }

                    }else if($parametro['no_corriente'] && $clase == 2){
                        $totalPasivoNoCorrienteAnterior += $d['saldo_anterior'];
                        $totalPasivoNoCorrienteActual += $d['saldo_final'];

                        if(isset($reporte['pasivo_no_corriente'][$grupo])){
                            $reporte['pasivo_no_corriente'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['pasivo_no_corriente'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['pasivo_no_corriente'][$grupo] = $d;
                        }

                    }else if($parametro['ingresos_operacionales']){
                        $totalIngresosOperacionalesAnterior += $d['saldo_anterior'];
                        $totalIngresosOperacionalesActual += $d['saldo_final'];

                        if(isset($reporte['ingresos_operacionales'][$grupo])){
                            $reporte['ingresos_operacionales'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['ingresos_operacionales'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['ingresos_operacionales'][$grupo] = $d;
                        }

                    }else if($parametro['ingresos_no_operacionales']){

                        $totalIngresosNoOperacionalesAnterior += $d['saldo_anterior'];
                        $totalIngresosNoOperacionalesActual += $d['saldo_final'];

                        if(isset($reporte['ingresos_no_operacionales'][$grupo])){
                            $reporte['ingresos_no_operacionales'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['ingresos_no_operacionales'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['ingresos_no_operacionales'][$grupo] = $d;
                        }

                    }else if($parametro['gastos_operacionales']){
                        $totalGastosOperacionalesAnterior += $d['saldo_anterior'];
                        $totalGastosOperacionalesActual += $d['saldo_final'];

                        if(isset($reporte['gastos_operacionales'][$grupo])){
                            $reporte['gastos_operacionales'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['gastos_operacionales'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['gastos_operacionales'][$grupo] = $d;
                        }

                    }else if($parametro['gastos_no_operacionales']){
                        $totalGastosNoOperacionalesAnterior += $d['saldo_anterior'];
                        $totalGastosNoOperacionalesActual += $d['saldo_final'];

                        if(isset($reporte['gastos_no_operacionales'][$grupo])){
                            $reporte['gastos_no_operacionales'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['gastos_no_operacionales'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['gastos_no_operacionales'][$grupo] = $d;
                        }

                    }else if($parametro['costos_venta']){

                        $totalCostosVentaAnterior += $d['saldo_anterior'];
                        $totalCostosVentaActual += $d['saldo_final'];

                        if(isset($reporte['costos_venta'][$grupo])){
                            $reporte['costos_venta'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                            $reporte['costos_venta'][$grupo]['saldo_final']+=$d['saldo_final'];
                        }else{
                            $reporte['costos_venta'][$grupo] = $d;
                        }

                    }
                }

                if($clase == 3){
                    if(isset($reporte['patrimonio'][$grupo])){
                        $reporte['patrimonio'][$grupo]['saldo_anterior']+=$d['saldo_anterior'];
                        $reporte['patrimonio'][$grupo]['saldo_final']+=$d['saldo_final'];
                    }else{
                        $reporte['patrimonio'][$grupo] = $d;
                    }
                }
            }

            $reporte['totales']['activo_corriente_actual'] = round($totalCorrienteActual); 
            $reporte['totales']['activo_corriente_anterior'] = round($totalCorrienteAnterior); 
            $reporte['totales']['activo_no_corriente_actual'] = round($totalNoCorrienteActual); 
            $reporte['totales']['activo_no_corriente_anterior'] = round($totalNoCorrienteAnterior); 

            $reporte['totales']['pasivo_corriente_actual'] = round($totalPasivoCorrienteActual); 
            $reporte['totales']['pasivo_corriente_anterior'] = round($totalPasivoCorrienteAnterior); 
            $reporte['totales']['pasivo_no_corriente_actual'] = round($totalPasivoNoCorrienteActual); 
            $reporte['totales']['pasivo_no_corriente_anterior'] = round($totalPasivoNoCorrienteAnterior); 

            $reporte['totales']['ingresos_operacionales_actual'] = round($totalIngresosOperacionalesActual); 
            $reporte['totales']['ingresos_operacionales_anterior'] = round($totalIngresosOperacionalesAnterior); 

            $reporte['totales']['costos_venta_actual'] = round($totalCostosVentaActual); 
            $reporte['totales']['costos_venta_anterior'] = round($totalCostosVentaAnterior); 

            $reporte['totales']['gastos_operacionales_actual'] = round($totalGastosOperacionalesActual); 
            $reporte['totales']['gastos_operacionales_anterior'] = round($totalGastosOperacionalesAnterior); 

            $reporte['totales']['ingresos_no_operacionales_actual'] = round($totalIngresosNoOperacionalesActual); 
            $reporte['totales']['ingresos_no_operacionales_anterior'] = round($totalIngresosNoOperacionalesAnterior); 

            $reporte['totales']['gastos_no_operacionales_actual'] = round($totalGastosOperacionalesActual); 
            $reporte['totales']['gastos_no_operacionales_anterior'] = round($totalGastosOperacionalesAnterior); 

            $deficitOperacionalActual = $totalIngresosOperacionalesActual-$totalCostosVentaActual-$totalGastosOperacionalesActual;
            $deficitOperacionalAnterior = $totalIngresosOperacionalesAnterior-$totalCostosVentaAnterior-$totalGastosOperacionalesAnterior;

            $deficitEjercicioActual = $deficitOperacionalActual+$totalIngresosNoOperacionalesActual-$totalGastosNoOperacionalesActual;
            $deficitEjercicioAnterior = $deficitOperacionalAnterior+$totalIngresosNoOperacionalesAnterior-$totalGastosNoOperacionalesAnterior;

            $reporte['totales']['deficit_operacional_actual'] = round($deficitOperacionalActual);
            $reporte['totales']['deficit_operacional_anterior'] = round($deficitOperacionalAnterior);

            $reporte['totales']['deficit_ejercicio_actual'] = round($deficitEjercicioActual);
            $reporte['totales']['deficit_ejercicio_anterior'] = round($deficitEjercicioAnterior);

            return $reporte;
        }

        private function selectNombreCuentasGrupo(){
            $sql = "SELECT cuenta,nombre FROM cuentasnicsp WHERE LENGTH(cuenta) = 2";
            $request = $this->select_all($sql);
            $cuentas = [];

            foreach ($request as $req) {$cuentas[$req['cuenta']] = $req['nombre'];}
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

    }
?>
