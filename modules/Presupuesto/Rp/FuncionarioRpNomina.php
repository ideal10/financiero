<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

/**
 * Un funcionario del CDP de nómina que todavía no tiene RP: sus líneas y las
 * cuentas bancarias de su tercero.
 */
final readonly class FuncionarioRpNomina
{
    /**
     * @param  non-empty-list<LineaRpNomina>  $lines
     * @param  bool  $isThirdParty  si su documento está creado como tercero
     * @param  list<array{number: string, bankName: string}>  $bankAccounts
     */
    public function __construct(
        public string $document,
        public string $name,
        public array $lines,
        public bool $isThirdParty,
        public array $bankAccounts,
    ) {
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (LineaRpNomina $line): float => $line->value, $this->lines)), 2);
    }

    /**
     * @return array{document: string, name: string, isThirdParty: bool, bankAccounts: list<array{number: string, bankName: string}>, total: float, lines: list<array{rubro: string, value: float}>}
     */
    public function toArray(): array
    {
        return [
            'document' => $this->document,
            'name' => $this->name,
            'isThirdParty' => $this->isThirdParty,
            'bankAccounts' => $this->bankAccounts,
            'total' => $this->total(),
            'lines' => array_map(static fn (LineaRpNomina $line): array => ['rubro' => $line->balanceKey(), 'value' => $line->value], $this->lines),
        ];
    }
}
