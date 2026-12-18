<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;

/**
 * Reads unclassified collections (`tesosinidentificar`, movement 201) as
 * teso-buscasinidentificar.php and teso-editasinidentificar.php did.
 */
final class RecaudoRepository
{
    /**
     * @param  LegacyNames  $names  and $catalog stay on mysqli, as the voucher transactions use them
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
        private readonly RecaudoCatalog $catalog,
    ) {
    }

    /**
     * The collections that match, newest number first. Without any filter,
     * none, as the legacy screen asked for one.
     *
     * @return list<array{number: string, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string}>
     */
    public function search(RecaudoSearch $search): array
    {
        if (! $search->hasFilter()) {
            return [];
        }

        $query = $this->db->table('tesosinidentificar')
            ->select('id_recaudo', 'fecha', 'concepto', 'tercero')
            ->selectRaw('CAST(valortotal AS CHAR) AS valortotal')
            ->addSelect('estado')
            ->whereRaw('id_recaudo > -1')
            ->where('tipo_mov', '201');
        if ($search->number !== '') {
            $query->where('id_recaudo', 'like', $search->number);
        }
        if ($search->concept !== '') {
            $query->where('concepto', 'like', $search->concept);
        }
        $period = $search->period((new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d'));
        if ($period !== null) {
            $query->whereBetween('fecha', [$period['from'], $period['to']]);
        }

        return array_map(fn (array $row): array => [
            'number' => $this->number($row['id_recaudo']),
            'date' => (string) $row['fecha'],
            'concept' => (string) $row['concepto'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
            'value' => (float) $row['valortotal'],
            'status' => (string) $row['estado'],
        ], $this->rows($query->orderByDesc('id_recaudo')));
    }

    /**
     * The collections before and after this number, for the arrows of the
     * Ver screen, or null at either end.
     *
     * @return array{previous: ?string, next: ?string}
     */
    public function neighbors(string $number): array
    {
        $row = (array) $this->db->query()
            ->selectSub(fn (Builder $previous): Builder => $previous->from('tesosinidentificar')->selectRaw('MAX(id_recaudo)')->where('tipo_mov', '201')->where('id_recaudo', '<', $number), 'previous')
            ->selectSub(fn (Builder $next): Builder => $next->from('tesosinidentificar')->selectRaw('MIN(id_recaudo)')->where('tipo_mov', '201')->where('id_recaudo', '>', $number), 'next')
            ->get()
            ->first();

        return [
            'previous' => $row['previous'] === null ? null : $this->number($row['previous']),
            'next' => $row['next'] === null ? null : $this->number($row['next']),
        ];
    }

    /**
     * The collection as the Ver screen showed it, or null when it does not
     * exist. The bank is read from the active account with its number, as
     * the screen did; the vigencia is the collection's own, not the user's.
     * The identification of the collection is added, to link to it.
     */
    public function find(string $number): ?RecaudoDetail
    {
        $header = $this->first($this->db->table('tesosinidentificar')
            ->select('id_recaudo', 'fecha', 'vigencia', 'ncuentaban', 'concepto', 'tercero', 'cc', 'estado')
            ->where('id_recaudo', $number)
            ->where('tipo_mov', '201')
            ->limit(1));
        if ($header === null) {
            return null;
        }

        $bank = $this->first($this->db->table('terceros as TB1')
            ->select('TB3.nombre', 'TB2.cuenta')
            ->join('tesobancosctas as TB2', 'TB2.tercero', '=', 'TB1.cedulanit')
            ->join('cuentasnicsp as TB3', 'TB3.cuenta', '=', 'TB2.cuenta')
            ->where('TB2.estado', 'S')
            ->where('TB2.ncuentaban', (string) $header['ncuentaban'])
            ->limit(1)) ?? [];

        $lines = array_map(fn (array $row): array => [
            'code' => (string) $row['ingreso'],
            'name' => $this->catalog->incomeName((string) $row['ingreso']),
            'value' => (string) $row['valor'],
        ], $this->rows($this->db->table('tesosinidentificar_det')
            ->select('ingreso')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->where('id_recaudo', $number)
            ->where('tipo_mov', '201')
            ->orderBy('id_det')));

        $costCenter = (string) $header['cc'];
        $voucher = $this->first($this->db->table('tesoidentidicadoscont')->select('comprobante')->where('id_identificado', $number))['comprobante'] ?? null;
        $manual = RecaudoDetail::manualState((string) $header['estado'], $voucher === null ? null : (string) $voucher);
        $thirdParty = (string) $header['tercero'];
        $identification = $this->first($this->db->table('tesoidentificar')
            ->select('id')
            ->where('idcomp', $number)
            ->where('tipo_mov', '201')
            ->orderByRaw("estado = 'S' DESC")
            ->orderByDesc('id')
            ->limit(1))['id'] ?? null;

        return new RecaudoDetail(
            $this->number($header['id_recaudo']),
            (string) $header['fecha'],
            (string) $header['vigencia'],
            (string) $header['estado'],
            (string) $header['concepto'],
            $thirdParty,
            $this->names->thirdParty($thirdParty),
            $costCenter,
            (string) ($this->first($this->db->table('centrocosto')->select('nombre')->where('id_cc', $costCenter)->limit(1))['nombre'] ?? ''),
            (string) $header['ncuentaban'],
            (string) ($bank['nombre'] ?? ''),
            (string) ($bank['cuenta'] ?? ''),
            $lines,
            $manual['mode'],
            $manual['voucher'],
            $identification === null ? null : (string) $identification,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function first(Builder $query): ?array
    {
        $row = $query->get()->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * The FLOAT ids as the legacy screens printed them (1 rather than 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
