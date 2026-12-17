<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\LegacyNames;
use App\Pagination;
use App\Query;
use Modules\Tesoreria\CambioBanco\ReceiptType;
use mysqli;

/**
 * The settlements a cash receipt can still collect, by collection type: the
 * ones in status S, which is what the Crear screen accepts (saving the
 * receipt marks them P).
 */
final class PendingSettlements
{
    public const int PER_PAGE = 20;

    /** The name of a third party as LegacyNames builds it, for the LIKE filter. */
    private const string THIRD_PARTY_NAME = "EXISTS (SELECT 1 FROM terceros AS t WHERE t.cedulanit = s.tercero
            AND CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial) LIKE ?)";

    private readonly LegacyNames $names;

    private readonly CashReceiptCatalog $catalog;

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
        $this->catalog = new CashReceiptCatalog($connection);
    }

    /**
     * The pending settlements of the type, newest first. $term matches the
     * number, the taxpayer's document or name, and the concept (and the
     * cadastral code for property tax).
     *
     * @return array{rows: list<array{number: string, date: string, third_party: string, third_party_name: string, detail: string, value: float}>, pagination: Pagination}
     */
    public function search(ReceiptType $type, string $term = '', int $page = 1, int $perPage = self::PER_PAGE): array
    {
        [$from, $columns, $searchable] = match ($type) {
            ReceiptType::PropertyTax => [
                'tesoliquidapredial AS s',
                "s.idpredial AS numero, s.fecha, s.tercero, CAST(s.totaliquida AS CHAR) AS valor, CONCAT_WS(' ', s.concepto, 'Cod Catastral No', s.codigocatastral) AS detalle, s.codigocatastral",
                ['s.idpredial', 's.tercero', 's.concepto', 's.codigocatastral'],
            ],
            ReceiptType::IndustryAndCommerce => [
                'tesoindustria AS s',
                "s.id_industria AS numero, s.fecha, s.tercero, CAST(s.valortotal AS CHAR) AS valor, CONCAT('Año gravable ', s.ageliquidado, IF(s.ncuotas > 1, CONCAT(' - cuota ', s.pagos + 1, ' de ', s.ncuotas), '')) AS detalle, '' AS codigocatastral",
                ['s.id_industria', 's.tercero', 's.ageliquidado'],
            ],
            ReceiptType::Other => [
                'tesorecaudos AS s',
                "s.id_recaudo AS numero, s.fecha, s.tercero, CAST(s.valortotal AS CHAR) AS valor, s.concepto AS detalle, '' AS codigocatastral",
                ['s.id_recaudo', 's.tercero', 's.concepto'],
            ],
        };
        $numberColumn = $searchable[0];

        $where = " WHERE s.estado = 'S'";
        $parameters = [];
        $term = trim($term);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $conditions = array_map(fn (string $column): string => "{$column} LIKE ?", $searchable);
            $conditions[] = self::THIRD_PARTY_NAME;
            if ($type === ReceiptType::PropertyTax) {
                $conditions[] = 'EXISTS (SELECT 1 FROM predios AS p, predio_propietarios AS o WHERE p.codigo_catastro = s.codigocatastral AND o.predio_id = p.id AND o.nombre_propietario LIKE ?)';
            }
            $where .= ' AND ('.implode(' OR ', $conditions).')';
            $parameters = array_fill(0, count($conditions), $like);
        }

        $total = (int) (Query::select($this->connection, "SELECT COUNT(*) AS total FROM {$from}{$where}", $parameters)[0]['total'] ?? 0);
        $pagination = new Pagination($total, $page, $perPage);
        $rows = Query::select(
            $this->connection,
            "SELECT {$columns} FROM {$from}{$where} ORDER BY {$numberColumn} DESC LIMIT {$pagination->offset()}, {$perPage}",
            $parameters,
        );

        return [
            'rows' => array_map(fn (array $row): array => [
                'number' => (string) $row['numero'],
                'date' => (string) $row['fecha'],
                'third_party' => (string) $row['tercero'],
                'third_party_name' => $this->taxpayerName($type, (string) $row['tercero'], (string) $row['codigocatastral']),
                'detail' => (string) $row['detalle'],
                'value' => (float) $row['valor'],
            ], $rows),
            'pagination' => $pagination,
        ];
    }

    /** Property tax shows the owner, as Crear does; the rest, the third party. */
    private function taxpayerName(ReceiptType $type, string $thirdParty, string $cadastralCode): string
    {
        if ($type === ReceiptType::PropertyTax) {
            $owner = $this->catalog->ownerName($cadastralCode);
            if ($owner !== '') {
                return $owner;
            }
        }

        return $this->names->thirdParty($thirdParty);
    }
}
