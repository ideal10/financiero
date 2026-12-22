<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Tareas;

use Modules\Mipg\Tareas\AccionTarea;
use Modules\Mipg\Tareas\EstadoTarea;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EstadoTareaTest extends TestCase
{
    /**
     * @return array<string, array{string, bool, string, string, array{string, string, string, string}}>
     */
    public static function tasks(): array
    {
        return [
            'overdue' => ['AN', false, '2026-03-08', '', ['vencidas', 'Responder', 'Vencida', 'Venció hace 2 días']],
            'overdue since yesterday' => ['AN', false, '2026-03-09', '', ['vencidas', 'Responder', 'Vencida', 'Venció ayer']],
            'quirk: overdue on its very deadline' => ['AN', false, '2026-03-10', '', ['vencidas', 'Responder', 'Vencida', 'Vence hoy']],
            'due tomorrow' => ['AN', false, '2026-03-11', '', ['pronto', 'Responder', 'Vence pronto', 'Vence mañana']],
            'due in three days' => ['AN', false, '2026-03-13', '', ['pronto', 'Responder', 'Vence pronto', 'Vence en 3 días']],
            'due later' => ['AN', false, '2026-03-14', '', ['pendientes', 'Responder', 'Pendiente', 'Límite 14/03/2026']],
            'without deadline' => ['AN', false, '0000-00-00', '', ['pendientes', 'Responder', 'Pendiente', 'Sin límite']],
            'a redirected one is overdue too' => ['AR', false, '2026-03-01', '', ['vencidas', 'Redirigida', 'Vencida', 'Venció hace 9 días']],
            'a consult is overdue too' => ['CN', false, '2026-03-01', '', ['vencidas', 'Consulta', 'Vencida', 'Venció hace 9 días']],
            'to be read, whatever its deadline' => ['LN', false, '2026-03-01', '', ['leer', 'Leer', 'Sin leer', 'No pide respuesta']],
            'read' => ['LS', false, '2026-03-01', '2026-03-05', ['terminadas', 'Leer', 'Leída', 'Límite 01/03/2026']],
            'answered in time' => ['AC', false, '2026-03-08', '2026-03-07', ['terminadas', 'Responder', 'Contestada', 'Límite 08/03/2026']],
            'quirk: answered on its very deadline' => ['AC', false, '2026-03-08', '2026-03-08', ['terminadas', 'Responder', 'Contestada vencida', 'Límite 08/03/2026']],
            'consult answered' => ['CS', false, '0000-00-00', '2026-03-08', ['terminadas', 'Consulta', 'Contestada', 'Sin límite']],
            'annulled is finished' => ['AN', true, '2026-03-01', '', ['terminadas', 'Responder', 'Anulada', 'Límite 01/03/2026']],
        ];
    }

    /**
     * @param  array{string, string, string, string}  $expected
     */
    #[DataProvider('tasks')]
    public function test_the_group_and_the_texts(string $status, bool $annulled, string $limit, string $answered, array $expected): void
    {
        $task = EstadoTarea::of($status, $annulled, $limit, $answered, '2026-03-10');

        $this->assertSame($expected, [$task->group, $task->expects, $task->label, $task->dueLabel]);
        $this->assertSame($expected[0] !== 'terminadas', $task->isOpen());
    }

    public function test_what_can_be_done_with_each_one(): void
    {
        $actions = fn (string $status, bool $annulled = false): array => EstadoTarea::of($status, $annulled, '', '', '2026-03-10')->actions;

        $this->assertSame(AccionTarea::cases(), $actions('AN'));
        $this->assertSame(AccionTarea::cases(), $actions('AR'));
        $this->assertSame([AccionTarea::Answer, AccionTarea::Consult, AccionTarea::Share], $actions('CN'));
        foreach (['LN', 'LS', 'AC', 'CS'] as $status) {
            $this->assertSame([], $actions($status));
        }
        $this->assertSame([], $actions('AN', true));
    }
}
