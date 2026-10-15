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

    function __construct()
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
            $filtroBusqueda = " AND (recaudo.id_industria = '%$campoBusqueda%') ";
        }

        $sqlIndustria = "
            SELECT 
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
                recaudo.estado = 'S'
                $filtroBusqueda
            ORDER BY
                recaudo.id_industria DESC
            $limit
        ";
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
        $totalPaginas = intval($totalRegistros > 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }
        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
        return array(
            "data" => $rowIndustria,
            "start_page" => $paginaInicial,
            "limit_page" => $limitePaginas,
            "total_pages" => $totalPaginas
        ); 
    }

    public function getDetalleLiquidacionById(int $id)
    {
        $sqlIndustriaDet = "
            SELECT 
              *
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

    public function insertReversionIndustria(array $cabecera)
    {
        //upadte tabla original
        //nuevo registro en comprobante_cab y comprobante_det

        try {
            $this->beginTransaction();

            $this->liquidacionId = $cabecera['consecutivo_liquidacion'];
            $this->conceptoReversion = $cabecera["concepto_reversion"];
            $this->fechaReversion = $cabecera["fecha_reversion"];
            $this->estado = "R";
            $this->yearLiquidacion = date("Y", strtotime($cabecera["fecha_liquidacion"]));
            $this->yearReversion = date("Y", strtotime($cabecera["fecha_reversion"]));
            $this->cuentaDeficit = $this->cuentaDeficitReversion();

            if(($this->yearLiquidacion == $this->yearReversion) || ($this->cuentaDeficit != '')){
                $sqlUpdateTesoIndustria = "UPDATE tesoindustria SET fecha_reversion = ?, concepto_reversion = ?, estado = ? WHERE id_industria = $this->liquidacionId";
                $this->update($sqlUpdateTesoIndustria, [
                    $this->fechaReversion,
                    $this->conceptoReversion,
                    $this->estado
                ]);

                $sqlComprobanteCab = "INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,estado) VALUES (?,?,?,?,?,?,?,?)";
                $this->insert($sqlComprobanteCab, [
                    $this->liquidacionId,
                    $this->tipoComprobanteRev,
                    $this->fechaReversion,
                    replaceChar(strClean($this->conceptoReversion)),
                    0,
                    0,
                    0,
                    1
                ]);

                $sqlComprobanteDetActual = "SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito, vigencia FROM comprobante_det WHERE tipo_comp = $this->tipoComprobante AND numerotipo = $this->liquidacionId";
                $rowComprobanteDetActual = $this->select_all($sqlComprobanteDetActual);
                $sqlComprobanteDet = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia) VALUES (?,?,?,?,?,?,?,?,?)";

                if (!empty($rowComprobanteDetActual)) {
                    $valores = [];
                    $params  = [];
                    if($this->yearLiquidacion == $this->yearReversion){
                        foreach ($rowComprobanteDetActual as $comprobante) {
                            $debito  = $comprobante['valcredito'] > 0 ? $comprobante['valcredito'] : 0;
                            $credito = $comprobante['valdebito']  > 0 ? $comprobante['valdebito']  : 0;
                            
                            $valores[] = "(?,?,?,?,?,?,?,?,?)";
                            $params[]  = "$this->tipoComprobanteRev $this->liquidacionId";
                            $params[]  = $comprobante['cuenta'];
                            $params[]  = $comprobante['tercero'];
                            $params[]  = $comprobante['centrocosto'];
                            $params[]  = "reversion {$comprobante['detalle']}";
                            $params[]  = $debito;
                            $params[]  = $credito;
                            $params[]  = 1;
                            $params[]  = $comprobante['vigencia'];
                        }
                    }else{
                        foreach ($rowComprobanteDetActual as $comprobante) {
                            $debito  = $comprobante['valcredito'] > 0 ? $comprobante['valcredito'] : 0;
                            $credito = $comprobante['valdebito']  > 0 ? $comprobante['valdebito']  : 0;
                            
                            $cuenta = $comprobante['cuenta'];
                            if ($comprobante['valcredito'] > 0) {
                                $primerDigito = substr(trim($cuenta), 0, 1);
                                if ($primerDigito === '4' || $primerDigito === '5' || $primerDigito === '2') {
                                    $cuenta = $this->cuentaDeficit;
                                }
                            }
                            
                            $valores[] = "(?,?,?,?,?,?,?,?,?)";
                            $params[]  = "$this->tipoComprobanteRev $this->liquidacionId";
                            $params[]  = $cuenta;
                            $params[]  = $comprobante['tercero'];
                            $params[]  = $comprobante['centrocosto'];
                            $params[]  = "reversion {$comprobante['detalle']}";
                            $params[]  = $debito;
                            $params[]  = $credito;
                            $params[]  = 1;
                            $params[]  = $comprobante['vigencia'];
                        }
                    }
                    
                    $sqlComprobanteDet = "INSERT INTO comprobante_det 
                        (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) 
                        VALUES " . implode(",", $valores);
                    
                    $this->insert($sqlComprobanteDet, $params);
                }

                HelperVarios::auditoria($this->liquidacionId, "reversar");

                $this->commit();
                return array("status" => true, "msg" => "Reversión realizada con exito");
            }else{
                return array("status" => false, "msg" => "Se debe parametrizar la cuenta DEFICIT REVERSION para Reversar otras vigencias");
            } 


        } catch (Exception $e) {
            $this->rollBack();
            return array("status" => false, "msg" => $e->getMessage());
        }
    }

    public function cuentaDeficitReversion()
    {
        $sqlCuentaDeficitReversio = "SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_DEFICIT_REVERSION'";
        $rowCuentaDeficitReversion = $this->select( $sqlCuentaDeficitReversio);
        $valorCuenta = $rowCuentaDeficitReversion['valor_inicial'] ?? '';
        
        return $valorCuenta;
    }
}
