<?php

class InversionInicialModel extends Mysql {
    private $pdtId;
    private $vigencia;
    private $seccionPresupuestal;
    private $dependencia;
    private $bpin;
    private $nombreProyecto;
    private $codProyecto;
    private $medioPago;
    private $fuente;
    private $valor;
    private $indicadorProducto;
    private $producto;
    private $meta;
    private $politicaPublica;
    private $vigenciaGasto;
    private $detalleSectorial;
    private $gastoSectorial;
    private $flagMeta;

    function __construct(){
        parent::__construct();
        $this->flagMeta = configBasica()["meta"];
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

    public function getEstructuraPresupuestalPoai($pdtId, $vigencia, $seccionPresupuestal, $dependencia) {
        $arrData = [];
        $filtroSeccion = $filtroDependencia = "";
        $this->pdtId = $pdtId;
        $this->vigencia = $vigencia;
        $this->seccionPresupuestal = $seccionPresupuestal;
        $this->dependencia = $dependencia;

        if ($this->seccionPresupuestal != "")   $filtroSeccion = " AND banco_proyecto.seccion = '$this->seccionPresupuestal'";
        if ($this->dependencia != "")   $filtroDependencia = " AND banco_proyecto.dependencia = '$this->dependencia'";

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

        foreach ($rowLineas as $key => $linea) {
            $sqlMetas = "
                SELECT
                    codigo,
                    nombre,
                    indicador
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
                        banco_proyecto.id,
                        banco_proyecto.bpin,
                        banco_proyecto.objeto,
                        banco_proyecto.dependencia
                    FROM
                        plan_banco_proyectos AS banco_proyecto
                    INNER JOIN
                        plan_inscripcion_proyectos AS inscripcion ON inscripcion.banco_proyecto_id = banco_proyecto.id
                    WHERE
                        banco_proyecto.programa = '$linea[programa]'
                        AND banco_proyecto.estado = 'S'
                        AND inscripcion.vigencia = $this->vigencia
                        AND inscripcion.estado = 'S'
                        $filtroSeccion
                        $filtroDependencia
                ";
                $arrBancoProyectos = $this->select_all($sqlBancoProyectos);

                foreach ($arrBancoProyectos as $rowBancoProyectos) {
                    if ($rowBancoProyectos != false) {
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
                                bpd.banco_proyecto_id = $rowBancoProyectos[id]
                                AND bpd.vigencia = $this->vigencia 
                                AND bpd.indicador = $meta[indicador]
                                AND bpd.meta = '$meta[codigo]'
                            ORDER BY
                                bpd.fuente ASC
                        ";
                        $rowFuentes = $this->select_all($sqlFuentes);
    
                        foreach ($rowFuentes as $fuente) {
                            $sqlPresupuesto = "
                                SELECT
                                    SUM(valorcsf + valorssf) AS valor_presupuesto
                                FROM
                                    ccpproyectospresupuesto AS cab
                                INNER JOIN 
                                    ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
                                WHERE
                                    cab.codigo = '$rowBancoProyectos[bpin]'
                                    AND cab.vigencia = '$this->vigencia'
                                    AND det.id_fuente = '$fuente[codigo_fuente]'
                                    AND det.indicador_producto = '$meta[indicador]'
                                    AND det.metas = '$meta[codigo]'
                                    AND cab.estado = 'S'
                            ";

                            $rowPresupuesto = $this->select($sqlPresupuesto);
                            $estado = 0;
                            if(is_numeric($rowPresupuesto['valor_presupuesto'])){
                                $estado = 1;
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
                                "indicador_producto" => $meta['indicador'],
                                "nombre_indicador_producto" => $rowIndicador['indicador_producto'],
                                "bpin_proyecto" => $rowBancoProyectos['bpin'],
                                "nombre_proyecto" => $rowBancoProyectos['objeto'],
                                "codigo_meta" => $this->flagMeta == 1 ? $meta['codigo'] : "",
                                "nombre_meta" => $this->flagMeta == 1 ? $meta['nombre'] : "",
                                "codigo_fuente" => $fuente['codigo_fuente'],
                                "nombre_fuente" => $fuente['nombre_fuente'],
                                "valor_fuente" => $fuente['valor_fuente'],
                                "valor_presupuesto" => $rowPresupuesto['valor_presupuesto'],
                                "dependencia" => $rowBancoProyectos['dependencia'],
                                "estado"=>$estado,
                            ];
    
                            array_push($arrData, $arrTemp);
                        }
                    }
                }
                
            }
        }

        return $arrData;
    }

    public function getAllValoresPresupuestales($checkIndicadorProducto, $checkMeta, $arrEstructuraPresupuestal, $vigencia) {
        $filtroBusquedaIndicador = $filtroBusquedaMeta = "";
        
        foreach ($arrEstructuraPresupuestal as $key => $item) {
            $filtroBusquedaIndicador = $checkIndicadorProducto == "true" ? " AND det.indicador_producto = '$item[indicador_producto]'" : " AND det.indicador_producto = '$item[producto]'";

            $filtroBusquedaMeta = $this->flagMeta == 1 ? " AND det.metas = '$item[codigo_meta]'" : " AND (det.metas = '0' OR det.metas = '')";

            $sqlPresupuesto = "
                SELECT
                    SUM(valorcsf + valorssf) AS valor_presupuesto
                FROM
                    ccpproyectospresupuesto AS cab
                INNER JOIN 
                    ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
                WHERE
                    cab.codigo = '$item[bpin_proyecto]'
                    AND cab.vigencia = '$vigencia'
                    AND det.id_fuente = '$item[codigo_fuente]'
                    $filtroBusquedaIndicador
                    $filtroBusquedaMeta
                    AND cab.estado = 'S'
            ";
            $rowPresupuesto = $this->select($sqlPresupuesto);

            $arrEstructuraPresupuestal[$key]['valor_presupuesto'] = $rowPresupuesto['valor_presupuesto'];
        }

        return $arrEstructuraPresupuestal;
    }

    public function getValorPresupuestoInversion($bpin, $vigencia, $fuente, $indicadorProducto, $medioPago, $checkMeta, $meta) {
        $campoBusqueda = $medioPago == 'CSF' ? 'det.valorcsf' : 'det.valorssf';

        $filtroMeta = $this->flagMeta == 1 ? " AND det.metas = '$meta'" : " AND (det.metas = '0' OR det.metas = '')";

        $sql = "
            SELECT
                $campoBusqueda AS valor_presupuesto,
                det.politicas_publicas,
                det.vigencia_gasto,
                det.detalle_sectorial,
                det.sectorial_gasto
            FROM
                ccpproyectospresupuesto AS cab
            INNER JOIN 
                ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
            WHERE
                cab.codigo = '$bpin'
                AND cab.vigencia = '$vigencia'
                AND det.id_fuente = '$fuente'
                AND det.indicador_producto = '$indicadorProducto'
                AND det.medio_pago = '$medioPago'
                $filtroMeta
                AND cab.estado = 'S'
        ";
        $row = $this->select($sql);
        return $row;
    }

    public function getCodProyecto($dependencia, $bpin, $vigencia) {
        $sql = "
            SELECT
                id
            FROM
                ccpproyectospresupuesto
            WHERE
                idunidadej = '$dependencia'
                AND codigo = '$bpin'
                AND vigencia = '$vigencia'
                AND estado = 'S'
        ";
        $row = $this->select($sql);
        return $row['id'];
    }

    public function insertCabProyecto($dependencia, $bpin, $nombreProyecto, $vigencia) {
        $sql = "
            INSERT INTO ccpproyectospresupuesto (
                idunidadej,
                codigo,
                vigencia,
                nombre,
                descripcion,
                aprobado,
                estado
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $this->dependencia = $dependencia;
        $this->bpin = $bpin;
        $this->nombreProyecto = $nombreProyecto;
        $this->vigencia = $vigencia;

        $requestId = $this->insert($sql, [
            $this->dependencia,
            $this->bpin,
            $this->vigencia,
            $this->nombreProyecto,
            $this->nombreProyecto,
            "N",
            "S"
        ]);

        return $requestId;
    }

    public function insertPresupuestoProyecto ($arrDet) {
        $this->codProyecto = $arrDet['cod_proyecto'];
        $this->fuente = $arrDet['fuente'];
        $this->medioPago = $arrDet['medio_pago'];
        $this->valor = $arrDet['valor'];
        $this->producto = $arrDet['producto'];
        $this->indicadorProducto = $arrDet['indicador_producto'];
        $this->meta = $this->flagMeta == 1 ? $arrDet['meta'] : "";
        $this->politicaPublica = $arrDet['politica_publica'];
        $this->vigenciaGasto = $arrDet['vigencia_gasto'];
        $this->detalleSectorial = $arrDet['detalle_sectorial'];
        $this->gastoSectorial = $arrDet['gasto_sectorial'];

        $filtroMedioPago = $this->medioPago == 'CSF' ? "valorcsf" : "valorssf";

       $sqlDelete = "
            DELETE FROM ccpproyectospresupuesto_presupuesto 
            WHERE codproyecto = $this->codProyecto 
            AND id_fuente = '$this->fuente' 
            AND medio_pago = '$this->medioPago'
            AND (
                (indicador_producto = $this->indicadorProducto AND metas = '$this->meta')
                OR (indicador_producto = $this->indicadorProducto AND (metas = '0' OR metas = ''))
                OR (indicador_producto = $this->producto AND metas = '$this->meta')
                OR (indicador_producto = $this->producto AND (metas = '0' OR metas = ''))
            )
        ";
        $this->delete($sqlDelete);

        $sqlInsert = "
            INSERT INTO ccpproyectospresupuesto_presupuesto (
                codproyecto,
                id_fuente,
                medio_pago,
                $filtroMedioPago,
                estado,
                indicador_producto,
                metas,
                politicas_publicas,
                vigencia_gasto,
                detalle_sectorial,
                sectorial_gasto
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $requestInsert = $this->insert($sqlInsert, [
            $this->codProyecto,
            $this->fuente,
            $this->medioPago,
            $this->valor,
            "S",
            $arrDet['check_indicador']  ? $this->indicadorProducto : $this->producto,
            $this->meta,
            $this->politicaPublica,
            $this->vigenciaGasto,
            $this->detalleSectorial,
            $this->gastoSectorial
        ]);

        return $requestInsert;
    }

    public function existeProductoEnProyecto($codProyecto, $indicadorProducto) {
        $sql = "
            SELECT
                COUNT(*) AS total
            FROM
                ccpproyectospresupuesto_productos
            WHERE
                codproyecto = $codProyecto
                AND indicador = $indicadorProducto
                AND estado = 'S'
        ";
        $row = $this->select($sql);
        return $row['total'];
    }

    public function insertProductoEnProyecto($codProyecto, $arrProducto) {
        $sql = "
            INSERT INTO ccpproyectospresupuesto_productos (
                codproyecto,
                sector,
                programa,
                subprograma,
                producto,
                indicador,
                estado
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $request = $this->insert($sql, [
            $codProyecto,
            $arrProducto['sector'],
            $arrProducto['programa'],
            $arrProducto['sub_programa'],
            $arrProducto['producto'],
            $arrProducto['indicador_producto'],
            "S"
        ]);

        return $request;
    }
}