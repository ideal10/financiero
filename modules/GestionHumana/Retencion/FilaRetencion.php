<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/** La retención calculada a un empleado de la preliquidación, con sus pasos. */
final readonly class FilaRetencion
{
    /**
     * @param  float  $recibido  lo que se le paga en esta preliquidación
     * @param  list<array{codigo: string, nombre: string}>  $variables  los pagos de los que se puede descontar
     * @param  list<array{texto: string, detalle: string, valor: float, tipo: string, norma: string|null, resultado: bool}>  $pasos
     */
    public function __construct(
        public string $documento,
        public string $nombre,
        public string $contrato,
        public float $recibido,
        public array $variables,
        public OpcionesRetencion $opciones,
        public float $base,
        public int $calculada,
        public array $pasos,
        public string $aviso = '',
    ) {
    }

    /** @return array<string, mixed> como la lee assets/js/GestionHumana/Procesos/Nomina/retencion.js */
    public function toArray(): array
    {
        return [
            'documento' => $this->documento,
            'nombre' => $this->nombre,
            'id' => $this->contrato,
            'recibido' => $this->recibido,
            'variables' => $this->variables,
            'procedimiento' => $this->opciones->procedimiento,
            'dependiente' => $this->opciones->deducciones->dependientes ? 'S' : 'N',
            'vivienda' => $this->opciones->deducciones->vivienda,
            'medicina' => $this->opciones->deducciones->medicina,
            'base' => $this->base,
            'calculada' => $this->calculada,
            'pasos' => $this->pasos,
            'aviso' => $this->aviso,
        ];
    }
}
