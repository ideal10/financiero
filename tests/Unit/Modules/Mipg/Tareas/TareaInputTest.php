<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Tareas;

use Modules\Mipg\Tareas\InvalidTarea;
use Modules\Mipg\Tareas\NuevaTarea;
use Modules\Mipg\Tareas\RespuestaTarea;
use Modules\Mipg\Tareas\TareaSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TareaInputTest extends TestCase
{
    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidTasks(): array
    {
        return [
            'no type' => [['tipo' => ''], 'el tipo de tarea'],
            'no description' => [['descripcion' => ' '], 'la descripción'],
            'long description' => [['descripcion' => str_repeat('ñ', 201)], '200 caracteres'],
            'impossible date' => [['fecha_limite' => '2026-02-30'], 'La fecha límite no es válida'],
            'nobody' => [['responsables' => '[]'], 'debe responder'],
            'readers only' => [['responsables' => '[{"documento":"100","cargo":10,"responde":0}]'], 'debe responder'],
            'repeated' => [['responsables' => '[{"documento":"100","cargo":10,"responde":1},{"documento":"100","cargo":20,"responde":1}]'], 'repetido'],
        ];
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('invalidTasks')]
    public function test_a_task_that_is_not_complete(array $changes, string $message): void
    {
        $this->expectException(InvalidTarea::class);
        $this->expectExceptionMessage($message);
        NuevaTarea::fromInput(['tipo' => '5', 'descripcion' => 'Informe', 'fecha_limite' => '', 'responsables' => '[{"documento":"100","cargo":10,"responde":1}]', ...$changes]);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidAnswers(): array
    {
        return [
            'unknown action' => [['accion' => 'borrar'], 'Elija'],
            'empty answer' => [['texto' => ''], 'la respuesta'],
            'too long, never cut' => [['texto' => str_repeat('a', 1001)], '1000 caracteres'],
            'consult to nobody' => [['accion' => 'consultar'], 'el funcionario'],
            'share with nobody' => [['accion' => 'compartir', 'texto' => ''], 'el funcionario'],
            'redirect to two' => [['accion' => 'redirigir', 'funcionarios' => '[{"documento":"1","cargo":1},{"documento":"2","cargo":1}]'], 'un solo funcionario'],
        ];
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('invalidAnswers')]
    public function test_an_answer_that_is_not_complete(array $changes, string $message): void
    {
        $this->expectException(InvalidTarea::class);
        $this->expectExceptionMessage($message);
        RespuestaTarea::fromInput(['accion' => 'contestar', 'texto' => 'Listo', 'funcionarios' => '[]', ...$changes]);
    }

    public function test_the_filters(): void
    {
        $search = TareaSearch::fromInput(['vista' => 'otra', 'terminadas' => '1', 'clase' => 'XX', 'fecha_inicial' => '2026-01-01', 'fecha_final' => 'ayer', 'pagina' => '-2', 'texto' => ' informe ']);

        $this->assertSame(['mias', true, 'informe', '', '', '', 1], [$search->view, $search->finished, $search->text, $search->kind, $search->from, $search->to, $search->page]);
        $this->assertSame(['Vista' => 'Mis tareas, terminadas', 'Texto' => 'informe'], $search->labels());
        $this->assertFalse($search->all()->paged);
    }
}
