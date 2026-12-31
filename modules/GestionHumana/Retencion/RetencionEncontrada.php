<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/** Una fila de Retenciones > Buscar. */
final readonly class RetencionEncontrada
{
    public const string PENDIENTE = 'pendiente';

    public const string LIQUIDADA = 'liquidada';

    public const string ANULADA = 'anulada';

    public const array ESTADOS = [self::PENDIENTE => 'Pendiente de pago', self::LIQUIDADA => 'En liquidación', self::ANULADA => 'Anulada'];

    /**
     * @param  string  $mes  AAAA-MM, el de la preliquidación; vacío si ya no existe
     * @param  int|null  $liquidacion  la que la descontó
     * @param  int  $personas  a cuántas se les retiene
     * @param  string  $buscable  la descripción, los nombres y los documentos
     */
    public function __construct(
        public int $id,
        public string $fecha,
        public int $preliquidacion,
        public string $mes,
        public string $descripcion,
        public ?int $liquidacion,
        public int $personas,
        public float $total,
        public string $estado,
        public string $buscable,
    ) {
    }

    /** @return array<string, int|float|string|null>  como la muestra la pantalla */
    public function fila(): array
    {
        return array_diff_key(get_object_vars($this), ['buscable' => true]);
    }
}
