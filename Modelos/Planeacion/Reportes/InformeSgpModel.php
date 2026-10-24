<?php

class InformeSgpModel extends Mysql {
    private $pdtId;
    public function __construct(){
        parent::__construct();
    }

    public function getAllPdtActivos() {
        $sql = "
            SELECT
                id,
                nombre_pdt,
                YEAR(fecha_inicio) AS vigencia_inicial
            FROM
                plan_pdt
            WHERE
                estado = 'S'
            ORDER BY
                id
        ";
        $row = $this->select_all($sql);
        return $row;
    }

    public function getLineasEstrategicasEnUso($pdtId) {
        $this->pdtId = $pdtId;
        $sql = "
            SELECT
                id,
                nombre
            FROM
                plan_eje_estrategico
            WHERE
                pdt_id = $this->pdtId
            ORDER BY
                id ASC
        ";
        $row = $this->select_all($sql);
        return $row;
    }

    public function getDataInforme($pdtId) {
        $this->pdtId = $pdtId;

        $sqlLineas = "
            SELECT
                indicativo_cab.id AS plan_indicativo_id,
                indicativo_lineas.linea_id,
                eje_estrategico.nombre AS nombre_linea_estrategica,
                indicativo_cab.sector,
                sectores.nombre AS nombre_sector,
                indicativo_cab.programa,
                programas.nombre AS nombre_programa
            FROM
                plan_indicativo_det_lineas AS indicativo_lineas
            INNER JOIN
                plan_indicativo_cab AS indicativo_cab ON indicativo_lineas.plan_id = indicativo_cab.id
            INNER JOIN
                plan_eje_estrategico AS eje_estrategico ON indicativo_lineas.linea_id = eje_estrategico.id
            INNER JOIN
                ccpetsectores AS sectores ON indicativo_cab.sector = sectores.codigo
            INNER JOIN
                ccpetprogramas AS programas ON indicativo_cab.programa = programas.codigo
            WHERE
                indicativo_cab.pdt_id = $this->pdtId
            ORDER BY
                indicativo_lineas.linea_id ASC, indicativo_cab.sector ASC, indicativo_cab.programa ASC            
        ";
        $rowLineas = $this->select_all($sqlLineas);
        $arrData = [];

        foreach ($rowLineas as $key => $linea) {
            $sqlMetas = "
                SELECT
                    codigo,
                    nombre,
                    cantidad,
                    unidad,
                    indicador,
                    tipo_linea,
                    linea_base
                FROM
                    plan_indicativo_det_metas
                WHERE
                    plan_id = '$linea[plan_indicativo_id]'
                ORDER BY
                    codigo ASC
            ";
            $rowMetas = $this->select_all($sqlMetas);
            foreach ($rowMetas as $key => $meta) {
                $codigoProducto = substr($meta['indicador'], 0, 7);

                $sqlProducto = "
                    SELECT DISTINCT
                        producto
                    FROM
                        ccpetproductos
                    WHERE
                        cod_producto = $codigoProducto
                ";
                $rowProducto = $this->select($sqlProducto);

                $sqlIndicador = "
                    SELECT DISTINCT
                        indicador_producto
                    FROM
                        ccpetproductos
                    WHERE
                        codigo_indicador = '$meta[indicador]'
                ";
                $rowIndicador = $this->select($sqlIndicador);

                $sqlBancoProyectos = "
                    SELECT
                        bpin,
                        objeto
                    FROM
                        plan_banco_proyectos
                    WHERE
                        programa = '$linea[programa]'
                        AND estado = 'S'
                ";
                $rowBancoProyectos = $this->select($sqlBancoProyectos);

                $bpinProyecto = $rowBancoProyectos['bpin'] != '' ? $rowBancoProyectos['bpin'] : "";
                $nombreProyecto = $rowBancoProyectos['objeto'] != '' ? $rowBancoProyectos['objeto'] : "";

                $arrTemp = [
                    "plan_indicativo_id" => $linea['plan_indicativo_id'],
                    "linea_id" => $linea['linea_id'],
                    "nombre_linea_estrategica" => $linea['nombre_linea_estrategica'],
                    "sector" => $linea['sector'],
                    "nombre_sector" => $linea['nombre_sector'],
                    "programa" => $linea['programa'],
                    "nombre_programa" => $linea['nombre_programa'],
                    "codigo_meta" => $meta['codigo'],
                    "nombre_meta" => $meta['nombre'],
                    "bpin_proyecto" => $bpinProyecto,
                    "nombre_proyecto" => $nombreProyecto,
                    "nombre_producto" => $rowProducto['producto'],
                    "indicador_producto" => $meta['indicador'],
                    "nombre_indicador_producto" => $rowIndicador['indicador_producto'],
                    "unidad_medida" => $meta['unidad'],
                    "linea_base" => $meta['linea_base'],
                    "meta" => $meta['cantidad'],
                ];

                array_push($arrData, $arrTemp);
            }
        }

        return $arrData;
    }
}