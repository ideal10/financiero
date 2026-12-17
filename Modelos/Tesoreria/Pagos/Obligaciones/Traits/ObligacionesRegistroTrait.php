<?php
trait ObligacionesRegistroTrait
{
    /**
     * Saves the obligation and writes its type 11 voucher through
     * VoucherStore for $strUsuario; throws InvalidVoucherWrite, with the
     * message to show, when the voucher is refused.
     */
    public function insertDatos(array $data, string $strUsuario = ""){
        $this->data = $data;
        $fecha = $data["fecha"];
        $objeto = $data["objeto_orden"];
        $vigencia = explode("-", $data["fecha"])[0];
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
        $iva = $data["iva"];

        $sql = "UPDATE ccpetrp SET saldo = GREATEST(0, saldo - ?) WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'";
        $this->update($sql, [$totalOrden, $data["rp"], $vigencia]);

        $rp = $this->select("SELECT saldo FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'", [$data["rp"], $vigencia]);
        if(!empty($rp) && $rp["saldo"] == 0){
            $this->update("UPDATE ccpetrp SET estado = 'S' WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'", [$data["rp"], $vigencia]);
        }

        $sql = "INSERT INTO tesoordenpago(
            id_comp, fecha, vigencia, id_rp, cc, tercero, conceptorden,
            valorrp, saldo, valorpagar, cuentapagar, valorretenciones,
            estado, base, iva, anticipo, user, tipo_mov, medio_pago
        ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

        $this->idOrden = intval($this->insert($sql, [
            0,
            $fecha,
            $vigencia,
            $data["rp"],
            "",
            $tercero,
            $data["objeto_orden"],
            $data["valor_rp"],
            $data["saldo_rp"],
            $totalOrden,
            $cuentaPago,
            $data["total_descuentos"],
            "S",
            $data["base"],
            $data["iva"],
            $data["anticipo"] ? "S" : "",
            $usuario,
            "201",
            $data["medio_pago"]
        ]));

        if($this->idOrden <= 0){
            throw new \RuntimeException("No se pudo obtener el identificador de la obligación creada.");
        }

        HelperContabilidad::setComprobanteCab([
            "consecutivo" => $this->idOrden,
            "fecha" => $fecha,
            "concepto" => $objeto,
            "total" => $total,
            "comprobante" => $this->tipoComprobante,
            "con" => $this
        ]);

        $this->comprobante = 0;

        if($data["iva_descontable"] == "2" && $data["iva"] != ""){
            $this->insert(
                "INSERT INTO tesoordenpagoivadescontable (id_orden, valor) VALUES(?,?)",
                [$this->idOrden, $iva]
            );
        }

        $this->insert(
            "INSERT INTO tesoordenpago_comision (orden_id,comision) VALUES(?,?)",
            [$this->idOrden, $data["comision"] ? "S" : "N"]
        );

        $this->insertDatosDet();
        $this->insertDescuentos();
        $this->insertPagosAnteriores();
        $this->guardarComprobante($strUsuario);

        return $this->idOrden;
    }

    /**
     * Updates the active obligation and writes its type 11 voucher again
     * through VoucherStore for $strUsuario; throws InvalidVoucherWrite when
     * the voucher is refused.
     */
    public function updateDatos(int $id, array $data, string $strUsuario = ""){
        $ordenActual = $this->selectOrden($id);
        if(empty($ordenActual) || ($ordenActual["estado"] ?? "") !== "S"){
            throw new \RuntimeException("La obligación no existe o no está en estado activo.");
        }

        if($this->tieneEgresos($id)){
            throw new \RuntimeException("No es posible actualizar la obligación porque ya tiene egresos asociados.");
        }

        if(isset($data["rp"]) && strval($data["rp"]) !== strval($ordenActual["id_rp"])){
            throw new \InvalidArgumentException("No es posible cambiar el RP al editar una obligación.");
        }
        $data["rp"] = $ordenActual["id_rp"];

        $this->data = $data;
        $fecha = $data["fecha"];
        $objeto = $data["objeto_orden"];
        $vigencia = explode("-", $data["fecha"])[0];
        $tercero = $data["tercero"]["cedulanit"];

        $this->data["vigencia"] = $vigencia;
        $this->vigencia = $vigencia;

        if(!empty($data["pagos_anteriores"])){
            $validacionPagos = $this->validarPagosAnteriores($data["pagos_anteriores"], null, !empty($data["anticipo"]), $id);
            if(!$validacionPagos["valido"]){
                throw new \InvalidArgumentException("Existen pagos anteriores con montos inválidos para amortizar.");
            }
        }

        // 1. Restaurar saldo presupuestal del RP anterior antes de descontar el nuevo valor
        $detallesAnteriores = $this->select_all(
            "SELECT cuentap, fuente, productoservicio, indicador_producto, medio_pago, codigo_vigenciag, bpim, seccion_presupuestal, detalle_sectorial, meta, valor
             FROM tesoordenpago_det
             WHERE id_orden = ? AND tipo_mov = '201'",
            [$id]
        );
        $this->restaurarSaldoRpOrden($ordenActual, $detallesAnteriores);

        $total = floatval($data["total_pago"]);
        $totalOrden = floatval($data["total_orden"] ?? $total);
        $cuentaPago = HelperContabilidad::getCuentaPagar();
        $iva = $data["iva"];
        $this->idOrden = $id;

        // 2. Descontar nuevo saldo en ccpetrp
        $this->update(
            "UPDATE ccpetrp SET saldo = GREATEST(0, saldo - ?) WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",
            [$totalOrden, $data["rp"], $vigencia]
        );
        $rp = $this->select(
            "SELECT saldo FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",
            [$data["rp"], $vigencia]
        );
        if(!empty($rp) && $rp["saldo"] == 0){
            $this->update(
                "UPDATE ccpetrp SET estado = 'S' WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",
                [$data["rp"], $vigencia]
            );
        }

        // 3. Limpiar registros dependientes y asientos contables previos
        $this->delete("DELETE FROM tesoordenpagoivadescontable WHERE id_orden = ?", [$id]);
        $this->delete("DELETE FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201'", [$id]);
        $this->delete("DELETE FROM tesoordenpago_cuenta WHERE id_orden = ? AND tipo_mov = '201'", [$id]);
        $this->delete("DELETE FROM tesoordenpago_retenciones WHERE id_orden = ?", [$id]);
        $this->delete("DELETE FROM tesoordenpago_retenciones_manual_automatico WHERE id_orden = ?", [$id]);
        $this->delete("DELETE FROM tesoordenpago_bases WHERE id_orden = ?", [$id]);

        // 4. Abrir el comprobante: se reescribe si ya existe, se crea si no
        $compCab = $this->select(
            "SELECT id_comp FROM comprobante_cab WHERE numerotipo = ? AND tipo_comp = ? LIMIT 1",
            [$id, $this->tipoComprobante]
        );
        HelperContabilidad::setComprobanteCab([
            "consecutivo" => $this->idOrden,
            "fecha" => $fecha,
            "concepto" => $objeto,
            "total" => $total,
            "comprobante" => $this->tipoComprobante,
            "con" => $this,
            "reflejar" => !empty($compCab)
        ]);
        $this->comprobante = $compCab["id_comp"] ?? 0;

        // 5. Actualizar cabecera de la orden de pago y comisión
        $this->update(
            "UPDATE tesoordenpago SET
                id_comp = ?,
                fecha = ?,
                vigencia = ?,
                tercero = ?,
                conceptorden = ?,
                valorrp = ?,
                saldo = ?,
                valorpagar = ?,
                cuentapagar = ?,
                valorretenciones = ?,
                base = ?,
                iva = ?,
                anticipo = ?,
                medio_pago = ?
             WHERE id_orden = ? AND tipo_mov = '201'",
            [
                $this->comprobante,
                $fecha,
                $vigencia,
                $tercero,
                $data["objeto_orden"],
                $data["valor_rp"],
                $data["saldo_rp"],
                $totalOrden,
                $cuentaPago,
                $data["total_descuentos"],
                $data["base"],
                $data["iva"],
                !empty($data["anticipo"]) ? "S" : "",
                $data["medio_pago"],
                $id
            ]
        );

        $comisionVal = !empty($data["comision"]) ? "S" : "N";
        $comisionExiste = $this->select(
            "SELECT orden_id FROM tesoordenpago_comision WHERE orden_id = ? LIMIT 1",
            [$id]
        );
        if(!empty($comisionExiste)){
            $this->update(
                "UPDATE tesoordenpago_comision SET comision = ? WHERE orden_id = ?",
                [$comisionVal, $id]
            );
        }else{
            $this->insert(
                "INSERT INTO tesoordenpago_comision (orden_id,comision) VALUES(?,?)",
                [$id, $comisionVal]
            );
        }

        if(($data["iva_descontable"] ?? "1") == "2" && $data["iva"] != "" && floatval($data["iva"]) > 0){
            $this->insert(
                "INSERT INTO tesoordenpagoivadescontable (id_orden, valor) VALUES(?,?)",
                [$id, $iva]
            );
        }

        // 6. Reinsertar detalles, descuentos, pagos anteriores y asientos contables
        $this->insertDatosDet();
        $this->insertDescuentos();
        $this->insertPagosAnteriores();
        $this->guardarComprobante($strUsuario);

        return $this->idOrden;
    }

    /**
     * Writes the voucher opened for the obligation and keeps its header row
     * id in tesoordenpago.id_comp, as the legacy order screen does.
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    private function guardarComprobante(string $strUsuario): void
    {
        $con = \App\Database::mysqli();
        $stored = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->tipoComprobante, (int) $this->idOrden),
            $con,
            \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
        );
        $this->comprobante = $stored->headerId;
        $this->update(
            "UPDATE tesoordenpago SET id_comp = ? WHERE id_orden = ? AND tipo_mov = '201'",
            [$this->comprobante, $this->idOrden]
        );
    }

    private function selectCuentaDebitoOrden($idOrden, string $rubro = ""): string{
        if($rubro !== ""){
            $rowRubro = $this->select(
                "SELECT cuenta_deb
                 FROM tesoordenpago_cuenta
                 WHERE id_orden = ? AND rubro = ? AND tipo_mov = '201' AND estado = 'S' AND cuenta_deb <> ''
                 LIMIT 1",
                [$idOrden, $rubro]
            );
            if(!empty($rowRubro["cuenta_deb"])){
                return $rowRubro["cuenta_deb"];
            }
        }

        $row = $this->select(
            "SELECT cuenta_deb
             FROM tesoordenpago_cuenta
             WHERE id_orden = ? AND tipo_mov = '201' AND estado = 'S' AND cuenta_deb <> ''
             LIMIT 1",
            [$idOrden]
        );
        return $row["cuenta_deb"] ?? "";
    }

    private function insertPagosAnteriores(){
        if(empty($this->data["pagos_anteriores"])){
            return;
        }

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
            $this->insert(
                "INSERT INTO tesoordenpago_bases (id_orden,id_ordenbase,valor,vigencia) VALUES(?,?,?,?)",
                [$this->idOrden, $p["id"], $valor, $this->vigencia]
            );

            $this->insertLineaComprobante([
                ["debito" => "S", "cuenta" => $det["cuenta_destino"]["debito_seleccionada"]],
                ["credito" => "S", "cuenta" => $cuentaAmortizacion]
            ], $cc, $valor, "Amortizacion " . $det["cuenta"]["nombre"]);
        }
    }

    private function descontarSaldoRpDetalle(array $d, string $vigencia): void{
        $valor = floatval($d["saldo"] ?? 0);
        if($valor <= 0){
            return;
        }

        $detSec = trim((string) ($d["detalle_sectorial"]["codigo"] ?? ""));
        $meta = trim((string) ($d["meta"]["codigo"] ?? ""));
        $esDetSecVacio = ($detSec === "" || $detSec === "0");
        $esMetaVacia = ($meta === "" || $meta === "0");

        $condDetSec = $esDetSecVacio
            ? "COALESCE(NULLIF(TRIM(detalle_sectorial), ''), '0') = '0'"
            : "TRIM(detalle_sectorial) = ?";
        $condMeta = $esMetaVacia
            ? "COALESCE(NULLIF(TRIM(meta), ''), '0') = '0'"
            : "TRIM(meta) = ?";

        $whereBase = "cuenta = ?
            AND fuente = ?
            AND productoservicio = ?
            AND indicador_producto = ?
            AND codigo_vigenciag = ?
            AND seccion_presupuestal = ?
            AND bpim = ?
            AND medio_pago = ?
            AND consvigencia = ?
            AND vigencia = ?
            AND tipo_mov = '201'";

        $paramsBase = [
            $d["cuenta"]["codigo"],
            $d["fuente"]["codigo"],
            $d["producto_servicio"]["codigo"],
            $d["indicador"]["codigo"],
            $d["vigencia_gasto"]["codigo"],
            $d["dependencia"]["codigo"],
            $d["bpim"]["codigo"],
            $d["medio_pago"],
            $this->data["rp"],
            $vigencia
        ];

        $paramsExactos = $paramsBase;
        if(!$esDetSecVacio){
            $paramsExactos[] = $detSec;
        }
        if(!$esMetaVacia){
            $paramsExactos[] = $meta;
        }

        $existeExacto = $this->select(
            "SELECT COUNT(*) AS total
             FROM ccpetrp_detalle
             WHERE $whereBase
               AND $condDetSec
               AND $condMeta",
            $paramsExactos
        );

        if(intval($existeExacto["total"] ?? 0) > 0){
            $this->update(
                "UPDATE ccpetrp_detalle
                 SET saldo = GREATEST(0, saldo - ?)
                 WHERE $whereBase
                   AND $condDetSec
                   AND $condMeta",
                array_merge([$valor], $paramsExactos)
            );
            return;
        }

        $existeBase = $this->select(
            "SELECT COUNT(*) AS total
             FROM ccpetrp_detalle
             WHERE $whereBase",
            $paramsBase
        );

        if(intval($existeBase["total"] ?? 0) > 0){
            $this->update(
                "UPDATE ccpetrp_detalle
                 SET saldo = GREATEST(0, saldo - ?)
                 WHERE $whereBase",
                array_merge([$valor], $paramsBase)
            );
            return;
        }

        $this->update(
            "UPDATE ccpetrp_detalle
             SET saldo = GREATEST(0, saldo - ?)
             WHERE cuenta = ? AND consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",
            [$valor, $d["cuenta"]["codigo"], $this->data["rp"], $vigencia]
        );
    }

    private function insertDatosDet(){
        $detalle = $this->data["detalle"];
        $vigencia = $this->data["vigencia"];
        $total = floatval($this->data["total_pago"]);
        $aplicaIva = $this->data["iva"] > 0 && $this->data["iva_descontable"] == "2";
        $usuario = $_SESSION["nickusu"];
        $iva = $this->data["iva"];

        foreach ($detalle as $d) {
            $cuentaDestino = $d["cuenta_destino"];
            if(floatval($d["saldo"]) <= 0){
                continue;
            }

            $this->descontarSaldoRpDetalle($d, $vigencia);

            $cc = getCentroCosto($d["dependencia"]["codigo"])["id_cc"];
            /* $valorDesc = $iva > 0 && $total > 0 ? round((floatval($d["saldo"]) / floatval($total)) * floatval($iva), 2) : 0; */

            $this->insertLineaComprobante([
                ["debito" => "S", "cuenta" => $cuentaDestino["debito_seleccionada"]],
                ["credito" => "S", "cuenta" => $cuentaDestino["credito_seleccionada"]],
            ], $cc, $d["saldo"], "Causacion " . $d["cuenta"]["nombre"]);

            if($iva > 0  && $aplicaIva){
                $valorDesc = $iva > 0 && $total > 0 ? round((floatval($d["saldo"]) / floatval($total)) * floatval($iva), 2) : 0;
                $this->insertLineaComprobante([
                    ["debito" => "S", "cuenta" => $this->data["iva_cuenta_descontable"]],
                    ["credito" => "S", "cuenta" => $cuentaDestino["credito_seleccionada"]],
                ], $cc, $valorDesc, "Iva descontable " . ($d["cuenta"]["nombre"] ?? ""));
            }

            $this->insert(
                "INSERT INTO tesoordenpago_cuenta(
                    id_orden, cuenta_deb, cuenta_cred, rubro, fuente, productoservicio,
                    indicador_producto, tipo_mov, usuario, estado, bpim,
                    seccion_presupuestal, codigo_vigenciag, medio_pago
                ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [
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
                ]
            );

            $this->insert(
                "INSERT INTO tesoordenpago_det(
                    id_orden, cuentap, cc, valor, estado, tipo_mov, vigencia,
                    fuente, productoservicio, indicador_producto, medio_pago,
                    codigo_vigenciag, bpim, seccion_presupuestal, divipola,
                    chip, area, detalle_sectorial, meta
                ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [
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
                ]
            );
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
            $this->insert(
                "INSERT INTO tesoordenpago_retenciones_manual_automatico (id_orden,id_retencion,automatico) VALUES(?,?,?)",
                [$this->idOrden, $r["id"], $r["auto"]]
            );

            $this->insert(
                "INSERT INTO tesoordenpago_retenciones (id_retencion,id_orden,porcentaje,valor,estado,causacion,pasa_ppto,base)
                 VALUES(?,?,?,?,?,?,?,?)",
                [$r["id"], $this->idOrden, $r["porcentaje"], $r["valor"], "S", $causacion, $estadoPpto, $r["base"]]
            );
        }
    }

    private function contabilizarRetenciones(){
        $detalle = $this->data["detalle"];
        $descuentos = $this->data["descuentos"];
        $valorTotal = floatval($this->data["total_orden"]);

        $rubros = array_values(array_filter($detalle, fn($d) => floatval($d["saldo"]) > 0));
        if(empty($rubros) || empty($descuentos)){
            return;
        }

        $centrosCostos = array_values(array_unique(HelperContabilidad::getCentrosCostos()));
        if(count($centrosCostos) > 1){
            foreach ($rubros as $d) {
                $cc = getCentroCosto($d["dependencia"]["codigo"])["id_cc"];
                $contrapartidaBase = [
                    "cuenta" => $d["cuenta_destino"]["credito_seleccionada"],
                    "descripcion" => "Causacion " . $d["cuenta"]["nombre"]
                ];

                foreach ($descuentos as $desc) {
                    foreach (HelperTesoreria::getRetencionDet($desc['id']) as $ret) {
                        $valorPorcentaje = floatval($ret["porcentaje"]) / 100;
                        $valorDescuento = $valorTotal > 0
                            ? round((floatval($d["saldo"]) / $valorTotal) * $valorPorcentaje * floatval($desc["valor"]), 0)
                            : 0;

                        $contrapartida = $contrapartidaBase;
                        $contrapartida["valor"] = $valorDescuento;
                        $this->contabilizarRetencionDet($ret, $desc, $cc, $valorDescuento, [$contrapartida]);
                    }
                }
            }
            return;
        }

        $cc = $centrosCostos[0];
        $cuentasCredito = [];
        foreach ($rubros as $d) {
            $cuenta = $d["cuenta_destino"]["credito_seleccionada"];
            $cuentasCredito[$cuenta] ??= [
                "cuenta" => $cuenta,
                "saldo" => 0,
                "descripcion" => "Causacion " . $d["cuenta"]["nombre"]
            ];
            $cuentasCredito[$cuenta]["saldo"] += floatval($d["saldo"]);
        }
        $cuentasCredito = array_values($cuentasCredito);
        $totalSaldo = array_sum(array_column($cuentasCredito, "saldo"));
        $totalCuentas = count($cuentasCredito);

        foreach ($descuentos as $desc) {
            $valorDescuento = floatval($desc["valor"]);
            foreach (HelperTesoreria::getRetencionDet($desc['id']) as $ret) {
                $contrapartidas = [];
                $acumulado = 0;

                foreach ($cuentasCredito as $i => $c) {
                    if($i == $totalCuentas - 1){
                        $valor = $valorDescuento - $acumulado;
                    }else{
                        $valor = $totalSaldo > 0 ? round(($c["saldo"] / $totalSaldo) * $valorDescuento, 0) : 0;
                        $acumulado += $valor;
                    }

                    $contrapartidas[] = [
                        "cuenta" => $c["cuenta"],
                        "valor" => $valor,
                        "descripcion" => $c["descripcion"]
                    ];
                }

                $this->contabilizarRetencionDet($ret, $desc, $cc, $valorDescuento, $contrapartidas);
            }
        }
    }

    private function contabilizarRetencionDet(array $ret, array $desc, $cc, float $valorDescuento, array $contrapartidas){
        if($valorDescuento <= 0){
            return;
        }

        $modulo = 4;
        $nombre = "Descuento " . $desc["nombre"];
        $medioPago = $this->data["medio_pago"];

        $arrConceptoCausa = getConceptoDet($ret['conceptocausa'], $modulo, substr($ret["tipoconce"], 0, 2), $cc);
        $arrConceptoIngreso = getConceptoDet($ret['conceptoingreso'], $modulo, substr($ret["tipoconce"], -2), $cc);
        $cuentaIngreso = $arrConceptoIngreso[0]["cuenta"] ?? "";

        if($medioPago != "1"){
            $this->insertLineaComprobante($arrConceptoCausa, $cc, $valorDescuento, $nombre);
            $this->insertLineaComprobante([["credito" => "S", "cuenta" => $cuentaIngreso]], $cc, $valorDescuento, $nombre);
            $this->insertContrapartidas($contrapartidas, $cc);

            $arrConceptoSgr = getConceptoDet($ret['conceptosgr'], $modulo, "SR", $cc);
            $this->insertLineaComprobante($arrConceptoSgr, $cc, $valorDescuento, $nombre);
            return;
        }

        $this->insertLineaComprobante([["credito" => "S", "cuenta" => $cuentaIngreso]], $cc, $valorDescuento, $nombre);
        $this->insertContrapartidas($contrapartidas, $cc);

        $realizaCausacion = floatval($ret["terceros"]) != 1 || $ret["tipo"] == "C";
        $cuentaCausa = $arrConceptoCausa[0]["cuenta"] ?? "";
        if($ret["conceptocausa"] != "-1" && $realizaCausacion && $cuentaCausa != ""){
            $this->insertLineaComprobante([
                ["credito" => "S", "cuenta" => $cuentaCausa],
                ["debito" => "S", "cuenta" => $cuentaCausa]
            ], $cc, $valorDescuento, $nombre);
        }
    }

    private function insertContrapartidas(array $contrapartidas, $cc){
        foreach ($contrapartidas as $c) {
            $this->insertLineaComprobante(
                [["debito" => "S", "cuenta" => $c["cuenta"]]],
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
            "conceptos" => $conceptos,
            "centro" => $cc,
            "tercero" => $this->data["tercero"]["cedulanit"],
            "valor" => $valor,
            "descripcion" => $descripcion,
            "comprobante" => $this->tipoComprobante,
            "consecutivo" => $this->idOrden,
            "vigencia" => $this->data["vigencia"],
            "con" => $this
        ]);
    }
}
