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

    public function test_the_search_lists_only_active_surpluses_oldest_first(): void
    {
        $con = $this->surplusDatabase();
        $this->savedSurplus($con, concept: 'A');
        $this->savedSurplus($con, status: 'N', concept: 'B');
        $this->savedSurplus($con, concept: 'C', agreement: 12);

        $result = $this->repository()->search(new SuperavitSearch());

        $this->assertSame(2, $result['total']);
        $this->assertSame(
            [
                ['number' => 1, 'agreement' => 5, 'concept' => 'A', 'date' => '2026-03-10', 'value' => 600.0],
                ['number' => 3, 'agreement' => 12, 'concept' => 'C', 'date' => '2026-03-10', 'value' => 600.0],
            ],
            $result['rows'],
        );
    }

    public function test_number_and_agreement_are_exact_like_comparisons(): void
    {
        $con = $this->surplusDatabase();
        foreach (range(1, 11) as $i) {
            $this->savedSurplus($con, agreement: $i === 11 ? 15 : 5);
        }

        $this->assertSame([1], array_column($this->repository()->search(new SuperavitSearch(number: '1'))['rows'], 'number'));
        $this->assertSame([11], array_column($this->repository()->search(new SuperavitSearch(agreement: '15'))['rows'], 'number'));
        $this->assertSame([], $this->repository()->search(new SuperavitSearch(agreement: '1'))['rows']);
    }

    public function test_dates_filter_only_when_both_are_given_and_pages_cut_the_rows(): void
    {
        $con = $this->surplusDatabase();
        $this->savedSurplus($con, date: '2026-01-05');
        $this->savedSurplus($con, date: '2026-02-05');
        $this->savedSurplus($con, date: '2026-03-05');

        $this->assertSame([2], array_column($this->repository()->search(new SuperavitSearch(dateFrom: '2026-02-01', dateTo: '2026-02-28'))['rows'], 'number'));
        $this->assertSame(3, $this->repository()->search(new SuperavitSearch(dateFrom: '2026-02-01'))['total']);
        $page = $this->repository()->search(new SuperavitSearch(page: 2, perPage: 2));
        $this->assertSame([3], array_column($page['rows'], 'number'));
        $this->assertSame(3, $page['total']);
    }

    public function test_it_finds_a_surplus_with_its_agreement_and_lines(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.5]]);

        $surplus = $this->repository()->find($number);

        $this->assertSame('ACUERDO 003 DE 2026', $surplus->agreementName);
        $this->assertSame(['1.1.01', '1.7'], array_column($surplus->lines, 'account'));
        $this->assertSame(580.5, $surplus->linesTotal());
        $this->assertSame('Activo', $surplus->statusLabel());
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
