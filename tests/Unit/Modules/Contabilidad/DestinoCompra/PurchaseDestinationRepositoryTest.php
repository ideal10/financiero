<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use Modules\Contabilidad\DestinoCompra\PurchaseDestinationRepository;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationSearch;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class PurchaseDestinationRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    /**
     * @return iterable<string, array{PurchaseDestinationSearch}>
     */
    public static function searches(): iterable
    {
        yield 'sin filtros, todo' => [new PurchaseDestinationSearch(perPage: null)];
        yield 'primera página' => [new PurchaseDestinationSearch(perPage: 2)];
        yield 'segunda página' => [new PurchaseDestinationSearch(page: 2, perPage: 2)];
        yield 'código' => [new PurchaseDestinationSearch(code: '3')];
        yield 'código con comodín' => [new PurchaseDestinationSearch(code: '1%')];
        yield 'RP' => [new PurchaseDestinationSearch(budgetCommitment: '15')];
        yield 'objeto' => [new PurchaseDestinationSearch(purpose: 'papel')];
        yield 'tercero por documento' => [new PurchaseDestinationSearch(thirdParty: '9001')];
        yield 'tercero por razón social' => [new PurchaseDestinationSearch(thirdParty: 'suministros')];
        yield 'tercero por nombre' => [new PurchaseDestinationSearch(thirdParty: 'ana maria')];
        yield 'fecha inicial' => [new PurchaseDestinationSearch(dateFrom: '2026-03-01')];
        yield 'fecha final' => [new PurchaseDestinationSearch(dateTo: '2026-02-28')];
        yield 'rango de fechas' => [new PurchaseDestinationSearch(dateFrom: '2026-02-01', dateTo: '2026-03-31')];
        yield 'anulados' => [new PurchaseDestinationSearch(status: 'N')];
        yield 'activos de un tercero, paginado' => [new PurchaseDestinationSearch(thirdParty: 'a', status: 'S', perPage: 1, page: 2)];
    }

    #[DataProvider('searches')]
    public function test_it_finds_what_the_legacy_query_found(PurchaseDestinationSearch $search): void
    {
        $con = $this->filings();

        $result = (new PurchaseDestinationRepository($con))->search($search);
        $legacy = $this->legacySearch($con, $search);

        $this->assertSame($legacy['rows'], array_map(fn (array $row): array => array_values($row), $result['rows']));
        $this->assertSame($legacy['total'], $result['pagination']->total);
        $this->assertSame($legacy['pages'], $result['pagination']->totalPages());
    }

    public function test_it_maps_the_rows_and_names_the_third_party(): void
    {
        $result = (new PurchaseDestinationRepository($this->filings()))->search(new PurchaseDestinationSearch(perPage: null));

        $this->assertSame([
            'id' => '5',
            'date' => '2026-04-10',
            'budget_commitment' => '18',
            'fiscal_year' => '2026',
            'contract' => 'CT-9',
            'third_party' => '777',
            'third_party_name' => '',
            'purpose' => 'SIN TERCERO REGISTRADO',
            'value' => '1500.5',
            'status' => 'S',
        ], $result['rows'][0]);
        $this->assertSame('SUMINISTROS SAS', $result['rows'][1]['third_party_name']);
        $this->assertSame('ANA MARIA PEREZ', $result['rows'][2]['third_party_name']);
    }

    public function test_the_page_buttons_follow_the_total(): void
    {
        $result = (new PurchaseDestinationRepository($this->filings()))->search(new PurchaseDestinationSearch(page: 2, perPage: 2));

        $this->assertSame(['start_page' => 1, 'limit_page' => 4, 'total_pages' => 3, 'total_records' => 5, 'page' => 2], $result['pagination']->toArray());
        $this->assertSame(['3', '2'], array_column($result['rows'], 'id'));
    }

    private function filings(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE ccpetdc (id INT(5) NOT NULL, vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT(6) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, saldo DOUBLE NOT NULL, contrato VARCHAR(10) NOT NULL, idcdp VARCHAR(4) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, detalle VARCHAR(400) NOT NULL, editable INT(1) NOT NULL, PRIMARY KEY (id, tipo_mov, consvigencia)) DEFAULT CHARSET=latin1');
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(50) NOT NULL UNIQUE, nombre1 VARCHAR(50) NOT NULL, nombre2 VARCHAR(50) NOT NULL, apellido1 VARCHAR(50) NOT NULL, apellido2 VARCHAR(50) NOT NULL, razonsocial VARCHAR(200) NOT NULL)');
        $con->query("INSERT INTO terceros VALUES
            ('900123', '', '', '', '', 'SUMINISTROS SAS'),
            ('52111', ' ANA ', 'MARIA', 'PEREZ', '', '  ')");
        $con->query("INSERT INTO ccpetdc VALUES
            (1, '2026', 12, 'S', '2026-01-15', '900123', 2000000, 0, 'CT-1', '10', '201', 'COMPRA DE PAPEL', 1),
            (2, '2026', 15, 'N', '2026-02-20', '52111', 350000.25, 0, '', '11', '201', 'SERVICIO DE ASEO', 1),
            (3, '2025', 150, 'S', '2026-03-05', '52111', 125000, 0, 'CT-3', '12', '201', 'PAPEL Y TONER', 1),
            (4, '2026', 17, 'S', '2026-03-31', '900123', 980000, 0, 'CT-4', '13', '201', 'INSUMOS', 1),
            (5, '2026', 18, 'S', '2026-04-10', '777', 1500.5, 0, 'CT-9', '14', '201', 'SIN TERCERO REGISTRADO', 1)");

        return $con;
    }

    /**
     * RadicarDestinoModel::getDataSearch() as it was, over mysqli: the filters
     * interpolated into the SQL, and every value as text.
     *
     * @return array{rows: list<list<string>>, total: int, pages: int}
     */
    private function legacySearch(mysqli $con, PurchaseDestinationSearch $search): array
    {
        $where = 'WHERE 1=1';
        if ($search->code !== '') {
            $where .= " AND dc.id LIKE '{$search->code}'";
        }
        if ($search->budgetCommitment !== '') {
            $where .= " AND dc.consvigencia LIKE '{$search->budgetCommitment}'";
        }
        if ($search->purpose !== '') {
            $where .= " AND dc.detalle LIKE '%{$search->purpose}%'";
        }
        if ($search->thirdParty !== '') {
            $tercero = $search->thirdParty;
            $where .= " AND (dc.tercero LIKE '%$tercero%' OR t.cedulanit LIKE '%$tercero%' OR t.razonsocial LIKE '%$tercero%'
                OR CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2) LIKE '%$tercero%')";
        }
        if ($search->dateFrom !== '' && $search->dateTo !== '') {
            $where .= " AND dc.fecha BETWEEN '{$search->dateFrom}' AND '{$search->dateTo}'";
        } elseif ($search->dateFrom !== '') {
            $where .= " AND dc.fecha >= '{$search->dateFrom}'";
        } elseif ($search->dateTo !== '') {
            $where .= " AND dc.fecha <= '{$search->dateTo}'";
        }
        if ($search->status !== '') {
            $where .= " AND dc.estado = '{$search->status}'";
        }
        $limit = $search->perPage === null ? '' : 'LIMIT '.(($search->page - 1) * $search->perPage).", {$search->perPage}";

        $rows = $con->query("SELECT dc.id, dc.fecha, dc.consvigencia AS rp, dc.vigencia, dc.contrato, dc.tercero,
                CASE
                    WHEN t.razonsocial IS NOT NULL AND TRIM(t.razonsocial) <> '' THEN TRIM(t.razonsocial)
                    ELSE TRIM(CONCAT_WS(' ', NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), '')))
                END AS nombre_tercero,
                dc.detalle AS objeto, dc.valor, dc.estado
            FROM ccpetdc AS dc LEFT JOIN terceros AS t ON dc.tercero = t.cedulanit
            {$where} ORDER BY dc.id DESC {$limit}")->fetch_all(MYSQLI_ASSOC);
        $total = (int) $con->query("SELECT COUNT(*) FROM ccpetdc AS dc LEFT JOIN terceros AS t ON dc.tercero = t.cedulanit {$where}")->fetch_row()[0];
        $pages = $total > 0 && $search->perPage !== null ? (int) ceil($total / $search->perPage) : 1;

        return [
            'rows' => array_map(fn (array $row): array => array_map(fn (mixed $value): string => (string) $value, array_values($row)), $rows),
            'total' => $total,
            'pages' => $pages,
        ];
    }
}
