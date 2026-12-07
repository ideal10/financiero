<?php
class ObligacionesModel extends Mysql
{
    private $data;
    private $rubro;
    private $pagosAnteriores;
    private $id;
    private $idOrden;
    private $comprobante;
    private $tipoComprobante;
    private $vigencia = "";

    function __construct(){
        $this->vigencia = date_format(date_create("now"),"Y");
        $this->rubro = new Rubros();
        $this->tipoComprobante = 11;
        parent::__construct();
    }

    public function setRp($rp){ $this->data["rp"] = $rp;}

    public function getPagosAnteriores(){
        return $this->pagosAnteriores;
    }

    /**
     * Consulta paginada (o completa si paginas = 0) de obligaciones para la vista buscar y exportaciones.
     * - buscar: coincidencia parcial en conceptorden, cedulanit o nombre del tercero.
     * - rp y tercero (cedulanit): coincidencia exacta.
     */
    public function selectDatos(array $filtros){
        $intPaginas = isset($filtros["paginas"]) ? intval($filtros["paginas"]) : 25;
        $intPaginaNow = isset($filtros["pagina"]) ? max(1, intval($filtros["pagina"])) : 1;
        $strFechaInicial = trim($filtros["fecha_inicial"] ?? "");
        $strFechaFinal = trim($filtros["fecha_final"] ?? "");
        $strRp = trim($filtros["rp"] ?? "");
        $strTercero = trim($filtros["tercero"] ?? "");
        $strBuscar = trim($filtros["buscar"] ?? "");
        $strEstado = trim($filtros["estado"] ?? "");

        $where = ["ts.tipo_mov = '201'"];
        $params = [];

        if($strFechaInicial !== "" && $strFechaFinal !== ""){
            $where[] = "ts.fecha BETWEEN ? AND ?";
            $params[] = $strFechaInicial;
            $params[] = $strFechaFinal;
        }else if($strFechaInicial !== ""){
            $where[] = "ts.fecha >= ?";
            $params[] = $strFechaInicial;
        }else if($strFechaFinal !== ""){
            $where[] = "ts.fecha <= ?";
            $params[] = $strFechaFinal;
        }

        if($strBuscar !== ""){
            $where[] = "(ts.conceptorden LIKE ? OR tr.cedulanit LIKE ? OR CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2, tr.razonsocial) LIKE ?)";
            $like = "%$strBuscar%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if($strRp !== ""){
            $where[] = "ts.id_rp = ?";
            $params[] = $strRp;
        }

        if($strTercero !== ""){
            $where[] = "tr.cedulanit = ?";
            $params[] = $strTercero;
        }

        if($strEstado !== ""){
            $where[] = "ts.estado = ?";
            $params[] = $strEstado;
        }

        $whereSql = implode(" AND ", $where);

        $limit = "";
        if($intPaginas > 0){
            $intInicio = ($intPaginaNow - 1) * $intPaginas;
            $limit = " LIMIT $intInicio, $intPaginas";
        }else{
            $intPaginaNow = 1;
        }

        $sql = "SELECT
            ts.id_orden,
            ts.vigencia,
            ts.id_rp,
            ts.id_comp,
            DATE_FORMAT(ts.fecha,'%d/%m/%Y') AS fecha,
            ts.tercero,
            ts.conceptorden,
            ts.valorrp,
            ts.saldo,
            ts.valorpagar,
            ts.cuentapagar,
            ts.estado,
            ts.base,
            ts.iva,
            ts.anticipo,
            ts.tipo_mov,
            ts.user,
            ts.medio_pago,
            CASE
                WHEN tr.razonsocial IS NULL OR TRIM(tr.razonsocial) = ''
                    THEN TRIM(CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2))
                ELSE TRIM(tr.razonsocial)
            END AS nombre
        FROM tesoordenpago ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE $whereSql
        ORDER BY ts.id_orden DESC $limit";

        $request = $this->select_all($sql, $params);

        $sqlTotal = "SELECT COUNT(*) AS total
        FROM tesoordenpago ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE $whereSql";

        $totalRecords = intval($this->select($sqlTotal, $params)["total"] ?? 0);

        if($intPaginas > 0){
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords / $intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
        }else{
            $totalPages = 1;
        }

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);

        return [
            "data" => $request,
            "start_page" => $startPage,
            "limit_page" => $limitPages,
            "total_pages" => $totalPages,
            "total_records" => $totalRecords
        ];
    }

    public function selectOrden(int $id){
        $sql = "SELECT * FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201'";
        return $this->select($sql, [$id]);
    }

    public function selectConsecutivos(): array{
        $sql = "SELECT id_orden AS id FROM tesoordenpago WHERE tipo_mov = '201' ORDER BY id_orden ASC";
        return $this->select_all($sql);
    }

    public function selectUltimoConsecutivo(): int{
        $sql = "SELECT COALESCE(MAX(id_orden), 0) AS ultimo FROM tesoordenpago WHERE tipo_mov = '201'";
        return intval($this->select($sql)["ultimo"] ?? 0);
    }

    /**
     * Recupera toda la información de una obligación con la misma estructura de objForm usada en crear.
     */
    public function selectObligacionCompleta(int $id): array{
        $orden = $this->selectOrden($id);
        if(empty($orden)){
            return [];
        }

        $rpInfo = $this->select(
            "SELECT detalle AS objeto, idcdp AS cdp
             FROM ccpetrp
             WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'
             LIMIT 1",
            [$orden["id_rp"], $orden["vigencia"]]
        );

        $comisionRow = $this->select(
            "SELECT COALESCE(comision, 'N') AS comision
             FROM tesoordenpago_comision
             WHERE orden_id = ?
             LIMIT 1",
            [$id]
        );

        $ivaDescRow = $this->select(
            "SELECT valor FROM tesoordenpagoivadescontable WHERE id_orden = ? LIMIT 1",
            [$id]
        );
        $ivaDescontable = !empty($ivaDescRow) ? "2" : "1";
        $ivaCuentaDescontable = "";
        if($ivaDescontable === "2"){
            $ivaCuentaRow = $this->select(
                "SELECT cuenta
                 FROM comprobante_det
                 WHERE numerotipo = ? AND tipo_comp = ? AND detalle LIKE 'Iva descontable%' AND valdebito > 0
                 LIMIT 1",
                [$id, $this->tipoComprobante]
            );
            $ivaCuentaDescontable = $ivaCuentaRow["cuenta"] ?? "";
        }

        $arrTercero = getTercero($orden["tercero"]);

        // Detalle presupuestal (Tab 1) y cuentas contables (Tab 4)
        $cuentasRows = $this->select_all(
            "SELECT cuenta_deb, cuenta_cred, rubro, fuente, productoservicio, indicador_producto, codigo_vigenciag, medio_pago, seccion_presupuestal, bpim
             FROM tesoordenpago_cuenta
             WHERE id_orden = ? AND tipo_mov = '201'",
            [$id]
        );
        $mapaCuentas = [];
        $mapaCuentasPorRubro = [];
        foreach($cuentasRows as $c){
            $llave = ($c["rubro"] ?? "").
                ($c["fuente"] ?? "").
                ($c["productoservicio"] ?? "").
                ($c["indicador_producto"] ?? "").
                ($c["codigo_vigenciag"] ?? "").
                ($c["medio_pago"] ?? "").
                ($c["seccion_presupuestal"] ?? "").
                ($c["bpim"] ?? "");
            $mapaCuentas[$llave] = $c;
            if(!isset($mapaCuentasPorRubro[$c["rubro"]])){
                $mapaCuentasPorRubro[$c["rubro"]] = $c;
            }
        }

        $detalleRows = $this->select_all(
            "SELECT * FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201'",
            [$id]
        );
        $detalle = [];
        foreach($detalleRows as $r){
            $r["cuenta"] = $r["cuentap"];
            $r["codigo_vigencia"] = $r["codigo_vigenciag"];
            $r["vigencia_gasto"] = $r["codigo_vigenciag"];
            $r["dependencia"] = $r["seccion_presupuestal"];
            $r["indicador"] = $r["indicador_producto"];
            $r["detalle_sectorial"] = ($r["detalle_sectorial"] ?? "") == "" ? 0 : $r["detalle_sectorial"];

            $rubro = $this->rubro->getRubro($r);

            $llave = ($r["cuentap"] ?? "").
                ($r["fuente"] ?? "").
                ($r["productoservicio"] ?? "").
                ($r["indicador_producto"] ?? "").
                ($r["codigo_vigenciag"] ?? "").
                ($r["medio_pago"] ?? "").
                ($r["seccion_presupuestal"] ?? "").
                ($r["bpim"] ?? "");

            $cuentaRow = $mapaCuentas[$llave] ?? ($mapaCuentasPorRubro[$r["cuentap"]] ?? []);
            $cuentaDeb = $cuentaRow["cuenta_deb"] ?? "";
            $cuentaCred = $cuentaRow["cuenta_cred"] ?? "";

            $rubro["cuenta_destino"] = [
                "cuentas" => [[
                    "cuenta_debito" => $cuentaDeb,
                    "cuenta_credito" => $cuentaCred,
                ]],
                "debito_seleccionada" => $cuentaDeb,
                "credito_seleccionada" => $cuentaCred,
            ];
            $rubro["saldo"] = floatval($r["valor"]);
            $rubro["saldo_formato"] = formatNum($r["valor"], 2);
            $rubro["saldo_actual"] = floatval($r["valor"]);
            $rubro["saldo_actual_formato"] = formatNum($r["valor"], 2);
            $rubro["errores"] = ["debito" => [], "credito" => [], "saldo" => []];

            $detalle[] = $rubro;
        }

        // Retenciones / descuentos (Tab 2)
        $retRows = $this->select_all(
            "SELECT
                r.id_retencion AS id,
                ret.codigo,
                ret.nombre,
                COALESCE(ret.iva, '0') AS iva,
                r.porcentaje,
                r.base,
                r.valor,
                COALESCE(ma.automatico, 0) AS automatico
             FROM tesoordenpago_retenciones r
             LEFT JOIN tesoretenciones ret ON ret.id = r.id_retencion
             LEFT JOIN tesoordenpago_retenciones_manual_automatico ma
                ON ma.id_orden = r.id_orden AND ma.id_retencion = r.id_retencion
             WHERE r.id_orden = ?",
            [$id]
        );
        $descuentos = [];
        foreach($retRows as $ret){
            $valorRet = floatval($ret["valor"]);
            $baseRet = floatval($ret["base"]);
            $descuentos[] = [
                "id" => $ret["id"],
                "codigo" => $ret["codigo"] ?? "",
                "nombre" => trim(($ret["codigo"] ?? "")." - ".($ret["nombre"] ?? "")),
                "porcentaje" => floatval($ret["porcentaje"]),
                "iva" => (string) ($ret["iva"] ?? "0"),
                "valor" => $valorRet,
                "valor_formato" => formatNum($valorRet, 2),
                "base" => $baseRet,
                "base_formato" => formatNum($baseRet, 2),
                "auto" => intval($ret["automatico"]) === 1,
                "errores" => [],
            ];
        }

        // Pagos anteriores amortizados (Tab 3)
        $pagosRows = $this->select_all(
            "SELECT
                b.id_ordenbase AS id,
                b.valor,
                DATE_FORMAT(t.fecha,'%d/%m/%Y') AS fecha,
                t.id_rp AS rp,
                t.tercero,
                t.anticipo
             FROM tesoordenpago_bases b
             INNER JOIN tesoordenpago t ON t.id_orden = b.id_ordenbase AND t.tipo_mov = '201'
             WHERE b.id_orden = ?",
            [$id]
        );
        $pagosAnteriores = [];
        foreach($pagosRows as $p){
            $terceroPago = getTercero($p["tercero"]);
            $valorPago = floatval($p["valor"]);
            $pagosAnteriores[] = [
                "id" => $p["id"],
                "fecha" => $p["fecha"],
                "rp" => $p["rp"],
                "tercero" => $p["tercero"],
                "tercero_nombre" => $terceroPago["nombre"] ?? "",
                "anticipo" => ($p["anticipo"] ?? "") == "S",
                "valor" => $valorPago,
                "valor_formato" => formatNum($valorPago, 2),
                "valor_maximo" => $valorPago,
                "errores" => [],
                "pagos" => true,
            ];
        }

        $iva = floatval($orden["iva"]);

        return [
            "consecutivo" => $orden["id_orden"],
            "fecha" => $orden["fecha"],
            "vigencia" => $orden["vigencia"],
            "medio_pago" => (string) ($orden["medio_pago"] ?? ""),
            "anticipo" => ($orden["anticipo"] ?? "") == "S",
            "comision" => ($comisionRow["comision"] ?? "N") == "S",
            "estado" => $orden["estado"],
            "rp" => $orden["id_rp"],
            "cdp" => $rpInfo["cdp"] ?? "",
            "objeto" => $rpInfo["objeto"] ?? "",
            "objeto_orden" => $orden["conceptorden"] ?? "",
            "valor_rp" => floatval($orden["valorrp"]),
            "saldo_rp" => floatval($orden["saldo"]),
            "pagos_vigencia" => 0,
            "pagos_vigencia_formato" => "$0",
            "iva" => $iva,
            "iva_formato" => formatNum($iva, 2),
            "iva_descontable" => $ivaDescontable,
            "iva_cuenta_descontable" => $ivaCuentaDescontable,
            "base" => floatval($orden["base"]),
            "valor" => floatval($orden["valorpagar"]),
            "tercero" => [
                "cedulanit" => $orden["tercero"],
                "nombre" => $arrTercero["nombre"] ?? "",
                "regimen" => $arrTercero["regimen"] ?? "",
            ],
            "detalle" => $detalle,
            "descuentos" => $descuentos,
            "pagos_anteriores" => $pagosAnteriores,
        ];
    }

    public function anularOrden(int $id){
        $orden = $this->selectOrden($id);
        if(empty($orden)){
            return false;
        }

        $detalles = $this->select_all(
            "SELECT cuentap, fuente, productoservicio, indicador_producto, medio_pago, codigo_vigenciag, bpim, seccion_presupuestal, valor
             FROM tesoordenpago_det
             WHERE id_orden = ? AND tipo_mov = '201'",
            [$id]
        );

        $updated = $this->update(
            "UPDATE tesoordenpago SET estado = ? WHERE id_orden = ? AND tipo_mov = '201'",
            ["N", $id]
        );
        if(!$updated){
            return false;
        }

        $this->update("UPDATE tesoordenpago_det SET estado = ? WHERE id_orden = ? AND tipo_mov = '201'", ["N", $id]);
        $this->update("UPDATE tesoordenpago_cuenta SET estado = ? WHERE id_orden = ? AND tipo_mov = '201'", ["N", $id]);
        $this->update("UPDATE tesoordenpago_retenciones SET estado = ? WHERE id_orden = ?", ["N", $id]);
        $this->delete("DELETE FROM tesoordenpago_bases WHERE id_orden = ?", [$id]);

        $this->update("UPDATE comprobante_cab SET estado = ? WHERE numerotipo = ? AND tipo_comp = ?", [0, $id, $this->tipoComprobante]);
        $this->update("UPDATE comprobante_det SET estado = ? WHERE numerotipo = ? AND tipo_comp = ?", [0, $id, $this->tipoComprobante]);

        $totalRestaurar = 0.0;
        foreach($detalles as $det){
            $valorDet = floatval($det["valor"]);
            if($valorDet <= 0){
                continue;
            }
            $totalRestaurar += $valorDet;

            $existeExacto = $this->select(
                "SELECT COUNT(*) AS total
                 FROM ccpetrp_detalle
                 WHERE cuenta = ?
                   AND fuente = ?
                   AND productoservicio = ?
                   AND indicador_producto = ?
                   AND codigo_vigenciag = ?
                   AND seccion_presupuestal = ?
                   AND bpim = ?
                   AND medio_pago = ?
                   AND consvigencia = ?
                   AND vigencia = ?
                   AND tipo_mov = '201'",
                [
                    $det["cuentap"],
                    $det["fuente"],
                    $det["productoservicio"],
                    $det["indicador_producto"],
                    $det["codigo_vigenciag"],
                    $det["seccion_presupuestal"],
                    $det["bpim"],
                    $det["medio_pago"],
                    $orden["id_rp"],
                    $orden["vigencia"]
                ]
            );

            if(intval($existeExacto["total"] ?? 0) > 0){
                $this->update(
                    "UPDATE ccpetrp_detalle
                     SET saldo = LEAST(valor, saldo + ?)
                     WHERE cuenta = ?
                       AND fuente = ?
                       AND productoservicio = ?
                       AND indicador_producto = ?
                       AND codigo_vigenciag = ?
                       AND seccion_presupuestal = ?
                       AND bpim = ?
                       AND medio_pago = ?
                       AND consvigencia = ?
                       AND vigencia = ?
                       AND tipo_mov = '201'",
                    [
                        $valorDet,
                        $det["cuentap"],
                        $det["fuente"],
                        $det["productoservicio"],
                        $det["indicador_producto"],
                        $det["codigo_vigenciag"],
                        $det["seccion_presupuestal"],
                        $det["bpim"],
                        $det["medio_pago"],
                        $orden["id_rp"],
                        $orden["vigencia"]
                    ]
                );
            }else{
                $this->update(
                    "UPDATE ccpetrp_detalle
                     SET saldo = LEAST(valor, saldo + ?)
                     WHERE cuenta = ?
                       AND consvigencia = ?
                       AND vigencia = ?
                       AND tipo_mov = '201'",
                    [$valorDet, $det["cuentap"], $orden["id_rp"], $orden["vigencia"]]
                );
            }
        }

        if($totalRestaurar <= 0){
            $totalRestaurar = floatval($orden["valorpagar"]) + floatval($orden["valorretenciones"]);
        }

        if($totalRestaurar > 0){
            $this->update(
                "UPDATE ccpetrp
                 SET saldo = LEAST(valor, saldo + ?)
                 WHERE consvigencia = ?
                   AND vigencia = ?
                   AND tipo_mov = '201'",
                [$totalRestaurar, $orden["id_rp"], $orden["vigencia"]]
            );
        }

        return true;
    }

    public function selectRps($intPaginas,$intPaginaNow,$strBuscar,$filtros=[]){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $filtros["consvigencia"] = $filtros["consvigencia"] != "" && $filtros["consvigencia"] > 0 ? "AND DC.consvigencia = {$filtros['consvigencia']}" : "";
        $filtros["cdp"] = $filtros["cdp"] != ""  && $filtros["cdp"] > 0 ? "AND RP.idcdp = {$filtros['cdp']}" : "";

        $condicionSaldoDisponible = "(
            RP.valor
            - COALESCE((
                SELECT SUM(td.valor)
                FROM tesoordenpago t
                INNER JOIN tesoordenpago_det td ON td.id_orden = t.id_orden AND td.tipo_mov = '201'
                WHERE t.id_rp = RP.consvigencia
                  AND t.vigencia = RP.vigencia
                  AND t.tipo_mov = '201'
                  AND t.estado NOT IN ('N', 'R')
            ), 0)
            - COALESCE((
                SELECT SUM(rp_rev.valor)
                FROM ccpetrp rp_rev
                WHERE rp_rev.consvigencia = RP.consvigencia
                  AND rp_rev.vigencia = RP.vigencia
                  AND rp_rev.tipo_mov IN ('401', '402')
                  AND rp_rev.estado <> 'N'
            ), 0)
            - COALESCE((
                SELECT SUM(hnp.valor)
                FROM hum_nom_cdp_rp hnr
                INNER JOIN humnom_presupuestal hnp ON hnr.nomina = hnp.id_nom
                WHERE hnr.rp = RP.consvigencia
                  AND hnr.vigencia = RP.vigencia
                  AND hnr.estado NOT IN ('N', 'R')
            ), 0)
        ) > 0";

        $sql = "SELECT 
            DC.vigencia, 
            DC.consvigencia as rp, 
            DC.tercero, 
            RP.detalle, 
            RP.idcdp as cdp, 
            RP.valor, 
            CONCAT(
                tr.nombre1, ' ',
                tr.nombre2, ' ',
                tr.apellido1, ' ',
                tr.apellido2,
                tr.razonsocial
            ) as nombre,
            tr.cedulanit,
            co.cesion_contrato  
        FROM  
            ccpetdc AS DC
        INNER JOIN 
            ccpetrp AS RP ON DC.vigencia = RP.vigencia AND DC.consvigencia = RP.consvigencia
        LEFT JOIN ccp_registro_contrato co 
            ON co.contrato = RP.contrato
        INNER JOIN terceros tr 
            ON RP.tercero = tr.cedulanit 
        WHERE 
            DC.vigencia = '$this->vigencia' 
            AND RP.tipo_mov = '201'
            AND RP.estado <> 'N'
            AND $condicionSaldoDisponible
            AND (CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%'
            OR RP.detalle LIKE '%$strBuscar%')
            {$filtros["consvigencia"]} {$filtros["cdp"]}
        GROUP BY 
            DC.vigencia, DC.consvigencia
        ORDER BY 
            DC.consvigencia DESC $limit";

        $sqlTotal = "SELECT 
            count(*) as total
        FROM  
            ccpetdc AS DC
        INNER JOIN 
            ccpetrp AS RP ON DC.vigencia = RP.vigencia AND DC.consvigencia = RP.consvigencia
        LEFT JOIN ccp_registro_contrato co 
            ON co.contrato = RP.contrato
        INNER JOIN terceros tr 
            ON RP.tercero = tr.cedulanit 
        WHERE 
            DC.vigencia = '$this->vigencia' 
            AND RP.tipo_mov = '201'
            AND RP.estado <> 'N'
            AND $condicionSaldoDisponible
            AND (CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%'
            OR RP.detalle LIKE '%$strBuscar%')
            {$filtros["consvigencia"]} {$filtros["cdp"]}
        GROUP BY 
            DC.vigencia, DC.consvigencia";

        $request = $this->select_all($sql);
        $totalRecords = count($this->select_all($sqlTotal));

        $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
        $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
        return $arrResponse;
    }

    public function selectRp($rp){
        $sql = "SELECT
            rp.consvigencia as rp,
            rp.detalle as objeto,
            cdp.consvigencia AS cdp,
            rp.valor,
            rp.tercero,
            rp.saldo,
            co.cesion_contrato
        FROM ccpetrp rp
        LEFT JOIN ccpetcdp cdp ON rp.idcdp = cdp.consvigencia AND rp.vigencia = cdp.vigencia
        LEFT JOIN ccp_registro_contrato co ON co.contrato = rp.contrato
        WHERE rp.consvigencia = ?
        AND rp.vigencia = ?
        AND rp.tipo_mov = '201'
        AND cdp.tipo_mov = '201'
        ORDER BY rp.vigencia, rp.consvigencia, cdp.objeto, rp.estado";
        $this->data = $this->select($sql,[$rp,$this->vigencia]);

        $tercero = $this->data["cesion_contrato"] != "" ? $this->data["cesion_contrato"] : $this->data["tercero"];
        $this->data["destino_compra"] = $this->selectDestinoCompra();
        
        $arrTercero = getTercero($tercero);

        $datos = [
            "fecha"=>HelperVarios::setFecha(["formato"=>"Y-m-d"]),
            "rp"=>$this->data["rp"],
            "cdp"=>$this->data["cdp"],
            "objeto"=>$this->data["objeto"],
            "objeto_orden"=>$this->data["objeto"],
            "detalle"=>$this->selectRpDetalle(),
            "pagos_anteriores"=>$this->selectPagosAnteriores(),
            "valor_rp"=>$this->data["valor"],
            "saldo_rp"=>$this->data["saldo"],
            "iva"=>"",
            "iva_cuenta_descontable"=>"",
            "pagos_vigencia"=>0,
            "iva_formato"=>"",
            "pagos_vigencia_formato"=>"$0",
            "destino_compra"=>$this->data["destino_compra"],
            "tercero"=>[
                "cedulanit"=>$tercero,
                "nombre"=>$arrTercero["nombre"],
                "regimen"=>$arrTercero["regimen"]
            ],
        ];
        return $datos;
    }

    private function selectDestinoCompra(){
        
        $sql = "SELECT 
            id 
        FROM 
            ccpetdc 
        WHERE vigencia = ? AND 
        consvigencia = ? AND 
        estado = 'S'";
        
        $data = [$this->vigencia,$this->data["rp"]];
        $destino = $this->select($sql,$data)["id"];
        return $destino;
    }

    private function selectRpDetalle(){
        $this->selectPagosAnteriores();

        $cuentasDestino = HelperContabilidad::getCuentasDestino([
            "vigencia"=>$this->vigencia,
            "destino"=>$this->data["destino_compra"]
        ]);

        $sql = "SELECT * 
        FROM 
            ccpetrp_detalle
        WHERE consvigencia = ?
            AND vigencia = ? 
            AND tipo_mov = '201' 
            AND valor > 0";

        $request = $this->select_all($sql,[$this->data["rp"],$this->vigencia]);
        $arrData = [];

        foreach ($request as $r) {
            $r["detalle_sectorial"] = $r["detalle_sectorial"] == "" ? 0 : $r["detalle_sectorial"];

            $llaveDestino = $r["cuenta"].
            $r["fuente"].
            $r["productoservicio"].
            $r["indicador_producto"].
            $r["codigo_vigenciag"].
            $r["medio_pago"].
            $r["seccion_presupuestal"].
            $r["bpim"].
            $r["detalle_sectorial"];


            $r["codigo_vigencia"] = $r["codigo_vigenciag"];
            $r["vigencia_gasto"] = $r["codigo_vigenciag"];
            $r["dependencia"] = $r["seccion_presupuestal"];
            $r["indicador"] = $r["indicador_producto"];
            $rubro = $this->rubro->getRubro($r);

            $saldo = HelperPresupuesto::getSaldoRp([
                "rp"=>$this->data["rp"],
                "vigencia"=>$r["vigencia"],
                "cuenta"=>$r["cuenta"],
                "fuente"=>$r["fuente"],
                "indicador"=>$r["indicador"],
                "bpim"=>$r["bpim"],
                "vigencia_gasto"=>$r["codigo_vigenciag"],
                "dependencia"=>$r["seccion_presupuestal"],
                "tipo_gasto"=>$r["tipo_gasto"],
                "detalle_sectorial"=>$r["detalle_sectorial"],
                "meta"=>$r["meta"],
                "medio_pago"=>$r["medio_pago"],
                "producto_servicio"=>$r["productoservicio"],
                "divipola"=>$r["divipola"]
            ]);
            
            $pagoAnterior = $this->pagosAnteriores[$llaveDestino] ?? 0;
            $saldo = round(floatval($saldo) - floatval($pagoAnterior), 2);

            if(isset($cuentasDestino[$llaveDestino])){
                $cuentaDestino = $cuentasDestino[$llaveDestino];
            }else{
                $cuentaDestino = [[
                    "cuenta_debito"=>"",
                    "cuenta_credito"=>"",
                    "contabiliza"=>1,
                    "tiene_add"=>"",
                    "id"=>"",
                ]];
            }

            $rubro["errores"] = [
                "debito" => [],
                "credito" => [],
                "saldo" => [],
            ];

            $totalCuentas = count($cuentaDestino);
            $flagCuentas = $totalCuentas === 1;

            $rubro["cuenta_destino"]["cuentas"] = $cuentaDestino;
            $rubro["cuenta_destino"]["debito_seleccionada"] = $flagCuentas ? $cuentaDestino[0]["cuenta_debito"] : "";
            $rubro["cuenta_destino"]["credito_seleccionada"] = $cuentaDestino[0]["cuenta_credito"] ?? "";

            $rubro["saldo"] = $saldo;
            $rubro["saldo_formato"] = formatNum($saldo, 2);
            $rubro["saldo_actual"] = $saldo;
            $rubro["saldo_actual_formato"] = formatNum($saldo, 2);

            $arrData[] = $rubro;
        }
        return $arrData;
    }

    /*************************************************************
     * CATÁLOGOS Y DATOS INICIALES
     *************************************************************/
    
    public function selectRetenciones(){
        $sql = "SELECT * FROM tesoretenciones WHERE estado = 'S'";
        $request = $this->select_all($sql);
        $arrData = [];
        foreach ($request as $r) {
            $arrData[] = [
                "id"=>$r["id"],
                "codigo"=>$r["codigo"],
                "nombre"=>$r["nombre"],
                "porcentaje"=>$r["retencion"],
                "iva"=>$r["iva"],
                "auto"=>true,
            ];
        }
        return $arrData;
    }

    public function selectRetencion($id){
        $sql = "SELECT * FROM tesoretenciones WHERE id = ? AND estado = 'S'";
        $request = $this->select($sql,[$id]);
        if(!empty($request)){
            return [
                "id"=>$request["id"],
                "codigo"=>$request["codigo"],
                "nombre"=>$request["nombre"],
                "porcentaje"=>$request["retencion"],
                "iva"=>$request["iva"]
            ];
        }
        return [];
    }

    public function selectNotificacionEmbargo(string $tercero){
        $sql = "SELECT * FROM teso_notificacion_embargo WHERE cedula = ? ORDER BY id DESC";
        return $this->select($sql,[$tercero]);
    }

    public function selectComisionesTercero(string $tercero){
        $sql = "SELECT ord.id_orden AS obligacion,
        DATE_FORMAT(ord.fecha,'%d/%m/%Y') AS fecha,
        ord.tercero,
        ord.conceptorden AS concepto,
        ord.valorpagar AS valor_obligacion
        FROM tesoordenpago ord
        INNER JOIN tesoordenpago_comision co ON co.orden_id = ord.id_orden
        WHERE co.comision = 'S' AND ord.tercero = ? AND ord.tipo_mov = '201' AND ord.estado != 'R'";
        return $this->select_all($sql,[$tercero]);
    }

    public function selectRetencionesDestino($idDestino, $base, $iva){
        $redondeoMiles = configBasica()["redondeo_miles"];
        $sql = "SELECT idretencion, porcentaje FROM ccpetdc_retenciones WHERE iddestino = ?";
        $request = $this->select_all($sql,[$idDestino]);
        $arrData = [];

        foreach ($request as $r) {
            $ret = $this->selectRetencion($r["idretencion"]);
            if(empty($ret)){
                continue;
            }
            $aplicaIva = (string) ($ret["iva"] ?? "0") === "1";
            $baseCalculo = $aplicaIva ? floatval($iva) : floatval($base);
            $valor = round(($baseCalculo * floatval($r["porcentaje"])) / 100);
            $valor = $redondeoMiles ? round($valor,-3) : round($valor,0);

            $arrData[] = [
                "id"=>$r["idretencion"],
                "codigo"=>$ret["codigo"],
                "nombre"=>$ret["codigo"]." - ".$ret["nombre"],
                "porcentaje"=>floatval($r["porcentaje"]),
                "iva"=>(string) ($ret["iva"] ?? "0"),
                "valor"=>$valor,
                "valor_formato"=>formatNum($valor,2),
                "base"=>$baseCalculo,
                "base_formato"=>formatNum($baseCalculo,2),
                "manual"=>$baseCalculo,
                "auto"=>true,
            ];
        }
        return $arrData;
    }

    public function selectPagosAnteriores(){
        $rp = $this->data["rp"];
        $vigencia = $this->vigencia;

        $sql = "SELECT 
            id_orden, 
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha, 
            id_rp, 
            tercero, 
            base,
            anticipo
        FROM 
            tesoordenpago
        WHERE 
            estado <> 'N' AND 
            estado <> 'R' AND 
            vigencia = ? AND 
            id_rp = ? AND 
            tipo_mov = '201'";

        $request = $this->select_all($sql,[$vigencia,$rp]);
        $arrData = [];

        foreach ($request as $r) {
            $arrTercero = getTercero($r["tercero"]);

            $sqlBase = "SELECT COALESCE(SUM(valor),0) AS total 
            FROM tesoordenpago_bases 
            WHERE id_ordenbase = ?";

            $bases = $this->select($sqlBase,[$r["id_orden"]])["total"];

            $sqlPagos = "SELECT 
                cuentap as cuenta,
                seccion_presupuestal,
                fuente,
                productoservicio,
                indicador_producto,
                medio_pago,
                codigo_vigenciag,
                bpim,
                meta,
                valor
            FROM 
                tesoordenpago_det 
            WHERE 
                id_orden = ? AND 
                tipo_mov = '201'";
            $pagos = $this->select_all($sqlPagos,[$r["id_orden"]]);
            $totalPagos = 0;

            foreach($pagos as $p){
                $p["detalle_sectorial"] = $p["detalle_sectorial"] == "" ? 0 : $p["detalle_sectorial"];

                $llave = $p["cuenta"].
                $p["fuente"].
                $p["productoservicio"].
                $p["indicador_producto"].
                $p["codigo_vigenciag"].
                $p["medio_pago"].
                $p["seccion_presupuestal"].
                $p["bpim"].
                $p["detalle_sectorial"];

                if(isset($this->pagosAnteriores[$llave])){
                    $this->pagosAnteriores[$llave]+=$p["valor"];
                }else{
                    $this->pagosAnteriores[$llave] = $p["valor"];
                }

                $totalPagos+=$p["valor"];
            }

            $valor = floatval($totalPagos) - floatval($bases);
            $arrData[] = [
                "id"=>$r["id_orden"],
                "fecha"=>$r["fecha"],
                "rp"=>$r["id_rp"],
                "tercero"=>$r["tercero"],
                "tercero_nombre"=>$arrTercero["nombre"],
                "anticipo"=>$r["anticipo"] == "S",
                "valor"=>$valor,
                "valor_formato"=>formatNum($valor,2),
                "valor_maximo"=>$valor,
                "errores"=>[],
                "pagos"=>false
            ];
        }
        return $arrData;
    }

    /**
     * Valida el monto a amortizar de un pago anterior contra su saldo pendiente.
     *
     * @param mixed $valor Monto ingresado por el usuario.
     * @param float $valorMaximo Monto total pendiente permitido para amortizar.
     * @return array Lista de mensajes de error (vacía si es válido).
     */
    public function validarMontoPagoAnterior($valor, float $valorMaximo): array{
        $errores = [];
        $valorMaximo = round(floatval($valorMaximo), 2);

        if($valor === "" || $valor === null || !is_numeric($valor)){
            $errores[] = "El monto debe ser mayor a cero.";
            return $errores;
        }

        $valorNumerico = round(floatval($valor), 2);

        if($valorNumerico <= 0){
            $errores[] = "El monto debe ser mayor a cero.";
        }

        if($valorNumerico > $valorMaximo){
            $errores[] = "El monto no puede superar el total de ".formatNum($valorMaximo, 2).".";
        }

        return $errores;
    }

    /**
     * Valida los pagos anteriores seleccionados contra los saldos reales en base de datos.
     *
     * @param array $pagosAnteriores Listado recibido desde el formulario.
     * @param array|null $pagosAnterioresDb Listado consultado previamente desde BD (opcional).
     * @param bool $esAnticipo Indica si la obligación actual está marcada como anticipo.
     * @return array Resultado con bandera de validez, filas actualizadas con errores y errores generales.
     */
    public function validarPagosAnteriores(array $pagosAnteriores, ?array $pagosAnterioresDb = null, bool $esAnticipo = false): array{
        if($pagosAnterioresDb === null){
            $pagosAnterioresDb = $this->selectPagosAnteriores();
        }

        $mapaDb = [];
        foreach($pagosAnterioresDb as $pagoDb){
            $mapaDb[$pagoDb["id"]] = [
                "valor" => floatval($pagoDb["valor"]),
                "anticipo" => !empty($pagoDb["anticipo"])
            ];
        }

        $valido = true;
        $erroresGenerales = [];

        foreach($pagosAnteriores as &$p){
            $p["errores"] = [];
            $idOrden = $p["id"] ?? null;

            if($idOrden !== null && isset($mapaDb[$idOrden])){
                $p["valor_maximo"] = $mapaDb[$idOrden]["valor"];
                $p["anticipo"] = $mapaDb[$idOrden]["anticipo"];
            }

            if(empty($p["pagos"])){
                continue;
            }

            if($idOrden === null || !isset($mapaDb[$idOrden])){
                $p["errores"][] = "El pago anterior seleccionado no es válido para este RP.";
                $valido = false;
                continue;
            }

            if($esAnticipo && !$mapaDb[$idOrden]["anticipo"]){
                $p["errores"][] = "Solo se pueden amortizar pagos anteriores marcados como anticipo.";
                $valido = false;
                continue;
            }

            $erroresItem = $this->validarMontoPagoAnterior($p["valor"] ?? null, $mapaDb[$idOrden]["valor"]);
            if(!empty($erroresItem)){
                $p["errores"] = $erroresItem;
                $valido = false;
            }
        }
        unset($p);

        if(!$valido){
            $erroresGenerales[] = "Algunos valores de pagos anteriores no son válidos.";
        }

        return [
            "valido" => $valido,
            "pagos_anteriores" => $pagosAnteriores,
            "errores_generales" => $erroresGenerales
        ];
    }

    public function insertDatos(array $data){
        
        $this->data = $data;
        $fecha = $data["fecha"];
        $objeto = $data["objeto_orden"];
        $vigencia = explode("-",$data["fecha"])[0];
        $tercero = $data["tercero"]["cedulanit"];

        $this->data["vigencia"] = $vigencia;

        if(!empty($data["pagos_anteriores"])){
            $validacionPagos = $this->validarPagosAnteriores($data["pagos_anteriores"], null, !empty($data["anticipo"]));
            if(!$validacionPagos["valido"]){
                throw new \InvalidArgumentException("Existen pagos anteriores con montos inválidos para amortizar.");
            }
        }

        $total = floatval($data["total_pago"]);
        $totalOrden = floatval($data["total_orden"] ?? $total);
        $usuario = $_SESSION["nickusu"];
        $cuentaPago = HelperContabilidad::getCuentaPagar();

        $this->idOrden  = searchConsec("tesoordenpago","id_orden");
        $iva = $data["iva"];

        if($data["iva_descontable"] == "2" && $data["iva"] != ""){
            
            $this->insert(
                "INSERT INTO tesoordenpagoivadescontable (id_orden, valor) VALUES(?,?)",
                [$this->idOrden,$iva]
            );
        }

        $sql = "UPDATE ccpetrp SET saldo = GREATEST(0, saldo - ?) WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'";
        $this->update($sql,[$totalOrden,$data["rp"],$vigencia]);

        $rp = $this->select("SELECT saldo FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",[$data["rp"],$vigencia]);
        if(!empty($rp) && $rp["saldo"] == 0){
            $this->update("UPDATE ccpetrp SET estado = 'S' WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",[$data["rp"],$vigencia]);
        }

        $this->comprobante = HelperContabilidad::setComprobanteCab([
            "consecutivo"=>$this->idOrden,
            "fecha"=>$fecha,
            "concepto"=>$objeto,
            "total"=>$total,
            "comprobante"=>$this->tipoComprobante,
            "con"=>$this
        ]);

        //Encabezado de la orden de pago
        $sql = "INSERT INTO tesoordenpago(
            id_comp,
            fecha,
            vigencia,
            id_rp,
            cc,
            tercero,
            conceptorden,
            valorrp,
            saldo,
            valorpagar,
            cuentapagar,
            valorretenciones,
            estado,
            base,
            iva,
            anticipo,
            user,
            tipo_mov,
            medio_pago
        ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

        $this->insert($sql,[
            $this->comprobante,
            $fecha,
            $vigencia,
            $data["rp"],
            "",
            $tercero,
            $data["objeto_orden"],
            $data["valor_rp"],
            $data["saldo_rp"],
            $total,
            $cuentaPago,
            $data["total_descuentos"],
            "S",
            $data["base"],
            $data["iva"],
            $data["anticipo"] ? "S" : "",
            $usuario,
            "201",
            $data["medio_pago"]
        ]);

        $this->insert(
            "INSERT INTO tesoordenpago_comision (orden_id,comision) VALUES(?,?)",
            [$this->idOrden,$data["comision"] ? "S" : "N"]
        );
        
        $this->insertDatosDet();
        $this->insertDescuentos();
        $this->insertPagosAnteriores();

        return $this->idOrden;
    }

    /**
     * Obtiene la cuenta contable débito registrada para una orden de pago anterior.
     *
     * @param int|string $idOrden Identificador de la orden anterior.
     * @param string $rubro Código de rubro para priorizar coincidencia (opcional).
     * @return string Código de cuenta contable débito o cadena vacía si no existe.
     */
    private function selectCuentaDebitoOrden($idOrden, string $rubro = ""): string{
        if($rubro !== ""){
            $sqlRubro = "SELECT cuenta_deb 
                         FROM tesoordenpago_cuenta 
                         WHERE id_orden = ? AND rubro = ? AND tipo_mov = '201' AND estado = 'S' AND cuenta_deb <> ''
                         LIMIT 1";
            $rowRubro = $this->select($sqlRubro, [$idOrden, $rubro]);
            if(!empty($rowRubro["cuenta_deb"])){
                return $rowRubro["cuenta_deb"];
            }
        }

        $sql = "SELECT cuenta_deb 
                FROM tesoordenpago_cuenta 
                WHERE id_orden = ? AND tipo_mov = '201' AND estado = 'S' AND cuenta_deb <> ''
                LIMIT 1";
        $row = $this->select($sql, [$idOrden]);
        return $row["cuenta_deb"] ?? "";
    }

    private function insertPagosAnteriores(){
        if(!empty($this->data["pagos_anteriores"])){
            $det = $this->data["detalle"][0];
            $cc = getCentroCosto($det["dependencia"]["codigo"])["id_cc"];
            $rubroCodigo = $det["cuenta"]["codigo"] ?? "";

            foreach($this->data["pagos_anteriores"] as $p){

                if(!$p["pagos"]){
                    continue;
                }

                $cuentaAmortizacion = $this->selectCuentaDebitoOrden($p["id"], $rubroCodigo);
                if($cuentaAmortizacion === ""){
                    throw new \RuntimeException("No se encontró la cuenta contable débito del pago anterior #{$p['id']}.");
                }

                $valor = floatval($p["valor"]);
                $sql = "INSERT INTO tesoordenpago_bases (id_orden,id_ordenbase,valor,vigencia) VALUES(?,?,?,?)";
                $this->insert($sql,[$this->idOrden,$p["id"],$valor,$this->vigencia]);

                $nombre = "Amortizacion ".$det["cuenta"]["nombre"];

                $this->insertLineaComprobante([
                    ["debito"=>"S","cuenta"=>$det["cuenta_destino"]["debito_seleccionada"]],
                    ["credito"=>"S","cuenta"=>$cuentaAmortizacion]
                ],$cc,$valor,$nombre);

            }
        }
    }

    private function insertDatosDet(){
        

        $detalle = $this->data["detalle"];
        $vigencia =  $this->data["vigencia"];
        $tercero = $this->data["tercero"]["cedulanit"];
        $detalle = $this->data["detalle"];
        $total = floatval($this->data["total_pago"]);
        $usuario = $_SESSION["nickusu"];

        $iva = $this->data["iva"];
        foreach ($detalle as $d) {
            $sql = "UPDATE ccpetrp_detalle 
            SET saldo = GREATEST(0, saldo - ?)
            WHERE 
                cuenta = ? AND 
                consvigencia = ? AND 
                vigencia = ? AND 
                tipo_mov = '201'";

            $this->update($sql,[
                $d["saldo"],
                $d["cuenta"]["codigo"],
                $this->data["rp"],
                $vigencia
            ]);

            $cuentaDestino = $d["cuenta_destino"];
            if(floatval($d["saldo"]) <= 0){
                continue;
            }

            $cc = getCentroCosto($d["dependencia"]["codigo"])["id_cc"];
            $valorDesc = 0;

            if($iva > 0){
                $valorDesc = round((floatval($d["saldo"]) / floatval($total)) * floatval($iva),2);
            }
            
            $descripcion = "Causacion ".$d["cuenta"]["nombre"];
            HelperContabilidad::setComprobanteDet([
                "conceptos"=>[
                    [
                        "debito"=>"S",
                        "cuenta"=>$cuentaDestino["debito_seleccionada"],
                    ],
                    [
                        "credito"=>"S",
                        "cuenta"=>$cuentaDestino["credito_seleccionada"],
                    ]
                ],
                "centro"=>$cc,
                "tercero"=>$tercero,
                "valor"=>$d["saldo"] - $valorDesc,
                "descripcion"=>$descripcion,
                "comprobante"=>$this->tipoComprobante,
                "consecutivo"=>$this->idOrden,
                "vigencia"=>$vigencia,
                "con"=>$this
            ]);

            if($valorDesc > 0){
                $nombre = "Iva descontable ".$d["nombre"];
                HelperContabilidad::setComprobanteDet([
                    "conceptos"=>[
                        [
                            "debito"=>"S",
                            "cuenta"=>$this->data["iva_cuenta_descontable"],
                        ],
                        [
                            "credito"=>"S",
                            "cuenta"=>$cuentaDestino["credito_seleccionada"],
                        ]
                    ],
                    "centro"=>$cc,
                    "tercero"=>$tercero,
                    "valor"=>$valorDesc,
                    "descripcion"=>$nombre,
                    "comprobante"=>$this->tipoComprobante,
                    "consecutivo"=>$this->idOrden,
                    "vigencia"=>$vigencia,
                    "con"=>$this
                ]);
            }

            $sql = "INSERT INTO tesoordenpago_cuenta(
                id_orden,
                cuenta_deb,
                cuenta_cred,
                rubro,
                fuente,
                productoservicio,
                indicador_producto,
                tipo_mov,
                usuario,
                estado,
                bpim,
                seccion_presupuestal,
                codigo_vigenciag,
                medio_pago
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            
            $this->insert($sql,[
                $this->idOrden,
                $cuentaDestino["debito_seleccionada"],
                $cuentaDestino["credito_seleccionada"],
                $d["cuenta"]["codigo"],
                $d["fuente"]["codigo"],
                $d["producto_servicio"]["codigo"],
                $d["indicador"]["codigo"],
                201,
                $usuario,
                "S",
                $d["bpim"]["codigo"],
                $d["dependencia"]["codigo"],
                $d["vigencia_gasto"]["codigo"],
                $d["medio_pago"]
            ]);

            $sql = "INSERT INTO tesoordenpago_det(
                id_orden,
                cuentap,
                cc,
                valor,
                estado,
                tipo_mov,
                vigencia,
                fuente,
                productoservicio,
                indicador_producto,
                medio_pago,
                codigo_vigenciag,
                bpim,
                seccion_presupuestal,
                divipola,
                chip,
                area,
                detalle_sectorial,
                meta
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

            $this->insert($sql,[
                $this->idOrden,
                $d["cuenta"]["codigo"],
                $cc,
                $d["saldo"],
                "S",
                "201",
                $vigencia,
                $d["fuente"]["codigo"],
                $d["producto_servicio"]["codigo"],
                $d["indicador"]["codigo"],
                $d["medio_pago"],
                $d["vigencia_gasto"]["codigo"],
                $d["bpim"]["codigo"],
                $d["dependencia"]["codigo"],
                $d["divipola"]["codigo"],
                1,
                1,
                $d["detalle_sectorial"]["codigo"],
                $d["meta"]["codigo"],
            ]);
        }
    }

    private function insertDescuentos(){

        $opcion = getTesoParametros()["conta_pago"];
        $causacion = $opcion == "2" ? "egreso" : "orden";
        $estadoPpto = $opcion == "2" ? "N" : "S";

        if($opcion == "1"){
            $this->contabilizarRetenciones();
        }

        foreach ($this->data["descuentos"] as $r) {  
            $sql = "INSERT INTO tesoordenpago_retenciones_manual_automatico (id_orden,id_retencion,automatico) VALUES(?,?,?)";
            $this->insert($sql,[$this->idOrden,$r["id"],$r["auto"]]);

            $sql = "INSERT INTO tesoordenpago_retenciones (id_retencion,id_orden,porcentaje,valor,estado,causacion,pasa_ppto,base)
            VALUES(?,?,?,?,?,?,?,?)";
            $this->insert($sql,[
                $r["id"],
                $this->idOrden,
                $r["porcentaje"],
                $r["valor"],
                "S",
                $causacion,
                $estadoPpto,
                $r["base"]
            ]);
        }
    }

    private function contabilizarRetenciones(){
        $detalle = $this->data["detalle"];
        $descuentos = $this->data["descuentos"];
        $valorTotal = floatval($this->data["total_orden"]);

        $rubros = array_values(array_filter($detalle, function($d){
            return floatval($d["saldo"]) > 0;
        }));

        if(empty($rubros) || empty($descuentos)){
            return;
        }

        $centrosCostos = array_values(array_unique(HelperContabilidad::getCentrosCostos()));
        $tieneMultiplesCentros = count($centrosCostos) > 1;

        if($tieneMultiplesCentros){
            //Varios centros de costo: cada retención se prorratea por rubro y se contabiliza con el centro de costo del rubro
            foreach ($rubros as $d) {
                $cc = getCentroCosto($d["dependencia"]["codigo"])["id_cc"];
                $contrapartidaBase = [
                    "cuenta"=>$d["cuenta_destino"]["credito_seleccionada"],
                    "descripcion"=>"Causacion ".$d["cuenta"]["nombre"]
                ];

                foreach ($descuentos as $desc) {
                    $arrRetenciones = HelperTesoreria::getRetencionDet($desc['id']);

                    foreach ($arrRetenciones as $ret) {
                        $valorPorcentaje = floatval($ret["porcentaje"]) / 100;
                        $valorDescuento = $valorTotal > 0
                            ? round((floatval($d["saldo"]) / $valorTotal) * $valorPorcentaje * floatval($desc["valor"]),0)
                            : 0;

                        $contrapartida = $contrapartidaBase;
                        $contrapartida["valor"] = $valorDescuento;

                        $this->contabilizarRetencionDet($ret,$desc,$cc,$valorDescuento,[$contrapartida]);
                    }
                }
            }
            return;
        }

        //Centro de costo único: la retención se contabiliza por su valor exacto (sin porcentajes por rubro).
        //La contrapartida débito se agrupa por cuenta crédito de los rubros. Si todos los rubros comparten la
        //misma cuenta, va el valor completo; si hay cuentas distintas, se reparte entre ellas para que cada
        //cuenta por pagar quede saldada, y la suma siempre es exactamente el valor de la retención.
        $cc = $centrosCostos[0];

        $cuentasCredito = [];
        foreach ($rubros as $d) {
            $cuenta = $d["cuenta_destino"]["credito_seleccionada"];
            if(!isset($cuentasCredito[$cuenta])){
                $cuentasCredito[$cuenta] = [
                    "cuenta"=>$cuenta,
                    "saldo"=>0,
                    "descripcion"=>"Causacion ".$d["cuenta"]["nombre"]
                ];
            }
            $cuentasCredito[$cuenta]["saldo"] += floatval($d["saldo"]);
        }
        $cuentasCredito = array_values($cuentasCredito);
        $totalSaldo = array_sum(array_column($cuentasCredito,"saldo"));
        $totalCuentas = count($cuentasCredito);

        foreach ($descuentos as $desc) {
            $arrRetenciones = HelperTesoreria::getRetencionDet($desc['id']);
            $valorDescuento = floatval($desc["valor"]);

            foreach ($arrRetenciones as $ret) {
                $contrapartidas = [];
                $acumulado = 0;

                foreach ($cuentasCredito as $i => $c) {
                    if($i == $totalCuentas - 1){
                        //La última cuenta toma el residuo para evitar diferencias por redondeo
                        $valor = $valorDescuento - $acumulado;
                    }else{
                        $valor = $totalSaldo > 0 ? round(($c["saldo"] / $totalSaldo) * $valorDescuento, 0) : 0;
                        $acumulado += $valor;
                    }

                    $contrapartidas[] = [
                        "cuenta"=>$c["cuenta"],
                        "valor"=>$valor,
                        "descripcion"=>$c["descripcion"]
                    ];
                }

                $this->contabilizarRetencionDet($ret,$desc,$cc,$valorDescuento,$contrapartidas);
            }
        }
    }

    /**
     * Registra los asientos de una retención (tesoretenciones_det).
     * $contrapartidas: débitos a las cuentas crédito de los rubros [["cuenta","valor","descripcion"], ...]
     */
    private function contabilizarRetencionDet(array $ret, array $desc, $cc, float $valorDescuento, array $contrapartidas){
        if($valorDescuento <= 0){
            return;
        }

        $modulo = 4;
        $nombre = "Descuento ".$desc["nombre"];
        $medioPago = $this->data["medio_pago"];

        $arrConceptoCausa = getConceptoDet($ret['conceptocausa'],$modulo,substr($ret["tipoconce"],0,2),$cc);
        $arrConceptoIngreso = getConceptoDet($ret['conceptoingreso'],$modulo,substr($ret["tipoconce"],-2),$cc);
        $cuentaIngreso = $arrConceptoIngreso[0]["cuenta"] ?? "";

        if($medioPago != "1"){
            //Concepto de causación
            $this->insertLineaComprobante($arrConceptoCausa,$cc,$valorDescuento,$nombre);

            //Concepto de ingreso + contrapartida a la cuenta crédito de los rubros
            $this->insertLineaComprobante([["credito"=>"S","cuenta"=>$cuentaIngreso]],$cc,$valorDescuento,$nombre);
            $this->insertContrapartidas($contrapartidas,$cc);

            //Concepto SGR
            $arrConceptoSgr = getConceptoDet($ret['conceptosgr'],$modulo,"SR",$cc);
            $this->insertLineaComprobante($arrConceptoSgr,$cc,$valorDescuento,$nombre);
            return;
        }

        //Concepto de ingreso + contrapartida a la cuenta crédito de los rubros
        $this->insertLineaComprobante([["credito"=>"S","cuenta"=>$cuentaIngreso]],$cc,$valorDescuento,$nombre);
        $this->insertContrapartidas($contrapartidas,$cc);

        //Concepto de causación (débito y crédito)
        $realizaCausacion = floatval($ret["terceros"]) != 1 || $ret["tipo"] == "C";
        $cuentaCausa = $arrConceptoCausa[0]["cuenta"] ?? "";
        if($ret["conceptocausa"] != "-1" && $realizaCausacion && $cuentaCausa != ""){
            $this->insertLineaComprobante([
                ["credito"=>"S","cuenta"=>$cuentaCausa],
                ["debito"=>"S","cuenta"=>$cuentaCausa]
            ],$cc,$valorDescuento,$nombre);
        }
    }

    private function insertContrapartidas(array $contrapartidas, $cc){
        foreach ($contrapartidas as $c) {
            $this->insertLineaComprobante(
                [["debito"=>"S","cuenta"=>$c["cuenta"]]],
                $cc,
                floatval($c["valor"]),
                $c["descripcion"]
            );
        }
    }

    private function insertLineaComprobante(array $conceptos, $cc, float $valor, string $descripcion){
        if(empty($conceptos) || $valor <= 0){
            return;
        }

        HelperContabilidad::setComprobanteDet([
            "conceptos"=>$conceptos,
            "centro"=>$cc,
            "tercero"=>$this->data["tercero"]["cedulanit"],
            "valor"=>$valor,
            "descripcion"=>$descripcion,
            "comprobante"=>$this->tipoComprobante,
            "consecutivo"=>$this->idOrden,
            "vigencia"=>$this->data["vigencia"],
            "con"=>$this
        ]);
    }
}
