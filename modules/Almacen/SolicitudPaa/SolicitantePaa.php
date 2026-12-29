<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use Modules\Almacen\Adquisiciones\InvalidPaa;

/**
 * The employee of the entity who makes a request and signs it, with the name
 * and position they had when it was saved. It is not always the user who
 * types the request.
 */
final readonly class SolicitantePaa
{
    /**
     * @param  int  $positionCode  `planaccargos.codcargo`
     */
    public function __construct(
        public string $document,
        public string $name,
        public int $positionCode,
        public string $position,
    ) {
    }

    /**
     * @param  array{document: string, name: string, position: int, position_name: string}|null  $employee  as
     *                                                                                                      RadicacionCatalog::findEmployee() gives it
     *
     * @throws InvalidPaa when there is no such employee
     */
    public static function fromEmployee(?array $employee): self
    {
        return $employee === null
            ? throw new InvalidPaa('Elija el empleado de la entidad que hace la solicitud.')
            : new self($employee['document'], $employee['name'], $employee['position'], trim($employee['position_name']));
    }

    /**
     * @param  array<string, mixed>  $row  of `inve_solicitud_paa`
     * @return ?self null in a request saved before it was asked for
     */
    public static function fromRow(array $row): ?self
    {
        return (string) $row['solicitante_documento'] === ''
            ? null
            : new self((string) $row['solicitante_documento'], (string) $row['solicitante_nombre'], (int) $row['solicitante_cargo_id'], (string) $row['solicitante_cargo']);
    }

    /** As the audit tells it. */
    public function label(): string
    {
        return "{$this->document} - {$this->name} ({$this->position})";
    }

    /**
     * @return array{document: string, name: string, position: int, position_name: string}
     */
    public function toArray(): array
    {
        return ['document' => $this->document, 'name' => $this->name, 'position' => $this->positionCode, 'position_name' => $this->position];
    }
}
