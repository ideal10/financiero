<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Catalogo;

/**
 * A format, a concept or a calculated column. A format has no `code`, a
 * column has neither.
 */
final readonly class RegistroCatalogo
{
    public function __construct(public Catalogo $catalog, public int $id, public string $format, public string $code, public string $name, public bool $isActive)
    {
    }

    public static function fromRow(Catalogo $catalog, object $row): self
    {
        return new self($catalog, (int) $row->id, (string) ($row->formato ?? ''), (string) ($row->codigo ?? ''), (string) $row->nombre, $row->estado === 'S');
    }

    /** What identifies it to the user. */
    public function label(): string
    {
        return match ($this->catalog) {
            Catalogo::Formatos => $this->format,
            Catalogo::Conceptos => "{$this->format}-{$this->code}",
            Catalogo::Columnas => (string) $this->id,
        };
    }

    /**
     * @return array<string, string>
     */
    public function auditHeader(): array
    {
        return array_filter([
            'Formato' => $this->format,
            'Concepto' => $this->code,
        ], static fn (string $value): bool => $value !== '') + ['Nombre' => $this->name, 'Estado' => $this->isActive ? 'Activo' : 'Inactivo'];
    }
}
