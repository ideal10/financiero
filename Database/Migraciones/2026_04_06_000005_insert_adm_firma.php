<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $registros = [
            [1, "Certificado de proyecto", "9", "1", "2026-01-10"],
            [2, "Solicitud de proyecto", "9", "1", "2026-01-10"],
            [3, "Aprobar nomina", "2", "1", "2026-01-10"],
            [4, "Reporte nomina por entidad", "2", "1", "2026-01-10"],
            [5, "Modificación a la programación presupuestal", "11", "1", "2026-01-10"],
            [6, "Entrada almacen", "5", "1", "2026-01-10"],
            [7, "Solicitud CDP de nomina", "2", "1", "2026-01-10"],
            [8, "Paz y salvo predial", "4", "1", "2026-01-10"],
            [9, "Cuentas por pagar", "4", "1", "2026-01-10"],
            [10, "Egresos", "4", "1", "2026-01-10"],
            [11, "Traslados bancarios", "4", "1", "2026-01-10"],
            [12, "Egreso de nomina", "2", "1", "2026-01-10"],
            [13, "Desprendible de nomina", "2", "1", "2026-01-10"],
            [14, "Conciliación", "1", "1", "2026-01-10"],
            [15, "Recibo de caja", "4", "1", "2026-01-10"],
            [16, "Reporte por Entidades", "2", "1", "2026-01-10"],
            [17, "Reporte nomina general", "2", "1", "2026-01-10"],
            [18, "Certificación ICA", "4", "1", "2026-01-10"],
            [19, "Estado de situacion financiera", "1", "1", "2026-01-10"],
            [20, "Estado de resultados", "1", "1", "2026-01-10"]
        ];

        $values = [];
        $params = [];
        
        foreach($registros as $registro){
            $values[] = "(?,?,?,?,?)";
            $params = array_merge($params, $registro);
        }
        
        $sql = "INSERT IGNORE INTO adm_firma (id, nombre, modulo_id, estado, fecha) VALUES " . implode(",", $values);
        $this->con->insert($sql, $params);
    }

    public function down(){
        $this->con->delete("DELETE FROM adm_firma WHERE id IN (1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16)");
    }
};
?>