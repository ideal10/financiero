<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * El saldo en libros de cada cuenta bancaria a una fecha (SaldoContable, el
 * mismo del Balance de prueba y el que se revisa antes de pagar).
 */
final readonly class SaldosBancosReader implements LectorInforme
{
    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $rows = $this->sources->select("SELECT b.cuenta, b.ncuentaban, b.tipo, b.estado, b.tercero, COALESCE((SELECT c.nombre FROM cuentasnicsp c WHERE c.cuenta = b.cuenta LIMIT 1), '') AS nombre FROM tesobancosctas b ORDER BY b.cuenta");
        $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, $rows));
        $balances = (new SaldoContable($this->sources->db))->at(array_map(static fn (object $row): string => (string) $row->cuenta, $rows), $request->until);

        $lines = [];
        $byBank = [];
        foreach ($rows as $row) {
            $isActive = $row->estado === 'S';
            $bank = $this->sources->name((string) $row->tercero) ?: 'Sin banco';
            $balance = $balances[$row->cuenta] ?? 0.0;
            if (($request->status === 'activas' && ! $isActive) || ($request->status === 'inactivas' && $isActive)
                || ($request->isOnly && $balance === 0.0)
                || ! $request->hasText((string) $row->cuenta, (string) $row->ncuentaban, $bank, (string) $row->nombre)) {
                continue;
            }
            $lines[] = [
                'cells' => [(string) $row->ncuentaban, $bank, (string) $row->tipo, (string) $row->cuenta, (string) $row->nombre, $isActive ? 'Activa' : 'Inactiva', $balance],
                'path' => '/contabilidad/reportes/auxiliar-cuenta?'.http_build_query(['cuenta' => (string) $row->cuenta, 'fecha' => substr($request->until, 0, 4).'-01-01', 'fecha2' => $request->until]),
            ];
            $byBank[] = [$bank, 1, $balance];
        }

        return [
            TablaInforme::simple('cuentas', 'Cuentas', [
                ColumnaInforme::code('Cuenta bancaria', 34.0, 24),
                ColumnaInforme::text('Banco', 60.0),
                ColumnaInforme::code('Tipo', 18.0, 13),
                ColumnaInforme::code('Cuenta contable', 25.0, 18),
                ColumnaInforme::text('Nombre de la cuenta contable', excel: 55),
                ColumnaInforme::code('Estado', 17.0, 12),
                ColumnaInforme::amount('Saldo', pdf: 34.0),
            ], $lines),
            TablaInforme::resumen('bancos', 'Por banco', [ColumnaInforme::text('Banco', excel: 60), ColumnaInforme::number('Cuentas', 22.0), ColumnaInforme::amount('Saldo', pdf: 40.0)], $byBank),
        ];
    }
}
