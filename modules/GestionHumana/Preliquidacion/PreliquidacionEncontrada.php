<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

/** Una fila de Preliquidación > Buscar. */
final readonly class PreliquidacionEncontrada
{
    public const string PENDIENTE = 'pendiente';

    public const string LIQUIDADA = 'liquidada';

    public const string ANULADA = 'anulada';

    public const array ESTADOS = [self::PENDIENTE => 'Pendiente de pago', self::LIQUIDADA => 'En liquidación', self::ANULADA => 'Anulada'];

    /**
     * @param  string  $mes  AAAA-MM
     * @param  int|null  $liquidacion  la que la pagó
     * @param  list<string>  $variables  los códigos de lo que paga
     * @param  int  $personas  a cuántas
     * @param  string  $buscable  la descripción, los nombres y los documentos
     */
    public function __construct(
        public int $id,
        public string $fecha,
        public string $mes,
        public string $descripcion,
        public ?int $liquidacion,
        public array $variables,
        public string $pagos,
        public int $personas,
        public float $total,
        public string $estado,
        public string $buscable,
    ) {
    }

    /** @return array<string, int|float|string|null>  como la muestra la pantalla */
    public function fila(): array
    {
        return ['id' => $this->id, 'fecha' => $this->fecha, 'mes' => $this->mes, 'descripcion' => $this->descripcion, 'liquidacion' => $this->liquidacion, 'pagos' => $this->pagos, 'personas' => $this->personas, 'total' => $this->total, 'estado' => $this->estado];
    }
}
