<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Illuminate\Database\Connection;

/**
 * Las cuentas del plan (`cuentasnicsp`) que se escogen en los parámetros de
 * contabilidad: su nombre para mostrarlas y lo que se les exige al guardar.
 */
final readonly class CuentasParametro
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Cada cuenta como la espera <ui-lookup>; el nombre va vacío si no está en
     * el plan.
     *
     * @param  list<string>  $codigos
     * @return callable(string): array{code: string, name: string}
     */
    public function conNombre(array $codigos): callable
    {
        $nombres = [];
        foreach ($this->db->table('cuentasnicsp')->whereIn('cuenta', array_values(array_unique($codigos)))->get(['cuenta', 'nombre']) as $fila) {
            $nombres['c'.$fila->cuenta] = trim((string) $fila->nombre);
        }

        return static fn (string $codigo): array => ['code' => $codigo, 'name' => $nombres['c'.$codigo] ?? ''];
    }

    /**
     * @param  bool  $auxiliar  si en ella se va a contabilizar
     * @param  string  $clase  la primera cifra que debe tener; vacía si puede ser cualquiera
     *
     * @throws InvalidParametro
     */
    public function exigir(string $cuenta, string $campo, bool $auxiliar = true, string $clase = ''): void
    {
        $tipo = $this->db->table('cuentasnicsp')->where('cuenta', $cuenta)->where('estado', 'S')->value('tipo');
        if ($tipo === null) {
            throw new InvalidParametro("La cuenta {$cuenta} no existe o está inactiva.", $campo);
        }
        if ($auxiliar && strcasecmp((string) $tipo, 'Auxiliar') !== 0) {
            throw new InvalidParametro("La cuenta {$cuenta} no es auxiliar.", $campo);
        }
        if (! str_starts_with($cuenta, $clase)) {
            throw new InvalidParametro("La cuenta {$cuenta} no es de la clase {$clase}.", $campo);
        }
    }
}
