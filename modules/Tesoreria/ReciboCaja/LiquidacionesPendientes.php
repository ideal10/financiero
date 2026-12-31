<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;

/**
 * The settlements a cash receipt can still collect, by collection type: the
 * ones in status S, which is what the Crear screen accepts (saving the
 * receipt marks them P).
 */
final class LiquidacionesPendientes
{
    public const int PER_PAGE = 20;

    /** The name of a third party as LegacyNames builds it, for the LIKE filter. */
    private const string THIRD_PARTY_NAME = "CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial)";

    /**
     * @param  LegacyNames  $names  and $catalog stay on mysqli, as the voucher transactions use them
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
        private readonly ReciboCajaCatalog $catalog,
    ) {
    }

    /**
     * The pending settlements of the type, newest first. $term matches the
     * number, the taxpayer's document or name, and the concept (and the
     * cadastral code for property tax). A property tax row is a copy of a
     * document of AMS: `is_authorized` says which kind, and `synced_at` (Y-m-d
     * H:i:s) how old the copy is, '' when it does not say.
     *
     * @return array{rows: list<array{number: string, date: string, third_party: string, third_party_name: string, detail: string, value: float, is_authorized: bool, synced_at: string}>, pagination: Pagination}
     */
    public function search(TipoRecibo $type, string $term = '', int $page = 1, int $perPage = self::PER_PAGE): array
    {
        [$from, $searchable] = match ($type) {
            TipoRecibo::PropertyTax => ['tesoliquidapredial as s', ['s.idpredial', 's.tercero', 's.concepto', 's.codigocatastral']],
            TipoRecibo::IndustryAndCommerce => ['tesoindustria as s', ['s.id_industria', 's.tercero', 's.ageliquidado']],
            TipoRecibo::Other => ['tesorecaudos as s', ['s.id_recaudo', 's.tercero', 's.concepto']],
        };
        $numberColumn = $searchable[0];

        $query = $this->db->table($from)->where('s.estado', 'S');
        $term = trim($term);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function (Builder $any) use ($searchable, $type, $like): void {
                foreach ($searchable as $column) {
                    $any->orWhere($column, 'like', $like);
                }
                $any->orWhereExists(fn (Builder $name): Builder => $name->from('terceros as t')
                    ->selectRaw('1')
                    ->whereColumn('t.cedulanit', 's.tercero')
                    ->whereRaw(self::THIRD_PARTY_NAME.' LIKE ?', [$like]));
                if ($type === TipoRecibo::PropertyTax) {
                    $any->orWhereExists(fn (Builder $owner): Builder => $owner->from('predios as p')
                        ->join('predio_propietarios as o', 'o.predio_id', '=', 'p.id')
                        ->selectRaw('1')
                        ->whereColumn('p.codigo_catastro', 's.codigocatastral')
                        ->where('o.nombre_propietario', 'like', $like));
                }
            });
        }

        $total = (clone $query)->count();
        $pagination = new Pagination($total, $page, $perPage);
        $rows = $this->columns($query, $type)
            ->orderByDesc($numberColumn)
            ->offset($pagination->offset())
            ->limit($perPage)
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        return [
            'rows' => array_map(fn (array $row): array => [
                'number' => (string) $row['numero'],
                'date' => (string) $row['fecha'],
                'third_party' => (string) $row['tercero'],
                'third_party_name' => $this->taxpayerName($type, (string) $row['tercero'], (string) $row['codigocatastral']),
                'detail' => (string) $row['detalle'],
                'value' => (float) $row['valor'],
                'is_authorized' => ($row['ams_document_type'] ?? '') === DocumentoPredial::AUTHORIZED_INVOICE,
                'synced_at' => (string) ($row['ams_synced_at'] ?? ''),
            ], $rows),
            'pagination' => $pagination,
        ];
    }

    /**
     * The columns of the settlements of the type, as the list shows them.
     */
    private function columns(Builder $query, TipoRecibo $type): Builder
    {
        return match ($type) {
            TipoRecibo::PropertyTax => $query
                ->select('s.idpredial as numero', 's.fecha', 's.tercero')
                ->selectRaw('CAST(s.totaliquida AS CHAR) AS valor')
                ->selectRaw("CONCAT_WS(' ', s.concepto, 'Cod Catastral No', s.codigocatastral) AS detalle")
                ->addSelect('s.codigocatastral', 's.ams_document_type', 's.ams_synced_at'),
            TipoRecibo::IndustryAndCommerce => $query
                ->select('s.id_industria as numero', 's.fecha', 's.tercero')
                ->selectRaw('CAST(s.valortotal AS CHAR) AS valor')
                ->selectRaw("CONCAT('Año gravable ', s.ageliquidado, IF(s.ncuotas > 1, CONCAT(' - cuota ', s.pagos + 1, ' de ', s.ncuotas), '')) AS detalle")
                ->selectRaw("'' AS codigocatastral"),
            TipoRecibo::Other => $query
                ->select('s.id_recaudo as numero', 's.fecha', 's.tercero')
                ->selectRaw('CAST(s.valortotal AS CHAR) AS valor')
                ->addSelect('s.concepto as detalle')
                ->selectRaw("'' AS codigocatastral"),
        };
    }

    /** Property tax shows the owner, as Crear does; the rest, the third party. */
    private function taxpayerName(TipoRecibo $type, string $thirdParty, string $cadastralCode): string
    {
        if ($type === TipoRecibo::PropertyTax) {
            $owner = $this->catalog->ownerName($cadastralCode);
            if ($owner !== '') {
                return $owner;
            }
        }

        return $this->names->thirdParty($thirdParty);
    }
}
