<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

/**
 * Whose a task is. It belongs to the position it was assigned to
 * (`planacresponsables.codcargo`), so whoever holds that position now
 * (`planestructura_terceros`) sees it and answers it, when the employee it was
 * assigned to is away or has left. The document of the row
 * (`usuariocon`) is who it was assigned to until somebody acts on it, and
 * from then on who did.
 *
 * - An open task stays with the employee it names while they hold the
 *   position, and also when nobody does, so no task is left without anybody.
 * - A finished one stays with who finished it, whatever position they hold
 *   now.
 * - Who has a row of their own in a task does not get those of the others who
 *   share the position: each one was assigned theirs.
 */
final readonly class AlcanceTarea
{
    /** Over `planacresponsables` as p; its parameters are those of bindings(). */
    public const string SQL = "((p.usuariocon = ? AND (
            p.estado NOT IN ('AN', 'AR', 'CN', 'LN')
            OR p.codcargo IN (SELECT e.codcargo FROM planestructura_terceros e WHERE e.cedulanit = ? AND e.estado = 'S')
            OR p.codcargo NOT IN (SELECT e.codcargo FROM planestructura_terceros e WHERE e.estado = 'S')))
        OR (p.codcargo IN (SELECT e.codcargo FROM planestructura_terceros e WHERE e.cedulanit = ? AND e.estado = 'S')
            AND (p.tipot, p.codradicacion) NOT IN (SELECT o.tipot, o.codradicacion FROM planacresponsables o WHERE o.usuariocon = ?)))";

    /**
     * @return list<string>
     */
    public static function bindings(string $document): array
    {
        return [$document, $document, $document, $document];
    }
}
