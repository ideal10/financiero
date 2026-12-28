<?php

declare(strict_types=1);

namespace Modules\Tesoreria\FuenteBanco;

use Illuminate\Database\Connection;
use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Desde qué cuentas bancarias se gira cada fuente (`teso_banco_fuente`). La usa
 * Modules\Tesoreria\Egreso\EgresoCatalog: si alguna fuente de una obligación
 * está aquí, su pago por transferencia solo puede salir de estas cuentas.
 */
final class FuenteBancoRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Las fuentes del catálogo vigente y las que tienen cuentas aunque ya no
     * estén en él, que vienen sin nombre.
     *
     * @return list<array{code: string, name: string, active: bool}>
     */
    public function sources(): array
    {
        $names = $this->db->table('ccpet_fuentes_cuipo')
            ->where('version', $this->db->table('ccpet_fuentes_cuipo')->max('version'))
            ->pluck('nombre', 'codigo_fuente')->all();
        $codes = array_unique([...array_map(strval(...), array_keys($names)), ...$this->linked(LadoRelacion::Fuente)]);
        // Como números entre puntos: 1.3.3.4 antes que 1.3.3.11.
        usort($codes, strnatcmp(...));

        return array_map(static fn (string $code): array => [
            'code' => $code,
            'name' => trim((string) ($names[$code] ?? '')),
            'active' => isset($names[$code]),
        ], $codes);
    }

    /**
     * Todas las cuentas. Se puede girar desde las activas que tienen tercero y
     * cuenta contable, las que ofrece el egreso.
     *
     * @return list<array{code: string, name: string, number: string, holder_name: string, type: string, active: bool}>
     */
    public function accounts(): array
    {
        $rows = $this->db->table('tesobancosctas as b')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'b.tercero')
            ->leftJoin('cuentasnicsp as c', 'c.cuenta', '=', 'b.cuenta')
            ->get(['b.cuenta', 'c.nombre', 'b.ncuentaban', 't.cedulanit', 't.razonsocial', 'b.tipo', 'b.estado'])
            ->keyBy(static fn (object $row): string => '_'.$row->cuenta)->all();
        $codes = array_unique([...array_map(static fn (object $row): string => (string) $row->cuenta, array_values($rows)), ...$this->linked(LadoRelacion::Cuenta)]);
        sort($codes, SORT_STRING);

        return array_map(static function (string $code) use ($rows): array {
            $row = $rows["_{$code}"] ?? null;

            return [
                'code' => $code,
                'name' => trim((string) $row?->nombre),
                'number' => trim((string) $row?->ncuentaban),
                'holder_name' => trim((string) $row?->razonsocial),
                'type' => (string) $row?->tipo,
                'active' => $row !== null && $row->estado === 'S' && $row->nombre !== null && $row->cedulanit !== null,
            ];
        }, $codes);
    }

    /**
     * La relación, por fuente y cuenta.
     *
     * @return list<array{source: string, account: string}>
     */
    public function pairs(): array
    {
        return array_map(
            static fn (object $row): array => ['source' => (string) $row->fuente, 'account' => (string) $row->banco],
            $this->db->table('teso_banco_fuente')->distinct()->orderBy('fuente')->orderBy('banco')->get(['fuente', 'banco'])->all(),
        );
    }

    /**
     * Cuántas transferencias vigentes del año pagaron cada fuente desde cada
     * cuenta. Una obligación de varias fuentes cuenta en todas.
     *
     * @return list<array{source: string, account: string, count: int}>
     */
    public function transfers(int $year): array
    {
        return array_map(
            static fn (object $row): array => ['source' => (string) $row->fuente, 'account' => (string) $row->banco, 'count' => (int) $row->giros],
            $this->db->table('tesoegresos as e')
                ->join('tesoordenpago_det as d', 'd.id_orden', '=', 'e.id_orden')
                ->where('d.tipo_mov', '201')->where('d.fuente', '!=', '')
                ->where('e.tipo_mov', '201')->whereNotIn('e.estado', ['N', 'R'])->where('e.pago', FormaPago::TRANSFER)->where('e.banco', '!=', '')
                ->whereBetween('e.fecha', ["{$year}-01-01", "{$year}-12-31"])
                ->groupBy('d.fuente', 'e.banco')
                ->selectRaw('d.fuente, e.banco, COUNT(DISTINCT e.id_egreso) AS giros')->get()->all(),
        );
    }

    /**
     * @return list<string>
     */
    private function linked(LadoRelacion $side): array
    {
        return array_map(strval(...), $this->db->table('teso_banco_fuente')->distinct()->pluck($side->value)->all());
    }
}
