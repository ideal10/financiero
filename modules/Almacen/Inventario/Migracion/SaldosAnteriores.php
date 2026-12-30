<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Migracion;

use App\Query;
use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\Decimales;
use mysqli;

/**
 * Lo que quedaba en las tablas de antes: las entradas menos las salidas de cada
 * artículo en cada bodega.
 *
 * - Un documento anulado (`N`) no cuenta. `R` no dice nada: reversar una compra
 *   marcaba todos los documentos con ese número, de cualquier tipo; y quien
 *   resta es la reversión, que es otro documento.
 * - Un número repetido no cuenta dos veces sus líneas.
 *
 * Hay entidades sin alguna de esas tablas: es como si estuviera vacía.
 */
final readonly class SaldosAnteriores
{
    /** Las líneas de cada control: artículo, bodega, lo que entra, lo que sale, valor y fecha. */
    private const array LINEAS = [
        'contable' => ['almginventario_det', "SELECT CAST(d.codart AS CHAR) AS articulo, d.bodega, d.cantidad_entrada AS entra, d.cantidad_salida AS sale, d.valortotal AS valor,
                (SELECT MAX(c.fecha) FROM almginventario c WHERE c.consec = d.codigo AND c.tipomov = d.tipomov AND c.tiporeg = d.tiporeg AND c.estado <> 'N') AS fecha
           FROM almginventario_det d"],
        'administrativo' => ['alm_registro_no_contable_det', "SELECT d.cod_articulo AS articulo, d.bodega, d.cantidad_entrada AS entra, d.cantidad_salida AS sale, d.valor_total AS valor,
                (SELECT c.fecha FROM alm_registro_no_contable c WHERE c.id = d.registro_id AND c.estado <> 'N') AS fecha
           FROM alm_registro_no_contable_det d"],
    ];

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return list<array{control: Control, bodega: string, articulo: string, cantidad: int, costo: int, ultimo: string}> en diezmilésimas y centavos; también los que quedan en cero
     */
    public function leer(): array
    {
        $saldos = [];
        foreach (Control::cases() as $control) {
            [$tabla, $lineas] = self::LINEAS[$control->value];
            if (! $this->tiene($tabla)) {
                continue;
            }
            $filas = Query::select($this->connection, "SELECT TRIM(l.articulo) AS articulo, TRIM(l.bodega) AS bodega, MAX(l.fecha) AS ultimo,
                    CAST(ROUND(SUM(l.entra - l.sale), 4) AS DECIMAL(18,4)) AS cantidad, CAST(ROUND(SUM(IF(l.entra > 0, l.valor, -l.valor)), 2) AS DECIMAL(18,2)) AS costo
               FROM ({$lineas}) l WHERE l.fecha IS NOT NULL GROUP BY 1, 2 ORDER BY 2, 1");
            foreach ($filas as $fila) {
                $saldos[] = [
                    'control' => $control, 'bodega' => (string) $fila['bodega'], 'articulo' => (string) $fila['articulo'],
                    'cantidad' => (int) Decimales::leer((string) $fila['cantidad'], Decimales::CANTIDAD), 'costo' => (int) Decimales::leer((string) $fila['costo'], Decimales::VALOR),
                    'ultimo' => (string) $fila['ultimo'],
                ];
            }
        }

        return $saldos;
    }

    /**
     * Si la tabla existe con esa columna.
     */
    public function tiene(string $tabla, string $columna = '%'): bool
    {
        return Query::select($this->connection, 'SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name LIKE ? LIMIT 1', [$tabla, $columna]) !== [];
    }
}
