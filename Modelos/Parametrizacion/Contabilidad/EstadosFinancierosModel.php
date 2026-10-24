<?php
    class EstadosFinancierosModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }

        public function selectDatos($tipoReporte){
            $filtrocuentas = "";
            $reporte ="";

            if($tipoReporte == 1){
                $reporte = "situacion_financiera";
                $filtrocuentas = "WHERE (cab.cuenta LIKE '1%' OR cab.cuenta LIKE '2%') AND LENGTH(cab.cuenta) > 0 AND  LENGTH(cab.cuenta) < 7";
            }else if($tipoReporte == 2){
                $reporte ="resultados";
                $filtrocuentas = "WHERE (cab.cuenta LIKE '4%' OR cab.cuenta LIKE '5%' OR cab.cuenta LIKE '6%') 
                AND LENGTH(cab.cuenta) > 0 AND  LENGTH(cab.cuenta) < 5";
            }

            $sql = "SELECT cab.*, 
            COALESCE(pa.corriente,0) as corriente, 
            COALESCE(pa.no_corriente) as no_corriente,
            COALESCE(pa.ingresos_operacionales) as ingresos_operacionales,
            COALESCE(pa.ingresos_no_operacionales) as ingresos_no_operacionales,
            COALESCE(pa.gastos_operacionales) as gastos_operacionales,
            COALESCE(pa.gastos_no_operacionales) as gastos_no_operacionales,
            COALESCE(pa.costos_venta) as costos_venta
            FROM cuentasnicsp cab
            LEFT JOIN param_cuentas_reporte pa ON pa.cuenta = cab.cuenta AND pa.tipo_reporte = '$reporte'
            $filtrocuentas GROUP BY cab.cuenta";

            $request = $this->select_all($sql);

            foreach ($request as &$req) {
                $req['corriente'] = $req['corriente'] == 0 ? false : true;
                $req['no_corriente'] = $req['no_corriente'] == 0 ? false : true;

                $req['ingresos_operacionales'] = $req['ingresos_operacionales'] == 0 ? false : true;
                $req['ingresos_no_operacionales'] = $req['ingresos_no_operacionales'] == 0 ? false : true;
                $req['gastos_operacionales'] = $req['gastos_operacionales'] == 0 ? false : true;
                $req['gastos_no_operacionales'] = $req['gastos_no_operacionales'] == 0 ? false : true;
                $req['costos_venta'] = $req['costos_venta'] == 0 ? false : true;
            }

            return $request;
        }

        public function insertDatos($data){
            $tipoReporte = $data['tipo_reporte'];
            $cuentas = $data['cuentas'];

            if($tipoReporte == 1){
                $tipoReporte = "situacion_financiera";
            }else if($tipoReporte == 2){
                $tipoReporte ="resultados";
            }

            $this->delete("DELETE FROM param_cuentas_reporte WHERE tipo_reporte = ?",[$tipoReporte]);

            foreach ($cuentas as $d) {
                $sql = "INSERT INTO param_cuentas_reporte (
                    cuenta,
                    corriente,
                    no_corriente,
                    ingresos_operacionales,
                    ingresos_no_operacionales,
                    gastos_operacionales,
                    gastos_no_operacionales,
                    costos_venta,
                    tipo_reporte
                ) VALUES(?,?,?,?,?,?,?,?,?)";

                $this->insert($sql,[
                    $d['cuenta'],
                    $d['corriente'],
                    $d['no_corriente'],
                    $d['ingresos_operacionales'],
                    $d['ingresos_no_operacionales'],
                    $d['gastos_operacionales'],
                    $d['gastos_no_operacionales'],
                    $d['costos_venta'],
                    $tipoReporte
                ]);
            }
        }
    }
?>
