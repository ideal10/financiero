<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina;

/**
 * One 2276 column (`contcodigosinternos`): the internal code the payroll types
 * assigned to it take in the 2276 format.
 */
final readonly class ColumnaNomina
{
    public const string ACTIVE = 'S';

    /**
     * @param  list<Variable>  $variables  the payroll types assigned to it
     */
    public function __construct(
        public int $id,
        public string $codigo,
        public string $nombre,
        public bool $isActive,
        public array $variables = [],
    ) {
    }

    /**
     * @param  list<Variable>  $variables
     */
    public static function fromRow(object $row, array $variables = []): self
    {
        return new self((int) $row->idnum, (string) $row->codigo, (string) $row->nombre, $row->estado === self::ACTIVE, $variables);
    }

    /**
     * @return array{id: int, codigo: string, nombre: string, activa: bool, variables: list<array{codigo: string, nombre: string, concepto: string}>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'activa' => $this->isActive,
            'variables' => array_map(static fn (Variable $variable): array => $variable->toArray(), $this->variables),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function auditHeader(): array
    {
        return ['Código' => $this->codigo, 'Nombre' => $this->nombre, 'Estado' => $this->isActive ? 'Activa' : 'Inactiva'];
    }

    /**
     * @return list<list<string>>
     */
    public function auditRows(): array
    {
        return array_map(static fn (Variable $variable): array => [$variable->codigo, $variable->nombre], $this->variables);
    }
}
