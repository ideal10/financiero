<?php

class InformeRetencionesModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getAllRetenciones(string $estado = 'S')
    {
        $sqlRetenciones = "
            SELECT
                id,
                codigo,
                nombre
            FROM
                tesoretenciones
            WHERE
                estado = '$estado'
            ORDER BY 
                CAST(codigo AS UNSIGNED);
        ";
        $rowRetenciones = $this->select_all($sqlRetenciones);

        return $rowRetenciones;
    }

    public function getRetencionesGeneral(string $fechaInicial, string $fechaFinal)
    {
        $retenciones = $this->getAllRetenciones();

        foreach ($retenciones as $item) {
            $sqlRetencionesTotal = "
                SELECT
                    SUM(retencion.valor) AS valor_total
                FROM
                    tesoordenpago_retenciones AS retencion
                INNER JOIN
                    tesoordenpago AS obligacion ON retencion.id_orden = obligacion.id_orden
                WHERE
                    retencion.id_retencion = $item[id]
                    AND obligacion.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
                    AND obligacion.estado IN ('S', 'P')
            ";
            $rowRetencionesTotal = $this->select($sqlRetencionesTotal);
            $valorTotal = $rowRetencionesTotal['valor_total'] ?? 0;

            $arrData[] = [
                "id" => $item['id'],
                "codigo" => $item['codigo'],
                "nombre" => $item['nombre'],
                "valor_total" => $valorTotal
            ];
        }

        return $arrData;
    }

    public function getRetencionesDetallado(string $fechaInicial, string $fechaFinal, int $retencionId)
    {
        $sqlRetenciones = "
            SELECT
                obligacion.id_orden AS consecutivo,
                obligacion.vigencia,
                obligacion.fecha,
                obligacion.id_rp AS rp,
                obligacion.conceptorden AS detalle,
                retencion.valor AS valor
            FROM
                tesoordenpago_retenciones AS retencion
            INNER JOIN
                tesoordenpago AS obligacion ON retencion.id_orden = obligacion.id_orden
            WHERE
                retencion.id_retencion = $retencionId
                AND obligacion.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
                AND obligacion.estado IN ('S', 'P')
        ";
        $rowRetenciones = $this->select_all($sqlRetenciones);

        return $rowRetenciones;
    }

    public function getRetencionById(int $retencionId)
    {
        $sqlRetencion = "
            SELECT
                id,
                codigo,
                nombre
            FROM
                tesoretenciones
            WHERE
                id = $retencionId
                AND estado = 'S'
        ";
        $rowRetencion = $this->select($sqlRetencion);

        return $rowRetencion;
    }
}
