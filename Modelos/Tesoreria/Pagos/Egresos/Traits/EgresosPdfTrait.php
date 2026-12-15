<?php
trait EgresosPdfTrait
{
    /**
     * Construye todos los datos para el PDF del comprobante de egreso
     * soportando ambos formatos según configbasica.version:
     * - version == 2 => departamental (equivalente a egresoPdf.php)
     * - version != 2 => municipal (equivalente a pdfegreso.php)
     */
    public function selectDatosPdf(int $id): array
    {
        $egreso = $this->selectEgresoCompleto($id);
        if (empty($egreso)) {
            return [];
        }

        $config = configBasica();
        $versionEntidad = intval($config["version"] ?? 1);
        $formato = $versionEntidad === 2 ? "departamental" : "municipal";
        $formatoRubro = intval($config["formato_rubro"] ?? 1);

        $obligacion = $egreso["obligacion"] ?? [];
        $vigencia = (string) ($egreso["vigencia"] ?? date("Y"));
        $fecha = (string) ($egreso["fecha"] ?? "");
        $fechaFormato = $fecha !== "" ? HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $fecha]) : "";
        $versionCuentas = $this->select("SELECT COALESCE(MAX(version), 1) AS version FROM cuentasccpet")["version"] ?? 1;

        $usuarioCreador = $this->select(
            "SELECT nom_usu, cc_usu FROM usuarios WHERE usu_usu = ? LIMIT 1",
            [$egreso["user"] ?? ""]
        ) ?: [];

        $valorPagar = round(floatval($egreso["valor_pagar"] ?? 0), 2);
        $letras = strtoupper(valorEnLetrasDecimal($valorPagar, "."));

        $datosBase = [
            "formato" => $formato,
            "config" => $config,
            "consecutivo" => $egreso["consecutivo"],
            "id_orden" => $egreso["id_orden"],
            "fecha" => $fecha,
            "fecha_formato" => $fechaFormato,
            "vigencia" => $vigencia,
            "estado" => $egreso["estado"],
            "concepto" => $egreso["concepto"],
            "forma_pago" => $egreso["forma_pago"],
            "numero_pago" => $egreso["forma_pago"] === "cheque"
                ? $egreso["numero_cheque"]
                : ($egreso["forma_pago"] === "transferencia" ? $egreso["numero_transferencia"] : ""),
            "banco" => $egreso["banco"],
            "medio_pago_ssf" => $egreso["medio_pago_ssf"],
            "tercero" => $obligacion["tercero"] ?? ["cedulanit" => "", "nombre" => ""],
            "cuenta_tercero" => $egreso["cuenta_tercero"],
            "valor_orden" => floatval($egreso["valor_orden"]),
            "valor_retenciones" => floatval($egreso["valor_retenciones"]),
            "valor_pagar" => $valorPagar,
            "valor_iva" => floatval($obligacion["iva"] ?? 0),
            "letras" => $letras,
            "user" => $egreso["user"],
            "usuario_creador" => $usuarioCreador["nom_usu"] ?? ($egreso["user"] ?? ""),
            "retenciones" => $obligacion["descuentos_egreso"] ?? ($obligacion["descuentos"] ?? []),
            "rp" => $obligacion["rp"] ?? "",
            "cdp" => $obligacion["cdp"] ?? "",
            "contrato" => $obligacion["contrato"] ?? "",
        ];

        if ($formato === "municipal") {
            $datosBase["afectacion_presupuestal"] = $this->selectAfectacionPresupuestalPdf($id, $vigencia, $versionCuentas);
            $datosBase["firmas_municipal"] = $this->selectFirmasMunicipalPdf(
                $fecha,
                $usuarioCreador["cc_usu"] ?? "",
                $datosBase["tercero"]["nombre"] ?? ""
            );
        } else {
            $datosBase["info_general"] = $this->selectInfoGeneralEgresoPdf(
                (string) ($obligacion["cdp"] ?? ""),
                (string) ($obligacion["vigencia"] ?? $vigencia),
                (string) ($obligacion["contrato"] ?? ""),
                $versionCuentas
            );
            $datosBase["rubros_pdf"] = $this->armarRubrosDepartamentalPdf(
                $obligacion["detalle"] ?? [],
                $formatoRubro
            );
            $datosBase["comprobantes"] = $this->selectContabilidadEgresoPdf($id);
            $datosBase["multicuentas"] = $this->selectMulticuentasPdf($id);
            $datosBase["firmas_departamental"] = $this->selectFirmasDepartamentalPdf(
                $vigencia,
                $datosBase["tercero"]["nombre"] ?? "",
                $datosBase["usuario_creador"]
            );
        }

        return $datosBase;
    }

    private function selectAfectacionPresupuestalPdf(int $idEgreso, string $vigencia, $versionCuentas): array
    {
        return $this->select_all(
            "SELECT
                p.cuenta,
                COALESCE(MAX(c.nombre), '') AS nombre_cuenta,
                SUM(p.valor) AS valor
             FROM pptoretencionpago p
             LEFT JOIN cuentasccpet c ON c.codigo = p.cuenta AND c.version = ?
             WHERE p.idrecibo = ?
               AND p.vigencia = ?
               AND p.tipo = 'egreso'
               AND p.cuenta IS NOT NULL
               AND p.cuenta <> ''
             GROUP BY p.cuenta
             ORDER BY p.cuenta ASC",
            [$versionCuentas, $idEgreso, $vigencia]
        );
    }

    private function selectFirmasMunicipalPdf(string $fecha, string $ccElabora, string $nombreBeneficiario): array
    {
        $rows = $this->select_all(
            "SELECT funcionario, nomcargo, documento, titulo
             FROM firmaspdf_det
             WHERE idfirmas = '10'
               AND estado = 'S'
               AND (
                   (fecha_fin IS NOT NULL AND fecha_fin <> '' AND ? BETWEEN fecha AND fecha_fin)
                   OR
                   ((fecha_fin IS NULL OR fecha_fin = '') AND fecha <= ?)
               )
             ORDER BY orden ASC",
            [$fecha, $fecha]
        );

        $firmas = [];
        foreach ($rows as $row) {
            if (($row["documento"] ?? "") === "FEP") {
                $ter = $ccElabora !== "" ? getTercero($ccElabora) : [];
                $firmas[] = [
                    "nombre" => $ter["nombre"] ?? "",
                    "cargo" => $row["nomcargo"] ?? "",
                    "firma" => $row["titulo"] ?? "",
                ];
            } elseif (($row["documento"] ?? "") === "BEN") {
                $firmas[] = [
                    "nombre" => $nombreBeneficiario,
                    "cargo" => $row["nomcargo"] ?? "",
                    "firma" => "",
                ];
            } else {
                $firmas[] = [
                    "nombre" => $row["funcionario"] ?? "",
                    "cargo" => $row["nomcargo"] ?? "",
                    "firma" => $row["titulo"] ?? "",
                ];
            }
        }

        return $firmas;
    }

    private function selectInfoGeneralEgresoPdf(string $codCdp, string $vigencia, string $numeroContrato, $versionCuentas): array
    {
        $solicitud = $codCdp !== "" ? $this->select(
            "SELECT p.consecutivo, p.id_paa, p.tipo_presupuesto, p.tipo_gasto, p.sector,
                    p.tipo_contrato_o_acto, p.tipo_contrato, p.numero_acto, p.fecha_acto,
                    pc.codplan AS paa_cod, m.nombre AS nombre_modalidad
             FROM ccpet_solicitud_cdp r
             INNER JOIN plan_solicitud_cdp p ON p.id = r.id_solicitud_cdp
             LEFT JOIN contraplancompras pc ON pc.id = p.id_paa AND pc.estado = 'S'
             LEFT JOIN plan_modalidad_seleccion m ON m.codigo = pc.modalidad
             WHERE r.consecutivo = ? AND r.vigencia = ?
             LIMIT 1",
            [$codCdp, $vigencia]
        ) : [];

        $tipoPresupuesto = $solicitud["tipo_presupuesto"] ?? "";
        $tipoDocumento = $solicitud["tipo_contrato_o_acto"] ?? "";

        $nombreGasto = "";
        $codSector = "";
        $nomSector = "";
        if ($tipoPresupuesto == 1 && !empty($solicitud["tipo_gasto"])) {
            $nombreGasto = strtoupper($this->select(
                "SELECT nombre FROM cuentasccpet WHERE codigo = ? AND nivel = 3 AND version = ? LIMIT 1",
                [$solicitud["tipo_gasto"], $versionCuentas]
            )["nombre"] ?? "");
        } elseif ($tipoPresupuesto == 2 && !empty($solicitud["sector"])) {
            $codSector = (string) $solicitud["sector"];
            $nomSector = strtoupper($this->select(
                "SELECT nombre FROM ccpetsectores WHERE codigo = ? LIMIT 1",
                [$codSector]
            )["nombre"] ?? "");
        }

        $mapContratos = [
            1 => "OBRA",
            2 => "CONSULTORA DE SERVICIO",
            3 => "SUMINISTRO Y/O COMPRAVENTA",
            4 => "PRESTACIÓN DE SERVICIOS",
        ];

        $fechaActo = !empty($solicitud["fecha_acto"])
            ? HelperVarios::setFecha(["formato" => "d/m/Y", "fecha" => $solicitud["fecha_acto"]])
            : "";

        return [
            "paa_cod" => $solicitud["paa_cod"] ?? "",
            "modalidad" => strtoupper($solicitud["nombre_modalidad"] ?? ""),
            "tipo_presupuesto" => $tipoPresupuesto,
            "fun" => $tipoPresupuesto == 1 ? "X" : "",
            "inv" => $tipoPresupuesto == 2 ? "X" : "",
            "fun_inv" => ($tipoPresupuesto != 1 && $tipoPresupuesto != 2) ? "X" : "",
            "nombre_gasto" => $nombreGasto,
            "cod_sector" => $codSector,
            "nom_sector" => $nomSector,
            "tipo_documento" => $tipoDocumento,
            "contrato" => $tipoDocumento == 1 ? "X" : "",
            "acta" => $tipoDocumento != 1 ? "X" : "",
            "numero_contrato" => $numeroContrato,
            "nombre_tipo_contrato" => $mapContratos[intval($solicitud["tipo_contrato"] ?? 0)] ?? "OTRO",
            "numero_acto" => $solicitud["numero_acto"] ?? "",
            "fecha_acto" => $fechaActo,
        ];
    }

    private function armarRubrosDepartamentalPdf(array $detalle, int $formatoRubro): array
    {
        $rubros = [];
        $cacheSubprog = [];

        foreach ($detalle as $r) {
            $cuentaCod = (string) ($r["cuenta"]["codigo"] ?? "");
            $cuentaNom = (string) ($r["cuenta"]["nombre"] ?? "");
            $fuenteCod = (string) ($r["fuente"]["codigo"] ?? "");
            $fuenteNom = (string) ($r["fuente"]["nombre"] ?? "");
            $codInd = trim((string) ($r["indicador"]["codigo"] ?? ""));
            $bpinCod = trim((string) ($r["bpim"]["codigo"] ?? ""));
            $bpinNom = (string) ($r["bpim"]["nombre"] ?? "");
            $metaCod = trim((string) ($r["meta"]["codigo"] ?? ""));
            $metaNom = (string) ($r["meta"]["nombre"] ?? "");
            $depCod = (string) ($r["dependencia"]["codigo"] ?? "");
            $vigGastoCod = (string) ($r["vigencia_gasto"]["codigo"] ?? "");
            $medioPago = (string) ($r["medio_pago"] ?? "");

            if ($codInd === "") {
                $codigoArmado = "{$cuentaCod}-{$fuenteCod}";
                $nombreRubro = trim("{$cuentaNom} - {$fuenteCod} {$fuenteNom}");
            } elseif ($formatoRubro === 2) {
                $codigoArmado = "{$codInd}-{$bpinCod}-{$fuenteCod}-{$depCod}-{$vigGastoCod}-{$medioPago}";
                $nombreRubro = $bpinNom;
            } else {
                $sector = substr($codInd, 0, 2);
                $codPrograma = substr($codInd, 0, 4);
                $programa = substr($codInd, 2, 2);
                if (!isset($cacheSubprog[$codPrograma])) {
                    $cacheSubprog[$codPrograma] = (string) ($this->select(
                        "SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE ? LIMIT 1",
                        [$codPrograma]
                    )["codigo_subprograma"] ?? "");
                }
                $subPrograma = $cacheSubprog[$codPrograma];
                $producto = substr($codInd, 4, 3);
                $indicador = substr($codInd, 7, 2);

                $codigoArmado = $metaCod === ""
                    ? "{$sector}.{$programa}.{$subPrograma}.{$producto}.{$indicador}-{$bpinCod}-{$fuenteCod}"
                    : "{$sector}.{$programa}.{$subPrograma}.{$producto}.{$indicador}-{$bpinCod}-{$metaCod}-{$fuenteCod}";
                $nombreRubro = "Proyecto: {$bpinNom} - Meta: {$metaNom} - {$fuenteCod} {$fuenteNom}";
            }

            $valorRubro = round(floatval($r["valor_aplicar"] ?? ($r["saldo"] ?? 0)), 2);
            if ($valorRubro <= 0) {
                continue;
            }

            $rubros[] = [
                "codigo" => $codigoArmado,
                "nombre" => $nombreRubro,
                "valor" => $valorRubro,
            ];
        }

        return $rubros;
    }

    private function selectContabilidadEgresoPdf(int $idEgreso): array
    {
        return $this->select_all(
            "SELECT
                cd.cuenta,
                COALESCE(NULLIF(cn.nombre, ''), 'Cuenta no creada') AS nombre_cuenta,
                MAX(cd.detalle) AS detalle,
                SUM(cd.valdebito) AS valdebito,
                SUM(cd.valcredito) AS valcredito
             FROM comprobante_det cd
             LEFT JOIN cuentasnicsp cn ON cn.cuenta = cd.cuenta
             WHERE cd.tipo_comp = ?
               AND cd.numerotipo = ?
             GROUP BY cd.cuenta, cn.nombre
             ORDER BY cd.cuenta ASC",
            [$this->tipoComprobante, $idEgreso]
        );
    }

    private function selectMulticuentasPdf(int $idEgreso): array
    {
        try {
            $rows = $this->select_all(
                "SELECT
                    m.tercero,
                    m.cuentabanco,
                    m.banco,
                    m.valor,
                    COALESCE(cn.nombre, '') AS nombre_cuenta,
                    CASE
                        WHEN tr.razonsocial IS NULL OR TRIM(tr.razonsocial) = ''
                            THEN TRIM(CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2))
                        ELSE TRIM(tr.razonsocial)
                    END AS nombre_tercero
                 FROM tesoegresos_multicuentas m
                 LEFT JOIN terceros tr ON tr.cedulanit = m.tercero
                 LEFT JOIN cuentasnicsp cn ON cn.cuenta = m.banco
                 WHERE m.id_egreso = ?",
                [$idEgreso]
            );
            return is_array($rows) ? $rows : [];
        } catch (\Throwable $th) {
            return [];
        }
    }

    private function selectFirmasDepartamentalPdf(string $vigencia, string $nombreBeneficiario, string $usuarioCreador): array
    {
        $rows = $this->select_all(
            "SELECT
                f.id_cargo,
                pt.cedulanit,
                pc.nombrecargo AS cargo
             FROM pptofirmas f
             LEFT JOIN planestructura_terceros pt ON pt.codcargo = f.id_cargo AND pt.estado = 'S'
             LEFT JOIN planaccargos pc ON pc.codcargo = f.id_cargo
             WHERE f.id_comprobante = '11' AND f.vigencia = ?",
            [$vigencia]
        );

        $firmas = [];
        foreach ($rows as $row) {
            $idCargo = intval($row["id_cargo"] ?? -1);
            if ($idCargo === 0) {
                $firmas[] = ["nombre" => $nombreBeneficiario, "cargo" => "Beneficiario"];
            } elseif ($idCargo === 40) {
                $firmas[] = ["nombre" => $usuarioCreador, "cargo" => "Profesional"];
            } else {
                $tercero = !empty($row["cedulanit"]) ? getTercero($row["cedulanit"]) : [];
                $firmas[] = ["nombre" => $tercero["nombre"] ?? "", "cargo" => $row["cargo"] ?? ""];
            }
        }
        return $firmas;
    }
}
