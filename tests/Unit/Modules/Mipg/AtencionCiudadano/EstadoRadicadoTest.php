<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use Modules\Mipg\AtencionCiudadano\EstadoRadicado;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EstadoRadicadoTest extends TestCase
{
    /**
     * @param  array{string, bool, string, string}  $expected
     */
    #[DataProvider('states')]
    public function test_the_state_the_list_shows(string $status, string $status2, string $limit, string $answered, array $expected): void
    {
        $state = EstadoRadicado::of($status, $status2, $limit, $answered, '2026-03-10');

        $this->assertSame($expected, [$state->label, $state->concluded, $state->limitLabel, $state->answeredLabel]);
    }

    /**
     * @return iterable<string, array{string, string, string, string, array{string, bool, string, string}}>
     */
    public static function states(): iterable
    {
        yield 'pending in time' => ['AN', '0', '2026-03-11', '', ['Sin responder', false, '11/03/2026', '']];
        yield 'quirk: pending on its deadline is overdue' => ['AN', '0', '2026-03-10', '', ['Vencida', false, '10/03/2026', '']];
        yield 'pending without deadline' => ['AN', '0', '0000-00-00', '', ['Sin responder', false, 'Sin límite', '']];
        yield 'answered in time' => ['AC', '2', '2026-03-10', '2026-03-09', ['Contestada', true, '10/03/2026', '09/03/2026']];
        yield 'quirk: answered on its deadline is overdue' => ['AC', '2', '2026-03-10', '2026-03-10', ['Vencida', true, '10/03/2026', '10/03/2026']];
        yield 'answered without deadline shows its answer date' => ['AC', '2', '0000-00-00', '2026-03-09', ['Contestada', true, 'Sin límite', '09/03/2026']];
        yield 'answered without an answer date' => ['AC', '2', '2026-03-10', '', ['Contestada', true, '10/03/2026', '']];
        yield 'quirk: read only hides its deadline' => ['LN', '0', '2026-03-01', '', ['Pendiente', false, 'Sin límite', 'Solo lectura']];
        yield 'read' => ['LS', '2', '0000-00-00', '', ['Revisada', true, 'Sin límite', 'Solo lectura']];
        yield 'quirk: annulled keeps whether it was concluded' => ['AC', '3', '2026-03-10', '2026-03-09', ['Anulado', true, '10/03/2026', '09/03/2026']];
    }

    public function test_a_seen_filing_can_only_be_annulled_and_an_annulled_one_nothing(): void
    {
        $actions = fn (string $status2): array => [EstadoRadicado::of('AN', $status2, '', '', '2026-03-10')->editable, EstadoRadicado::of('AN', $status2, '', '', '2026-03-10')->annullable];

        $this->assertSame([[true, true], [false, true], [false, false]], array_map($actions, ['0', '2', '3']));
    }
}
