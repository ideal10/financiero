<?php

class ReversionLiquidacionRecaudoTransferenciaModel extends Mysql
{
    private $tipoComprobante = 28;
    private $tipoComprobanteRev = 2028;
    private string $fechaReversion;
    private string $conceptoReversion;
    private int $liquidacionId;
    private string $estado;
    private int $vigencia;
    private int $vigenciaDocumento;
    private string $cuentaDeficit;

    public function __construct()
    {
        parent::__construct();
    }

    public function getAllLiquidacionesPendientes(string $paginaActual, string $limitePagina, string $campoBusqueda)
    {
        $limit = $filtroBusqueda = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($campoBusqueda)) {
            $filtroBusqueda = " AND (recaudo.id_recaudo = '%$campoBusqueda%') ";
        }

        $sqlOtrosTributos = 
            "SELECT 
                recaudo.id_recaudo,
                recaudo.fecha, 
                recaudo.vigencia, 
                recaudo.tercero AS documento_tercero, 
                recaudo.valortotal, 
                recaudo.concepto,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero
            FROM
                tesorecaudotransferencialiquidar AS recaudo
            INNER JOIN 
                terceros tercero ON recaudo.tercero = tercero.cedulanit
            WHERE 
                recaudo.estado = 'S' AND 
                (SELECT COUNT(pago.idcomp) FROM tesorecaudotransferencia AS pago WHERE pago.idcomp = recaudo.id_recaudo) = 0
                $filtroBusqueda
            ORDER BY
                recaudo.id_recaudo DESC
            $limit
        ";
        $rowOtrosTributos = $this->select_all($sqlOtrosTributos);


        $sqlTotal = "
            SELECT 
                COUNT(*) AS total
            FROM
                tesorecaudotransferencialiquidar AS recaudo
            INNER JOIN 
                terceros tercero ON recaudo.tercero = tercero.cedulanit
            WHERE 
                recaudo.estado = 'S'
                $filtroBusqueda
            $limit
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }
        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
        return [
            "data" => $rowOtrosTributos,
            "start_page" => $paginaInicial,
            "limit_page" => $limitePaginas,
            "total_pages" => $totalPaginas
        ]; 
    }

    public function getDetalleLiquidacionById(int $id)
    {
        $sqlOtrosTributosDet = "
            SELECT 
                det.ingreso AS codigo,
                ingreso.nombre, 
                det.valor
            FROM
                tesorecaudotransferencialiquidar_det AS det
            INNER JOIN
                tesoingresos AS ingreso ON det.ingreso = ingreso.codigo
            WHERE
                det.id_recaudo = $id
            ORDER BY
                det.id_det ASC
        ";
        $rowOtrosTributosDet = $this->select_all($sqlOtrosTributosDet);
        return $rowOtrosTributosDet;
    }

    /**
     * Reverses the document and writes its reversal voucher (type plus 2000)
     * through VoucherStore for $usuario; a refused voucher rolls the
     * reversal back and its message is returned.
     *
     * @return array{status: bool, msg: string}
     */
    public function insertReversionOtrosTributos(array $cabecera, string $usuario = "")
    {
        try {
            
            $this->liquidacionId = $cabecera['consecutivo_liquidacion'];
            $this->conceptoReversion = $cabecera["concepto_reversion"];
            $this->fechaReversion = $cabecera["fecha_reversion"];
            $this->estado = "R";
            $this->vigencia = (int) date('Y', strtotime($cabecera['fecha_reversion']));
            $this->vigenciaDocumento = (int) date('Y', strtotime($cabecera['fecha_liquidacion']));
            $this->cuentaDeficit = HelperContabilidad::getCuentaDeficit();

            if ($this->vigenciaDocumento != $this->vigencia && empty(trim($this->cuentaDeficit))) {
                return ["status" => false, "msg" => "Debe parametrizar primeramente la cuenta déficit para reversar otras vigencias"];
            }

            $this->beginTransaction();

            $sqlUpdateTesoRecaudo = "UPDATE tesorecaudotransferencialiquidar SET fecha_reversion = ?, concepto_reversion = ?, estado = ? WHERE id_recaudo = $this->liquidacionId";
            $this->update($sqlUpdateTesoRecaudo, [
                $this->fechaReversion,
                $this->conceptoReversion,
                $this->estado
            ]);

            $sqlComprobanteDetActual = "SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito, vigencia FROM comprobante_det WHERE tipo_comp = $this->tipoComprobante AND numerotipo = $this->liquidacionId";
            $rowComprobanteDetActual = $this->select_all($sqlComprobanteDetActual);

            $lineas = [];

            foreach ($rowComprobanteDetActual as $key => $comprobante) {
                $debito = $comprobante['valcredito'] > 0 ? $comprobante['valcredito'] : 0;
                $credito = $comprobante['valdebito'] > 0 ? $comprobante['valdebito'] : 0;
                $cuenta = $comprobante['cuenta'];

                if ($this->vigenciaDocumento < $this->vigencia && $debito > 0) {
                    $cuenta = $this->cuentaDeficit;
                }

                $lineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                    (string) $cuenta,
                    (string) $comprobante['tercero'],
                    (string) $comprobante['centrocosto'],
                    "reversion $comprobante[detalle]",
                    (float) $debito,
                    (float) $credito
                );
            }

            // The reversal voucher is written through the store before the document commits;
            // a refusal (InvalidVoucherWrite) rolls the reversal back below.
            $conexion = \App\Database::mysqli();
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($conexion))->create(
                $this->tipoComprobanteRev,
                $this->liquidacionId,
                $this->fechaReversion,
                replaceChar(strClean($this->conceptoReversion)),
                $lineas,
                \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($conexion), $usuario)
            );

            HelperVarios::auditoria($this->liquidacionId, "reversar");

            $this->commit();
            return ["status" => true, "msg" => "Reversión realizada con exito"];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }
}
