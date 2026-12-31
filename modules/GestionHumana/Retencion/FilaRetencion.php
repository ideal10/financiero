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

    /** @return array<string, mixed> como la lee assets/js/GestionHumana/Procesos/Nomina/Retenciones/. Propone retener lo calculado, del primer pago */
    public function toArray(): array
    {
        return [
            'documento' => $this->documento,
            'nombre' => $this->nombre,
            'contrato' => $this->contrato,
            'recibido' => $this->recibido,
            'variables' => $this->variables,
            'procedimiento' => $this->opciones->procedimiento,
            'dependientes' => $this->opciones->deducciones->dependientes,
            'vivienda' => $this->opciones->deducciones->vivienda,
            'medicina' => $this->opciones->deducciones->medicina,
            'base' => $this->base,
            'calculada' => $this->calculada,
            'retencion' => $this->calculada,
            'tipo_pago' => $this->variables[0]['codigo'] ?? '',
            'pasos' => $this->pasos,
            'aviso' => $this->aviso,
        ];
    }
}
