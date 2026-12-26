<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

/**
 * El cierre por guardar, como lo envía la pantalla: fecha (el día que se
 * cierra), billetes, monedas, cheques, consignaciones, observacion y
 * recaudo_visto (lo recaudado que mostraba la pantalla).
 *
 * Los totales del recaudo no se reciben: los calcula el servidor. La pantalla
 * anterior guardaba los que mandaba el navegador.
 */
final readonly class CierreCaja
{
    public const string INVALID_DATE = 'Elija un día válido para cerrar.';

    public const string FUTURE_DATE = 'No se puede cerrar un día que no ha llegado.';

    public const string INVALID_VALUE = 'Lo contado debe ser un número, sin valores negativos.';

    public const int OBSERVATION_LENGTH = 500;

    public function __construct(
        public string $date,
        public float $bills,
        public float $coins,
        public float $checks,
        public float $deposits,
        public string $observation,
        public float $seenTotal,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @param  string  $today  Y-m-d
     *
     * @throws InvalidCierreCaja si algo no sirve
     */
    public static function fromInput(array $input, string $today): self
    {
        $observation = (string) preg_replace('/\s*[\r\n]+\s*/', ' ', self::text($input, 'observacion'));
        if (mb_strlen($observation) > self::OBSERVATION_LENGTH) {
            throw new InvalidCierreCaja('La observación no puede pasar de '.self::OBSERVATION_LENGTH.' caracteres.');
        }

        return new self(
            self::day(self::text($input, 'fecha'), $today),
            self::amount($input, 'billetes'),
            self::amount($input, 'monedas'),
            self::amount($input, 'cheques'),
            self::amount($input, 'consignaciones'),
            $observation,
            self::amount($input, 'recaudo_visto'),
        );
    }

    /**
     * @throws InvalidCierreCaja si no es una fecha o es futura
     */
    public static function day(string $date, string $today): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidCierreCaja(self::INVALID_DATE);
        }
        if ($date > $today) {
            throw new InvalidCierreCaja(self::FUTURE_DATE);
        }

        return $date;
    }

    /** Lo que se contó en la caja: billetes, monedas y cheques. */
    public function countedCash(): float
    {
        return round($this->bills + $this->coins + $this->checks, 2);
    }

    public function counted(): float
    {
        return round($this->countedCash() + $this->deposits, 2);
    }

    /** Si la caja o el banco no dan lo recaudado, aunque el total sí. */
    public function differsFrom(RecaudoDia $day): bool
    {
        return $this->countedCash() !== $day->total(isCash: true) || $this->deposits !== $day->total(isCash: false);
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function amount(array $input, string $key): float
    {
        $value = str_replace(',', '', self::text($input, $key));
        if ($value === '') {
            return 0.0;
        }
        if (preg_match('/^\d{1,13}(\.\d*)?$/D', $value) !== 1) {
            throw new InvalidCierreCaja(self::INVALID_VALUE);
        }

        return round((float) $value, 2);
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}
