<?php
trait EgresosRegistroTrait
{
    public function insertDatos(array $data, array $obligacion): int
    {
        $fecha = $data["fecha"];
        $vigencia = explode("-", $fecha)[0];
        $usuario = $_SESSION["nickusu"] ?? "";
        $idOrden = intval($data["id_orden"]);

        if ($this->tieneEgresoActivoParaOrden($idOrden)) {
            throw new \RuntimeException("Ya existe un egreso activo para la obligación #{$idOrden}.");
        }

        $totales = $this->calcularTotalesObligacion($obligacion);
        $this->idEgreso = intval(searchConsec("tesoegresos", "id_egreso"));

        $pagoData = $this->extraerDatosPago($data, $obligacion);

        $this->comprobante = HelperContabilidad::setComprobanteCab([
            "consecutivo" => $this->idEgreso,
            "fecha" => $fecha,
            "concepto" => $data["concepto"],
            "total" => $totales["valor_orden"],
            "comprobante" => $this->tipoComprobante,
            "con" => $this,
        ]);

        $this->insert(
            "INSERT INTO tesoegresos (
                id_egreso, id_comp, id_orden, fecha, vigencia, valortotal, retenciones,
                valorpago, concepto, banco, cheque, tercero, cuentabanco, estado,
                pago, tipo_propa, tipo_mov, user
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $this->idEgreso,
                $this->comprobante,
                $idOrden,
                $fecha,
                $vigencia,
                $totales["valor_orden"],
                $totales["valor_retenciones"],
                $totales["valor_pagar"],
                $data["concepto"],
                $pagoData["banco"],
                $pagoData["numero_pago"],
                $obligacion["tercero"]["cedulanit"] ?? "",
                $pagoData["cuenta_banco"],
                "S",
                $pagoData["forma_pago"],
                $pagoData["tipo_propa"],
                "201",
                $usuario,
            ]
        );

        // Marcar obligación como pagada y pasar retenciones a presupuesto
        $this->update(
            "UPDATE tesoordenpago SET estado = ? WHERE id_orden = ? AND estado = 'S' AND tipo_mov = '201'",
            ["P", $idOrden]
        );
        $this->update(
            "UPDATE tesoordenpago_retenciones SET pasa_ppto = ? WHERE id_orden = ?",
            ["S", $idOrden]
        );

        // Registrar chequera/cheques, afectación presupuestal y contabilidad
        $this->registrarChequeYChequera($this->idEgreso, $pagoData);
        $this->registrarAfectacionPresupuestal($this->idEgreso, $obligacion, $vigencia);
        $this->registrarRetencionesPresupuestales($this->idEgreso, $idOrden, $vigencia);
        $this->registrarContabilidad($this->idEgreso, $fecha, $vigencia, $pagoData, $obligacion, $totales);

        if (!empty($data["numero_cuenta_tercero"])) {
            $this->actualizarCuentaBancoRp($obligacion, (string) $data["numero_cuenta_tercero"]);
        }

        return $this->idEgreso;
    }

    public function updateDatos(int $id, array $data, array $obligacion): int
    {
        $egresoActual = $this->selectEgreso($id);
        if (empty($egresoActual) || ($egresoActual["estado"] ?? "") !== "S") {
            throw new \RuntimeException("El egreso no existe o no está en estado activo.");
        }

        $idOrden = intval($egresoActual["id_orden"]);
        if (intval($data["id_orden"] ?? 0) !== $idOrden) {
            throw new \InvalidArgumentException("No es posible cambiar la obligación al editar un egreso.");
        }

        $fecha = $data["fecha"];
        $vigencia = explode("-", $fecha)[0];
        $totales = $this->calcularTotalesObligacion($obligacion, $egresoActual);
        $pagoData = $this->extraerDatosPago($data, $obligacion);
        $this->idEgreso = $id;

        // 1. Liberar chequera/cheque anterior y limpiar afectaciones previas
        $this->liberarChequeYChequera($egresoActual, false);
        $this->delete("DELETE FROM tesoegresos_cheque WHERE id_egreso = ?", [$id]);
        $this->delete(
            "DELETE FROM pptorecibopagoppto WHERE idrecibo = ? AND vigencia = ?",
            [$id, (string) ($egresoActual["vigencia"] ?? "")]
        );
        $this->delete(
            "DELETE FROM pptoretencionpago WHERE idrecibo = ? AND tipo = 'egreso'",
            [$id]
        );
        $this->delete(
            "DELETE FROM comprobante_det WHERE numerotipo = ? AND tipo_comp = ?",
            [$id, $this->tipoComprobante]
        );

        // 2. Actualizar o crear cabecera contable
        $compCab = $this->select(
            "SELECT id_comp FROM comprobante_cab WHERE numerotipo = ? AND tipo_comp = ? LIMIT 1",
            [$id, $this->tipoComprobante]
        );
        if (!empty($compCab)) {
            $this->update(
                "UPDATE comprobante_cab
                 SET fecha = ?, concepto = ?, total_debito = ?, total_credito = ?, estado = 1
                 WHERE numerotipo = ? AND tipo_comp = ?",
                [$fecha, $data["concepto"], $totales["valor_orden"], $totales["valor_orden"], $id, $this->tipoComprobante]
            );
            $this->comprobante = $compCab["id_comp"];
        } else {
            $this->comprobante = HelperContabilidad::setComprobanteCab([
                "consecutivo" => $id,
                "fecha" => $fecha,
                "concepto" => $data["concepto"],
                "total" => $totales["valor_orden"],
                "comprobante" => $this->tipoComprobante,
                "con" => $this,
            ]);
        }

        // 3. Actualizar cabecera de tesoegresos
        $this->update(
            "UPDATE tesoegresos SET
                id_comp = ?,
                fecha = ?,
                vigencia = ?,
                valortotal = ?,
                retenciones = ?,
                valorpago = ?,
                concepto = ?,
                banco = ?,
                cheque = ?,
                cuentabanco = ?,
                pago = ?,
                tipo_propa = ?
             WHERE id_egreso = ? AND tipo_mov = '201'",
            [
                $this->comprobante,
                $fecha,
                $vigencia,
                $totales["valor_orden"],
                $totales["valor_retenciones"],
                $totales["valor_pagar"],
                $data["concepto"],
                $pagoData["banco"],
                $pagoData["numero_pago"],
                $pagoData["cuenta_banco"],
                $pagoData["forma_pago"],
                $pagoData["tipo_propa"],
                $id,
            ]
        );

        // 4. Reinsertar chequera/cheques, afectación presupuestal y contabilidad
        $this->registrarChequeYChequera($id, $pagoData);
        $this->registrarAfectacionPresupuestal($id, $obligacion, $vigencia);
        $this->registrarRetencionesPresupuestales($id, $idOrden, $vigencia);
        $this->registrarContabilidad($id, $fecha, $vigencia, $pagoData, $obligacion, $totales);

        if (!empty($data["numero_cuenta_tercero"])) {
            $this->actualizarCuentaBancoRp($obligacion, (string) $data["numero_cuenta_tercero"]);
        }

        return $id;
    }

    private function extraerDatosPago(array $data, array $obligacion): array
    {
        $esSsf = (string) ($obligacion["medio_pago"] ?? "") === "2";

        if ($esSsf) {
            $idMedio = trim((string) ($data["medio_pago_ssf"]["id"] ?? ""));
            $medio = $this->resolverInfoMedioPagoSsf($idMedio);
            if ($medio["cuenta"] === "") {
                throw new \InvalidArgumentException("El medio de pago SSF seleccionado no tiene cuenta contable configurada.");
            }
            return [
                "es_ssf" => true,
                "forma_pago" => "",
                "banco" => "",
                "cuenta_banco" => "",
                "numero_pago" => "",
                "tipo_propa" => $idMedio,
                "cuenta_credito_pago" => $medio["cuenta"],
            ];
        }

        $formaPago = strtolower(trim((string) ($data["forma_pago"] ?? "")));
        if ($formaPago === "caja") {
            $caja = HelperTesoreria::getCuentaCaja();
            $cuentaCaja = trim((string) ($data["banco"]["cuenta"] ?? ($caja["cuenta"] ?? "")));
            if ($cuentaCaja === "") {
                throw new \InvalidArgumentException("No existe una cuenta contable de caja parametrizada en tesoparametros.");
            }
            return [
                "es_ssf" => false,
                "forma_pago" => "caja",
                "banco" => $cuentaCaja,
                "cuenta_banco" => "",
                "numero_pago" => "",
                "tipo_propa" => "",
                "cuenta_credito_pago" => $cuentaCaja,
            ];
        }

        $cuentaContable = trim((string) ($data["banco"]["cuenta"] ?? ""));
        $cuentaBanco = trim((string) ($data["banco"]["cuenta_banco"] ?? ""));
        $numeroPago = $formaPago === "cheque"
            ? trim((string) ($data["numero_cheque"] ?? ""))
            : trim((string) ($data["numero_transferencia"] ?? ""));

        return [
            "es_ssf" => false,
            "forma_pago" => $formaPago,
            "banco" => $cuentaContable,
            "cuenta_banco" => $cuentaBanco,
            "numero_pago" => $numeroPago,
            "tipo_propa" => "",
            "cuenta_credito_pago" => $cuentaContable,
        ];
    }

    private function registrarChequeYChequera(int $idEgreso, array $pagoData): void
    {
        if ($pagoData["forma_pago"] === "cheque" && $pagoData["cuenta_banco"] !== "") {
            $this->update(
                "UPDATE tesochequeras SET consecutivo = consecutivo + 1 WHERE cuentabancaria = ? AND estado = 'S'",
                [$pagoData["cuenta_banco"]]
            );
            $this->update(
                "UPDATE tesocheques SET estado = 'P', destino = 'EGRESO', idcomp = ? WHERE cuentabancaria = ? AND cheque = ?",
                [(string) $idEgreso, $pagoData["cuenta_banco"], $pagoData["numero_pago"]]
            );
        }

        if ($pagoData["numero_pago"] !== "") {
            $this->insert(
                "INSERT INTO tesoegresos_cheque (id_cheque, id_egreso, estado, motivo) VALUES (?,?,?,?)",
                [$pagoData["numero_pago"], $idEgreso, "S", ""]
            );
        }
    }

    protected function liberarChequeYChequera(array $egresoActual, bool $marcarAnulado = false): void
    {
        $formaAnterior = strtolower(trim((string) ($egresoActual["pago"] ?? "")));
        $cuentaBancoAnt = trim((string) ($egresoActual["cuentabanco"] ?? ""));
        $chequeAnt = trim((string) ($egresoActual["cheque"] ?? ""));
        $idEgreso = intval($egresoActual["id_egreso"] ?? 0);

        if ($formaAnterior === "cheque" && $cuentaBancoAnt !== "" && $chequeAnt !== "") {
            $this->update(
                "UPDATE tesocheques SET estado = 'S', destino = '', idcomp = '' WHERE cuentabancaria = ? AND cheque = ? AND idcomp = ?",
                [$cuentaBancoAnt, $chequeAnt, (string) $idEgreso]
            );
            $this->update(
                "UPDATE tesochequeras SET consecutivo = GREATEST(0, consecutivo - 1) WHERE cuentabancaria = ? AND estado = 'S'",
                [$cuentaBancoAnt]
            );
        }

        if ($marcarAnulado) {
            $this->update(
                "UPDATE tesoegresos_cheque SET estado = 'N', motivo = 'ANULADO' WHERE id_egreso = ?",
                [$idEgreso]
            );
        }
    }

    private function registrarAfectacionPresupuestal(int $idEgreso, array $obligacion, string $vigencia): void
    {
        foreach ($obligacion["detalle"] ?? [] as $d) {
            $valor = round(floatval($d["saldo"] ?? 0), 2);
            if ($valor <= 0) {
                continue;
            }
            $this->insert(
                "INSERT INTO pptorecibopagoppto (cuenta, idrecibo, valor, vigencia) VALUES (?,?,?,?)",
                [$d["cuenta"]["codigo"] ?? "", $idEgreso, $valor, $vigencia]
            );
        }
    }

    /**
     * Registra afectación presupuestal de retenciones propias (terceros != 1).
     * Corrige el producto cartesiano legacy uniendo por codigo Y cod_presu.
     */
    private function registrarRetencionesPresupuestales(int $idEgreso, int $idOrden, string $vigencia): void
    {
        $retenciones = $this->select_all(
            "SELECT r.id_retencion, r.valor, ret.codigo
             FROM tesoordenpago_retenciones r
             INNER JOIN tesoretenciones ret ON ret.id = r.id_retencion
             WHERE r.id_orden = ?
               AND r.estado = 'S'
               AND (ret.terceros IS NULL OR ret.terceros <> 1)",
            [$idOrden]
        );

        foreach ($retenciones as $ret) {
            $detPresu = $this->select_all(
                "SELECT DISTINCT
                    tr.porcentaje,
                    tp.cuentapres,
                    tp.fuente,
                    tp.seccion,
                    tp.cuenta_clasificadora
                 FROM tesoretenciones_det tr
                 INNER JOIN tesoretenciones_det_presu tp
                    ON tr.codigo = tp.codigo AND tp.cod_presu = tr.cod_presu
                 WHERE tr.codigo = ?
                   AND tp.cuentapres IS NOT NULL
                   AND tp.cuentapres <> ''",
                [$ret["codigo"]]
            );

            foreach ($detPresu as $dp) {
                $valorDesc = round(floatval($ret["valor"]) * (floatval($dp["porcentaje"]) / 100), 0);
                if ($valorDesc <= 0) {
                    continue;
                }
                $this->insert(
                    "INSERT INTO pptoretencionpago (
                        cuenta, idrecibo, valor, vigencia, tipo, fuente,
                        seccion_presupuestal, medio_pago, vigencia_gasto, productoservicio
                    ) VALUES (?,?,?,?,?,?,?,?,?,?)",
                    [
                        $dp["cuentapres"],
                        $idEgreso,
                        $valorDesc,
                        $vigencia,
                        "egreso",
                        $dp["fuente"] ?? "",
                        $dp["seccion"] ?? "",
                        "CSF",
                        "1",
                        $dp["cuenta_clasificadora"] ?? "",
                    ]
                );
            }
        }
    }

    private function registrarContabilidad(
        int $idEgreso,
        string $fecha,
        string $vigencia,
        array $pagoData,
        array $obligacion,
        array $totales
    ): void {
        $opcionContaPago = (string) (getTesoParametros()["conta_pago"] ?? "1");
        $redondeoMiles = strtoupper((string) (configBasica()["redondeo_miles"] ?? "")) === "S";
        $medioPagoOrden = (string) ($obligacion["medio_pago"] ?? "1");
        $tercero = (string) ($obligacion["tercero"]["cedulanit"] ?? "");
        $valorOrden = floatval($totales["valor_orden"]);
        $rubros = array_values(array_filter(
            $obligacion["detalle"] ?? [],
            fn($d) => floatval($d["saldo"] ?? 0) > 0
        ));
        $descuentos = $obligacion["descuentos"] ?? [];

        $retencionPorRubro = array_fill(0, count($rubros), 0.0);

        // Si conta_pago == '2', las retenciones se contabilizan en el egreso
        if ($opcionContaPago === "2" && !empty($descuentos) && $valorOrden > 0) {
            foreach ($rubros as $idx => $rubro) {
                $valorRubro = floatval($rubro["saldo"]);
                $cc = getCentroCosto($rubro["dependencia"]["codigo"] ?? "")["id_cc"];

                foreach ($descuentos as $desc) {
                    $detallesRet = HelperTesoreria::getRetencionDet($desc["id"]);
                    usort($detallesRet, fn($a, $b) => floatval($b["porcentaje"]) <=> floatval($a["porcentaje"]));

                    $valorPorcentajeAcum = 0.0;
                    foreach ($detallesRet as $ret) {
                        $pctDet = floatval($ret["porcentaje"] ?? 0);
                        $valorPorcentajeAcum += $pctDet;

                        $valordes = round(($valorRubro / $valorOrden) * ($pctDet / 100) * floatval($desc["valor"]), 2);
                        if ($valordes <= 0) {
                            continue;
                        }

                        if ($valorPorcentajeAcum <= 100) {
                            $retencionPorRubro[$idx] += $valordes;
                        }

                        $descripcionRet = "Descuento " . ($desc["nombre"] ?? "");
                        $modulo = $ret["modulo"] ?? 4;
                        $tipoCausa = substr((string) ($ret["tipoconce"] ?? ""), 0, 2);
                        $tipoIngreso = substr((string) ($ret["tipoconce"] ?? ""), -2);

                        if ($medioPagoOrden !== "1") {
                            // SSF: Débito conceptocausa, Crédito conceptoingreso, Crédito conceptosgr
                            $ctaCausa = $this->selectCuentaConcepto((string) ($ret["conceptocausa"] ?? ""), $modulo, $tipoCausa, $cc, $fecha);
                            if ($ctaCausa !== "") {
                                $this->insertLineaEgreso([["debito" => "S", "cuenta" => $ctaCausa]], $cc, $tercero, $valordes, $descripcionRet, $vigencia, $idEgreso);
                            }

                            $ctaIngreso = $this->selectCuentaConcepto((string) ($ret["conceptoingreso"] ?? ""), $modulo, $tipoIngreso, $cc, $fecha);
                            if ($ctaIngreso !== "") {
                                $this->insertLineaEgreso([["credito" => "S", "cuenta" => $ctaIngreso]], $cc, $tercero, $valordes, $descripcionRet, $vigencia, $idEgreso);
                            }

                            $ctaSgr = $this->selectCuentaConcepto((string) ($ret["conceptosgr"] ?? ""), $modulo, "SR", $cc, $fecha);
                            if ($ctaSgr !== "") {
                                $this->insertLineaEgreso([["credito" => "S", "cuenta" => $ctaSgr]], $cc, $tercero, $valordes, $descripcionRet, $vigencia, $idEgreso);
                            }
                            continue;
                        }

                        // CSF
                        if ((string) ($ret["conceptoingreso"] ?? "-1") !== "-1") {
                            $ctaIngreso = $this->selectCuentaConcepto((string) $ret["conceptoingreso"], $modulo, $tipoIngreso, $cc, $fecha);
                            if ($ctaIngreso !== "") {
                                $this->insertLineaEgreso([["credito" => "S", "cuenta" => $ctaIngreso]], $cc, $tercero, $valordes, $descripcionRet, $vigencia, $idEgreso);
                            }
                        }

                        $realizaCausacion = intval($ret["terceros"] ?? 0) !== 1 || ($ret["tipo"] ?? "") === "C";
                        if ((string) ($ret["conceptocausa"] ?? "-1") !== "-1" && $realizaCausacion) {
                            $ctaCausa = $this->selectCuentaConcepto((string) $ret["conceptocausa"], $modulo, $tipoCausa, $cc, $fecha);
                            if ($ctaCausa !== "") {
                                $this->insertLineaEgreso([["debito" => "S", "cuenta" => $ctaCausa]], $cc, $tercero, $valordes, $descripcionRet, $vigencia, $idEgreso);
                                if ($valorPorcentajeAcum <= 100) {
                                    $this->insertLineaEgreso([["credito" => "S", "cuenta" => $ctaCausa]], $cc, $tercero, $valordes, $descripcionRet, $vigencia, $idEgreso);
                                }
                            }
                        }
                    }
                }
            }
        }

        // Asientos principales por rubro: Débito CxP (cuenta_cred de la obligación) y Crédito Banco/Caja/MedioPago
        foreach ($rubros as $idx => $rubro) {
            $cc = getCentroCosto($rubro["dependencia"]["codigo"] ?? "")["id_cc"];
            $cuentaDebitoCxP = trim((string) ($rubro["cuenta_destino"]["credito_seleccionada"] ?? ""));
            $nombreRubro = (string) ($rubro["cuenta"]["nombre"] ?? "");
            $valneto = floatval($rubro["saldo"]);

            if ($opcionContaPago === "1" && !empty($descuentos) && $valorOrden > 0) {
                $valneto = round($valneto - $this->calcularRetencionesProporcionales($descuentos, $valneto, $valorOrden, $redondeoMiles), 2);
            }

            if ($valneto > 0 && $cuentaDebitoCxP !== "") {
                $this->insertLineaEgreso(
                    [["debito" => "S", "cuenta" => $cuentaDebitoCxP]],
                    $cc,
                    $tercero,
                    $valneto,
                    "Pago " . $nombreRubro,
                    $vigencia,
                    $idEgreso
                );
            }

            $valorBanco = $opcionContaPago === "2"
                ? round($valneto - $retencionPorRubro[$idx], 2)
                : $valneto;

            if ($valorBanco > 0 && $pagoData["cuenta_credito_pago"] !== "") {
                $this->insertLineaEgreso(
                    [["credito" => "S", "cuenta" => $pagoData["cuenta_credito_pago"]]],
                    $cc,
                    $tercero,
                    $valorBanco,
                    "Pago Banco " . $nombreRubro,
                    $vigencia,
                    $idEgreso,
                    $pagoData["numero_pago"]
                );
            }
        }
    }

    private function calcularRetencionesProporcionales(
        array $descuentos,
        float $valorRubro,
        float $valorOrden,
        bool $redondeoMiles
    ): float {
        $total = 0.0;
        foreach ($descuentos as $desc) {
            $detallesRet = HelperTesoreria::getRetencionDet($desc["id"]);
            usort($detallesRet, fn($a, $b) => floatval($b["porcentaje"]) <=> floatval($a["porcentaje"]));

            $valorPorcentajeAcum = 0.0;
            foreach ($detallesRet as $ret) {
                $pctDet = floatval($ret["porcentaje"] ?? 0);
                $valorPorcentajeAcum += $pctDet;
                if ($valorPorcentajeAcum > 100) {
                    continue;
                }

                if ((string) ($desc["iva"] ?? "0") === "1") {
                    $valordes = round(($valorRubro / $valorOrden) * floatval($desc["valor"]), 2);
                } else {
                    $valordes = round(($valorRubro / $valorOrden) * (($pctDet / 100) * floatval($desc["valor"])), 0);
                }
                if ($redondeoMiles) {
                    $valordes = round($valordes, -3);
                }
                $total += $valordes;
            }
        }
        return round($total, 2);
    }

    /**
     * Consulta segura y sin estado residual de la cuenta contable vigente para un concepto.
     */
    private function selectCuentaConcepto(string $codigo, $modulo, string $tipo, string $cc, string $fecha): string
    {
        if ($codigo === "" || $codigo === "-1") {
            return "";
        }

        $row = $this->select(
            "SELECT cuenta
             FROM conceptoscontables_det
             WHERE codigo = ?
               AND modulo = ?
               AND cc = ?
               AND tipo = ?
               AND fechainicial <= ?
               AND (estado IS NULL OR estado = '' OR estado = 'S')
               AND cuenta IS NOT NULL
               AND cuenta <> ''
             ORDER BY fechainicial DESC
             LIMIT 1",
            [$codigo, $modulo, $cc, $tipo, $fecha]
        );

        return trim((string) ($row["cuenta"] ?? ""));
    }

    private function insertLineaEgreso(
        array $conceptos,
        string $cc,
        string $tercero,
        float $valor,
        string $descripcion,
        string $vigencia,
        int $idEgreso,
        string $cheque = ""
    ): void {
        if (empty($conceptos) || $valor <= 0) {
            return;
        }

        HelperContabilidad::setComprobanteDet([
            "conceptos" => $conceptos,
            "centro" => $cc,
            "tercero" => $tercero,
            "valor" => $valor,
            "descripcion" => $descripcion,
            "comprobante" => $this->tipoComprobante,
            "consecutivo" => $idEgreso,
            "vigencia" => $vigencia,
            "cheque" => $cheque,
            "con" => $this,
        ]);
    }

    private function actualizarCuentaBancoRp(array $obligacion, string $numeroCuenta): void
    {
        $rp = (string) ($obligacion["rp"] ?? "");
        $vigencia = (string) ($obligacion["vigencia"] ?? "");
        if ($rp === "" || $vigencia === "" || $numeroCuenta === "") {
            return;
        }

        $existe = $this->select(
            "SELECT COUNT(*) AS total FROM ccpetrp_banco WHERE consvigencia = ? AND vigencia = ?",
            [$rp, $vigencia]
        );
        if (intval($existe["total"] ?? 0) > 0) {
            $this->update(
                "UPDATE ccpetrp_banco SET banco = ? WHERE consvigencia = ? AND vigencia = ?",
                [$numeroCuenta, $rp, $vigencia]
            );
        }
    }
}
