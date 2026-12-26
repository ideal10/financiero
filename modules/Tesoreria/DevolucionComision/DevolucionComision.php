<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

/**
 * A commission refund as the Crear screen posts it: the date, the
 * obligation it refunds, the bank account the money comes back to, the
 * value and the detail. The obligation's value, beneficiary and the bank's
 * accounting account are read on the server (DevolucionComisionRecorder),
 * where the legacy screen took them from the form.
 */
final readonly class DevolucionComision
{
    public const string MISSING_DATA = 'Todos los campos con (*) son obligatorios!';

    public const string TOO_HIGH = 'El valor de devolución no puede ser mayor a lo que queda sin legalizar ni devolver de la obligación!';

    public function __construct(
        public string $date,
        public string $obligation,
        public string $bankAccountNumber,
        public float $value,
        public string $detail,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fecha (Y-m-d), obligacion, cuenta_bancaria, valor, detalle
     *
     * @throws InvalidDevolucionComision when a required field is missing, as the legacy screen refused it
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = $text('fecha');
        $value = $text('valor');

        // The legacy screen compared the value with "" in JavaScript, so 0 counted as missing too.
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1
            || preg_match('/^\d+$/', $text('obligacion')) !== 1
            || $text('cuenta_bancaria') === ''
            || $text('detalle') === ''
            || ! is_numeric($value) || (float) $value <= 0) {
            throw new InvalidDevolucionComision(self::MISSING_DATA);
        }

        return new self(
            $date,
            $text('obligacion'),
            $text('cuenta_bancaria'),
            // The legacy controller stored round($_POST['valor_devolucion'], 2).
            round((float) $value, 2),
            $text('detalle'),
        );
    }
}
