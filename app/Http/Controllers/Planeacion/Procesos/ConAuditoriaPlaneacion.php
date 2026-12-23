<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Quién, cuándo y desde qué opción del menú, para la auditoría de los
 * procesos de Planeación.
 */
trait ConAuditoriaPlaneacion
{
    private function auditoria(string $ruta): AuditContext
    {
        $opcion = $_SESSION['opciones_permisos'][$ruta] ?? [];

        return new AuditContext(
            (int) ($opcion['modulo'] ?? 0),
            (int) ($opcion['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    /**
     * El detalle como lo recibe HelperVarios::auditoria(), que lo vuelve a codificar.
     *
     * @return array<string, mixed>
     */
    private function detalle(AuditDetail $detalle): array
    {
        return json_decode($detalle->toJson(), true, flags: JSON_THROW_ON_ERROR);
    }
}
