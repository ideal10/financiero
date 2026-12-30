<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Identity\User;
use DateTimeImmutable;
use Modules\Administracion\Auditoria\AuditoriaRepository;
use Modules\Administracion\Auditoria\AuditoriaSearch;
use Modules\Administracion\Auditoria\IndicadoresActividad;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\ThrowawayDatabase;

/**
 * Los indicadores sobre registros guardados: qué toman de los filtros y qué del
 * historial.
 */
final class IndicadoresActividadTest extends TestCase
{
    use ThrowawayDatabase;

    private AuditoriaRepository $repository;

    protected function setUp(): void
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $con->query("CREATE TABLE auditoria (
            id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir'),
            ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300), fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
        ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Ana crea 2 registros cada día hábil a las 10 y edita uno; el 15 de julio, de noche, hace 25 ediciones del mismo.
        $rows = [];
        for ($date = new DateTimeImmutable('2026-05-18'), $i = 1; $date < new DateTimeImmutable('2026-07-15'); $date = $date->modify('+1 day')) {
            if ($date->format('N') <= '5') {
                $day = $date->format('Y-m-d');
                $rows[] = "(4, 1, 'crear', 'Recaudo', '{$day} 10:00:00', '{$i}')";
                $rows[] = "(4, 1, 'crear', 'Recaudo', '{$day} 10:05:00', '{$i}')";
                $rows[] = "(4, 1, 'editar', 'Recaudo', '{$day} 10:10:00', '{$i}')";
                $i++;
            }
        }
        for ($i = 0; $i < 25; $i++) {
            $rows[] = sprintf("(4, 1, 'editar', 'Recaudo', '2026-07-15 21:%02d:00', '900')", $i);
        }
        // Guardado con la hora adelantada: el siguiente, de otro usuario, tiene una anterior.
        $rows[] = "(4, 2, 'crear', 'Egreso', '2026-07-16 23:00:00', '1')";
        $rows[] = "(4, 2, 'crear', 'Recaudo', '2026-07-16 18:01:00', '2')";
        $con->query('INSERT INTO auditoria (modulo_id, usuario_id, accion, nombre_funcion, fecha, consecutivo) VALUES '.implode(',', $rows));

        $this->repository = new AuditoriaRepository($this->throwawayConnection(), new InMemoryUserDirectory(
            new User(1, '1001', 'ana', 'ANA MUÑOZ', null, null, 1, 'Administrador', true),
        ));
    }

    public function test_the_history_before_the_range_is_the_comparison(): void
    {
        $indicators = $this->indicators(['fecha_inicial' => '2026-07-15', 'fecha_final' => '2026-07-31']);

        $this->assertSame(['volumen' => 1, 'anulaciones' => 0, 'horarios' => 2, 'ediciones' => 1], array_map(static fn (array $one): ?int => $one['cantidad'], $indicators));
        $this->assertSame('ANA MUÑOZ', $indicators['volumen']['casos'][0]['usuario']);
        $this->assertSame('25 operaciones', $indicators['volumen']['casos'][0]['detectado']);
        $this->assertStringContainsString('Sin historial suficiente para compararlos: Usuario 2.', $indicators['volumen']['aviso']);
    }

    public function test_the_date_filter_decides_what_is_flagged(): void
    {
        $counts = array_map(static fn (array $one): ?int => $one['cantidad'], $this->indicators(['fecha_final' => '2026-07-14']));

        $this->assertSame(['volumen' => 0, 'anulaciones' => 0, 'horarios' => 0, 'ediciones' => 0], $counts);
    }

    public function test_the_filters_of_a_case_bring_exactly_its_records(): void
    {
        foreach ($this->indicators(['fecha_inicial' => '2026-07-15', 'fecha_final' => '2026-07-15']) as $key => $indicator) {
            foreach ($indicator['casos'] as $case) {
                $this->assertSame((int) $case['detectado'], $this->repository->count(AuditoriaSearch::fromInput($case['filtros'])), $key);
            }
        }
    }

    public function test_a_function_with_a_displaced_hour_is_left_out_of_the_hours(): void
    {
        $this->assertSame(['Egreso'], $this->repository->functionsWithDisplacedTime(IndicadoresActividad::SINCE));

        $hours = $this->indicators(['fecha_inicial' => '2026-07-16'])['horarios'];
        $this->assertSame(['1 operación'], array_column($hours['casos'], 'detectado'), 'the one at 18:00, not the one at 23:00');
        $this->assertStringContainsString('Egreso', $hours['aviso']);
    }

    public function test_what_the_filters_do_not_allow_to_compare_says_why(): void
    {
        $this->assertNull($this->indicators(['fecha_final' => '2026-04-30'])['volumen']['cantidad']);
        $this->assertNull($this->indicators(['consecutivo' => '900'])['volumen']['cantidad']);
        $this->assertSame(1, $this->indicators(['consecutivo' => '900'])['ediciones']['cantidad'], 'compared with the other records of the function');
        $this->assertSame('La acción elegida en los filtros no es Anular.', $this->indicators(['accion' => 'crear'])['anulaciones']['aviso']);
        $this->assertNull($this->indicators(['accion' => 'crear'])['ediciones']['cantidad']);
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, array<string, mixed>> por clave
     */
    private function indicators(array $input): array
    {
        return array_column((new IndicadoresActividad($this->repository))->of(AuditoriaSearch::fromInput($input)), null, 'clave');
    }
}
