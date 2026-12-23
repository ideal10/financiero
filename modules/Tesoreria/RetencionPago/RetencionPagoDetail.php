<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * A stored withholding as Ver, Editar and the PDF show it: its header and
 * its lines, each with the stored codes and what the catalogs say they are.
 *
 * @phpstan-type Named array{code: string, name: string}
 * @phpstan-type Line array{id: int, causation: array{code: string, name: string, type: string}, income: array{code: string, name: string, type: string}, sgr: array{code: string, name: string, type: string}, account: Named, classifier: string, classifier_account: Named, source: Named, section: Named, destination: string, destination_label: string, percentage: float, stored: array{causation: string, income: string, sgr: string, account: string, classifier_account: string, source: string, section: string}}
 */
final readonly class RetencionPagoDetail
{
    /**
     * @param  list<Line>  $lines
     * @param  bool  $isThirdPartiesDefined  false en retenciones viejas que nunca dijeron si son de terceros
     */
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public string $type,
        public string $status,
        public float $value,
        public bool $forThirdParties,
        public bool $isVat,
        public bool $isPayroll,
        public string $destination,
        public string $participation,
        public array $lines,
        public bool $isThirdPartiesDefined = true,
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return $this->isActive() ? 'Activo' : 'Inactivo';
    }

    public function typeLabel(): string
    {
        return self::typeName($this->type);
    }

    /**
     * As the search listed it: S is Simple, anything else Compuesto.
     */
    public static function typeName(string $type): string
    {
        return $type === 'S' ? 'Simple' : 'Compuesto';
    }

    public function percentageTotal(): float
    {
        return round(array_sum(array_column($this->lines, 'percentage')), 6);
    }

    /**
     * A code and its name as the screens print them: "code - name", the
     * stored code alone when the catalog does not know it, and nothing for
     * a concept left empty (-1).
     *
     * @param  array{code: string, name: string}  $named
     */
    public static function label(array $named, string $stored): string
    {
        if ($named['code'] !== '') {
            return $named['code'].' - '.$named['name'];
        }

        return $stored === RetencionPagoLinea::NO_CONCEPT ? '' : $stored;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'value' => $this->value,
            'third_parties' => $this->forThirdParties,
            'third_parties_defined' => $this->isThirdPartiesDefined,
            'vat' => $this->isVat,
            'payroll' => $this->isPayroll,
            'destination' => $this->destination,
            'destination_label' => RetencionPagoLinea::destinationLabel($this->destination),
            'participation' => $this->participation,
            'lines' => $this->lines,
            'percentage_total' => $this->percentageTotal(),
        ];
    }
}
