<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

/** Una fila de Pago de empleados > Buscar. */
final readonly class PagoEncontrado
{
    public const string NOMINA = 'nomina';

    public const string RETROACTIVO = 'retroactivo';

    public const array TIPOS = [self::NOMINA => 'Nómina', self::RETROACTIVO => 'Retroactivo'];

    /**
     * @param  string  $mes  AAAA-MM
     * @param  string  $tipo  uno de TIPOS
     * @param  float  $neto  lo que reciben todas las personas
     * @param  string  $buscable  la descripción, los nombres y los documentos
     */
    public function __construct(
        public int $id,
        public string $fecha,
        public string $mes,
        public string $tipo,
        public int $preliquidacion,
        public string $descripcion,
        public int $personas,
        public float $neto,
        public ?int $solicitud,
        public ?int $planilla,
        public EstadoPago $estado,
        public string $buscable,
    ) {
    }

    /** @return array<string, int|float|string|null>  como la muestra la pantalla */
    public function fila(): array
    {
        return ['estado' => $this->estado->value] + array_diff_key(get_object_vars($this), ['buscable' => true]);
    }
}
