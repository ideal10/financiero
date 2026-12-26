<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

/**
 * Lo que se le debe al tercero por un documento: la cuenta por pagar que se
 * descarga y cuánto (`tesopagoterceros_det`).
 */
final readonly class PagoLinea
{
    /**
     * @param  OrigenPago|null  $source  null en los pagos que no lo guardaban
     * @param  int  $document  el número del documento; 0 si no se guardó
     * @param  string  $date  cuándo se practicó o se liquidó (Y-m-d); vacía en lo ya guardado
     */
    public function __construct(
        public ConceptoPago $concept,
        public ?OrigenPago $source,
        public int $document,
        public string $date,
        public string $costCenter,
        public string $account,
        public float $value,
    ) {
    }

    public function sourceLabel(): string
    {
        return $this->document === 0 && $this->source === null
            ? ''
            : trim(($this->source?->label() ?? 'Documento').($this->document === 0 ? '' : ' '.$this->document));
    }

    /**
     * Las líneas agrupadas por concepto, para la pantalla, el PDF y la auditoría.
     *
     * @param  list<self>  $lines
     * @return list<array{kind: string, movement: string, code: string, name: string, destination: string, destination_label: string, total: float, lines: list<array{source: string, date: string, cost_center: string, account: string, value: float}>}>
     */
    public static function byConcept(array $lines): array
    {
        $groups = [];
        foreach ($lines as $line) {
            $concept = $line->concept;
            $groups[$concept->key()] ??= [
                'kind' => $concept->kind,
                'movement' => $concept->movement,
                'code' => $concept->code,
                'name' => $concept->name,
                'destination' => $concept->destination,
                'destination_label' => ConceptoPago::DESTINATIONS[$concept->destination] ?? '',
                'total' => 0.0,
                'lines' => [],
            ];
            $groups[$concept->key()]['total'] = round($groups[$concept->key()]['total'] + $line->value, 2);
            $groups[$concept->key()]['lines'][] = [
                'source' => $line->sourceLabel(),
                'date' => $line->date,
                'cost_center' => $line->costCenter,
                'account' => $line->account,
                'value' => $line->value,
            ];
        }

        return array_values($groups);
    }
}
