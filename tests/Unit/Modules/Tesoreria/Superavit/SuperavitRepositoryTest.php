<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\SuperavitRecorder;
use Modules\Tesoreria\Superavit\SuperavitRepository;
use Modules\Tesoreria\Superavit\SuperavitSearch;
use PHPUnit\Framework\TestCase;

final class SuperavitRepositoryTest extends TestCase
{
    use SurplusTables;

    public function test_the_search_lists_the_newest_first_with_the_agreement(): void
    {
        $con = $this->surplusDatabase();
        $this->savedSurplus($con, concept: 'A');
        $this->savedSurplus($con, status: 'N', concept: 'B', agreement: 12);

        $result = $this->repository()->search(new SuperavitSearch());

        $this->assertSame(2, $result['total']);
        $this->assertSame(
            [
                ['number' => 2, 'agreement_label' => '', 'agreement_name' => '', 'concept' => 'B', 'date' => '2026-03-10', 'value' => 600.0, 'status' => 'N', 'status_label' => 'Anulado'],
                ['number' => 1, 'agreement_label' => 'Acuerdo 3 de 2026', 'agreement_name' => 'ADICION DEL SUPERAVIT', 'concept' => 'A', 'date' => '2026-03-10', 'value' => 600.0, 'status' => 'S', 'status_label' => 'Activo'],
            ],
            $result['rows'],
        );
    }

    public function test_the_filters(): void
    {
        $con = $this->surplusDatabase();
        $this->savedSurplus($con, date: '2025-03-01', concept: 'VIEJO 100%');
        $this->savedSurplus($con, date: '2026-03-01', concept: 'NUEVO', agreement: 6, lines: [['1.2.10.02', '1.2.3', 80.5]]);
        $this->savedSurplus($con, date: '2026-04-01', status: 'N', agreement: 6);

        foreach ([
            'número exacto, sin los demás filtros' => [new SuperavitSearch(status: 'N', dateFrom: '2026-01-01', number: 1), [1]],
            'fechas' => [new SuperavitSearch(dateFrom: '2026-01-01', dateTo: '2026-03-31'), [2]],
            'el texto no mira fechas' => [new SuperavitSearch(text: '100%', dateFrom: '2026-01-01'), [1]],
            'nombre del acto' => [new SuperavitSearch(text: 'traslado'), [3, 2]],
            'número del acto, sin fechas' => [new SuperavitSearch(dateFrom: '2027-01-01', agreement: 4), [3, 2]],
            'valor' => [new SuperavitSearch(value: '80.5'), [2]],
            'fuente' => [new SuperavitSearch(source: '1.2.3'), [2]],
            'estado' => [new SuperavitSearch(status: 'N'), [3]],
        ] as $name => [$search, $numbers]) {
            $this->assertSame($numbers, array_column($this->repository()->search($search)['rows'], 'number'), $name);
        }
        $page = $this->repository()->search(new SuperavitSearch(page: 2, perPage: 2));
        $this->assertSame([[1], 3], [array_column($page['rows'], 'number'), $page['total']]);
    }

    public function test_the_statuses_are_counted_without_the_status_filter(): void
    {
        $con = $this->surplusDatabase();
        $this->savedSurplus($con);
        $this->savedSurplus($con, status: 'N');

        $this->assertSame(['S' => ['count' => 1, 'amount' => 600.0], 'N' => ['count' => 1, 'amount' => 600.0]], $this->repository()->statusTotals(new SuperavitSearch(status: 'N')));
        $this->assertSame([['code' => '1.2.1', 'name' => 'RECURSOS PROPIOS']], $this->repository()->sources());
    }

    public function test_it_finds_a_surplus_with_its_agreement_and_lines(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.2.10.02', '1.2.1', 80.5]]);

        $surplus = $this->repository()->find($number)?->toArray() ?? [];

        $this->assertSame(['Acuerdo 3 de 2026', 'ADICION DEL SUPERAVIT', '2026-02-01'], [$surplus['agreement_label'], $surplus['agreement_name'], $surplus['agreement_date']]);
        $this->assertSame([['1.1.01', false], ['1.2.10.02', true]], array_map(static fn (array $line): array => [$line['account'], $line['is_balance']], $surplus['lines']));
        $this->assertSame([580.5, 'Activo'], [$surplus['lines_total'], $surplus['status_label']]);
        $this->assertNull($this->repository()->find(99));
    }

    public function test_neighbors_and_who_created_it(): void
    {
        $con = $this->surplusDatabase();
        $this->savedSurplus($con);
        $this->savedSurplus($con);
        $this->savedSurplus($con);
        $con->query("INSERT INTO auditoria (modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, consecutivo, detalle) VALUES (4, 77, 3, 'crear', '', '".SuperavitRecorder::AUDIT_FUNCTION."', '2', '')");

        $this->assertSame(['previous' => 1, 'next' => 3], $this->repository()->neighbors(2));
        $this->assertSame(['previous' => 3, 'next' => null], $this->repository()->neighbors(9));
        $this->assertSame('Jane Doe', $this->repository()->createdBy(2));
        $this->assertSame('', $this->repository()->createdBy(1));
    }

    private function repository(): SuperavitRepository
    {
        return new SuperavitRepository($this->throwawayConnection());
    }
}
