<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

use Modules\Tesoreria\PagoTerceros\ConceptoPago;

/**
 * Lo que se declara: una retención, un ingreso para terceros o un descuento de
 * la nómina.
 */
final readonly class ConceptoDeclarado
{
    public const string WITHHOLDING = ConceptoPago::WITHHOLDING;

    public const string INCOME = ConceptoPago::INCOME;

    public const string DISCOUNT = 'D';

    public const array KINDS = [self::WITHHOLDING => 'Retenciones', self::INCOME => 'Ingresos', self::DISCOUNT => 'Descuentos de nómina'];

    /** El destino de los descuentos de la nómina. */
    public const string PAYROLL = 'NO';

    /** El filtro de los que no tienen destino. */
    public const string NO_DESTINATION = 'O';

    public const array DESTINATIONS = [...ConceptoPago::DESTINATIONS, self::NO_DESTINATION => 'Otros', self::PAYROLL => 'Nómina'];

    /**
     * @param  string  $movement  con lo que lo guardan los documentos: el id de la retención; el código, en los demás
     * @param  list<string>  $destinations  a quién le corresponde (N, D, M o PAYROLL); vacío si no se definió
     * @param  string  $beneficiary  a quién se le gira el descuento de la nómina
     */
    public function __construct(
        public string $kind,
        public string $movement,
        public string $code,
        public string $name,
        public array $destinations = [],
        public string $beneficiary = '',
    ) {
    }

    public function key(): string
    {
        return "{$this->kind}-{$this->code}";
    }

    public function label(): string
    {
        return "{$this->key()} - {$this->name}";
    }

    public function destinationLabel(): string
    {
        return $this->destinations === []
            ? self::DESTINATIONS[self::NO_DESTINATION]
            : implode(', ', array_map(static fn (string $destination): string => self::DESTINATIONS[$destination], $this->destinations));
    }

    /**
     * @param  string  $destination  una llave de DESTINATIONS; '' los admite todos
     */
    public function isFor(string $destination): bool
    {
        return $destination === ''
            || ($destination === self::NO_DESTINATION ? $this->destinations === [] : in_array($destination, $this->destinations, true));
    }

    /**
     * @return array{key: string, kind: string, label: string, destinations: list<string>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key(),
            'kind' => $this->kind,
            'label' => $this->label(),
            'destinations' => $this->destinations === [] ? [self::NO_DESTINATION] : $this->destinations,
        ];
    }
}
