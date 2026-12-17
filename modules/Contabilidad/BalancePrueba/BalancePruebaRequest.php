<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

use InvalidArgumentException;

/**
 * The Balance de Prueba screen's filters as it posts them: nivel, fecha and
 * fecha2 (Y-m-d), cuenta1 and cuenta2, centros (cost center codes), cierre,
 * sin_reversion, origen (entidad, agregado or externo) and externo (the
 * external entity's network code).
 */
final readonly class BalancePruebaRequest
{
    /** The legacy screen refused periods before the ledgers it adds up start. */
    private const int FIRST_YEAR = 2018;

    private function __construct(
        public BalancePruebaCriteria $criteria,
        public string $source,
        public string $externalCode,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');
        $flag = fn (string $key): bool => $text($key) === '1';

        $dateFrom = $text('fecha');
        $dateTo = $text('fecha2');
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Las fechas no son válidas.');
            }
            if ((int) substr($date, 0, 4) < self::FIRST_YEAR) {
                throw new InvalidArgumentException('Las fechas deben ser mayores del 2017.');
            }
        }
        if ($dateFrom > $dateTo) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }

        $level = (int) $text('nivel');
        if ($level < 1) {
            throw new InvalidArgumentException('Seleccione el nivel.');
        }

        foreach (['cuenta1', 'cuenta2'] as $key) {
            if (preg_match('/^\d*$/', $text($key)) !== 1) {
                throw new InvalidArgumentException('Las cuentas solo llevan números.');
            }
        }

        $source = $text('origen') === '' ? BalancePruebaSource::ENTITY : $text('origen');
        if (! in_array($source, [BalancePruebaSource::ENTITY, BalancePruebaSource::AGGREGATE, BalancePruebaSource::EXTERNAL], true)) {
            throw new InvalidArgumentException('El origen no es válido.');
        }
        if ($source === BalancePruebaSource::EXTERNAL && $text('externo') === '') {
            throw new InvalidArgumentException('Seleccione la entidad externa.');
        }

        $costCenters = is_array($input['centros'] ?? null) ? $input['centros'] : explode(',', $text('centros'));
        $costCenters = $source === BalancePruebaSource::ENTITY
            ? array_values(array_filter(array_map(fn (mixed $code): string => trim(is_scalar($code) ? (string) $code : ''), $costCenters), fn (string $code): bool => $code !== ''))
            : [];

        return new self(
            new BalancePruebaCriteria($level, $dateFrom, $dateTo, $text('cuenta1'), $text('cuenta2'), $costCenters, $flag('cierre'), $flag('sin_reversion')),
            $source,
            $source === BalancePruebaSource::EXTERNAL ? $text('externo') : '',
        );
    }
}
