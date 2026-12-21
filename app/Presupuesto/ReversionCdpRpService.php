<?php

declare(strict_types=1);

namespace App\Presupuesto;

use mysqli;
use RuntimeException;
use Throwable;

/**
 * Servicio transaccional para reversión de RP/CDP y liberación automática
 * del estado del CDP cuando un RP asociado es reversado.
 */
final class ReversionCdpRpService
{
    /**
     * Normaliza una fecha DD/MM/YYYY o YYYY-MM-DD a formato ISO YYYY-MM-DD.
     */
    public static function normalizarFecha(string $fecha): string
    {
        $fecha = trim($fecha);

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $fecha, $m)) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha)) {
            return $fecha;
        }

        throw new RuntimeException('La fecha suministrada no tiene un formato válido (DD/MM/YYYY).');
    }

    /**
     * Calcula el saldo disponible de un CDP usando la misma conexión activa
     * (compatible con transacciones no confirmadas).
     */
    public static function consultarSaldoCdp(mysqli $db, int $cdpConsvigencia, string $vigencia, string $fechaCorte = ''): float
    {
        if ($fechaCorte === '') {
            $fechaCorte = $vigencia . '-12-31';
        }

        $stmt = $db->prepare(
            "SELECT fx_ccpet_saldodisponibilidad(?, ?, '%', ?, '%', '%', '%', '%', '%', '%', '%', '%') AS saldo"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la consulta de saldo del CDP: ' . $db->error);
        }

        $stmt->bind_param('iss', $cdpConsvigencia, $vigencia, $fechaCorte);
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo calcular el saldo del CDP: ' . $err);
        }

        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        return $row !== null && $row['saldo'] !== null ? round((float) $row['saldo'], 2) : 0.0;
    }

    /**
     * Obtiene el consecutivo del CDP ligado a un RP (movimiento 201).
     */
    public static function obtenerIdCdpDeRp(mysqli $db, int $rpConsvigencia, string $vigencia): int
    {
        $stmt = $db->prepare(
            "SELECT idcdp FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la búsqueda del CDP asociado al RP: ' . $db->error);
        }

        $stmt->bind_param('is', $rpConsvigencia, $vigencia);
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo consultar el CDP asociado al RP: ' . $err);
        }

        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        return $row !== null ? (int) $row['idcdp'] : 0;
    }

    /**
     * Si el CDP se encontraba en estado 'C' (Completo) y ahora posee saldo disponible > 0,
     * lo devuelve a estado 'S' (Activo/Disponible) para permitir su uso o reversión.
     */
    public static function liberarCdpSiTieneSaldo(mysqli $db, int $cdpConsvigencia, string $vigencia, string $fechaCorte = ''): bool
    {
        if ($cdpConsvigencia <= 0 || $vigencia === '') {
            return false;
        }

        $saldo = self::consultarSaldoCdp($db, $cdpConsvigencia, $vigencia, $fechaCorte);
        if ($saldo <= 0.0) {
            return false;
        }

        $stmt = $db->prepare(
            "UPDATE ccpetcdp SET estado = 'S' WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' AND estado = 'C'"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la liberación del CDP: ' . $db->error);
        }

        $stmt->bind_param('is', $cdpConsvigencia, $vigencia);
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            throw new RuntimeException('No se pudo liberar el CDP asociado: ' . $err);
        }

        $affected = $stmt->affected_rows;
        $stmt->close();

        return $affected > 0;
    }

    /**
     * Ejecuta la reversión de un RP (movimientos 401/402) dentro de una transacción
     * y libera automáticamente el CDP asociado si queda con saldo > 0.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function reversarRp(mysqli $db, array $payload): array
    {
        $vigencia = trim((string) ($payload['vigencia'] ?? ''));
        $consecutivo = (int) ($payload['consecutivo'] ?? 0);
        $tipoMov = trim((string) ($payload['tipoDeMovimiento'] ?? ''));
        $fecha = self::normalizarFecha((string) ($payload['fecha'] ?? ''));
        $tercero = trim((string) ($payload['tercero'] ?? ''));
        $contrato = trim((string) ($payload['contrato'] ?? ''));
        $objeto = trim((string) ($payload['objeto'] ?? ''));
        $banco = trim((string) ($payload['banco'] ?? ''));
        $user = trim((string) ($payload['user'] ?? ''));
        $cdpNomina = (string) ($payload['cdpNomina'] ?? '');
        $detallesRp = is_array($payload['detallesRp'] ?? null) ? $payload['detallesRp'] : [];
        $valorRev = is_array($payload['valorRev'] ?? null) ? $payload['valorRev'] : [];

        if ($vigencia === '' || $consecutivo <= 0 || !in_array($tipoMov, ['401', '402'], true)) {
            throw new RuntimeException('Datos inválidos para reversar el Registro Presupuestal.');
        }

        if (count($detallesRp) === 0) {
            throw new RuntimeException('El Registro Presupuestal no tiene detalles para reversar.');
        }

        $idCdp = (int) ($payload['cdp'] ?? 0);
        if ($idCdp <= 0) {
            $idCdp = self::obtenerIdCdpDeRp($db, $consecutivo, $vigencia);
        }

        $totalReversado = 0.0;
        foreach ($detallesRp as $idx => $_det) {
            $val = isset($valorRev[$idx]) ? (float) $valorRev[$idx] : 0.0;
            if ($val < 0) {
                throw new RuntimeException('El valor a reversar no puede ser menor a cero.');
            }
            $totalReversado += $val;
        }

        if ($totalReversado <= 0.0) {
            throw new RuntimeException('Debe existir al menos un valor mayor a cero para reversar el RP.');
        }

        $db->begin_transaction();
        try {
            $estado = 'R';

            $stmtUpd = $db->prepare("UPDATE ccpetrp SET estado = 'R' WHERE consvigencia = ? AND vigencia = ?");
            if (!$stmtUpd) {
                throw new RuntimeException($db->error);
            }
            $stmtUpd->bind_param('is', $consecutivo, $vigencia);
            if (!$stmtUpd->execute()) {
                $err = $stmtUpd->error;
                $stmtUpd->close();
                throw new RuntimeException($err);
            }
            $stmtUpd->close();

            if ($cdpNomina === 'checked' && $idCdp > 0) {
                $stmtNom = $db->prepare("UPDATE hum_nom_cdp_rp SET rp = ? WHERE cdp = ? AND vigencia = ?");
                if ($stmtNom) {
                    $stmtNom->bind_param('iis', $consecutivo, $idCdp, $vigencia);
                    $stmtNom->execute();
                    $stmtNom->close();
                }
            }

            if ($banco !== '') {
                $stmtBanco = $db->prepare(
                    "INSERT INTO ccpetrp_banco(vigencia, consvigencia, banco, estado) VALUES (?, ?, ?, 'S')"
                );
                if ($stmtBanco) {
                    $stmtBanco->bind_param('sis', $vigencia, $consecutivo, $banco);
                    $stmtBanco->execute();
                    $stmtBanco->close();
                }
            }

            // Evita duplicar clave primaria (vigencia, consvigencia, tipo_mov) si ya hubo una reversión parcial previa
            $stmtCheck = $db->prepare(
                "SELECT 1 FROM ccpetrp WHERE vigencia = ? AND consvigencia = ? AND tipo_mov = ? LIMIT 1"
            );
            if (!$stmtCheck) {
                throw new RuntimeException($db->error);
            }
            $stmtCheck->bind_param('sis', $vigencia, $consecutivo, $tipoMov);
            $stmtCheck->execute();
            $resCheck = $stmtCheck->get_result();
            $yaExisteCabecera = $resCheck && $resCheck->num_rows > 0;
            $stmtCheck->close();

            if (!$yaExisteCabecera) {
                $totalRpCab = (float) ($payload['totalRp'] ?? 0);
                $supervisor = '';
                $stmtCab = $db->prepare(
                    "INSERT INTO ccpetrp (vigencia, consvigencia, idcdp, estado, fecha, tercero, valor, saldo, contrato, vigenciacdp, tipo_mov, detalle, user, supervisor)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                if (!$stmtCab) {
                    throw new RuntimeException($db->error);
                }
                $stmtCab->bind_param(
                    'siisssddssssss',
                    $vigencia,
                    $consecutivo,
                    $idCdp,
                    $estado,
                    $fecha,
                    $tercero,
                    $totalRpCab,
                    $totalRpCab,
                    $contrato,
                    $vigencia,
                    $tipoMov,
                    $objeto,
                    $user,
                    $supervisor
                );
                if (!$stmtCab->execute()) {
                    $err = $stmtCab->error;
                    $stmtCab->close();
                    throw new RuntimeException($err);
                }
                $stmtCab->close();
            }

            $stmtDet = $db->prepare(
                "INSERT INTO ccpetrp_detalle (
                    vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado,
                    tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim,
                    seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$stmtDet) {
                throw new RuntimeException($db->error);
            }

            $saldoLiberado = 0.0;
            $codigoPoliticap = '';

            foreach ($detallesRp as $x => $det) {
                $valor = isset($valorRev[$x]) ? round((float) $valorRev[$x], 2) : 0.0;
                $saldo = $valor;
                $rubro = trim((string) ($det[3] ?? ''));
                $productoservicio = trim((string) ($det[4] ?? ''));
                $fuente = trim((string) ($det[5] ?? ''));
                $indicadorProducto = trim((string) ($det[11] ?? ''));
                $medioPago = trim((string) ($det[12] ?? ''));
                $codigoVigenciag = trim((string) ($det[14] ?? ''));
                $bpim = trim((string) ($det[16] ?? ''));
                if ($bpim === 'null') {
                    $bpim = '';
                }
                $seccionPresupuestal = trim((string) ($det[17] ?? ''));
                $tipoGasto = trim((string) ($det[18] ?? ''));
                $divipola = trim((string) ($det[19] ?? ''));
                $chip = trim((string) ($det[20] ?? ''));
                $area = isset($det[21]) && $det[21] !== '' && $det[21] !== 'null' ? trim((string) $det[21]) : null;
                $detalleSectorial = trim((string) ($det[22] ?? ''));
                $meta = trim((string) ($det[23] ?? ''));

                $stmtDet->bind_param(
                    'sisssdsddsssssssssssss',
                    $vigencia,
                    $consecutivo,
                    $rubro,
                    $productoservicio,
                    $fuente,
                    $valor,
                    $estado,
                    $saldo,
                    $saldoLiberado,
                    $tipoMov,
                    $indicadorProducto,
                    $medioPago,
                    $codigoVigenciag,
                    $codigoPoliticap,
                    $bpim,
                    $seccionPresupuestal,
                    $tipoGasto,
                    $divipola,
                    $chip,
                    $area,
                    $detalleSectorial,
                    $meta
                );
                if (!$stmtDet->execute()) {
                    $err = $stmtDet->error;
                    $stmtDet->close();
                    throw new RuntimeException($err);
                }
            }
            $stmtDet->close();

            $cdpLiberado = self::liberarCdpSiTieneSaldo($db, $idCdp, $vigencia);

            $db->commit();

            return [
                'ok' => true,
                'consecutivo' => $consecutivo,
                'idcdp' => $idCdp,
                'cdp_liberado' => $cdpLiberado,
            ];
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Ejecuta la reversión de un CDP (movimientos 401/402) dentro de una transacción,
     * validando montos, manteniendo estado = 'R' en ccpetcdp (comportamiento actual)
     * e insertando todas las columnas requeridas en ccpetcdp_detalle.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function reversarCdp(mysqli $db, array $payload): array
    {
        $vigencia = trim((string) ($payload['vigencia'] ?? ''));
        $consecutivo = (int) ($payload['consecutivo'] ?? 0);
        $tipoMov = trim((string) ($payload['tipoDeMovimiento'] ?? ''));
        $fecha = self::normalizarFecha((string) ($payload['fecha'] ?? ''));
        $solicita = trim((string) ($payload['solicita'] ?? ''));
        $objeto = trim((string) ($payload['objeto'] ?? ''));
        $user = trim((string) ($payload['user'] ?? ''));
        $detallesCdp = is_array($payload['detallesCdp'] ?? null) ? $payload['detallesCdp'] : [];
        $valorRev = is_array($payload['valorRev'] ?? null) ? $payload['valorRev'] : [];

        if ($vigencia === '' || $consecutivo <= 0 || !in_array($tipoMov, ['401', '402'], true)) {
            throw new RuntimeException('Datos inválidos para reversar el CDP.');
        }

        if ($objeto === '') {
            throw new RuntimeException('Debe indicar una descripción para la reversión del CDP.');
        }

        if (count($detallesCdp) === 0) {
            throw new RuntimeException('El CDP no tiene detalles cargados para reversar.');
        }

        $totalReversado = 0.0;
        foreach ($detallesCdp as $idx => $_det) {
            $val = isset($valorRev[$idx]) ? round((float) $valorRev[$idx], 2) : 0.0;
            if ($val < 0) {
                throw new RuntimeException('El valor a reversar no puede ser menor a cero.');
            }
            $totalReversado += $val;
        }

        if ($totalReversado <= 0.0) {
            throw new RuntimeException('El valor total a reversar debe ser mayor a cero.');
        }

        $saldoDisponible = self::consultarSaldoCdp($db, $consecutivo, $vigencia);
        if ($saldoDisponible <= 0.0) {
            throw new RuntimeException('El CDP seleccionado no tiene saldo disponible para reversar.');
        }

        if (round($totalReversado, 2) > round($saldoDisponible, 2) + 0.01) {
            throw new RuntimeException(
                'El valor total a reversar supera el saldo disponible del CDP (' . number_format($saldoDisponible, 2, '.', ',') . ').'
            );
        }

        $db->begin_transaction();
        try {
            $estado = 'R';

            $stmtUpd = $db->prepare("UPDATE ccpetcdp SET estado = 'R' WHERE consvigencia = ? AND vigencia = ?");
            if (!$stmtUpd) {
                throw new RuntimeException($db->error);
            }
            $stmtUpd->bind_param('is', $consecutivo, $vigencia);
            if (!$stmtUpd->execute()) {
                $err = $stmtUpd->error;
                $stmtUpd->close();
                throw new RuntimeException($err);
            }
            $stmtUpd->close();

            $stmtCheck = $db->prepare(
                "SELECT 1 FROM ccpetcdp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov LIKE '4%' LIMIT 1"
            );
            if (!$stmtCheck) {
                throw new RuntimeException($db->error);
            }
            $stmtCheck->bind_param('is', $consecutivo, $vigencia);
            $stmtCheck->execute();
            $resCheck = $stmtCheck->get_result();
            $yaExisteCabecera = $resCheck && $resCheck->num_rows > 0;
            $stmtCheck->close();

            if (!$yaExisteCabecera) {
                $totalCdpCab = (float) ($payload['totalCdp'] ?? 0);
                $stmtCab = $db->prepare(
                    "INSERT INTO ccpetcdp (vigencia, consvigencia, fecha, valor, estado, solicita, objeto, saldo, tipo_mov, user)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                if (!$stmtCab) {
                    throw new RuntimeException($db->error);
                }
                $stmtCab->bind_param(
                    'sisdsssdss',
                    $vigencia,
                    $consecutivo,
                    $fecha,
                    $totalCdpCab,
                    $estado,
                    $solicita,
                    $objeto,
                    $totalCdpCab,
                    $tipoMov,
                    $user
                );
                if (!$stmtCab->execute()) {
                    $err = $stmtCab->error;
                    $stmtCab->close();
                    throw new RuntimeException($err);
                }
                $stmtCab->close();
            }

            $stmtDet = $db->prepare(
                "INSERT INTO ccpetcdp_detalle (
                    vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado,
                    tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim,
                    seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$stmtDet) {
                throw new RuntimeException($db->error);
            }

            $saldoLiberado = 0.0;
            $codigoPoliticap = '';

            foreach ($detallesCdp as $x => $det) {
                $valor = isset($valorRev[$x]) ? round((float) $valorRev[$x], 2) : 0.0;
                $saldo = $valor;
                $rubro = trim((string) ($det[3] ?? ''));
                $productoservicio = trim((string) ($det[4] ?? ''));
                $fuente = trim((string) ($det[5] ?? ''));
                $indicadorProducto = trim((string) ($det[11] ?? ''));
                $medioPago = trim((string) ($det[12] ?? ''));
                $codigoVigenciag = trim((string) ($det[14] ?? ''));
                $bpim = trim((string) ($det[16] ?? ''));
                if ($bpim === 'null') {
                    $bpim = '';
                }
                $seccionPresupuestal = trim((string) ($det[17] ?? ''));
                $tipoGasto = trim((string) ($det[18] ?? ''));
                $divipola = trim((string) ($det[19] ?? ''));
                $chip = trim((string) ($det[20] ?? ''));
                $area = isset($det[21]) && $det[21] !== '' && $det[21] !== 'null' ? trim((string) $det[21]) : null;
                $detalleSectorial = trim((string) ($det[22] ?? ''));
                $meta = trim((string) ($det[23] ?? ''));

                $stmtDet->bind_param(
                    'sisssdsddsssssssssssss',
                    $vigencia,
                    $consecutivo,
                    $rubro,
                    $productoservicio,
                    $fuente,
                    $valor,
                    $estado,
                    $saldo,
                    $saldoLiberado,
                    $tipoMov,
                    $indicadorProducto,
                    $medioPago,
                    $codigoVigenciag,
                    $codigoPoliticap,
                    $bpim,
                    $seccionPresupuestal,
                    $tipoGasto,
                    $divipola,
                    $chip,
                    $area,
                    $detalleSectorial,
                    $meta
                );
                if (!$stmtDet->execute()) {
                    $err = $stmtDet->error;
                    $stmtDet->close();
                    throw new RuntimeException($err);
                }
            }
            $stmtDet->close();

            $db->commit();

            return [
                'ok' => true,
                'consecutivo' => $consecutivo,
                'total_reversado' => round($totalReversado, 2),
            ];
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }
}
