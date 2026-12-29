<?php
trait ObligacionesPdfTrait
{
    /**
     * Reutiliza selectObligacionCompleta() (y la clase Rubros) para armar los datos del PDF sin duplicar consultas.
     */
    public function selectDatosPdf(int $id): array{
        $obligacion = $this->selectObligacionCompleta($id);
        if(empty($obligacion)){
            return [];
        }

        $vigencia = $obligacion["vigencia"];
        $versionCuentas = $this->select("SELECT MAX(version) AS version FROM cuentasccpet")["version"] ?? 1;

        $usuarioCreador = $this->select(
            "SELECT nom_usu FROM usuarios WHERE usu_usu = ? LIMIT 1",
            [$obligacion["user"] ?? ""]
        )["nom_usu"] ?? ($obligacion["user"] ?? "");

        $infoGeneral = $this->selectInfoGeneralPdf(
            (string) ($obligacion["cdp"] ?? ""),
            (string) $vigencia,
            (string) ($obligacion["contrato"] ?? ""),
            $versionCuentas
        );

        [$cuentasFun, $cuentasInv, $rubrosResumen, $sumDetalle] = $this->clasificarRubrosPdf(
            $obligacion["detalle"],
            $versionCuentas
        );

        $sumRetenciones = array_sum(array_column($obligacion["descuentos"], "valor"));
        $valorTotal = $sumDetalle > 0 ? $sumDetalle : floatval($obligacion["valor"]);
        $valorRetencion = floatval($obligacion["valorretenciones"]) > 0
            ? floatval($obligacion["valorretenciones"])
            : $sumRetenciones;

        return [
            "consecutivo" => $obligacion["consecutivo"],
            "fecha" => $obligacion["fecha"],
            "vigencia" => $vigencia,
            "rp" => $obligacion["rp"],
            "cdp" => $obligacion["cdp"],
            "estado" => $obligacion["estado"],
            "detalle" => $obligacion["objeto_orden"],
            "valor_total" => $valorTotal,
            "valor_retencion" => $valorRetencion,
            "valor_a_pagar" => $valorTotal - $valorRetencion,
            "valor_base" => floatval($obligacion["base"]),
            "valor_iva" => floatval($obligacion["iva"]),
            "tercero" => $obligacion["tercero"],
            "usuario_creador" => $usuarioCreador,
            "info_general" => $infoGeneral,
            "retenciones" => $obligacion["descuentos"],
            "cuentas_fun" => $cuentasFun,
            "cuentas_inv" => $cuentasInv,
            "rubros_resumen" => $rubrosResumen,
            "comprobantes" => $this->selectContabilidadPdf($id),
            "firmas" => $this->selectFirmasPdf((string) $vigencia, $obligacion["tercero"]["nombre"] ?? ""),
        ];
    }

    private function selectInfoGeneralPdf(string $codCdp, string $vigencia, string $numeroContrato, $versionCuentas): array{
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
        if($tipoPresupuesto == 1 && !empty($solicitud["tipo_gasto"])){
            $nombreGasto = strtoupper($this->select(
                "SELECT nombre FROM cuentasccpet WHERE codigo = ? AND nivel = 3 AND version = ? LIMIT 1",
                [$solicitud["tipo_gasto"], $versionCuentas]
            )["nombre"] ?? "");
        }elseif($tipoPresupuesto == 2 && !empty($solicitud["sector"])){
            $codSector = $solicitud["sector"];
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

        $fechaActo = "";
        $fechaOriginal = $solicitud["fecha_acto"] ?? "";
        if($fechaOriginal !== "" && strpos($fechaOriginal, "-") !== false){
            $partes = explode("-", $fechaOriginal);
            if(count($partes) === 3){
                $fechaActo = "{$partes[2]}/{$partes[1]}/{$partes[0]}";
            }
        }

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

    /**
     * Reutiliza los rubros ya armados y desglosados por la clase Rubros ($obligacion['detalle']).
     * Solo consulta jerarquías superiores de cuentas/programas (con caché local) para las tablas de discriminación.
     */
    private function clasificarRubrosPdf(array $detalle, $versionCuentas): array{
        $cuentasFun = [];
        $cuentasInv = [];
        $resumen = [];
        $cache = [];
        $sumDetalle = 0.0;

        $nombreCuenta = function(string $codigo) use (&$cache, $versionCuentas): string {
            if(!isset($cache["cta:$codigo"])){
                $cache["cta:$codigo"] = $this->select(
                    "SELECT nombre FROM cuentasccpet WHERE codigo = ? AND version = ? LIMIT 1",
                    [$codigo, $versionCuentas]
                )["nombre"] ?? "";
            }
            return $cache["cta:$codigo"];
        };

        foreach($detalle as $rubro){
            $valor = floatval($rubro["saldo"] ?? 0);
            $sumDetalle += $valor;

            $cuentaCod = (string) ($rubro["cuenta"]["codigo"] ?? "");
            $cuentaNom = (string) ($rubro["cuenta"]["nombre"] ?? "");
            $fuenteCod = (string) ($rubro["fuente"]["codigo"] ?? "");
            $fuenteNom = (string) ($rubro["fuente"]["nombre"] ?? "");
            $bpinCod = trim((string) ($rubro["bpim"]["codigo"] ?? ""));

            if($bpinCod === ""){
                $codTipoPresu = substr($cuentaCod, 0, 3);
                $codTipoGasto = substr($cuentaCod, 0, 5);
                $codDivision = substr($cuentaCod, 0, 8);
                $codSubdivision = substr($cuentaCod, 0, 11);

                $cuentasFun[] = [
                    "tipo_presu" => trim("$codTipoPresu - " . $nombreCuenta($codTipoPresu)),
                    "tipo_gasto" => trim("$codTipoGasto - " . $nombreCuenta($codTipoGasto)),
                    "division_gasto" => trim("$codDivision - " . $nombreCuenta($codDivision)),
                    "subdivision_gasto" => trim("$codSubdivision - " . $nombreCuenta($codSubdivision)),
                    "ccpet" => trim("$cuentaCod - $cuentaNom"),
                    "cpc" => (string) ($rubro["producto_servicio"]["codigo"] ?? ""),
                    "fuente" => trim("$fuenteCod - $fuenteNom"),
                    "valor" => $valor,
                ];
            }else{
                $codInd = (string) ($rubro["indicador"]["codigo"] ?? "");
                $codSector = substr($codInd, 0, 2);
                $codPrograma = substr($codInd, 0, 4);
                $codProducto = substr($codInd, 0, 7);

                if(!isset($cache["sec:$codSector"])){
                    $cache["sec:$codSector"] = $this->select("SELECT nombre FROM ccpetsectores WHERE codigo = ? LIMIT 1", [$codSector])["nombre"] ?? "";
                }
                if(!isset($cache["prg:$codPrograma"])){
                    $cache["prg:$codPrograma"] = $this->select(
                        "SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE ? LIMIT 1",
                        [$codPrograma]
                    ) ?: [];
                }
                if(!isset($cache["prd:$codProducto"])){
                    $cache["prd:$codProducto"] = $this->select(
                        "SELECT DISTINCT producto AS nombre FROM ccpetproductos WHERE cod_producto LIKE ? LIMIT 1",
                        [$codProducto]
                    )["nombre"] ?? "";
                }

                $prg = $cache["prg:$codPrograma"];
                $cuentasInv[] = [
                    "sector" => trim("$codSector - " . $cache["sec:$codSector"]),
                    "programa" => trim("$codPrograma - " . ($prg["nombre"] ?? "")),
                    "subprograma" => trim($codPrograma . ($prg["codigo_subprograma"] ?? "") . " - " . ($prg["nombre_subprograma"] ?? "")),
                    "producto" => trim("$codProducto - " . $cache["prd:$codProducto"]),
                    "indicador" => trim($codInd . " - " . ($rubro["indicador"]["nombre"] ?? "")),
                    "bpin" => trim($bpinCod . " - " . ($rubro["bpim"]["nombre"] ?? "")),
                    "meta" => trim(($rubro["meta"]["codigo"] ?? "") . " - " . ($rubro["meta"]["nombre"] ?? "")),
                    "fuente" => trim("$fuenteCod - $fuenteNom"),
                    "ccpet" => $cuentaCod,
                    "valor" => $valor,
                ];
            }

            // Reutiliza directamente el código y nombre armados por Rubros::getRubro()
            $codigoArmado = (string) ($rubro["codigo"] ?? "");
            if(!isset($resumen[$codigoArmado])){
                $resumen[$codigoArmado] = [
                    "codigo" => $codigoArmado,
                    "descripcion" => (string) ($rubro["nombre"] ?? ""),
                    "total" => 0.0,
                ];
            }
            $resumen[$codigoArmado]["total"] += $valor;
        }

        return [$cuentasFun, $cuentasInv, array_values($resumen), $sumDetalle];
    }

    private function selectContabilidadPdf(int $id): array{
        return $this->select_all(
            "SELECT
                cd.cuenta,
                COALESCE(NULLIF(cn.nombre, ''), 'Cuenta no creada') AS nombre_cuenta,
                cd.detalle,
                SUM(cd.valdebito) AS valdebito,
                SUM(cd.valcredito) AS valcredito
             FROM comprobante_det cd
             LEFT JOIN cuentasnicsp cn ON cn.cuenta = cd.cuenta
             WHERE cd.tipo_comp = ?
               AND cd.numerotipo = ?
               AND cd.cuenta IN (
                   SELECT cuenta_deb FROM tesoordenpago_cuenta WHERE id_orden = ?
                   UNION
                   SELECT cuenta_cred FROM tesoordenpago_cuenta WHERE id_orden = ?
                   UNION
                   SELECT '1906040001'
               )
             GROUP BY cd.cuenta, cd.detalle
             ORDER BY cd.id_det ASC",
            [$this->tipoComprobante, $id, $id, $id]
        );
    }

    private function selectFirmasPdf(string $vigencia, string $nombreBeneficiario): array{
        $rows = $this->select_all(
            "SELECT
                f.id_cargo,
                pt.cedulanit,
                pc.nombrecargo AS cargo
             FROM pptofirmas f
             LEFT JOIN planestructura_terceros pt ON pt.codcargo = f.id_cargo AND pt.estado = 'S'
             LEFT JOIN planaccargos pc ON pc.codcargo = f.id_cargo
             WHERE f.id_comprobante = '8' AND f.vigencia = ?",
            [$vigencia]
        );

        $firmas = [];
        foreach($rows as $row){
            if(intval($row["id_cargo"]) === 0){
                $firmas[] = ["nombre" => $nombreBeneficiario, "cargo" => "Beneficiario"];
            }else{
                $tercero = !empty($row["cedulanit"]) ? getTercero($row["cedulanit"]) : [];
                $firmas[] = ["nombre" => $tercero["nombre"] ?? "", "cargo" => $row["cargo"] ?? ""];
            }
        }
        return $firmas;
    }
}
