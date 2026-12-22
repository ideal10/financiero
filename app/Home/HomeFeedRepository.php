<?php

declare(strict_types=1);

namespace App\Home;

use Illuminate\Database\Connection;
use Modules\Mipg\Tareas\TareaRepository;
use Modules\Mipg\Tareas\TareaSearch;

/**
 * The tasks the home page lists under the module cards: those waiting for
 * the user in the inbox of Herramientas MIPG, by the same rule. Its
 * publications are App\Home\Publications'.
 */
final class HomeFeedRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Every pending task of the user, the most urgent first. The URL opens
     * it in the inbox. Until December 2026 only those the user had assigned
     * to themselves in the fiscal year were listed.
     *
     * @param  string  $today  Y-m-d
     * @return list<array{date: string, description: string, url: string}>
     */
    public function pendingTasks(string $userDocument, string $today): array
    {
        return array_map(static fn (array $task): array => [
            'date' => implode('-', array_reverse(explode('/', $task['assigned']))),
            'description' => $task['title'],
            'url' => 'mipg/procesos/tareas/buscar?tarea='.$task['code'],
        ], (new TareaRepository($this->db, $today))->search($userDocument, new TareaSearch())['rows']);
    }
}
