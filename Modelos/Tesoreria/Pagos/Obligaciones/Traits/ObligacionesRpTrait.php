<?php
trait ObligacionesRpTrait
{
    public function selectRps($intPaginas, $intPaginaNow, $strBuscar, $filtros = []){
        $limit = "";
        $intInicio = ($intPaginaNow - 1) * $intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $filtros["consvigencia"] = $filtros["consvigencia"] != "" && $filtros["consvigencia"] > 0 ? "AND DC.consvigencia = {$filtros['consvigencia']}" : "";
        $filtros["cdp"] = $filtros["cdp"] != "" && $filtros["cdp"] > 0 ? "AND RP.idcdp = {$filtros['cdp']}" : "";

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

        $totalPages = $intPaginas > 0 ? intval($totalRecords > 0 ? ceil($totalRecords / $intPaginas) : 0) : 1;
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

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
            "total_records" => $totalRecords,
        ];
    }

    public function selectRp($rp, int $excluirOrdenId = 0){
        $sql = "SELECT
            rp.consvigencia as rp,
            rp.detalle as objeto,
            cdp.consvigencia AS cdp,
            rp.valor,
            rp.tercero,
            rp.saldo,
            co.cesion_contrato
        FROM ccpetrp rp
        LEFT JOIN ccpetcdp cdp ON rp.idcdp = cdp.consvigencia AND rp.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
        LEFT JOIN ccp_registro_contrato co ON co.contrato = rp.contrato
        WHERE rp.consvigencia = ?
        AND rp.vigencia = ?
        AND rp.tipo_mov = '201'
        AND rp.estado <> 'N'
        ORDER BY rp.vigencia, rp.consvigencia, cdp.objeto, rp.estado
        LIMIT 1";
        $this->data = $this->select($sql, [$rp, $this->vigencia]);

        if(empty($this->data)){
            return ["error" => "No se encontró el RP #{$rp} para la vigencia {$this->vigencia}."];
        }

        $this->data["destino_compra"] = $this->selectDestinoCompra();
        if(empty($this->data["destino_compra"])){
            return ["error" => "El RP #{$rp} no tiene radicado destino de compra activo."];
        }

        $tercero = $this->data["cesion_contrato"] != "" ? $this->data["cesion_contrato"] : $this->data["tercero"];
        $arrTercero = getTercero($tercero);
        $detalle = $this->selectRpDetalle($excluirOrdenId);

        $medioPagoRaw = strtoupper(trim((string) ($detalle[0]["medio_pago"] ?? "")));
        $medioPago = "";
        if($medioPagoRaw === "CSF" || $medioPagoRaw === "1"){
            $medioPago = "1";
        }elseif($medioPagoRaw === "SSF" || $medioPagoRaw === "2"){
            $medioPago = "2";
        }

        return [
            "fecha" => HelperVarios::setFecha(["formato" => "Y-m-d"]),
            "rp" => $this->data["rp"],
            "cdp" => $this->data["cdp"],
            "medio_pago" => $medioPago,
            "objeto" => $this->data["objeto"],
            "objeto_orden" => $this->data["objeto"],
            "detalle" => $detalle,
            "pagos_anteriores" => $this->selectPagosAnteriores($excluirOrdenId),
            "valor_rp" => $this->data["valor"],
            "saldo_rp" => $this->data["saldo"],
            "iva" => "",
            "iva_descontable" => "1",
            "iva_cuenta_descontable" => "",
            "pagos_vigencia" => 0,
            "iva_formato" => "",
            "pagos_vigencia_formato" => "$0",
            "destino_compra" => $this->data["destino_compra"],
            "tercero" => [
                "cedulanit" => $tercero,
                "nombre" => $arrTercero["nombre"],
                "regimen" => $arrTercero["regimen"]
            ],
        ];
    }

    private function selectDestinoCompraPorRp($rp, string $vigencia = ""){
        $vig = $vigencia !== "" ? $vigencia : $this->vigencia;
        $sql = "SELECT id
        FROM ccpetdc
        WHERE vigencia = ? AND consvigencia = ? AND estado = 'S'
        LIMIT 1";
        return $this->select($sql, [$vig, $rp])["id"] ?? "";
    }

    private function selectDestinoCompra(){
        return $this->selectDestinoCompraPorRp($this->data["rp"], $this->vigencia);
    }

    private function selectRpDetalle(int $excluirOrdenId = 0){
        $this->selectPagosAnteriores($excluirOrdenId);

        $cuentasDestino = HelperContabilidad::getCuentasDestino([
            "vigencia" => $this->vigencia,
            "destino" => $this->data["destino_compra"]
        ]);

        $sql = "SELECT *
        FROM ccpetrp_detalle
        WHERE consvigencia = ?
            AND vigencia = ?
            AND tipo_mov = '201'
            AND valor > 0";

        $request = $this->select_all($sql, [$this->data["rp"], $this->vigencia]);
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
                "rp" => $this->data["rp"],
                "vigencia" => $r["vigencia"],
                "cuenta" => $r["cuenta"],
                "fuente" => $r["fuente"],
                "indicador" => $r["indicador"],
                "bpim" => $r["bpim"],
                "vigencia_gasto" => $r["codigo_vigenciag"],
                "dependencia" => $r["seccion_presupuestal"],
                "tipo_gasto" => $r["tipo_gasto"],
                "detalle_sectorial" => $r["detalle_sectorial"],
                "meta" => $r["meta"],
                "medio_pago" => $r["medio_pago"],
                "producto_servicio" => $r["productoservicio"],
                "divipola" => $r["divipola"]
            ]);

            $pagoAnterior = $this->pagosAnteriores[$llaveDestino] ?? 0;
            $saldo = round(floatval($saldo) - floatval($pagoAnterior), 2);

            $cuentaDestino = $cuentasDestino[$llaveDestino] ?? [[
                "cuenta_debito" => "",
                "cuenta_credito" => "",
                "contabiliza" => 1,
                "tiene_add" => "",
                "id" => "",
            ]];

            $rubro["errores"] = [
                "debito" => [],
                "credito" => [],
                "saldo" => [],
            ];

            $flagCuentas = count($cuentaDestino) === 1;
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

    public function selectRetenciones(){
        $sql = "SELECT * FROM tesoretenciones WHERE estado = 'S'";
        $request = $this->select_all($sql);
        $arrData = [];
        foreach ($request as $r) {
            $arrData[] = [
                "id" => $r["id"],
                "codigo" => $r["codigo"],
                "nombre" => $r["nombre"],
                "porcentaje" => $r["retencion"],
                "iva" => $r["iva"],
                "auto" => true,
            ];
        }
        return $arrData;
    }

    public function selectRetencion($id){
        $sql = "SELECT * FROM tesoretenciones WHERE id = ? AND estado = 'S'";
        $request = $this->select($sql, [$id]);
        if(!empty($request)){
            return [
                "id" => $request["id"],
                "codigo" => $request["codigo"],
                "nombre" => $request["nombre"],
                "porcentaje" => $request["retencion"],
                "iva" => $request["iva"]
            ];
        }
        return [];
    }

    public function selectNotificacionEmbargo(string $tercero){
        $sql = "SELECT * FROM teso_notificacion_embargo WHERE cedula = ? ORDER BY id DESC";
        return $this->select($sql, [$tercero]);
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
        return $this->select_all($sql, [$tercero]);
    }

    public function selectRetencionesDestino($idDestino, $base, $iva){
        $redondeoMiles = strtoupper((string) (configBasica()["redondeo_miles"] ?? "")) === "S";
        $sql = "SELECT idretencion, porcentaje FROM ccpetdc_retenciones WHERE iddestino = ?";
        $request = $this->select_all($sql, [$idDestino]);
        $arrData = [];

        foreach ($request as $r) {
            $ret = $this->selectRetencion($r["idretencion"]);
            if(empty($ret)){
                continue;
            }
            $aplicaIva = (string) ($ret["iva"] ?? "0") === "1";
            $baseCalculo = $aplicaIva ? floatval($iva) : floatval($base);
            $valor = round(($baseCalculo * floatval($r["porcentaje"])) / 100);
            $valor = $redondeoMiles ? round($valor, -3) : round($valor, 0);

            $arrData[] = [
                "id" => $r["idretencion"],
                "codigo" => $ret["codigo"],
                "nombre" => $ret["codigo"] . " - " . $ret["nombre"],
                "porcentaje" => floatval($r["porcentaje"]),
                "iva" => (string) ($ret["iva"] ?? "0"),
                "valor" => $valor,
                "valor_formato" => formatNum($valor, 2),
                "base" => $baseCalculo,
                "base_formato" => formatNum($baseCalculo, 2),
                "manual" => $baseCalculo,
                "auto" => true,
            ];
        }
        return $arrData;
    }

    public function selectPagosAnteriores(int $excluirOrdenId = 0, string $vigencia = ""){
        $this->pagosAnteriores = [];
        $rp = $this->data["rp"];
        $vigencia = $vigencia !== "" ? $vigencia : $this->vigencia;

        $sql = "SELECT
            id_orden,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,
            id_rp,
            tercero,
            base,
            anticipo
        FROM tesoordenpago
        WHERE estado <> 'N'
          AND estado <> 'R'
          AND vigencia = ?
          AND id_rp = ?
          AND tipo_mov = '201'";
        $params = [$vigencia, $rp];

        if($excluirOrdenId > 0){
            $sql .= " AND id_orden <> ?";
            $params[] = $excluirOrdenId;
        }

        $request = $this->select_all($sql, $params);
        $arrData = [];

        foreach ($request as $r) {
            $arrTercero = getTercero($r["tercero"]);

            if($excluirOrdenId > 0){
                $bases = $this->select(
                    "SELECT COALESCE(SUM(valor),0) AS total FROM tesoordenpago_bases WHERE id_ordenbase = ? AND id_orden <> ?",
                    [$r["id_orden"], $excluirOrdenId]
                )["total"];
            }else{
                $bases = $this->select(
                    "SELECT COALESCE(SUM(valor),0) AS total FROM tesoordenpago_bases WHERE id_ordenbase = ?",
                    [$r["id_orden"]]
                )["total"];
            }

            $pagos = $this->select_all(
                "SELECT cuentap as cuenta, seccion_presupuestal, fuente, productoservicio,
                        indicador_producto, medio_pago, codigo_vigenciag, bpim, meta, valor
                 FROM tesoordenpago_det
                 WHERE id_orden = ? AND tipo_mov = '201'",
                [$r["id_orden"]]
            );
            $totalPagos = 0;

            foreach($pagos as $p){
                $detSec = ($p["detalle_sectorial"] ?? "") == "" ? 0 : $p["detalle_sectorial"];
                $llave = $p["cuenta"].
                    $p["fuente"].
                    $p["productoservicio"].
                    $p["indicador_producto"].
                    $p["codigo_vigenciag"].
                    $p["medio_pago"].
                    $p["seccion_presupuestal"].
                    $p["bpim"].
                    $detSec;

                $this->pagosAnteriores[$llave] = ($this->pagosAnteriores[$llave] ?? 0) + $p["valor"];
                $totalPagos += $p["valor"];
            }

            $valor = floatval($totalPagos) - floatval($bases);
            $arrData[] = [
                "id" => $r["id_orden"],
                "fecha" => $r["fecha"],
                "rp" => $r["id_rp"],
                "tercero" => $r["tercero"],
                "tercero_nombre" => $arrTercero["nombre"],
                "anticipo" => $r["anticipo"] == "S",
                "valor" => $valor,
                "valor_formato" => formatNum($valor, 2),
                "valor_maximo" => $valor,
                "errores" => [],
                "pagos" => false
            ];
        }
        return $arrData;
    }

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
            $errores[] = "El monto no puede superar el total de " . formatNum($valorMaximo, 2) . ".";
        }

        return $errores;
    }

    public function validarPagosAnteriores(array $pagosAnteriores, ?array $pagosAnterioresDb = null, bool $esAnticipo = false, int $excluirOrdenId = 0): array{
        if($pagosAnterioresDb === null){
            $pagosAnterioresDb = $this->selectPagosAnteriores($excluirOrdenId);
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
}
