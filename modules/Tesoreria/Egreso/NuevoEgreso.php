<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use DateTimeImmutable;

/**
 * What the Crear screen posts for a new disbursement: the date, the
 * payment order, how it is paid (a bank account number and a cheque or
 * transfer number, cash, or a payment medium) and the concept. The order,
 * its values and the accounts are read again by the recorder; nothing
 * about money is taken from the form.
 */
final readonly class NuevoEgreso
{
    public const string MISSING_DATA = 'Falta información para guardar el egreso.';

    public const string CONCEPT_TOO_LONG = 'El concepto no puede pasar de 300 caracteres.';

    public const int CONCEPT_LENGTH = 300;

    public function __construct(
        public string $date,
        public string $order,
        public string $paymentType,
        public string $bankAccount,
        public string $document,
        public string $mediumId,
        public string $concept,
    ) {
    }

    /**
     * Reads fecha (Y-m-d), orden, tipo_pago (cheque, transferencia, caja or
     * medio), cuenta_bancaria, documento (cheque or transfer number), medio
     * and concepto.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidEgreso when a required field is missing or the date is not valid
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $egreso = new self(
            $text('fecha'),
            $text('orden'),
            $text('tipo_pago'),
            $text('cuenta_bancaria'),
            $text('documento'),
            $text('medio'),
            $text('concepto'),
        );

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $egreso->date);
        if ($date === false || $date->format('Y-m-d') !== $egreso->date || ! ctype_digit($egreso->order) || $egreso->concept === '') {
            throw new InvalidEgreso(self::MISSING_DATA);
        }
        if (mb_strlen($egreso->concept) > self::CONCEPT_LENGTH) {
            throw new InvalidEgreso(self::CONCEPT_TOO_LONG);
        }
        $complete = match ($egreso->paymentType) {
            FormaPago::CHEQUE, FormaPago::TRANSFER => $egreso->bankAccount !== '' && $egreso->document !== '',
            FormaPago::CASH => true,
            FormaPago::MEDIUM => $egreso->mediumId !== '',
            default => false,
        };
        if (! $complete) {
            throw new InvalidEgreso(self::MISSING_DATA);
        }

        return $egreso;
    }

    public function year(): string
    {
        return substr($this->date, 0, 4);
    }
}
