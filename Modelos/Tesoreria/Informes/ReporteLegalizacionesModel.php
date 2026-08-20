<?php

class ReporteLegalizacionesModel extends Mysql
{
    function __construct()
    {
        parent::__construct();
    }

    public function getDataLegalizaciones(string $fechaIni, string $fechaFin)
    {
        $sqlReporte = "
            SELECT
                op.id_orden AS obligacion_id,
                op.fecha AS fecha_obligacion,
                op.conceptorden AS concepto,
                op.valorpagar - op.valorretenciones AS valor_obligacion,
                lg.consecutivo AS legalizacion_id,
                lg.fecha as fecha_legalizacion,
                lg.valor_legalizacion 
            FROM
                tesoordenpago_comision AS tc
            INNER JOIN
                tesoordenpago AS op ON tc.orden_id = op.id_orden
            LEFT JOIN
                teso_legalizacion AS lg ON tc.orden_id = lg.cod_obligacion AND lg.estado = 'S'
            WHERE
                tc.comision = 'S'
                AND op.estado <> 'N'
                AND op.fecha BETWEEN '$fechaIni' AND '$fechaFin'
            ORDER BY
                tc.id ASC
        ";
        $rowReporte = $this->select_all($sqlReporte);

        $rowReporte = array_map(function ($row) {
            return array_map(function ($value) {
                return $value ?? '';
            }, $row);
        }, $rowReporte);

        return $rowReporte;
    }
}
