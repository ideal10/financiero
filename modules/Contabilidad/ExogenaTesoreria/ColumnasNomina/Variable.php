<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina;

/**
 * A payroll type that can be assigned to a 2276 column
 * (`contcodigosinternos_det`).
 */
final readonly class Variable
{
    public function __construct(public string $codigo, public string $nombre, public string $concepto)
    {
    }

    public static function fromRow(object $row): self
    {
        return new self((string) $row->codigo, (string) $row->nombre, (string) $row->concepto);
    }

    /**
     * @return array{codigo: string, nombre: string, concepto: string}
     */
    public function toArray(): array
    {
        return ['codigo' => $this->codigo, 'nombre' => $this->nombre, 'concepto' => $this->concepto];
    }
}
