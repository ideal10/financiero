<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Audit\AuditAction;
use Modules\Administracion\Auditoria\AuditoriaSearch;
use PHPUnit\Framework\TestCase;

final class AuditoriaSearchTest extends TestCase
{
    public function test_it_reads_the_filters_of_the_screen(): void
    {
        $search = AuditoriaSearch::fromInput([
            'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-28', 'modulo' => '4', 'funcion' => ' Cdp ',
            'accion' => 'anular', 'usuario' => 'ana', 'consecutivo' => '245', 'pagina' => '3', 'por_pagina' => '50',
        ]);

        $this->assertEquals(new AuditoriaSearch('2026-01-01', '2026-12-28', 4, 'Cdp', 'anular', 'ana', '245', 3, 50), $search);
    }

    public function test_it_reads_the_weekday_and_the_hour_of_the_heat_map(): void
    {
        $search = AuditoriaSearch::fromInput(['dia_semana' => '3', 'hora' => '0']);

        $this->assertSame([3, 0], [$search->weekday, $search->hour]);
        $this->assertSame([null, null], [(new AuditoriaSearch())->weekday, (new AuditoriaSearch())->hour]);
    }

    public function test_it_reads_the_user_and_the_hours_of_an_unusual_case(): void
    {
        $search = AuditoriaSearch::fromInput(['usuario_id' => '7', 'horas' => '0,20,x,21']);

        $this->assertSame([7, [0, 20, 21]], [$search->userId, $search->hours]);
        $this->assertSame([null, []], [(new AuditoriaSearch())->userId, AuditoriaSearch::fromInput(['horas' => ''])->hours]);
    }

    public function test_it_changes_only_the_filters_it_is_told(): void
    {
        $search = new AuditoriaSearch('2026-01-01', '2026-12-28', 4, action: 'crear', userId: 7);

        $this->assertEquals(new AuditoriaSearch('2026-05-15', '2026-12-28', 4, userId: 7), $search->with(dateFrom: '2026-05-15', action: ''));
    }

    public function test_the_module_zero_is_administracion_and_an_empty_one_is_all(): void
    {
        $this->assertSame(0, AuditoriaSearch::fromInput(['modulo' => '0'])->moduleId);
        $this->assertNull(AuditoriaSearch::fromInput(['modulo' => ''])->moduleId);
    }

    public function test_it_drops_what_is_not_valid(): void
    {
        $search = AuditoriaSearch::fromInput(['fecha_inicial' => "2026-01-01' OR 1=1", 'modulo' => '4 OR 1=1', 'accion' => 'borrar', 'por_pagina' => '']);

        $this->assertEquals(new AuditoriaSearch(perPage: null), $search);
    }

    public function test_the_actions_are_those_of_the_log_plus_the_unclassified(): void
    {
        $actions = AuditoriaSearch::actions();

        $this->assertCount(count(AuditAction::cases()) + 1, $actions);
        $this->assertSame('Reabrir', $actions['reabrir']);
        $this->assertSame('Sin clasificar', $actions[AuditoriaSearch::SIN_CLASIFICAR]);
    }

    public function test_the_label_names_the_applied_filters(): void
    {
        $search = AuditoriaSearch::fromInput(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31', 'modulo' => '4', 'accion' => 'sin_clasificar']);

        $this->assertSame('Módulo: Tesoreria   ·   Acción: Sin clasificar   ·   Del 01/01/2026 al 31/01/2026', $search->label('Tesoreria'));
        $this->assertSame('Sin filtros', (new AuditoriaSearch())->label());
    }
}
