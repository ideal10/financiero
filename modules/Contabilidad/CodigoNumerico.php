<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Illuminate\Database\Connection;

/**
 * Los registros de una tabla cuyo código es un número, aunque se guarde como
 * texto ("05"). Las rutas usan el número: `/ver/5`.
 */
final readonly class CodigoNumerico
{
    /**
     * @param  string  $tabla  fijo en el código, nunca de la petición; igual $columna
     */
    public function __construct(private Connection $db, private string $tabla, private string $columna)
    {
    }

    /** El código como está guardado, o null si no existe. */
    public function codigo(int $numero): ?string
    {
        $codigo = $this->db->table($this->tabla)->whereRaw("CAST({$this->columna} AS UNSIGNED) = ?", [$numero])->orderBy($this->columna)->value($this->columna);

        return $codigo === null ? null : (string) $codigo;
    }

    /**
     * Los números del anterior y el siguiente que existen; null si no hay,
     * porque el 0 puede ser un registro.
     *
     * @return array{anterior: int|null, siguiente: int|null}
     */
    public function vecinos(int $numero): array
    {
        $vecino = function (string $funcion, string $signo) use ($numero): ?int {
            $encontrado = $this->db->table($this->tabla)->whereRaw("CAST({$this->columna} AS UNSIGNED) {$signo} ?", [$numero])
                ->selectRaw("{$funcion}(CAST({$this->columna} AS UNSIGNED)) AS numero")->value('numero');

            return $encontrado === null ? null : (int) $encontrado;
        };

        return ['anterior' => $vecino('MAX', '<'), 'siguiente' => $vecino('MIN', '>')];
    }
}
