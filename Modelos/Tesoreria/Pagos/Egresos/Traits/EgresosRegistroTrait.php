<?php
trait EgresosRegistroTrait
{
    public function insertDatos(array $data, array $obligacion): int
    {
        $fecha = $data["fecha"];
        $vigencia = explode("-", $fecha)[0];
        $usuario = $_SESSION["nickusu"] ?? "";
        $idOrden = intval($data["id_orden"]);

        // Bloqueo pesimista sobre la obligación para evitar condiciones de carrera entre pagos concurrentes
        $ordenBloqueada = $this->select(
            "SELECT id_orden, estado FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201' FOR UPDATE",
            [$idOrden]
        );
        if (empty($ordenBloqueada) || ($ordenBloqueada["estado"] ?? "") !== "S") {
            throw new \RuntimeException("La obligación #{$idOrden} no está disponible para generar egresos.");
        }

        if (!$this->permitePagoParcial() && $this->tieneEgresoActivoParaOrden($idOrden)) {
            throw new \RuntimeException("Ya existe un egreso activo para la obligación #{$idOrden}.");
        }

        // Revalidar distribución y saldos bajo el bloqueo FOR UPDATE
        $distribucion = $this->validarYCalcularDistribucion($obligacion, $data["detalle"] ?? [], 0);
        if (!$distribucion["valido"]) {
            throw new \InvalidArgumentException("Los montos del egreso exceden el saldo disponible de la obligación.");
        }

        $this->idEgreso = intval(searchConsec("tesoegresos", "id_egreso"));
        $pagoData = $this->extraerDatosPago($data, $obligacion);
        $opcionContaPago = (string) (getTesoParametros()["conta_pago"] ?? "1");

        $totalComprobante = $opcionContaPago === "1"
            ? $distribucion["total_neto"]
            : $distribucion["total_bruto"];

        $this->comprobante = HelperContabilidad::setComprobanteCab([
            "consecutivo" => $this->idEgreso,
            "fecha" => $fecha,
            "concepto" => $data["concepto"],
            "total" => $totalComprobante,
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
                $distribucion["total_bruto"],
                $distribucion["total_retencion"],
                $distribucion["total_neto"],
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

        // Guardar detalles propios del egreso (presupuesto/rubros y retenciones)
        $this->registrarDetallesEgreso($this->idEgreso, $idOrden, $vigencia, $distribucion);

        // Actualizar estado de la obligación: 'P' solo si quedó saldada al 100%, 'S' si queda saldo
        $nuevoEstadoOrden = $distribucion["salda_obligacion"] ? "P" : "S";
        $this->update(
            "UPDATE tesoordenpago SET estado = ? WHERE id_orden = ? AND tipo_mov = '201' AND estado <> 'N'",
            [$nuevoEstadoOrden, $idOrden]
        );
        if ($opcionContaPago === "2") {
            $this->update(
                "UPDATE tesoordenpago_retenciones SET pasa_ppto = ? WHERE id_orden = ?",
                ["S", $idOrden]
            );
        }

        // Registrar chequera/cheques, afectación presupuestal y contabilidad
        $this->registrarChequeYChequera($this->idEgreso, $pagoData);
        $this->registrarAfectacionPresupuestal($this->idEgreso, $distribucion["lineas"], $vigencia);
        if ($opcionContaPago === "2") {
            $this->registrarRetencionesPresupuestales($this->idEgreso, $distribucion["retenciones"], $vigencia);
        }
        $this->registrarContabilidad($this->idEgreso, $fecha, $vigencia, $pagoData, $obligacion, $distribucion, $opcionContaPago);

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

        // Bloqueo pesimista sobre la obligación antes de revalidar saldos
        $this->select(
            "SELECT id_orden FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201' FOR UPDATE",
            [$idOrden]
        );

        $distribucion = $this->validarYCalcularDistribucion($obligacion, $data["detalle"] ?? [], $id);
        if (!$distribucion["valido"]) {
            throw new \InvalidArgumentException("Los montos del egreso exceden el saldo disponible de la obligación.");
        }

        $fecha = $data["fecha"];
        $vigencia = explode("-", $fecha)[0];
        $pagoData = $this->extraerDatosPago($data, $obligacion);
        $opcionContaPago = (string) (getTesoParametros()["conta_pago"] ?? "1");
        $this->idEgreso = $id;

        // 1. Liberar chequera/cheque anterior y limpiar detalles y afectaciones previas de este egreso
        $this->liberarChequeYChequera($egresoActual, false);
        $this->delete("DELETE FROM tesoegresos_cheque WHERE id_egreso = ?", [$id]);
        $this->delete("DELETE FROM tesoegresos_det WHERE id_egreso = ? AND tipo_mov = '201'", [$id]);
        $this->delete("DELETE FROM tesoegresos_retenciones WHERE id_egreso = ?", [$id]);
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

        $totalComprobante = $opcionContaPago === "1"
            ? $distribucion["total_neto"]
            : $distribucion["total_bruto"];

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
                [$fecha, $data["concepto"], $totalComprobante, $totalComprobante, $id, $this->tipoComprobante]
            );
            $this->comprobante = $compCab["id_comp"];
        } else {
            $this->comprobante = HelperContabilidad::setComprobanteCab([
                "consecutivo" => $id,
                "fecha" => $fecha,
                "concepto" => $data["concepto"],
                "total" => $totalComprobante,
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
                $distribucion["total_bruto"],
                $distribucion["total_retencion"],
                $distribucion["total_neto"],
                $data["concepto"],
                $pagoData["banco"],
                $pagoData["numero_pago"],
                $pagoData["cuenta_banco"],
                $pagoData["forma_pago"],
                $pagoData["tipo_propa"],
                $id,
            ]
        );

        // 4. Reinsertar detalles propios y actualizar estado de la obligación ('P' si salda, 'S' si queda saldo)
        $this->registrarDetallesEgreso($id, $idOrden, $vigencia, $distribucion);
        $nuevoEstadoOrden = $distribucion["salda_obligacion"] ? "P" : "S";
        $this->update(
            "UPDATE tesoordenpago SET estado = ? WHERE id_orden = ? AND tipo_mov = '201' AND estado <> 'N'",
            [$nuevoEstadoOrden, $idOrden]
        );

        // 5. Reinsertar chequera/cheques, afectación presupuestal y contabilidad
        $this->registrarChequeYChequera($id, $pagoData);
        $this->registrarAfectacionPresupuestal($id, $distribucion["lineas"], $vigencia);
        if ($opcionContaPago === "2") {
            $this->registrarRetencionesPresupuestales($id, $distribucion["retenciones"], $vigencia);
        }
        $this->registrarContabilidad($id, $fecha, $vigencia, $pagoData, $obligacion, $distribucion, $opcionContaPago);

        if (!empty($data["numero_cuenta_tercero"])) {
            $this->actualizarCuentaBancoRp($obligacion, (string) $data["numero_cuenta_tercero"]);
        }

        return $id;
    }

    private function registrarDetallesEgreso(int $idEgreso, int $idOrden, string $vigencia, array $distribucion): void
    {
        // Obtener metadatos completos de tesoordenpago_det para snapshot presupuestal fiel
        $detOrdenRows = $this->select_all(
            "SELECT * FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201'",
            [$idOrden]
        );
        $mapaDetOrden = [];
        foreach ($detOrdenRows as $dr) {
            $mapaDetOrden[intval($dr["id_det"])] = $dr;
        }

        foreach ($distribucion["lineas"] as $linea) {
            $idOrdenDet = intval($linea["id_orden_det"]);
            $r = $linea["rubro"];
            $orig = $mapaDetOrden[$idOrdenDet] ?? [];
            $depCodigo = (string) ($orig["seccion_presupuestal"] ?? ($r["dependencia"]["codigo"] ?? ""));
            $cc = !empty($orig["cc"]) ? (string) $orig["cc"] : (string) (getCentroCosto($depCodigo)["id_cc"] ?? "01");

            $this->insert(
                "INSERT INTO tesoegresos_det (
                    id_egreso, id_orden, id_orden_det, cuentap, cc, vigencia,
                    fuente, productoservicio, indicador_producto, medio_pago,
                    codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal,
                    tipo_gasto, divipola, chip, area, detalle_sectorial, meta,
                    cuenta_deb, valor_bruto, valor_retencion, valor_neto, estado, tipo_mov
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [
                    $idEgreso,
                    $idOrden,
                    $idOrdenDet > 0 ? $idOrdenDet : null,
                    (string) ($orig["cuentap"] ?? ($r["cuenta"]["codigo"] ?? "")),
                    $cc,
                    $vigencia,
                    (string) ($orig["fuente"] ?? ($r["fuente"]["codigo"] ?? "")),
                    (string) ($orig["productoservicio"] ?? ($r["producto_servicio"]["codigo"] ?? "")),
                    (string) ($orig["indicador_producto"] ?? ($r["indicador"]["codigo"] ?? "")),
                    (string) ($orig["medio_pago"] ?? ($r["medio_pago"] ?? "CSF")),
                    (string) ($orig["codigo_vigenciag"] ?? ($r["vigencia_gasto"]["codigo"] ?? "")),
                    (string) ($orig["codigo_politicap"] ?? ""),
                    (string) ($orig["bpim"] ?? ($r["bpim"]["codigo"] ?? "")),
                    $depCodigo,
                    (string) ($orig["tipo_gasto"] ?? ""),
                    (string) ($orig["divipola"] ?? ($r["divipola"]["codigo"] ?? "")),
                    (string) ($orig["chip"] ?? "1"),
                    $orig["area"] ?? "1",
                    (string) ($orig["detalle_sectorial"] ?? ($r["detalle_sectorial"]["codigo"] ?? "")),
                    (string) ($orig["meta"] ?? ($r["meta"]["codigo"] ?? "")),
                    (string) ($linea["cuenta_deb"] ?? ""),
                    $linea["valor_bruto"],
                    $linea["valor_retencion"],
                    $linea["valor_neto"],
                    "S",
                    "201",
                ]
            );
        }

        foreach ($distribucion["retenciones"] as $ret) {
            $this->insert(
                "INSERT INTO tesoegresos_retenciones (
                    id_egreso, id_orden, id_retencion, porcentaje, base, valor, estado
                ) VALUES (?,?,?,?,?,?,?)",
                [
                    $idEgreso,
                    $idOrden,
                    (string) $ret["id"],
                    floatval($ret["porcentaje"]),
                    round(floatval($ret["base"]), 2),
                    round(floatval($ret["valor"]), 2),
                    "S",
                ]
            );
        }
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
            $cuentaCaja = trim((string) ($data["banco"]["cuenta"] ?? ""));
            if ($cuentaCaja === "") {
                throw new \InvalidArgumentException("Debe seleccionar una cuenta contable de caja válida.");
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
        if ($pagoData["forma_pago"] === "cheque" && $pagoData["cuenta_banco"] !== "" && $pagoData["numero_pago"] !== "") {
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

    /**
     * Registra en pptorecibopagoppto el VALOR BRUTO aplicado por rubro en este egreso.
     */
    private function registrarAfectacionPresupuestal(int $idEgreso, array $lineas, string $vigencia): void
    {
        foreach ($lineas as $linea) {
            $valorBruto = round(floatval($linea["valor_bruto"] ?? 0), 2);
            if ($valorBruto <= 0) {
                continue;
            }
            $this->insert(
                "INSERT INTO pptorecibopagoppto (cuenta, idrecibo, valor, vigencia) VALUES (?,?,?,?)",
                [$linea["rubro"]["cuenta"]["codigo"] ?? "", $idEgreso, $valorBruto, $vigencia]
            );
        }
    }

    /**
     * Registra afectación presupuestal de retenciones propias (terceros != 1) cuando conta_pago = 2.
     */
    private function registrarRetencionesPresupuestales(int $idEgreso, array $retencionesEgreso, string $vigencia): void
    {
        foreach ($retencionesEgreso as $ret) {
            $retCab = $this->select(
                "SELECT codigo, terceros FROM tesoretenciones WHERE id = ? LIMIT 1",
                [$ret["id"]]
            );
            if (empty($retCab) || intval($retCab["terceros"] ?? 0) === 1) {
                continue;
            }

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
                [$retCab["codigo"]]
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
        array $distribucion,
        string $opcionContaPago
    ): void {
        $medioPagoOrden = (string) ($obligacion["medio_pago"] ?? "1");
        $tercero = (string) ($obligacion["tercero"]["cedulanit"] ?? "");
        $lineas = $distribucion["lineas"];
        $descuentos = $distribucion["retenciones"];
        $totalBrutoEgreso = floatval($distribucion["total_bruto"]);

        // Caso conta_pago = '1' (retenciones ya contabilizadas en la Obligación):
        // Pago parcial o total sobre el neto del rubro (Débito CxP = Crédito Banco/Caja/SSF)
        if ($opcionContaPago === "1") {
            foreach ($lineas as $linea) {
                $rubro = $linea["rubro"];
                $cc = getCentroCosto($rubro["dependencia"]["codigo"] ?? "")["id_cc"];
                $cuentaDebitoCxP = trim((string) ($linea["cuenta_deb"] ?? ""));
                $nombreRubro = (string) ($rubro["cuenta"]["nombre"] ?? "");
                $valorNeto = round(floatval($linea["valor_neto"] ?? 0), 2);

                if ($valorNeto <= 0) {
                    continue;
                }

                if ($cuentaDebitoCxP !== "") {
                    $this->insertLineaEgreso(
                        [["debito" => "S", "cuenta" => $cuentaDebitoCxP]],
                        $cc,
                        $tercero,
                        $valorNeto,
                        "Pago " . $nombreRubro,
                        $vigencia,
                        $idEgreso
                    );
                }

                if ($pagoData["cuenta_credito_pago"] !== "") {
                    $this->insertLineaEgreso(
                        [["credito" => "S", "cuenta" => $pagoData["cuenta_credito_pago"]]],
                        $cc,
                        $tercero,
                        $valorNeto,
                        "Pago Banco " . $nombreRubro,
                        $vigencia,
                        $idEgreso,
                        $pagoData["numero_pago"]
                    );
                }
            }
            return;
        }

        // Caso conta_pago = '2' (retenciones contabilizadas en el Egreso — pago total obligatorio)
        $retencionPorLinea = array_fill(0, count($lineas), 0.0);

        if (!empty($descuentos) && $totalBrutoEgreso > 0) {
            foreach ($lineas as $idx => $linea) {
                $rubro = $linea["rubro"];
                $valorRubro = floatval($linea["valor_bruto"]);
                $cc = getCentroCosto($rubro["dependencia"]["codigo"] ?? "")["id_cc"];

                foreach ($descuentos as $desc) {
                    $detallesRet = HelperTesoreria::getRetencionDet($desc["id"]);
                    usort($detallesRet, fn($a, $b) => floatval($b["porcentaje"]) <=> floatval($a["porcentaje"]));

                    $valorPorcentajeAcum = 0.0;
                    foreach ($detallesRet as $ret) {
                        $pctDet = floatval($ret["porcentaje"] ?? 0);
                        $valorPorcentajeAcum += $pctDet;

                        $valordes = round(($valorRubro / $totalBrutoEgreso) * ($pctDet / 100) * floatval($desc["valor"]), 2);
                        if ($valordes <= 0) {
                            continue;
                        }

                        if ($valorPorcentajeAcum <= 100) {
                            $retencionPorLinea[$idx] += $valordes;
                        }

                        $descripcionRet = "Descuento " . ($desc["nombre"] ?? "");
                        $modulo = $ret["modulo"] ?? 4;
                        $tipoCausa = substr((string) ($ret["tipoconce"] ?? ""), 0, 2);
                        $tipoIngreso = substr((string) ($ret["tipoconce"] ?? ""), -2);

                        if ($medioPagoOrden !== "1") {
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

        foreach ($lineas as $idx => $linea) {
            $rubro = $linea["rubro"];
            $cc = getCentroCosto($rubro["dependencia"]["codigo"] ?? "")["id_cc"];
            $cuentaDebitoCxP = trim((string) ($linea["cuenta_deb"] ?? ""));
            $nombreRubro = (string) ($rubro["cuenta"]["nombre"] ?? "");
            $valorBruto = round(floatval($linea["valor_bruto"]), 2);

            if ($valorBruto > 0 && $cuentaDebitoCxP !== "") {
                $this->insertLineaEgreso(
                    [["debito" => "S", "cuenta" => $cuentaDebitoCxP]],
                    $cc,
                    $tercero,
                    $valorBruto,
                    "Pago " . $nombreRubro,
                    $vigencia,
                    $idEgreso
                );
            }

            $valorBanco = round($valorBruto - $retencionPorLinea[$idx], 2);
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
