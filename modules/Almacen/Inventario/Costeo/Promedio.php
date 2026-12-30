<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Costeo;

use App\Query;
use Modules\Almacen\Inventario\Decimales;
use Modules\Almacen\Inventario\Existencia;

/**
 * Todas las unidades cuestan lo mismo: lo que hay, dividido en cuántas son. La
 * existencia ya tiene todo lo que hace falta.
 */
final class Promedio extends MetodoCosteo
{
    public function recibir(Existencia $existencia, int $movimientoId, int $cantidad, int $costo, string $referencia): void
    {
    }

    public function salida(Existencia $existencia, int $cantidad, ?int $capaId): array
    {
        return [new Parte($cantidad, Decimales::proporcion($existencia->costo, $cantidad, $existencia->cantidad))];
    }

    public function tomar(int $movimientoId, array $partes): void
    {
    }

    public function restaurar(int $movimientoId): void
    {
    }

    /**
     * Después de una salida que sigue en pie, la entrada ya está en su costo
     * promedio, y quitarla dejaría lo demás a un costo equivocado.
     */
    public function retirar(Existencia $existencia, int $movimientoId, int $cantidad): void
    {
        $salidas = Query::select(
            $this->connection,
            'SELECT 1 FROM inventario_movimientos m
               JOIN inventario_lineas l ON l.id = m.linea_id
               JOIN inventario_documentos d ON d.id = l.documento_id
               LEFT JOIN inventario_documentos r ON r.reversa_id = d.id
              WHERE m.existencia_id = ? AND m.id > ? AND m.cantidad < 0 AND d.reversa_id IS NULL AND r.id IS NULL
              LIMIT 1',
            [$existencia->id, $movimientoId],
        );
        if ($salidas !== []) {
            throw self::yaUsada($existencia);
        }
    }
}
