<?php

class ReversionLiquidacionIcaModel extends Mysql
{
    private $tipoComprobante = 3;
    private $tipoComprobanteRev = 2003;
    private string $fechaReversion;
    private string $conceptoReversion;
    private int $liquidacionId;
    private string $estado;
    private string $cuentaDeficit;
    private string $yearLiquidacion;
    private string $yearReversion;

    public function __construct()
    {
        parent::__construct();
    }

    public function getAllLiquidacionesPendientes(string $paginaActual, string $limitePagina, string $campoBusqueda)
    {
        $limit = $filtroBusqueda = "";

        $inicio = ((int) $paginaActual - 1) * (int) $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($campoBusqueda)) {
            $filtroBusqueda = " AND (recaudo.id_industria = '%$campoBusqueda%') ";
        }

        $sqlIndustria = 
            "SELECT 
                recaudo.id_industria, 
                recaudo.fecha, 
                recaudo.vigencia, 
                recaudo.tercero AS documento_tercero, 
                recaudo.valortotal, 
                CONCAT('liquidacion ICA año ', recaudo.ageliquidado) AS concepto,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero
            FROM
                tesoindustria AS recaudo
            INNER JOIN 
                terceros tercero ON recaudo.tercero = tercero.cedulanit
            WHERE 
                recaudo.estado = 'S' AND
                (SELECT COUNT(caja.id_recaudo) FROM tesoreciboscaja AS caja WHERE caja.estado = 'S' AND caja.id_recaudo = recaudo.id_industria AND caja.tipo = 2) = 0
                $filtroBusqueda
            ORDER BY
                recaudo.id_industria DESC
            $limit";
        $rowIndustria = $this->select_all($sqlIndustria);


        $sqlTotal = "
            SELECT 
                COUNT(*) AS total
            FROM
                tesoindustria AS recaudo
            INNER JOIN 
                terceros tercero ON recaudo.tercero = tercero.cedulanit
            WHERE 
                recaudo.estado = 'S'
                $filtroBusqueda
            $limit
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPaginas = intval($totalRegistros > 0 && (int) $limitePagina != 0 ? ceil($totalRegistros / (int) $limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }
        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
        return [
            "data" => $rowIndustria,
            "start_page" => $paginaInicial,
            "limit_page" => $limitePaginas,
            "total_pages" => $totalPaginas
        ]; 
    }

    public function getDetalleLiquidacionById(int $id)
    {
        $sqlIndustriaDet = "
            SELECT 
                det.*
            FROM
                tesoindustria_det AS det
            WHERE
                det.id_industria = $id
            ORDER BY
                det.id_industria ASC
        ";
        $rowIndustriaDet = $this->select_all($sqlIndustriaDet);
        return $rowIndustriaDet;
    }

    /**
     * Reverses the ICA settlement and writes its reversal voucher (type 2003)
     * through VoucherStore for $usuario; a refused voucher rolls the
     * reversal back.
     *
     * @return array{status: bool, msg: string}
     */
    public function insertReversionIndustria(array $cabecera, string $usuario)
    {
        //upadte tabla original
        //nuevo registro en comprobante_cab y comprobante_det

        try {
            $this->beginTransaction();

            $this->liquidacionId = $cabecera['consecutivo_liquidacion'];
            $this->conceptoReversion = $cabecera["concepto_reversion"];
            $this->fechaReversion = $cabecera["fecha_reversion"];
            $this->estado = "R";
            $this->yearLiquidacion = (int) date("Y", strtotime($cabecera["fecha_liquidacion"]));
            $this->yearReversion = (int) date("Y", strtotime($cabecera["fecha_reversion"]));
            $this->cuentaDeficit = HelperContabilidad::getCuentaDeficit();

            if(($this->yearLiquidacion == $this->yearReversion) || ($this->cuentaDeficit != '')){
                $sqlUpdateTesoIndustria = "UPDATE tesoindustria SET fecha_reversion = ?, concepto_reversion = ?, estado = ? WHERE id_industria = $this->liquidacionId";
                $this->update($sqlUpdateTesoIndustria, [
                    $this->fechaReversion,
                    $this->conceptoReversion,
                    $this->estado
                ]);

                $sqlComprobanteDetActual = "SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito, vigencia FROM comprobante_det WHERE tipo_comp = $this->tipoComprobante AND numerotipo = $this->liquidacionId";
                $rowComprobanteDetActual = $this->select_all($sqlComprobanteDetActual);

                $lineas = [];

                foreach ($rowComprobanteDetActual as $comprobante) {
                    $debito  = $comprobante['valcredito'] > 0 ? $comprobante['valcredito'] : 0;
                    $credito = $comprobante['valdebito']  > 0 ? $comprobante['valdebito']  : 0;
                    $cuenta = $comprobante['cuenta'];

                    if (($comprobante['valcredito'] > 0) && ($this->yearLiquidacion < $this->yearReversion)) {
                        $primerDigito = substr(trim($cuenta), 0, 1);
                        if ($primerDigito === '4' || $primerDigito === '5' || $primerDigito === '2') {
                            $cuenta = $this->cuentaDeficit;
                        }
                    }

                    $lineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                        (string) $cuenta,
                        (string) $comprobante['tercero'],
                        (string) $comprobante['centrocosto'],
                        "reversion {$comprobante['detalle']}",
                        (float) $debito,
                        (float) $credito
                    );
                }

                // The reversal voucher (type 2003) is written through the store before the document commits.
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
            }else{
                return ["status" => false, "msg" => "Se debe parametrizar la cuenta DEFICIT para reversar otras vigencias"];
            } 


        } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
            $this->rollBack();
            return ["status" => false, "msg" => "No se reversó la liquidación: " . $e->getMessage()];
        } catch (Exception) {
            $this->rollBack();
            //return array("status" => false, "msg" => $e->getMessage());
            return ["status" => false, "msg" => "Error al guardar reversar liquidación ICA"];
        }
    }
}
