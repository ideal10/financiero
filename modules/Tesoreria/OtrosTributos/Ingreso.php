<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\Parametrizacion\Anomalia;

/**
 * Un ingreso de otros tributos (`tesoingresos`) como lo lista Buscar: sus
 * datos, los conceptos y cuentas de las líneas con que se contabiliza (las de
 * su última vigencia) y lo que está mal en su parametrización.
 */
final readonly class Ingreso
{
    public const array DESTINATIONS = ['' => 'OTROS', 'D' => 'DEPARTAMENTAL', 'M' => 'MUNICIPAL', 'N' => 'NACIONAL'];

    /**
     * @param  string  $type  S es simple; cualquier otro, compuesto
     * @param  string  $owner  Propio, De terceros o Sin definir
     * @param  string  $affectsBudget  Sí, No o Sin definir
     * @param  list<string>  $concepts  "código - nombre", sin repetir
     * @param  list<string>  $accounts  las cuentas presupuestales, sin repetir
     * @param  list<Anomalia>  $anomalias
     */
    public function __construct(
        public string $code,
        public string $name,
        public bool $isActive,
        public string $type,
        public string $incomeType,
        public string $owner,
        public string $destination,
        public string $affectsBudget,
        public array $concepts = [],
        public array $accounts = [],
        public array $anomalias = [],
    ) {
    }

    /**
     * @param  object  $row  fila de `tesoingresos` (codigo, nombre, tipo, estado, terceros, tipoIngreso, is_tercero, is_cuenta)
     * @param  list<object>  $lines  las líneas de su última vigencia (concepto, cuentapres), en orden de `id_det`
     * @param  array<string, string>  $conceptNames  por IngresoRepository::key()
     */
    public static function fromRow(object $row, array $lines, array $conceptNames, ?IngresoDiagnostico $diagnosis = null): self
    {
        $concepts = $accounts = [];
        foreach ($lines as $line) {
            $concept = (string) $line->concepto;
            $name = $conceptNames[IngresoRepository::key($concept)] ?? '';
            $concepts[] = $name === '' ? $concept : $concept.' - '.$name;
            $accounts[] = (string) $line->cuentapres;
        }
        $distinct = static fn (array $values): array => array_values(array_unique(array_filter($values, static fn (string $value): bool => $value !== '')));

        return new self(
            (string) $row->codigo,
            (string) $row->nombre,
            (string) $row->estado === 'S',
            (string) $row->tipo,
            IngresoForm::INCOME_TYPES[(string) $row->tipoIngreso] ?? (string) $row->tipoIngreso,
            match ((string) $row->is_tercero) {
                '1' => 'De terceros',
                '2' => 'Propio',
                default => 'Sin definir',
            },
            mb_convert_case(self::DESTINATIONS[(string) $row->terceros] ?? '', MB_CASE_TITLE),
            match ((string) $row->is_cuenta) {
                '1' => 'No',
                '2' => 'Sí',
                default => 'Sin definir',
            },
            $distinct($concepts),
            $distinct($accounts),
            $diagnosis?->anomalias() ?? [],
        );
    }

    public function typeLabel(): string
    {
        return $this->type === 'S' ? 'Simple' : 'Compuesto';
    }

    /**
     * @return array{code: string, name: string, active: bool, type_label: string, income_type: string, owner: string, destination: string, affects_budget: string, concepts: list<string>, accounts: list<string>, anomalies: list<array{type: string, message: string, error: bool}>}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'active' => $this->isActive,
            'type_label' => $this->typeLabel(),
            'income_type' => $this->incomeType,
            'owner' => $this->owner,
            'destination' => $this->destination,
            'affects_budget' => $this->affectsBudget,
            'concepts' => $this->concepts,
            'accounts' => $this->accounts,
            'anomalies' => array_map(static fn (Anomalia $anomalia): array => $anomalia->toArray(), $this->anomalias),
        ];
    }
}
