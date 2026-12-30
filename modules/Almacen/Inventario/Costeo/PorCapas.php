<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Costeo;

use App\Query;
use Modules\Almacen\Inventario\Decimales;
use Modules\Almacen\Inventario\Existencia;
use Modules\Almacen\Inventario\InvalidInventario;

/**
 * Cada entrada conserva su costo, y lo que sale toma el de las entradas de las
 * que viene.
 */
abstract class PorCapas extends MetodoCosteo
{
    /**
     * Las capas de las que se puede tomar, en orden.
     *
     * @return list<array<string, mixed>> filas de inventario_capas
     *
     * @throws InvalidInventario
     */
    abstract protected function capas(Existencia $existencia, ?int $capaId): array;

    public function recibir(Existencia $existencia, int $movimientoId, int $cantidad, int $costo, string $referencia): void
    {
        Query::execute(
            $this->connection,
            'INSERT INTO inventario_capas (existencia_id, movimiento_id, referencia, cantidad, costo) VALUES (?, ?, ?, ?, ?)',
            [$existencia->id, $movimientoId, $referencia, Decimales::texto($cantidad, Decimales::CANTIDAD), Decimales::texto($costo, Decimales::VALOR)],
        );
    }

    public function salida(Existencia $existencia, int $cantidad, ?int $capaId): array
    {
        $partes = [];
        $falta = $cantidad;
        foreach ($this->capas($existencia, $capaId) as $capa) {
            if ($falta === 0) {
                break;
            }
            $queda = (int) Decimales::leer((string) $capa['cantidad'], Decimales::CANTIDAD);
            $toma = min($falta, $queda);
            $costo = Decimales::proporcion((int) Decimales::leer((string) $capa['costo'], Decimales::VALOR), $toma, $queda);
            $partes[] = new Parte($toma, $costo, (int) $capa['id'], (string) $capa['referencia']);
            $falta -= $toma;
        }
        if ($partes === [] || $falta > 0) {
            throw new InvalidInventario("{$existencia->articulo}: la entrada que escogió no alcanza para esa cantidad.");
        }

        return $partes;
    }

    public function tomar(int $movimientoId, array $partes): void
    {
        foreach ($partes as $parte) {
            $valores = [Decimales::texto($parte->cantidad, Decimales::CANTIDAD), Decimales::texto($parte->costo, Decimales::VALOR)];
            Query::execute($this->connection, 'UPDATE inventario_capas SET cantidad = cantidad - CAST(? AS DECIMAL(18,4)), costo = costo - CAST(? AS DECIMAL(18,2)) WHERE id = ?', [...$valores, $parte->capaId]);
            Query::execute($this->connection, 'INSERT INTO inventario_capa_usos (capa_id, movimiento_id, cantidad, costo) VALUES (?, ?, ?, ?)', [$parte->capaId, $movimientoId, ...$valores]);
        }
    }

    public function restaurar(int $movimientoId): void
    {
        Query::execute(
            $this->connection,
            'UPDATE inventario_capas c JOIN inventario_capa_usos u ON u.capa_id = c.id SET c.cantidad = c.cantidad + u.cantidad, c.costo = c.costo + u.costo WHERE u.movimiento_id = ?',
            [$movimientoId],
        );
    }

    public function retirar(Existencia $existencia, int $movimientoId, int $cantidad): void
    {
        $retiradas = Query::execute(
            $this->connection,
            'UPDATE inventario_capas SET cantidad = 0, costo = 0 WHERE movimiento_id = ? AND cantidad = CAST(? AS DECIMAL(18,4))',
            [$movimientoId, Decimales::texto($cantidad, Decimales::CANTIDAD)],
        );
        if ($retiradas !== 1) {
            throw self::yaUsada($existencia);
        }
    }
}
