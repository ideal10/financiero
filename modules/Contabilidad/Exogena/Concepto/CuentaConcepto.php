<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Concepto;

use Modules\Contabilidad\Exogena\TipoValor;

/**
 * An account of a concept and the amount of it the report takes.
 */
final readonly class CuentaConcepto
{
    public function __construct(public string $account, public string $name, public ?TipoValor $type)
    {
    }

    public static function fromRow(object $row): self
    {
        return new self((string) $row->cuenta, trim((string) $row->nombre), TipoValor::tryFrom((int) $row->tipo));
    }

    /**
     * @return array{account: string, name: string, type: int, type_label: string}
     */
    public function toArray(): array
    {
        return ['account' => $this->account, 'name' => $this->name, 'type' => $this->type->value ?? 0, 'type_label' => $this->type?->label() ?? ''];
    }

    /**
     * @return list<string>
     */
    public function auditRow(): array
    {
        return [$this->account, $this->name, $this->type?->label() ?? ''];
    }
}
