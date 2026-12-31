<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use Illuminate\Database\Connection;

/** Un comprobante resumido por cuenta: cada una con su saldo, al débito o al crédito. */
final readonly class AfectacionContable
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  iterable<array{cuenta: string, debito: float, credito: float}>  $lineas
     * @return list<array{cuenta: string, nombre: string, debito: float, credito: float}>
     */
    public function porCuenta(iterable $lineas): array
    {
        $saldos = [];
        foreach ($lineas as ['cuenta' => $cuenta, 'debito' => $debito, 'credito' => $credito]) {
            $saldos[$cuenta] = ($saldos[$cuenta] ?? 0.0) + $debito - $credito;
        }
        ksort($saldos, SORT_STRING);
        $nombres = $this->db->table('cuentasnicsp')->whereIn('cuenta', array_map(strval(...), array_keys($saldos)))->pluck('nombre', 'cuenta');

        return array_map(static fn (int|string $cuenta, float $saldo): array => [
            'cuenta' => (string) $cuenta,
            'nombre' => (string) ($nombres[$cuenta] ?? ''),
            'debito' => max(0.0, round($saldo, 2)),
            'credito' => max(0.0, -round($saldo, 2)),
        ], array_keys($saldos), $saldos);
    }
}
