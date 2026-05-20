<?php
    class SituacionFinancieraModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function selectCuentas(){
            $sql = "SELECT cab.*, 
            COALESCE(pa.corriente,0) as corriente, 
            COALESCE(pa.no_corriente) as no_corriente
            FROM cuentasnicsp cab
            LEFT JOIN param_cuentas_reporte pa ON pa.cuenta = cab.cuenta
            WHERE (cab.cuenta LIKE '1%' OR cab.cuenta LIKE '2%') 
            AND LENGTH(cab.cuenta) > 0 AND  LENGTH(cab.cuenta) < 7";

            $request = $this->select_all($sql);

            foreach ($request as &$req) {
                $req['corriente'] = $req['corriente'] == 0 ? false : true;
                $req['no_corriente'] = $req['no_corriente'] == 0 ? false : true;
            }

            return $request;
        }

        public function insertDatos($data){
            $this->delete("TRUNCATE TABLE param_cuentas_reporte");

            foreach ($data as $d) {
                $sql = "INSERT INTO param_cuentas_reporte (cuenta,corriente,no_corriente) VALUES(?,?,?)";
                $this->insert($sql,[$d['cuenta'],$d['corriente'],$d['no_corriente']]);
            }
        }
    }
?>
