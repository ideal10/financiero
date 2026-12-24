<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Los actos que adicionaron ingresos y lo que falta por recaudar de cada uno.
 *
 * De la legacy se conserva que los ingresos son las filas de `ccpet_adiciones`
 * del acto, en su vigencia, con cuenta que empieza por 1, de cualquier estado.
 */
final class SuperavitCatalog
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Los actos no anulados de una vigencia abierta (`admbloqueoanio`) que
     * todavía tienen ingresos por recaudar: primero los que adicionaron
     * recursos del balance y, en cada grupo, del más nuevo al más viejo.
     *
     * @return list<ActoAdicion>
     */
    public function pendingAgreements(): array
    {
        $collected = $this->db->table('tesosuperavit_det as d')->join('tesosuperavit as s', 's.id', '=', 'd.id_tesosuperavit')
            ->where('s.estado', SuperavitDetail::ACTIVE)->groupBy('s.id_acuerdo')->selectRaw('s.id_acuerdo, SUM(d.valor) AS recaudado');
        $rows = $this->agreements()
            ->join('ccpet_adiciones as i', fn ($join) => $join->on('i.id_acuerdo', '=', 'a.id_acuerdo')->on('i.vigencia', '=', 'a.vigencia'))
            ->leftJoinSub($collected, 'r', 'r.id_acuerdo', '=', 'a.id_acuerdo')
            ->where('i.cuenta', 'like', '1%')
            ->where('a.estado', '!=', 'N')
            ->whereIn('a.vigencia', $this->db->table('admbloqueoanio')->where('bloqueado', 'N')->pluck('anio')->map(strval(...))->all())
            ->groupBy('a.id_acuerdo', 'a.consecutivo', 'a.numero_acuerdo', 'a.fecha', 'a.vigencia', 'a.estado', 'a.tipo_acto_adm', 'r.recaudado')
            ->selectRaw('SUM(i.valor) AS adicionado, r.recaudado, MAX(CASE WHEN i.cuenta = ? OR i.cuenta LIKE ? THEN 1 ELSE 0 END) AS del_balance', [AdicionIngreso::BALANCE_RESOURCES, AdicionIngreso::BALANCE_RESOURCES.'.%'])
            ->orderByDesc('del_balance')->orderByDesc('a.fecha')->orderByDesc('a.id_acuerdo')->get();

        return array_values(array_filter(
            $rows->map(fn (object $row): ActoAdicion => ActoAdicion::fromRow((array) $row))->all(),
            static fn (ActoAdicion $agreement): bool => $agreement->pending() > 0,
        ));
    }

    /**
     * El acto, aunque esté anulado o ya no tenga nada pendiente.
     */
    public function agreement(int $id): ?ActoAdicion
    {
        $row = $this->agreements()->where('a.id_acuerdo', $id)->first();

        return $row === null ? null : ActoAdicion::fromRow((array) $row);
    }

    /**
     * Los ingresos que adicionó el acto, con lo recaudado por los superávit
     * activos. Si el acto adicionó dos veces el mismo ingreso, lo recaudado se
     * descuenta primero del primero.
     *
     * @return list<AdicionIngreso>
     */
    public function incomeLines(ActoAdicion $agreement): array
    {
        $collected = $this->collected($agreement->id);
        $lines = [];
        foreach ($this->additions($agreement->id, $agreement->fiscalYear) as $row) {
            $key = AdicionIngreso::keyOf($row, 'cuenta', 'codigo_vigenciag');
            $used = min((float) $row->valor, $collected[$key] ?? 0.0);
            $collected[$key] = ($collected[$key] ?? 0.0) - $used;
            $lines[] = AdicionIngreso::fromRow((array) $row, round($used, 2));
        }

        return $lines;
    }

    /**
     * Lo que el acto adicionó y los demás superávit activos no han recaudado,
     * por ingreso (ver AdicionIngreso::keyOf()).
     *
     * @return array<string, float>
     */
    public function available(int $agreement, string $fiscalYear, int $exceptSurplus): array
    {
        $available = [];
        foreach ($this->additions($agreement, $fiscalYear) as $row) {
            $key = AdicionIngreso::keyOf($row, 'cuenta', 'codigo_vigenciag');
            $available[$key] = ($available[$key] ?? 0.0) + (float) $row->valor;
        }
        foreach ($this->collected($agreement, $exceptSurplus) as $key => $value) {
            $available[$key] = round(($available[$key] ?? 0.0) - $value, 2);
        }

        return $available;
    }

    /**
     * @return array<string, float> por ingreso
     */
    private function collected(int $agreement, int $exceptSurplus = 0): array
    {
        $collected = [];
        $rows = $this->db->table('tesosuperavit_det as d')->join('tesosuperavit as s', 's.id', '=', 'd.id_tesosuperavit')
            ->where('s.id_acuerdo', $agreement)->where('s.estado', SuperavitDetail::ACTIVE)->where('s.id', '!=', $exceptSurplus)
            ->get(['d.rubro', 'd.fuente', 'd.seccion_presupuestal', 'd.medio_pago', 'd.vigencia_gasto', 'd.valor']);
        foreach ($rows as $row) {
            $key = AdicionIngreso::keyOf($row, 'rubro', 'vigencia_gasto');
            $collected[$key] = ($collected[$key] ?? 0.0) + (float) $row->valor;
        }

        return $collected;
    }

    /**
     * @return list<object>
     */
    private function additions(int $agreement, string $fiscalYear): array
    {
        return $this->db->table('ccpet_adiciones')->where('id_acuerdo', $agreement)->where('vigencia', $fiscalYear)->where('cuenta', 'like', '1%')->orderBy('id_adicion')
            ->get(['id_adicion', 'cuenta', 'fuente', 'codigo_vigenciag', 'medio_pago', 'seccion_presupuestal', 'clasificador', 'valor'])->all();
    }

    private function agreements(): Builder
    {
        return $this->db->table('ccpetacuerdos as a')->select('a.id_acuerdo', 'a.consecutivo', 'a.numero_acuerdo', 'a.fecha', 'a.vigencia', 'a.estado', 'a.tipo_acto_adm');
    }
}
