<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){

        $this->con->delete("TRUNCATE TABLE param_cuentas_reporte");

        $sqlNoCorrientes = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) IN (16,17,18,27) 
        AND LENGTH(cuenta) = 6";

        $sqlCorrientes = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) NOT IN (16,17,18,27) AND SUBSTR(cuenta,1,1) NOT IN (3,4,5,6,7,8,9) 
        AND LENGTH(cuenta) = 6";

        $requestNoCorriente = $this->con->select_all($sqlNoCorrientes);
        $requestCorriente = $this->con->select_all($sqlCorrientes);

        foreach ($requestNoCorriente as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,corriente,no_corriente) VALUES(?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],0,1]);
        }

        foreach ($requestCorriente as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,corriente,no_corriente) VALUES(?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],1,0]);
        }
    }

    public function down(){}
};
?>