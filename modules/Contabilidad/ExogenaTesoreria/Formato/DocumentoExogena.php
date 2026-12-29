<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

/**
 * A saved format: the header table's row.
 */
final readonly class DocumentoExogena
{
    public function __construct(
        public int $id,
        public string $fecha,
        public string $vigencia,
        public string $descripcion,
        public string $estado,
    ) {
    }

    public static function fromRow(object $row): self
    {
        return new self((int) $row->id_exo, (string) $row->fecha, (string) $row->vigencia, (string) $row->descripcion, (string) $row->estado);
    }

    /**
     * @return array{id: int, fecha: string, vigencia: string, descripcion: string, estado: string}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'fecha' => $this->fecha, 'vigencia' => $this->vigencia, 'descripcion' => $this->descripcion, 'estado' => $this->estado];
    }
}
