<?php
    class SituacionFinancieraModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function selectCuentas(){
            $sql = "SELECT * FROM cuentasnicsp 
            WHERE (cuenta LIKE '1%' OR cuenta LIKE '2%') 
            AND LENGTH(cuenta) > 0 AND  LENGTH(cuenta) < 7";

            $request = $this->select_all($sql);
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
