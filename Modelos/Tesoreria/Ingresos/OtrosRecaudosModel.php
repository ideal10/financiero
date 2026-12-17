<?php

class OtrosRecaudosModel extends Mysql{
    private $tipoComprobante = 2;
    private $strFechaInicial;
    private $strFechaFinal;
    private $strFechaBusqueda;
    private $strConsecutivo;
    private $strTercero;
    private $strEstado;

    public function __construct(){
        parent::__construct();
    }

    public function getAllConceptosIngresos(string $paginaActual, string $limitePagina, string $campoBusqueda){
        $limit = $filtroBusqueda = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($campoBusqueda)) {
            $filtroBusqueda = " AND (cab.nombre LIKE '%$campoBusqueda%' OR cab.codigo LIKE '$campoBusqueda%') ";
        }

        $sqlConceptos = "
            SELECT DISTINCT
                cab.codigo,
                cab.nombre,
                precio.precio
            FROM
                tesoingresos AS cab
            INNER JOIN
                tesoingresos_det AS det
                ON cab.codigo = det.codigo
            INNER JOIN
                tesoingresos_precios AS precio
                ON cab.codigo = precio.ingreso
            WHERE
                cab.estado = 'S'
                AND (
                    (cab.is_tercero = 1 AND det.concepto <> '')
                    OR
                    (cab.is_tercero = 2 AND det.concepto <> '' AND det.seccion <> '' AND det.cuentapres <> '' AND det.fuente <> '')
                )
                AND precio.estado = 'S'
                $filtroBusqueda
            ORDER BY 
                (cab.codigo REGEXP '^[0-9]+$') ASC,
                CASE 
                    WHEN cab.codigo REGEXP '^[0-9]+$' THEN CAST(cab.codigo AS UNSIGNED) 
                    ELSE 0 
                END,
                cab.codigo
            $limit
        ";
        $result = $this->select_all($sqlConceptos);

        $sqlTotal = "
            SELECT
                COUNT(DISTINCT cab.codigo) AS total
            FROM
                tesoingresos AS cab
            INNER JOIN
                tesoingresos_det AS det
                ON cab.codigo = det.codigo
            INNER JOIN
                tesoingresos_precios AS precio
                ON cab.codigo = precio.ingreso
            WHERE
                cab.estado = 'S'
                AND (
                    (cab.is_tercero = 1 AND det.concepto <> '')
                    OR
                    (cab.is_tercero = 2 AND det.concepto <> '' AND det.seccion <> '' AND det.cuentapres <> '' AND det.fuente <> '')
                )
                AND precio.estado = 'S'
                $filtroBusqueda
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        // Evita división por cero cuando $limitePagina está vacío (ej. "Todo" o exportación Excel)
        $totalPaginas = (!empty($limitePagina) && $totalRegistros > 0)
            ? intval(ceil($totalRegistros / intval($limitePagina)))
            : 1;
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }
        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
        return [
            "data" => $result,
            "start_page" => $paginaInicial,
            "limit_page" => $limitePaginas,
            "total_pages" => $totalPaginas
        ];
    }

    /**
     * Saves the collection and its type 2 voucher, written through
     * VoucherStore for $usuario; a refused voucher rolls the collection back.
     *
     * @return array{status: bool, msg: string, id?: int}
     */
    public function insertOtrosCobros($cabecera, $detalle, $valorTotal, string $usuario = ""){
        $vigencia = date('Y', strtotime($cabecera['fecha']));

        try {
            $this->beginTransaction();
            $sqlTesoCab = "INSERT INTO tesorecaudos (fecha,vigencia,tercero,valortotal,concepto,estado) VALUES (?,?,?,?,?,?)";
            $id = $this->insert($sqlTesoCab, [
                $cabecera['fecha'],
                $vigencia,
                $cabecera['documento_tercero'],
                $valorTotal,
                replaceChar(strClean($cabecera['concepto'])),
                "S"
            ]);

            $lineas = [];

            $sqlTesoDet = "INSERT INTO tesorecaudos_det (id_recaudo,ingreso,valor,estado) VALUES (?,?,?,?)";
            foreach ($detalle as $item) {
                $this->insert($sqlTesoDet, [
                    $id,
                    $item['codigo'],
                    $item['valor'],
                    "S"
                ]);

                $sqlDetalleConceptos = "SELECT concepto, modulo, tipoconce, porcentaje, seccion AS dependencia FROM tesoingresos_det WHERE codigo = '$item[codigo]' AND estado = 'S'";
                $rowDetalleConceptos = $this->select_all($sqlDetalleConceptos);
                foreach ($rowDetalleConceptos as $ingreso) {
                    if ($ingreso['dependencia'] == "") {
                        $centroCosto = "01";
                    } else {
                        $centroCosto = $this->getCentroCostoByDependencia($ingreso['dependencia']);
                    }
                    
                    $cuentasContables = getConceptoDet($ingreso['concepto'], $ingreso['modulo'], $ingreso['tipoconce'], $centroCosto, $cabecera['fecha']);
                    $cuentaDebito = current(is_array($cuentasContables) ? array_filter($cuentasContables, fn($c) => $c['debito'] === 'S') : [])['cuenta'];
                    $cuentaCredito = current(is_array($cuentasContables) ? array_filter($cuentasContables, fn($c) => $c['debito'] === 'N') : [])['cuenta'];
                    $porcentaje = $ingreso['porcentaje'] / 100;
                    $valorPorcentuado = round(($item['valor'] * $porcentaje), 2);

                    $lineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                        (string) $cuentaDebito,
                        (string) $cabecera['documento_tercero'],
                        (string) $centroCosto,
                        replaceChar("Otros recaudos al concepto con codigo $item[codigo] y descripcion $item[descripcion]"),
                        (float) $valorPorcentuado,
                        0.0
                    );

                    $lineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                        (string) $cuentaCredito,
                        (string) $cabecera['documento_tercero'],
                        (string) $centroCosto,
                        replaceChar("Otros recaudos al concepto con codigo $item[codigo] y descripcion $item[descripcion]"),
                        0.0,
                        (float) $valorPorcentuado
                    );
                }
            }

            // The voucher is written through the store before the collection commits.
            $conexion = \App\Database::mysqli();
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($conexion))->create(
                $this->tipoComprobante,
                (int) $id,
                $cabecera['fecha'],
                replaceChar(strClean($cabecera['concepto'])),
                $lineas,
                \Modules\Contabilidad\Comprobante\CabeceraTotals::Full,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($conexion), $usuario)
            );

            $idFuncion = getIdFuncionAuditoria('teso_funciones', 'Otros Recaudos');
            insertAuditoria("teso_auditoria","teso_funciones_id",$idFuncion,"Crear",$id);

            $this->commit();
            return ["status" => true, "msg" => "Otro cobro guardado con exito", "id" => $id];

        } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
            $this->rollBack();
            return ["status" => false, "msg" => "No se guardó el recaudo: " . $e->getMessage()];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }

    public function getCentroCostoByDependencia($codigoDependencia){
        $sql = "SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE id_sp = $codigoDependencia";
        $row = $this->select($sql);
        return $row['id_cc'];
    }

    public function getAllOtrosCobros(string $paginaActual, string $limitePagina, array $campoBusqueda){
        $limit = "";
        $searchConsecutivo = "";
        $searchTercero = "";
        $searchEstado = "";
        $this->strFechaInicial = $campoBusqueda['search_fecha_ini'] ?? '';
        $this->strFechaFinal = $campoBusqueda['search_fecha_fin'] ?? '';
        $this->strFechaBusqueda = "";
        $this->strConsecutivo = $campoBusqueda['search_consecutivo'] ?? '';
        $this->strTercero = $campoBusqueda['search_tercero'] ?? '';
        $this->strEstado = $campoBusqueda['search_estado'] ?? '';

        // Solo aplica LIMIT cuando se recibe un límite por página (si viene vacío, trae todos los registros,
        // útil tanto para la opción "Todo" del buscador como para la exportación a Excel)
        if (!empty($limitePagina)) {
            $inicio = (intval($paginaActual) - 1) * intval($limitePagina);
            $limit = "LIMIT $inicio, " . intval($limitePagina);
        }
        if ((!empty($this->strFechaInicial)) && !empty($this->strFechaFinal)) {
            $this->strFechaBusqueda = "AND recaudo.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'";
        }

        if (!empty($this->strConsecutivo)){
            $searchConsecutivo = " AND recaudo.id_recaudo LIKE '$this->strConsecutivo'";
            $this->strFechaBusqueda = '';
        } 

        if (!empty($this->strTercero)){
            $searchTercero = " AND tercero.cedulanit LIKE '$this->strTercero%' OR CONCAT_WS(' ', tercero.nombre1, tercero.nombre2, tercero.apellido1, tercero.apellido2, tercero.razonsocial) LIKE '%$this->strTercero%'";
            $this->strFechaBusqueda = '';
        }

        if (!empty($this->strEstado)){
            $searchEstado = " AND recaudo.estado = '$this->strEstado'";
        }

        

        $sql = 
            "SELECT
                recaudo.id_recaudo,
                recaudo.fecha,
                recaudo.tercero,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero,
                recaudo.valortotal,
                recaudo.concepto,
                recaudo.estado,
                IFNULL((
                    SELECT rc.id_recibos
                    FROM tesoreciboscaja AS rc
                    WHERE rc.id_recaudo = recaudo.id_recaudo
                    AND rc.tipo = '3'
                    AND rc.estado = 'S'
                    ORDER BY rc.id_recibos DESC
                    LIMIT 1
                ), '') AS id_recibos
            FROM
                tesorecaudos AS recaudo
            INNER JOIN 
                terceros tercero ON recaudo.tercero = tercero.cedulanit
            WHERE
                recaudo.id_recaudo > 0
                $searchConsecutivo
                $searchTercero
                $searchEstado
                $this->strFechaBusqueda
            ORDER BY
                recaudo.id_recaudo DESC
            $limit
        ";
        $row = $this->select_all($sql);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                tesorecaudos AS recaudo
            INNER JOIN 
                terceros tercero ON recaudo.tercero = tercero.cedulanit
            WHERE
                recaudo.id_recaudo > 0
                $searchConsecutivo
                $searchTercero
                $searchEstado
            ORDER BY
                recaudo.id_recaudo DESC
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        // Evita división por cero cuando $limitePagina está vacío (ej. "Todo" o exportación Excel)
        $totalPaginas = (!empty($limitePagina) && $totalRegistros > 0)
            ? intval(ceil($totalRegistros / intval($limitePagina)))
            : 1;
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }
        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
        return [
            "data" => $row,
            "start_page" => $paginaInicial,
            "limit_page" => $limitePaginas,
            "total_pages" => $totalPaginas
        ];
    }

    /**
     * Annuls the collection and its type 2 voucher (header and lines)
     * through VoucherStore for $usuario; a refused annulment leaves the
     * collection active.
     *
     * @return array{status: bool, msg: string, id?: int}
     */
    public function setAnulaRecaudo($id, string $usuario = "") {
        try {
            $this->beginTransaction();
            
            $sqlRecaudo = "UPDATE tesorecaudos SET estado = ? WHERE id_recaudo = $id";
            $this->update($sqlRecaudo, ['N']);

            $anulado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->tipoComprobante, (int) $id),
                \App\Database::mysqli(),
                $usuario
            );
            if (!$anulado['status']) {
                $this->rollBack();
                return ["status" => false, "msg" => "No se anuló el recaudo: " . $anulado['msg']];
            }

            $idFuncion = getIdFuncionAuditoria('teso_funciones', 'Otros Recaudos');
            insertAuditoria("teso_auditoria","teso_funciones_id",$idFuncion,"Anular",$id);

            $this->commit();
            return ["status" => true, "msg" => "Otro cobro anulado con exito", "id" => $id];

        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }

    public function getOtroRecaudoById(int $id) {
        $sqlCab = 
            "SELECT
                recaudo.fecha,
                recaudo.tercero AS documento_tercero,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero,
                tercero.direccion AS direccion_tercero,
                tercero.telefono AS telefono_tercero,
                tercero.celular AS celular_tercero,
                tercero.email AS email_tercero,
                tercero.codver AS codver_tercero,
                tercero.depto AS depto_tercero,
                tercero.mnpio AS mnpio_tercero,
                recaudo.concepto,
                recaudo.estado,
                recaudo.valortotal,
                recaudo.fecha_reversion,
                recaudo.concepto_reversion
            FROM
                tesorecaudos AS recaudo
            INNER JOIN 
                terceros tercero ON recaudo.tercero = tercero.cedulanit
            WHERE
                recaudo.id_recaudo = $id
        ";
        $rowCab = $this->select($sqlCab);

        $sqlDet = 
            "SELECT
                det.ingreso AS codigo,
                teso.nombre AS descripcion,
                det.valor
            FROM
                tesorecaudos_det AS det
            INNER JOIN
                tesoingresos AS teso ON det.ingreso = teso.codigo
            WHERE
                det.id_recaudo = $id
            ORDER BY
                det.id_det ASC
        ";
        $rowDet = $this->select_all($sqlDet);
        return [
            "cabecera" => $rowCab,
            "detalle" => $rowDet,
            "status" => true,
            "consecutivos" => getConsecutivos("tesorecaudos", "id_recaudo")
        ];
    }
}
