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
    private $meta;
    private $politicaPublica;
    private $vigenciaGasto;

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
                $rowBancoProyectos = $this->select($sqlBancoProyectos);
                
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
                            AND bpd.indicador = $meta[indicador]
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
                                AND cab.estado = 'S'
                        ";
                        $rowPresupuesto = $this->select($sqlPresupuesto);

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
                            "codigo_meta" => $meta['codigo'],
                            "nombre_meta" => $meta['nombre'],
                            "codigo_fuente" => $fuente['codigo_fuente'],
                            "nombre_fuente" => $fuente['nombre_fuente'],
                            "valor_fuente" => $fuente['valor_fuente'],
                            "valor_presupuesto" => $rowPresupuesto['valor_presupuesto'],
                            "dependencia" => $rowBancoProyectos['dependencia']
                        ];

                        array_push($arrData, $arrTemp);
                    }
                }
            }
        }

        return $arrData;
    }

    public function getValorPresupuestoInversion($bpin, $vigencia, $fuente, $indicadorProducto, $medioPago) {
        $campoBusqueda = $medioPago == 'CSF' ? 'det.valorcsf' : 'det.valorssf';

        $sql = "
            SELECT
                $campoBusqueda AS valor_presupuesto,
                det.politicas_publicas,
                det.vigencia_gasto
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

    public function insertPresupuestoProyecto ($codProyecto, $fuente, $medioPago, $valor, $indicadorProducto, $meta, $politicaPublica, $vigenciaGasto) {

    }
}