<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Tesoreria\RetencionPago\RetencionDefinicion;

/**
 * Cuál retención es la de una línea ya guardada.
 *
 * `tesopagotercerosvigant_det.movimiento` guardaba el id de la retención y,
 * desde el 4 de diciembre de 2025, su código; los dos son números cortos que se
 * cruzan (el 13 es "Turismo" por id y "Honorarios" por código). La pantalla
 * anterior siempre lo leía como id, y mostraba otro nombre en los nuevos.
 */
final readonly class RetencionGuardada
{
    public const string CODES_SINCE = '2025-12-04';

    /**
     * @param  list<RetencionDefinicion>  $definitions
     * @param  array<string, list<string>>  $accounts  las cuentas que ha tenido cada concepto de ingreso (RI)
     */
    public function __construct(private array $definitions, private array $accounts)
    {
    }

    /**
     * Si solo sirve como id o como código, esa. Si sirve como los dos, la que
     * haya tenido la cuenta guardada; y si eso no decide, según la fecha.
     */
    public function find(string $movement, string $account, string $date): ?RetencionDefinicion
    {
        $byCode = array_find($this->definitions, static fn (RetencionDefinicion $definition): bool => $definition->code === $movement);
        $byId = array_find($this->definitions, static fn (RetencionDefinicion $definition): bool => $definition->id === $movement);
        if ($byCode === null || $byId === null) {
            return $byCode ?? $byId;
        }
        $hasCode = $this->hasAccount($byCode, $account);
        if ($hasCode !== $this->hasAccount($byId, $account)) {
            return $hasCode ? $byCode : $byId;
        }

        return $date >= self::CODES_SINCE ? $byCode : $byId;
    }

    private function hasAccount(RetencionDefinicion $definition, string $account): bool
    {
        return $account !== '' && array_any($definition->lines, fn ($line): bool => in_array($account, $this->accounts[$line->incomeConcept] ?? [], true));
    }
}
