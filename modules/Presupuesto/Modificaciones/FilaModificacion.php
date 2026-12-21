<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Una fila del buscador: un acto con una de sus modificaciones y lo que
 * suman sus rubros en la red (null si alguna sección no se pudo leer).
 */
final readonly class FilaModificacion
{
    public function __construct(
        public ActoModificable $acto,
        public TipoModificacion $tipo,
        public ?float $credito = null,
        public ?float $contracredito = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->acto->toArray(),
            'tipo' => $this->tipo->value,
            'nombre_tipo' => $this->tipo->nombre(),
            'valor' => $this->acto->valor($this->tipo),
            'credito' => $this->credito,
            'contracredito' => $this->contracredito,
        ];
    }
}
