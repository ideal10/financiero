<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\AtencionCiudadano\RadicacionSearch;
use PHPUnit\Framework\TestCase;

final class RadicacionRepositoryTest extends TestCase
{
    use FilingTables;

    public function test_it_lists_the_filings_newest_first_and_never_the_tasks(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 2026000001);
        $this->insertFiling($con, 2026000002, ['idtercero' => '']);
        $this->insertFiling($con, 2026000001, ['tipot' => 'TR', 'descripcionr' => 'Tarea interna']);
        $con->query("INSERT INTO planradicacionsindoc (numeror, nombre) VALUES ('2026000002', 'ANONIMO')");

        $result = $this->repository()->search(new RadicacionSearch());

        $this->assertSame([[2026000002, 'ANONIMO'], [2026000001, 'MARIA LOPEZ']], array_map(fn (array $row): array => [$row['number'], $row['sender']], $result['rows']));
        $this->assertSame(2, $result['total']);
    }

    public function test_a_page_of_the_list_counts_every_filing(): void
    {
        $con = $this->filingDatabase();
        foreach ([1, 2, 3] as $number) {
            $this->insertFiling($con, 2026000000 + $number);
        }

        $result = $this->repository()->search(new RadicacionSearch(page: 2, perPage: 2));

        $this->assertSame([[2026000001], 3], [array_column($result['rows'], 'number'), $result['total']]);
    }

    public function test_the_filters(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 2026000001);
        $this->insertFiling($con, 2026000002, ['idtercero' => '800', 'tipor' => 1, 'fechar' => '2026-04-01', 'estado' => 'LS']);
        $this->insertFiling($con, 2026000003, ['idtercero' => '800', 'estado' => 'AC', 'estado2' => 3]);
        $find = fn (RadicacionSearch $search): array => array_column($this->repository()->search($search)['rows'], 'number');

        $this->assertSame([2026000002], $find(new RadicacionSearch(number: '000002')));
        $this->assertSame([2026000001], $find(new RadicacionSearch(number: '900')));
        $this->assertSame([2026000003, 2026000002], $find(new RadicacionSearch(sender: 'acme')));
        $this->assertSame([2026000002], $find(new RadicacionSearch(type: '1')));
        $this->assertSame([2026000003, 2026000001], $find(new RadicacionSearch(from: '2026-03-01', to: '2026-03-31')));
        $this->assertSame([2026000001], $find(new RadicacionSearch(process: 'AN')));
        $this->assertSame([2026000003], $find(new RadicacionSearch(process: 'AC')));
        $this->assertSame([2026000002], $find(new RadicacionSearch(process: 'LN')));
        $this->assertSame([2026000003], $find(new RadicacionSearch(process: 'DL')));
    }

    public function test_quirk_the_dependency_is_that_of_the_last_responsible(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 2026000001);
        $this->insertResponsible($con, 2026000001);
        $this->insertResponsible($con, 2026000001, ['usuariocon' => '200', 'codcargo' => 20]);

        $this->assertSame(0, $this->repository()->search(new RadicacionSearch(dependency: '1'))['total']);
        $this->assertSame(1, $this->repository()->search(new RadicacionSearch(dependency: '2'))['total']);
    }

    /**
     * The legacy filter asked for an answer after the deadline; the list
     * marked as overdue the one given on that same day too.
     */
    public function test_quirk_the_overdue_filter_leaves_out_what_was_answered_on_the_deadline(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 2026000001, ['fechalimite' => '2026-03-05', 'estado' => 'AC']);
        $this->insertResponsible($con, 2026000001, ['estado' => 'AC', 'fechares' => '2026-03-05']);
        $this->insertFiling($con, 2026000002, ['fechalimite' => '2026-03-05', 'estado' => 'AC']);
        $this->insertResponsible($con, 2026000002, ['estado' => 'AC', 'fechares' => '2026-03-06']);
        $this->insertFiling($con, 2026000003, ['fechalimite' => '2026-03-10']);
        $this->insertResponsible($con, 2026000003);

        $this->assertSame([2026000003, 2026000002], array_column($this->repository()->search(new RadicacionSearch(process: 'AV'))['rows'], 'number'));
        $this->assertSame(['Vencida'], array_values(array_unique(array_column($this->repository()->search(new RadicacionSearch())['rows'], 'status_label'))));
    }

    public function test_quirk_the_answer_date_is_that_of_the_first_who_finished(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 2026000001, ['estado' => 'AC']);
        $this->insertResponsible($con, 2026000001, ['estado' => 'AC', 'fechares' => '2026-03-03', 'respuesta' => 'Redirigida']);
        $this->insertResponsible($con, 2026000001, ['estado' => 'AC', 'fechares' => '2026-03-08', 'respuesta' => 'Resuelta']);

        $this->assertSame('03/03/2026', $this->repository()->search(new RadicacionSearch())['rows'][0]['answered_label']);
    }

    public function test_a_filing_with_its_responsibles_history_and_files(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 2026000001, ['tescrito' => 1, 'temail' => 1, 'narchivosad' => 100, 'telefonot' => '555']);
        $this->insertResponsible($con, 2026000001, ['estado' => 'AC', 'fechares' => '2026-03-03', 'horresp' => '14:05:00', 'respuesta' => 'Uno&lt;br/&gt;Dos', 'idhistory' => 1]);
        $this->insertResponsible($con, 2026000001, ['usuariocon' => '200', 'codcargo' => 20, 'estado' => 'AR', 'idhistory' => 2]);
        $this->insertResponsible($con, 2026000001, ['tipot' => 'TR']);
        $con->query("INSERT INTO planarchresponsables VALUES (1, 1, 'respuesta.pdf')");
        $con->query("INSERT INTO planacarchivosad VALUES (1, 2026000001, 'queja.pdf', 'RA'), (2, 2026000001, 'tarea.pdf', 'TR')");

        $filing = $this->repository()->find(2026000001);

        $this->assertNotNull($filing);
        $this->assertSame(['Queja (Queja)', 'MARIA LOPEZ', 'ANA PEREZ', 'Escrita, Correo electrónico', '555', '100'], [$filing->typeLabel(), $filing->name, $filing->filedBy, $filing->answerLabel(), $filing->phone, $filing->original]);
        $this->assertSame([['ANA PEREZ', 'Tarea', 'Contestada', "Uno\nDos", '14:05', ['respuesta.pdf']], ['LUIS DIAZ', 'Redirigida', 'Sin contestar', '', '', []]], array_map(
            fn (array $row): array => [$row['name'], $row['kind'], $row['status_label'], $row['answer'], $row['answered_time'], $row['files']],
            $filing->responsibles,
        ));
        $this->assertSame([2, 1], array_column($filing->history(), 'history'));
        $this->assertSame([['id' => 1, 'name' => 'queja.pdf']], $filing->files);
        $this->assertNull($this->repository()->find(1));
    }

    public function test_the_neighbors_skip_the_tasks(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 2026000001);
        $this->insertFiling($con, 2026000002, ['tipot' => 'TR']);
        $this->insertFiling($con, 2026000003);

        $this->assertSame(['previous' => 2026000001, 'next' => null], $this->repository()->neighbors(2026000003));
    }

    public function test_a_database_that_keeps_the_kind_as_a_number_and_has_no_undocumented_senders(): void
    {
        $con = $this->filingDatabase(numericKind: true);
        $con->query('DROP TABLE planradicacionsindoc');
        $this->insertFiling($con, 2026000001, ['idtercero' => '']);
        $this->insertResponsible($con, 2026000001);

        $this->assertSame([''], array_column($this->repository()->search(new RadicacionSearch(dependency: '1'))['rows'], 'sender'));
        $this->assertCount(1, $this->repository()->find(2026000001)->responsibles ?? []);
    }

    public function test_the_catalog(): void
    {
        $this->filingDatabase();
        $catalog = new RadicacionCatalog($this->throwawayConnection());

        $this->assertSame(['Informativo', 'Petición', 'Queja'], array_column($catalog->types(), 'name'));
        $this->assertSame(['Anterior', 'Informativo', 'Petición', 'Queja'], array_column($catalog->types(4), 'name'));
        $this->assertSame([1, 2], array_column($catalog->dependencies(), 'code'));
        $this->assertSame(['200', '100'], array_column($catalog->employees(), 'document'));
        $this->assertSame(['document' => '900', 'name' => 'MARIA LOPEZ', 'address' => 'CALLE 1', 'phone' => 'Sin Numero Telefónico', 'mobile' => 'Sin Numero Celular', 'email' => 'Sin Correo Electrónico'], $catalog->sender('900'));
        $this->assertSame('ACME SAS', $catalog->sender('800')['name'] ?? null);
        $this->assertNull($catalog->sender('1'));
    }
}
