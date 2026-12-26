<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

/**
 * Una retención o un ingreso que se le paga al tercero.
 */
final readonly class ConceptoPago
{
    public const string WITHHOLDING = 'R';

    public const string INCOME = 'I';

    public const array KINDS = [self::WITHHOLDING => 'Retención', self::INCOME => 'Ingreso'];

    public const array DESTINATIONS = ['N' => 'Nacional', 'D' => 'Departamental', 'M' => 'Municipal'];

    /**
     * @param  string  $kind  WITHHOLDING o INCOME
     * @param  string  $movement  lo que guarda `tesopagoterceros_det.movimiento`: el id de la retención o el código del ingreso
     * @param  string  $destination  N, D o M; vacío si no se definió. En una retención compuesta, solo se paga la parte de ese destino
     */
    public function __construct(
        public string $kind,
        public string $movement,
        public string $code,
        public string $name,
        public string $destination = '',
    ) {
    }

    public function key(): string
    {
        return "{$this->kind}-{$this->movement}-{$this->destination}";
    }

    /**
     * Como sale en el comprobante: "R - 01 - RETENCION TURISMO".
     */
    public function label(): string
    {
        return "{$this->kind} - {$this->code} - {$this->name}";
    }
}
