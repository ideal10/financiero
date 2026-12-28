<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Formato;

/**
 * A column of the catalog and how a format uses it.
 */
final readonly class ColumnaFormato
{
    public function __construct(public int $id, public string $name, public bool $isCalculated, public bool $isVisible = false, public int $limit = 0)
    {
    }

    /**
     * @return array{id: int, name: string, calculated: bool, visible: bool, limit: int}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'calculated' => $this->isCalculated, 'visible' => $this->isVisible, 'limit' => $this->limit];
    }
}
