<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use App\Pdf\Issuer;
use Illuminate\Database\SQLiteConnection;
use Modules\Tesoreria\Tercero\BusquedaTerceroQuery;
use Modules\Tesoreria\Tercero\BusquedaTerceroSpreadsheet;
use Modules\Tesoreria\Tercero\TerceroCatalog;
use Modules\Tesoreria\Tercero\TerceroEncontrado;
use Modules\Tesoreria\Tercero\TerceroQuery;
use PDO;
use PHPUnit\Framework\TestCase;

final class TerceroQueriesTest extends TestCase
{
    use TerceroDatabase;

    public function test_the_search_lists_every_third_party_newest_first_with_capital_names(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(1, '900123', ['razonsocial' => 'Papeleria sas', 'persona' => 1]);
        $this->storedThirdParty(3, '1006', ['nombre1' => 'juan', 'nombre2' => ' ', 'apellido1' => 'PEREZ', 'estado' => 'N']);
        $this->storedThirdParty(2, '1007', ['nombre1' => 'ANA', 'apellido1' => 'RUIZ']);

        $result = (new BusquedaTerceroQuery($this->db))->search(perPage: null);

        $this->assertSame(3, $result['total']);
        $this->assertSame([
            ['id' => 3, 'document' => '1006', 'companyName' => '', 'name' => 'JUAN PEREZ', 'status' => 'N'],
            ['id' => 2, 'document' => '1007', 'companyName' => '', 'name' => 'ANA RUIZ', 'status' => 'S'],
            ['id' => 1, 'document' => '900123', 'companyName' => 'PAPELERIA SAS', 'name' => '', 'status' => 'S'],
        ], array_map(fn (TerceroEncontrado $row): array => $row->toArray(), $result['rows']));
    }

    public function test_the_text_matches_part_of_the_document_company_name_or_names_and_pages(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(1, '900123', ['razonsocial' => 'PAPELERIA SAS']);
        $this->storedThirdParty(2, '1006', ['nombre1' => 'JUAN', 'apellido1' => 'PEREZ']);
        $this->storedThirdParty(3, '1007', ['nombre1' => 'JUANA', 'apellido1' => 'DIAZ']);
        $ids = fn (array $result): array => array_map(fn (TerceroEncontrado $row): int => $row->id, $result['rows']);
        $query = new BusquedaTerceroQuery($this->db);

        $this->assertSame([1], $ids($query->search('papel', null)));
        $this->assertSame([2], $ids($query->search('juan perez', null)));
        $this->assertSame([3, 2], $ids($query->search('100', null)));
        $this->assertSame([2, [2]], [$query->search('juan', 1, 2)['total'], $ids($query->search('juan', 1, 2))]);
    }

    public function test_the_search_filters_by_type_and_status(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(1, '900123', ['proveedor' => '1', 'contribuyente' => '0']);
        $this->storedThirdParty(2, '1006', ['empleado' => '1', 'estado' => 'N']);
        $this->storedThirdParty(3, '1007', ['proveedor' => '1', 'estado' => 'N']);
        $ids = fn (string $text, string $type, string $status): array => array_map(
            fn (TerceroEncontrado $row): int => $row->id,
            (new BusquedaTerceroQuery($this->db))->search($text, null, 1, $type, $status)['rows'],
        );

        $this->assertSame([3, 1], $ids('', 'proveedor', ''));
        $this->assertSame([3, 2], $ids('', 'contribuyente', ''));
        $this->assertSame([1], $ids('', '', 'S'));
        $this->assertSame([3], $ids('100', 'proveedor', 'N'));
        $this->assertSame([3, 2, 1], $ids('', 'id_tercero', 'X'), 'an unknown filter does not filter');
        $this->assertSame([], $ids('%', '', ''), 'the wildcards are plain text');
    }

    public function test_the_neighbours_of_a_third_party(): void
    {
        $this->terceroDatabase();
        foreach ([2, 5, 9] as $id) {
            $this->storedThirdParty($id, (string) $id);
        }
        $query = new TerceroQuery($this->db);

        $this->assertSame(['previous' => 2, 'next' => 9], $query->neighbours(5));
        $this->assertSame(['previous' => 0, 'next' => 5], $query->neighbours(2));
        $this->assertSame(['previous' => 5, 'next' => 0], $query->neighbours(9));
    }

    /**
     * The legacy check of the module screens wrote the document into the
     * SQL, so a quote in it changed the query: this one matched every row.
     * SQLite, so that it runs without the test database server.
     */
    public function test_a_document_is_taken_only_by_the_same_document_with_the_quote_kept_as_text(): void
    {
        $db = new SQLiteConnection(new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]));
        $db->statement('CREATE TABLE terceros (id_tercero INTEGER PRIMARY KEY, cedulanit VARCHAR(50) NOT NULL)');
        $db->table('terceros')->insert(['id_tercero' => 1, 'cedulanit' => '900123']);
        $query = new TerceroQuery($db);

        $this->assertTrue($query->isDocumentTaken('900123'));
        $this->assertFalse($query->isDocumentTaken('900'));
        $this->assertFalse($query->isDocumentTaken("x' OR '1'='1"));
    }

    public function test_the_edit_reads_the_third_party_with_its_accounts(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(5, '800197268', ['persona' => 1, 'tipodoc' => 31, 'codver' => '4', 'razonsocial' => 'DIAN', 'proveedor' => '1', 'contribuyente' => '0']);
        $this->storedThirdParty(6, '1006', ['persona' => 9, 'tipodoc' => 77, 'contribuyente' => '']);
        $this->db->table('teso_cuentas_terceros')->insert([
            ['id_tercero' => 5, 'tipo_cuenta' => 'Ahorros', 'codigo_banco' => '07', 'numero_cuenta' => '123'],
            ['id_tercero' => 5, 'tipo_cuenta' => 'Corriente', 'codigo_banco' => '88', 'numero_cuenta' => '456'],
        ]);
        $query = new TerceroQuery($this->db);

        $legal = $query->find(5);
        $unknown = $query->find(6);

        $this->assertSame(['Juridica', 'Nit', '4', 'DIAN', false, true], [$legal['personTypeName'], $legal['documentTypeName'], $legal['checkDigit'], $legal['companyName'], $legal['isTaxpayer'], $legal['isSupplier']]);
        $this->assertSame([
            ['type' => 'Ahorros', 'bank_code' => '07', 'bank_name' => 'Bancolombia', 'number' => '123'],
            ['type' => 'Corriente', 'bank_code' => '88', 'bank_name' => '', 'number' => '456'],
        ], $legal['accounts']);
        $this->assertSame(['9', '77', false], [$unknown['personTypeName'], $unknown['documentTypeName'], $unknown['isTaxpayer']]);
        $this->assertSame(['personType' => 1, 'documentType' => 31, 'document' => '800197268'], $query->identity(5));
        $this->assertNull($query->find(99));
    }

    public function test_the_catalog_lists_what_the_form_picks_from(): void
    {
        $this->terceroDatabase();
        $catalog = new TerceroCatalog($this->db);

        $this->assertSame([['id' => 1, 'name' => 'Juridica'], ['id' => 2, 'name' => 'Natural']], $catalog->personTypes());
        $this->assertSame([['id' => 13, 'name' => 'Cedula Ciudadania', 'personType' => 2], ['id' => 31, 'name' => 'Nit', 'personType' => 1], ['id' => 31, 'name' => 'Nit', 'personType' => 2]], $catalog->documentTypes());
        $this->assertSame(['Antioquia', 'Huila'], array_column($catalog->departments(), 'name'));
        $this->assertSame(['01', '07'], array_column($catalog->banks(), 'code'));
        $this->assertSame(2, count($catalog->municipalities()));
    }

    public function test_the_excel_lists_the_found_third_parties(): void
    {
        $spreadsheet = (new BusquedaTerceroSpreadsheet(
            new Issuer('ALCALDIA', '800', 'Calle'),
            'papel',
            [new TerceroEncontrado(1, '900123', 'PAPELERIA SAS', '', 'S'), new TerceroEncontrado(2, '1006', '', 'JUAN PEREZ', 'N')],
            '19/12/2026 08:00',
            type: 'proveedor',
            status: 'S',
        ))->build();

        $sheet = $spreadsheet->getActiveSheet();
        $texts = [];
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $texts[] = (string) $cell->getValue();
            }
        }
        $this->assertContains('Búsqueda: papel · Proveedores · Activos · 2 terceros   ·   Generado el 19/12/2026 08:00', $texts);
        $this->assertContains('JUAN PEREZ', $texts);
        $this->assertContains('Desactivado', $texts);
    }
}
