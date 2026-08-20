<?php

class ReporteLegalizacionesModel extends Mysql
{
    function __construct()
    {
        parent::__construct();
    }

    public function getDataLegalizaciones(string $fechaIni, string $fechaFin, string $searchTercero, string $estadoLegalizacion)
    {
        $filtroLegalizacion = $filtroTercero = "";

        if (!empty($searchTercero)) {
            $filtroTercero = "AND op.tercero = '$searchTercero'";
        }

        if ($estadoLegalizacion == 'SIN_LEGALIZAR') {
            $filtroLegalizacion = " AND lg.consecutivo IS NULL ";
        } elseif ($estadoLegalizacion == 'LEGALIZADAS') {
            $filtroLegalizacion = " AND lg.consecutivo IS NOT NULL ";
        }

        $sqlReporte = "
            SELECT
                op.id_orden AS obligacion_id,
                op.fecha AS fecha_obligacion,
                op.conceptorden AS concepto,
                tercero.cedulanit AS documento_tercero,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero,
                op.valorpagar - op.valorretenciones AS valor_obligacion,
                lg.consecutivo AS legalizacion_id,
                lg.fecha as fecha_legalizacion,
                lg.valor_legalizacion 
            FROM
                tesoordenpago_comision AS tc
            INNER JOIN
                tesoordenpago AS op ON tc.orden_id = op.id_orden
            INNER JOIN 
                terceros AS tercero ON op.tercero = tercero.cedulanit
            LEFT JOIN
                teso_legalizacion AS lg ON tc.orden_id = lg.cod_obligacion AND lg.estado = 'S'
            WHERE
                tc.comision = 'S'
                AND op.estado <> 'N'
                AND op.fecha BETWEEN '$fechaIni' AND '$fechaFin'
                $filtroLegalizacion
                $filtroTercero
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
