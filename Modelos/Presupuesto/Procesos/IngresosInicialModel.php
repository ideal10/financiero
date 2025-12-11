<?php

class IngresosInicialModel extends Mysql {
    function __construct(){
        parent::__construct();
    }

    public function getValoresCuentas(array $arrCuentas, string $codigoDependencia, string $situacionFondo, string $codigoVigenciaGasto, string $vigencia) {
        foreach ($arrCuentas as $key => $cuenta) {
            $sql = "
                SELECT
                    SUM(valor) AS valor_total
                FROM
                    ccpetinicialing
                WHERE
                    cuenta LIKE '$cuenta[codigo]%'
                    AND seccion_presupuestal = '$codigoDependencia'
                    AND vigencia_gasto = '$codigoVigenciaGasto'
                    AND medio_pago = '$situacionFondo'
                    AND vigencia = '$vigencia'
            ";
            $row = $this->select($sql);
            $arrCuentas[$key]['valor_total'] = $row['valor_total'] == null ? 0 : floatval($row['valor_total']);
        }
        return $arrCuentas;
    }
}