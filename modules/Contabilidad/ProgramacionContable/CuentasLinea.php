<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\CuentasParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Qué cuentas puede llevar cada línea de un concepto: las auxiliares activas.
 * En los de presupuesto, los créditos son de naturaleza crédito y los débitos
 * están entre las cuentas de su destino de compra (`almdestinocompra_det`).
 */
final readonly class CuentasLinea
{
    public function __construct(private Connection $db, private TipoConcepto $tipo)
    {
    }

    /**
     * @param  string  $texto  el comienzo del código o parte del nombre
     * @return list<array{code: string, name: string, type: string}>
     */
    public function buscar(string $texto, string $lado, string $destino): array
    {
        return $this->permitidas($lado, $destino)
            ->where(static fn (Builder $q): Builder => $q->where('cuenta', 'like', $texto.'%')->orWhere('nombre', 'like', '%'.$texto.'%'))
            ->orderBy('cuenta')->get(['cuenta', 'nombre', 'naturaleza'])
            ->map(static fn (object $fila): array => ['code' => (string) $fila->cuenta, 'name' => trim((string) $fila->nombre), 'type' => ucfirst(strtolower((string) $fila->naturaleza))])->all();
    }

    /**
     * @throws InvalidParametro
     */
    public function exigir(LineaConcepto $linea): void
    {
        (new CuentasParametro($this->db))->exigir($linea->cuenta, 'filas');
        if (! $this->permitidas($linea->lado, $linea->destino)->where('cuenta', $linea->cuenta)->exists()) {
            throw new InvalidParametro($linea->lado === LineaConcepto::CREDITO
                ? "La cuenta {$linea->cuenta} no es de naturaleza crédito."
                : "La cuenta {$linea->cuenta} no está entre las del destino de compra {$linea->destino}.", 'filas');
        }
    }

    private function permitidas(string $lado, string $destino): Builder
    {
        $cuentas = $this->db->table('cuentasnicsp')->where('estado', 'S')->where('tipo', 'Auxiliar');
        if (! $this->tipo->isPresupuesto()) {
            return $cuentas;
        }
        if ($lado === LineaConcepto::CREDITO) {
            return $cuentas->where('naturaleza', 'CREDITO');
        }
        $rangos = $this->db->table('almdestinocompra_det')->where('codigo', $destino)->get(['cuenta_inicial', 'cuenta_final']);

        // La última cuenta del rango incluye las que empiezan por ella.
        return $cuentas->where(static function (Builder $q) use ($rangos): void {
            $q->whereRaw('1 = 0');
            foreach ($rangos as $rango) {
                $q->orWhereBetween('cuenta', [$rango->cuenta_inicial, $rango->cuenta_final])->orWhere('cuenta', 'like', $rango->cuenta_final.'%');
            }
        });
    }
}
