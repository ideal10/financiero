<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\ReservaRecorder;
use Modules\Tesoreria\Reservas\ReservaRepository;
use Modules\Tesoreria\Reservas\ReservaSearch;
use PHPUnit\Framework\TestCase;

final class ReservaRepositoryTest extends TestCase
{
    use ReserveTables;

    public function test_the_search_lists_the_newest_first_with_the_agreement(): void
    {
        $con = $this->reserveDatabase();
        $this->savedReserve($con, concept: 'A');
        $this->savedReserve($con, status: 'N', concept: 'B', agreement: 12);

        $result = $this->repository()->search(new ReservaSearch());

        $this->assertSame(2, $result['total']);
        $this->assertSame(
            [
                ['number' => 2, 'agreement_label' => '', 'agreement_name' => '', 'concept' => 'B', 'date' => '2026-03-10', 'value' => 600.0, 'status' => 'N', 'status_label' => 'Anulada'],
                ['number' => 1, 'agreement_label' => 'Acuerdo 3 de 2026', 'agreement_name' => 'ADICION DE RESERVAS', 'concept' => 'A', 'date' => '2026-03-10', 'value' => 600.0, 'status' => 'S', 'status_label' => 'Activa'],
            ],
            $result['rows'],
        );
    }

    public function test_the_filters(): void
    {
        $con = $this->reserveDatabase();
        $this->savedReserve($con, date: '2025-03-01', concept: 'VIEJO 100%');
        $this->savedReserve($con, date: '2026-03-01', concept: 'NUEVO', agreement: 6, lines: [['1.2.10.01', '1.2.3', 80.5]]);
        $this->savedReserve($con, date: '2026-04-01', status: 'N', agreement: 6);

        foreach ([
            'número exacto, sin los demás filtros' => [new ReservaSearch(status: 'N', dateFrom: '2026-01-01', number: 1), [1]],
            'fechas' => [new ReservaSearch(dateFrom: '2026-01-01', dateTo: '2026-03-31'), [2]],
            'el texto no mira fechas' => [new ReservaSearch(text: '100%', dateFrom: '2026-01-01'), [1]],
            'nombre del acto' => [new ReservaSearch(text: 'traslado'), [3, 2]],
            'número del acto, sin fechas' => [new ReservaSearch(dateFrom: '2027-01-01', agreement: 4), [3, 2]],
            'valor' => [new ReservaSearch(value: '80.5'), [2]],
            'fuente' => [new ReservaSearch(source: '1.2.3'), [2]],
            'estado' => [new ReservaSearch(status: 'N'), [3]],
        ] as $name => [$search, $numbers]) {
            $this->assertSame($numbers, array_column($this->repository()->search($search)['rows'], 'number'), $name);
        }
        $page = $this->repository()->search(new ReservaSearch(page: 2, perPage: 2));
        $this->assertSame([[1], 3], [array_column($page['rows'], 'number'), $page['total']]);
    }

    public function test_the_statuses_are_counted_without_the_status_filter(): void
    {
        $con = $this->reserveDatabase();
        $this->savedReserve($con);
        $this->savedReserve($con, status: 'N');

        $this->assertSame(['S' => ['count' => 1, 'amount' => 600.0], 'N' => ['count' => 1, 'amount' => 600.0]], $this->repository()->statusTotals(new ReservaSearch(status: 'N')));
        $this->assertSame([['code' => '1.2.1', 'name' => 'RECURSOS PROPIOS']], $this->repository()->sources());
    }

    public function test_it_finds_a_reserve_with_its_agreement_and_lines(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.2.10.01', '1.2.1', 80.5]]);

        $reserve = $this->repository()->find($number)?->toArray() ?? [];

        $this->assertSame(['Acuerdo 3 de 2026', 'ADICION DE RESERVAS', '2026-02-01'], [$reserve['agreement_label'], $reserve['agreement_name'], $reserve['agreement_date']]);
        $this->assertSame([['1.1.01', false], ['1.2.10.01', true]], array_map(static fn (array $line): array => [$line['account'], $line['is_reserve']], $reserve['lines']));
        $this->assertSame([580.5, 'Activa'], [$reserve['lines_total'], $reserve['status_label']]);
        $this->assertNull($this->repository()->find(99));
    }

    public function test_neighbors_and_who_created_it(): void
    {
        $con = $this->reserveDatabase();
        $this->savedReserve($con);
        $this->savedReserve($con);
        $this->savedReserve($con);
        $con->query("INSERT INTO auditoria (modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, consecutivo, detalle) VALUES (4, 77, 3, 'crear', '', '".ReservaRecorder::AUDIT_FUNCTION."', '2', '')");

        $this->assertSame(['previous' => 1, 'next' => 3], $this->repository()->neighbors(2));
        $this->assertSame(['previous' => 3, 'next' => null], $this->repository()->neighbors(9));
        $this->assertSame('Jane Doe', $this->repository()->createdBy(2));
        $this->assertSame('', $this->repository()->createdBy(1));
    }

    private function repository(): ReservaRepository
    {
        return new ReservaRepository($this->throwawayConnection());
    }
}
