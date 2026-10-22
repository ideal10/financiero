<?php

class PoaiModel extends Mysql {
    private $pdtId;
    private $vigencia;
    function __construct(){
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

    public function getDataInforme($pdtId, $vigencia) {
        $this->pdtId = $pdtId;
        $this->vigencia = $vigencia;

        $sqlLineas = "
            SELECT
                indicativo_cab.id AS plan_indicativo_id,
                indicativo_lineas.linea_id,
                eje_estrategico.nombre AS nombre_linea_estrategica,
                indicativo_cab.sector,
                sectores.nombre AS nombre_sector,
                indicativo_cab.programa,
                programas.nombre AS nombre_programa,
                programas.codigo_subprograma,
                programas.nombre_subprograma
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
                    linea_base,
                    cuatrenio
                FROM
                    plan_indicativo_det_metas
                WHERE
                    plan_id = '$linea[plan_indicativo_id]'
                ORDER BY
                    codigo ASC
            ";
            $rowMetas = $this->select_all($sqlMetas);
            foreach ($rowMetas as $key => $meta) {
                $arrCuatrenio = json_decode($meta['cuatrenio'], true);
                
                $arrMetaVigencia = array_values(
                    array_filter(is_array($arrCuatrenio ?? null) ? $arrCuatrenio : [], fn($item) => $item['periodo'] == $this->vigencia)
                )[0] ?? null;

                $programacionMetaVigencia = $arrMetaVigencia['cantidad'];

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
                        banco_proyecto.id,
                        banco_proyecto.bpin,
                        banco_proyecto.objeto,
                        banco_proyecto.responsable
                    FROM
                        plan_banco_proyectos AS banco_proyecto
                    INNER JOIN
                        plan_inscripcion_proyectos AS inscripcion ON inscripcion.banco_proyecto_id = banco_proyecto.id
                    WHERE
                        banco_proyecto.programa = '$linea[programa]'
                        AND banco_proyecto.estado = 'S'
                        AND inscripcion.vigencia = $this->vigencia
                        AND inscripcion.estado = 'S'
                ";
                $arrBancoProyectos = $this->select_all($sqlBancoProyectos);
                foreach($arrBancoProyectos as $rowBancoProyectos){
                    if ($rowBancoProyectos != false) {
                        $sqlResponsable = "
                            SELECT
                                nombrearea
                            FROM
                                planacareas
                            WHERE
                                codarea = $rowBancoProyectos[responsable]
                        ";
                        $rowResponsable = $this->select($sqlResponsable);
    
                        $bpinProyecto = $rowBancoProyectos['bpin'] != '' ? $rowBancoProyectos['bpin'] : "";
                        $nombreProyecto = $rowBancoProyectos['objeto'] != '' ? $rowBancoProyectos['objeto'] : "";
                        $responsable = $rowResponsable['nombrearea'] != '' ? $rowResponsable['nombrearea'] : "";
    
                        $sqlFuentes = "
                            SELECT
                                bpd.fuente AS codigo_fuente,
                                fuente.nombre AS nombre_fuente,
                                bpd.valor AS valor_fuente
                            FROM
                                plan_banco_proyectos_det AS bpd
                            LEFT JOIN
                                ccpet_fuentes_cuipo AS fuente ON bpd.fuente = fuente.codigo_fuente
                            WHERE
                                bpd.vigencia = $this->vigencia 
                                AND bpd.banco_proyecto_id = $rowBancoProyectos[id]
                                AND bpd.indicador = $meta[indicador]
                            ORDER BY
                                bpd.fuente ASC
                        ";
                        $rowFuentes = $this->select_all($sqlFuentes);    
                    } else {
                        $bpinProyecto = $nombreProyecto = $responsable = "";
                        $rowFuentes = [];
                    }
                    
                    // Sumar el valor de 'valor_fuente' en $rowFuentes
                    $total_fuentes = 0;
                    if (!empty($rowFuentes)) {
                        foreach ($rowFuentes as $fuente) {
                            $valor = $fuente['valor_fuente'] ?? 0;
                            // Normalizar a número (eliminar comas si las hay) y sumar
                            $valor = is_string($valor) ? str_replace(',', '', $valor) : $valor;
                            $total_fuentes += (float) $valor;
                        }
                    }
                    
    
                    $arrTemp = [
                        "plan_indicativo_id" => $linea['plan_indicativo_id'],
                        "linea_id" => $linea['linea_id'],
                        "nombre_linea_estrategica" => $linea['nombre_linea_estrategica'],
                        "sector" => $linea['sector'],
                        "nombre_sector" => $linea['nombre_sector'],
                        "programa" => $linea['programa'],
                        "nombre_programa" => $linea['nombre_programa'],
                        "sub_programa" => $linea['codigo_subprograma'],
                        "nombre_sub_programa" => $linea['nombre_subprograma'],
                        "producto" => $codigoProducto,
                        "nombre_producto" => $rowProducto['producto'],
                        "descripcion" => $nombreProyecto,
                        "medido_atraves" => "",
                        "indicador_producto" => $meta['indicador'],
                        "nombre_indicador_producto" => $rowIndicador['indicador_producto'],
                        "unidad_medida" => $meta['unidad'],
                        "bpin_proyecto" => $bpinProyecto,
                        "nombre_proyecto" => $nombreProyecto,
                        "codigo_meta" => $meta['codigo'],
                        "nombre_meta" => $meta['nombre'],
                        "meta" => $meta['cantidad'],
                        "linea_base" => $meta['linea_base'],
                        "programacion_meta_vigencia" => $programacionMetaVigencia,
                        "responsable" => $responsable,
                        "fuentes" => $rowFuentes,
                        "total_fuentes" => $total_fuentes
                    ];
                    array_push($arrData, $arrTemp);
                }
            }
        }

        return $arrData;
    }
}