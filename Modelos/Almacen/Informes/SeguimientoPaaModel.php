<?php
class SeguimientoPaaModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    public function getDataPlanAnualAdquisicion($vigencia) {
        $sql = "
            SELECT
                codplan,
                descripcion,
                fechaestinicio AS fecha_inicio,
                valorestvigactual AS valor_vigencia
            FROM
                contraplancompras
            WHERE
                vigencia = '$vigencia'
            ORDER BY
                id ASC
        ";
        $listadoPlanAnualAdquisiciones = $this->select_all($sql);

        foreach ($listadoPlanAnualAdquisiciones as $key => $paa) {
            $sql = "
                SELECT 
                    SUM(valor_solicitado) AS total_solicitado
                FROM
                    inve_certificado_paa
                WHERE
                    codigo_paa = $paa[codplan]
                    AND vigencia = '$vigencia'
                    AND estado = 'S'
            ";
            $totalSolicitado = $this->select($sql)['total_solicitado'] != null ? $this->select($sql)['total_solicitado'] : 0;

            $listadoPlanAnualAdquisiciones[$key]['total_solicitado'] = $totalSolicitado;
            $listadoPlanAnualAdquisiciones[$key]['saldo'] = $paa['valor_vigencia'] - $totalSolicitado;
            $listadoPlanAnualAdquisiciones[$key]['porcentaje'] = round((($totalSolicitado * 100) / $paa['valor_vigencia']), 2);
        }

        return $listadoPlanAnualAdquisiciones;
    }
}