<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use App\Home\HomeFeedRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\Tareas\TaskTables;

final class HomeFeedRepositoryTest extends TestCase
{
    use TaskTables;

    public function test_it_lists_every_pending_task_of_the_user_the_most_urgent_first(): void
    {
        $con = $this->taskDatabase();
        foreach ([
            // number, status, deadline, assigned on, annulled
            [100, 'AN', '2026-12-30', '2026-02-01', 0],
            [101, 'LN', '0000-00-00', '2026-03-02', 0],
            [102, 'AR', '2026-01-05', '2025-12-30', 0],
            [103, 'AC', '2026-01-05', '2026-02-05', 0],
            [104, 'AN', '2026-01-05', '2026-02-05', 3],
        ] as [$number, $status, $limit, $assigned, $annulled]) {
            $this->insertFiling($con, $number, ['descripcionr' => " Tarea {$number} ", 'fechalimite' => $limit, 'usuarior' => '200', 'estado2' => $annulled]);
            $this->insertResponsible($con, $number, ['estado' => $status, 'usuariocon' => '100', 'fechasig' => $assigned]);
        }
        $this->insertResponsible($con, 100, ['usuariocon' => '300']);

        $this->assertSame([
            ['date' => '2025-12-30', 'description' => 'Tarea 102', 'url' => 'mipg/procesos/tareas/buscar?tarea=3'],
            ['date' => '2026-02-01', 'description' => 'Tarea 100', 'url' => 'mipg/procesos/tareas/buscar?tarea=1'],
            ['date' => '2026-03-02', 'description' => 'Tarea 101', 'url' => 'mipg/procesos/tareas/buscar?tarea=2'],
        ], (new HomeFeedRepository($this->throwawayConnection()))->pendingTasks('100', '2026-03-10'));
    }
}
