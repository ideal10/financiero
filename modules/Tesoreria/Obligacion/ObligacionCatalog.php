<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Egreso\EgresoCatalog;

/**
 * Lo que se escoge en el formulario: los RP con saldo, las retenciones y las
 * cuentas contables del IVA descontable.
 */
final readonly class ObligacionCatalog
{
    /** Lo más que muestra una ventana; `total` cuenta también las demás. */
    public const int LIMIT = 100;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los RP de la vigencia que tienen destino de compra y saldo por obligar,
     * del más nuevo al más viejo. No salen los de nómina.
     *
     * @param  string  $text  número del RP, del CDP o del contrato, tercero u objeto
     * @return array{data: list<array{number: int, date: string, cdp: string, contract: string, third_party: string, third_party_name: string, description: string, value: float, balance: float}>, total: int}
     */
    public function rps(string $year, string $text): array
    {
        $reversed = $this->db->table('ccpetrp_detalle')->selectRaw('consvigencia, SUM(valor) AS valor')
            ->where('vigencia', $year)->whereIn('tipo_mov', ['401', '402'])->where('valor', '>', 0)->groupBy('consvigencia');
        $obliged = $this->db->table('tesoordenpago as o')->join('tesoordenpago_det as d', 'd.id_orden', '=', 'o.id_orden')
            ->selectRaw('o.id_rp, SUM(d.valor) AS valor')
            ->where('o.vigencia', $year)->where('o.tipo_mov', '201')->where('d.tipo_mov', '201')->whereIn('o.estado', ['S', 'P'])->groupBy('o.id_rp');
        $registered = $this->db->table('ccpetrp_detalle')->selectRaw('consvigencia, SUM(valor) AS valor')
            ->where('vigencia', $year)->where('tipo_mov', '201')->where('valor', '>', 0)->groupBy('consvigencia');
        $balance = 'ROUND(v.valor - COALESCE(x.valor, 0) - COALESCE(p.valor, 0), 2)';

        $query = $this->db->table('ccpetrp as r')
            ->joinSub($registered, 'v', 'v.consvigencia', '=', 'r.consvigencia')
            ->leftJoinSub($reversed, 'x', 'x.consvigencia', '=', 'r.consvigencia')
            ->leftJoinSub($obliged, 'p', 'p.id_rp', '=', 'r.consvigencia')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'r.tercero')
            ->where('r.vigencia', $year)->where('r.tipo_mov', '201')->where('r.estado', '<>', 'N')
            ->whereRaw($balance.' > 0')
            ->whereExists(static fn (Builder $q): Builder => $q->from('ccpetdc as c')->selectRaw('1')->whereColumn('c.consvigencia', 'r.consvigencia')->where('c.vigencia', $year)->where('c.estado', 'S'))
            ->whereNotExists(static fn (Builder $q): Builder => $q->from('hum_nom_cdp_rp as h')->selectRaw('1')->whereColumn('h.rp', 'r.consvigencia')->where('h.vigencia', $year)->whereNotIn('h.estado', ['N', 'R']));
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $query->whereRaw("CONCAT_WS(' ', r.consvigencia, r.idcdp, r.contrato, r.detalle, r.tercero, t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial) LIKE ?", ['%'.addcslashes($word, '%_\\').'%']);
        }
        $total = (clone $query)->count();
        $number = ctype_digit(trim($text)) ? (int) trim($text) : 0;

        return [
            'data' => $query->select('r.consvigencia', 'r.fecha', 'r.idcdp', 'r.contrato', 'r.tercero', 'r.detalle', 'v.valor')
                ->selectRaw(EgresoCatalog::THIRD_PARTY_NAME.' AS nombre')->selectRaw($balance.' AS saldo')
                ->orderByRaw('r.consvigencia = ? DESC', [$number])->orderByDesc('r.consvigencia')
                ->limit(self::LIMIT)->get()
                ->map(static fn (object $row): array => [
                    'number' => (int) $row->consvigencia,
                    'date' => (string) $row->fecha,
                    'cdp' => (string) $row->idcdp,
                    'contract' => (string) $row->contrato,
                    'third_party' => (string) $row->tercero,
                    'third_party_name' => (string) $row->nombre,
                    'description' => (string) $row->detalle,
                    'value' => (float) $row->valor,
                    'balance' => (float) $row->saldo,
                ])->all(),
            'total' => $total,
        ];
    }

    /**
     * Las retenciones activas.
     *
     * @return list<array{id: string, code: string, name: string, percentage: float, on_vat: bool}>
     */
    public function withholdings(): array
    {
        return $this->db->table('tesoretenciones')->where('estado', 'S')->orderBy('codigo')->get(['id', 'codigo', 'nombre', 'retencion', 'iva'])
            ->map(static fn (object $row): array => [
                'id' => (string) $row->id,
                'code' => (string) $row->codigo,
                'name' => (string) $row->nombre,
                'percentage' => round((float) $row->retencion, 4),
                'on_vat' => (string) $row->iva === '1',
            ])->all();
    }

    /**
     * Las cuentas auxiliares del plan de cuentas.
     *
     * @param  string  $text  el comienzo de la cuenta o parte del nombre
     * @return array{data: list<array{account: string, name: string}>, total: int}
     */
    public function accounts(string $text): array
    {
        $query = $this->db->table('cuentasnicsp')->where('tipo', 'Auxiliar');
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $word = addcslashes($word, '%_\\');
            $query->where(static fn (Builder $any): Builder => $any->where('cuenta', 'like', $word.'%')->orWhere('nombre', 'like', "%{$word}%"));
        }

        return [
            'total' => (clone $query)->count(),
            'data' => $query->orderBy('cuenta')->limit(self::LIMIT)->get(['cuenta', 'nombre'])
                ->map(static fn (object $row): array => ['account' => (string) $row->cuenta, 'name' => (string) $row->nombre])->all(),
        ];
    }
}
