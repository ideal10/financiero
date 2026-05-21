<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){

        $this->con->delete("DELETE FROM param_cuentas_reporte WHERE tipo_reporte = 'situacion_financiera'");
        $this->con->delete("DELETE FROM param_cuentas_reporte WHERE tipo_reporte = 'resultados'");

        $digitosSituacion = 6;
        $digitosResultados = 4;

        //Situación financiera

        $sqlNoCorrientes = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) IN (16,17,18,27) 
        AND LENGTH(cuenta) = $digitosSituacion";

        $sqlCorrientes = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) NOT IN (16,17,18,27) AND SUBSTR(cuenta,1,1) NOT IN (3,4,5,6,7,8,9) 
        AND LENGTH(cuenta) = $digitosSituacion";

        $requestNoCorriente = $this->con->select_all($sqlNoCorrientes);
        $requestCorriente = $this->con->select_all($sqlCorrientes);

        foreach ($requestNoCorriente as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,corriente,no_corriente,tipo_reporte) VALUES(?,?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],0,1,'situacion_financiera']);
        }

        foreach ($requestCorriente as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,corriente,no_corriente,tipo_reporte) VALUES(?,?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],1,0,'situacion_financiera']);
        }


        

        //Estado de resultados
        $sqlIngresosOperacionales = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) IN (41,43,44,47,48)
        AND LENGTH(cuenta) = $digitosResultados";

        $sqlCostosVenta = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) IN (63)
        AND LENGTH(cuenta) = $digitosResultados";

        $sqlGastosOperacionales = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) IN (51,53,52,54,55)
        AND LENGTH(cuenta) = $digitosResultados";

        $sqlIngresosNoOperacionales = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) IN (48)
        AND LENGTH(cuenta) = $digitosResultados";

        $sqlGastosNoOperacionales = "SELECT * FROM cuentasnicsp 
        WHERE SUBSTR(cuenta,1,2) IN (58)
        AND LENGTH(cuenta) = $digitosResultados";

        $requestIngresosOperacionales = $this->con->select_all($sqlIngresosOperacionales);
        $requestCostosVenta = $this->con->select_all($sqlCostosVenta);
        $requestGastosOperacionales = $this->con->select_all($sqlGastosOperacionales);
        $requestIngresosNoOperacionales = $this->con->select_all($sqlIngresosNoOperacionales);
        $requestGastosNoOperacionales = $this->con->select_all($sqlGastosNoOperacionales);

        foreach ($requestIngresosOperacionales as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,ingresos_operacionales,tipo_reporte) VALUES(?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],1,'resultados']);
        }

        foreach ($requestCostosVenta as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,costos_venta,tipo_reporte) VALUES(?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],1,'resultados']);
        }

        foreach ($requestGastosOperacionales as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,gastos_operacionales,tipo_reporte) VALUES(?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],1,'resultados']);
        }

        foreach ($requestIngresosNoOperacionales as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,ingresos_no_operacionales,tipo_reporte) VALUES(?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],1,'resultados']);
        }

        foreach ($requestGastosNoOperacionales as $d) {
            $sql = "INSERT INTO param_cuentas_reporte (cuenta,gastos_no_operacionales,tipo_reporte) VALUES(?,?,?)";
            $this->con->insert($sql,[$d['cuenta'],1,'resultados']);
        }
    }

    public function down(){}
};
?>