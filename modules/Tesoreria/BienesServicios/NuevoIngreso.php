<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use DateTimeImmutable;

/**
 * Lo que la persona elige al recaudar una liquidación de bienes y servicios:
 * la fecha, dónde entró el dinero, el concepto y las retenciones que agrega.
 * Lo demás (tercero, ingresos, IVA, retenciones de la liquidación y valores)
 * lo lee el servidor de la liquidación. Al editar no se cambian la liquidación
 * ni las retenciones.
 */
final readonly class NuevoIngreso
{
    /** Lo que cabe en `teso_ingreso_bienes_servicios.concepto`. */
    public const int CONCEPT_LENGTH = 300;

    /**
     * @param  string  $mode  Ingreso::BANK o CASH
     * @param  string  $account  la cuenta contable del banco; en caja no se usa
     * @param  list<array{id: string, percentage: string, value: float}>  $withholdings  las agregadas, por `tesoretenciones.id`
     */
    public function __construct(
        public string $date,
        public int $settlement,
        public string $mode,
        public string $account,
        public string $concept,
        public array $withholdings = [],
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha (Y-m-d), liquidacion, forma, cuenta, concepto y retenciones (JSON de {id, percentage, value})
     *
     * @throws InvalidIngreso si falta algo
     */
    public static function fromInput(array $input): self
    {
        $receipt = self::draft($input);
        if ($receipt->mode === Ingreso::BANK && $receipt->account === '') {
            throw new InvalidIngreso('Elija la cuenta en la que se recaudó.');
        }
        if ($receipt->concept === '') {
            throw new InvalidIngreso('Escriba el concepto.');
        }
        if (mb_strlen($receipt->concept) > self::CONCEPT_LENGTH) {
            throw new InvalidIngreso('El concepto no puede pasar de '.self::CONCEPT_LENGTH.' caracteres.');
        }
        if (count($receipt->withholdings) !== count(self::rows($input))) {
            throw new InvalidIngreso('Cada retención debe tener un valor mayor a cero.');
        }

        return $receipt;
    }

    /**
     * Lo mismo mientras se llena: sin exigir la cuenta ni el concepto, y sin
     * contar las retenciones que todavía no tienen valor.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidIngreso si falta la fecha o la liquidación, o un porcentaje no sirve
     */
    public static function draft(array $input): self
    {
        $date = self::text($input, 'fecha');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidIngreso('La fecha es obligatoria.');
        }
        $settlement = self::text($input, 'liquidacion');
        if (! ctype_digit($settlement) || (int) $settlement < 1) {
            throw new InvalidIngreso('Elija la liquidación que se recauda.');
        }
        $mode = self::text($input, 'forma') === Ingreso::CASH ? Ingreso::CASH : Ingreso::BANK;
        $withholdings = [];
        foreach (self::rows($input) as $row) {
            $percentage = self::text($row, 'percentage');
            if (! is_numeric($percentage) || (float) $percentage < 0 || (float) $percentage > 100) {
                throw new InvalidIngreso('El porcentaje de una retención debe estar entre 0 y 100.');
            }
            $value = str_replace(',', '', self::text($row, 'value'));
            if (is_numeric($value) && round((float) $value, 2) > 0) {
                $withholdings[] = ['id' => self::text($row, 'id'), 'percentage' => $percentage, 'value' => round((float) $value, 2)];
            }
        }

        return new self($date, (int) $settlement, $mode, $mode === Ingreso::CASH ? '' : self::text($input, 'cuenta'), self::text($input, 'concepto'), $withholdings);
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return list<array<array-key, mixed>>
     */
    private static function rows(array $input): array
    {
        $rows = json_decode(self::text($input, 'retenciones'), true);

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }
}
