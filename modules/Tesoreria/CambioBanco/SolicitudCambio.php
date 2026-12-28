<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Search\SearchInput;
use Modules\Tesoreria\Egreso\FormaPago;

/**
 * A qué cuenta pide el usuario pasar un documento, y por qué.
 */
final readonly class SolicitudCambio
{
    public const string CHEQUE = FormaPago::CHEQUE;

    public const string TRANSFER = FormaPago::TRANSFER;

    /** Cómo se puede pagar después del cambio. */
    public const array METHODS = [self::TRANSFER => 'Transferencia', self::CHEQUE => 'Cheque'];

    public const int REASON_LENGTH = 400;

    /** Lo que cabe en las columnas de todos los pagos. */
    public const int REFERENCE_LENGTH = 30;

    /**
     * @param  string  $method  cheque o transferencia; '' en los recaudos
     * @param  string  $reference  el número del cheque o de la transferencia
     * @param  string  $version  DocumentoBanco::version() de lo que el usuario tenía en pantalla
     */
    public function __construct(
        public int $number,
        public string $account,
        public string $reason,
        public string $method = '',
        public string $reference = '',
        public string $version = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  documento, cuenta (contable), causa, version y, en los pagos, forma y referencia
     *
     * @throws InvalidCambioBanco
     */
    public static function fromInput(array $input, bool $isPayment): self
    {
        $fields = new SearchInput($input);
        $method = $isPayment ? $fields->choice('forma', self::METHODS) : '';
        $reference = $isPayment ? $fields->text('referencia') : '';
        $reason = $fields->text('causa');

        $refusal = match (true) {
            $isPayment && $method === '' => 'Seleccione la forma de pago.',
            $fields->text('cuenta') === '' => 'Seleccione la cuenta bancaria.',
            $method === self::CHEQUE && $reference === '' => 'Escriba el número del cheque.',
            mb_strlen($reference) > self::REFERENCE_LENGTH => 'El número del cheque o de la transferencia es demasiado largo.',
            $reason === '' => 'Escriba la causa del cambio.',
            mb_strlen($reason) > self::REASON_LENGTH => 'La causa del cambio es demasiado larga.',
            default => '',
        };
        if ($refusal !== '') {
            throw new InvalidCambioBanco($refusal);
        }

        return new self($fields->number('documento') ?? 0, $fields->text('cuenta'), $reason, $method, $reference, $fields->text('version'));
    }
}
