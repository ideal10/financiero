<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Vigencia;

use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Vigencia\BloqueoAnios;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Administracion\AdministracionDatabase;

final class BloqueoAniosTest extends TestCase
{
    use AdministracionDatabase;

    public function test_a_new_year_follows_the_last_one_and_starts_locked(): void
    {
        $this->createYears();
        $this->assertSame([2028, 2029], $this->years()->available());
        $this->years()->add(2028, $this->auditContext());

        $this->assertSame([['anio' => '2028', 'bloqueado' => true], ['anio' => '2027', 'bloqueado' => false], ['anio' => '2026', 'bloqueado' => true]], $this->years()->all());
        $this->assertSame([2029], $this->years()->available());
        $this->years()->add(2029, $this->auditContext());
        $this->assertSame([], $this->years()->available(), 'Se conserva: 2029 es el último.');
        $this->assertSame(['Bloqueo año', 'crear', '2028', ['Operación' => 'Creación del año', 'Año' => '2028', 'Estado' => 'Bloqueado'], []], $this->audited()[0]);
    }

    public function test_a_year_is_locked_and_unlocked(): void
    {
        $this->createYears();
        $this->years()->setLocked(2027, true, $this->auditContext(), "  Cierre → \n fiscal ");
        $this->years()->setLocked(2026, false, $this->auditContext());

        $this->assertSame([['anio' => '2027', 'bloqueado' => true], ['anio' => '2026', 'bloqueado' => false]], $this->years()->all());
        $this->assertSame([
            ['Bloqueo año', 'cerrar', '2027', ['Operación' => 'Bloqueo del año', 'Año' => '2027', 'Estado' => 'Desbloqueado → Bloqueado', 'Motivo' => 'Cierre - fiscal'], []],
            ['Bloqueo año', 'reabrir', '2026', ['Operación' => 'Desbloqueo del año', 'Año' => '2026', 'Estado' => 'Bloqueado → Desbloqueado'], []],
        ], $this->audited());
    }

    public function test_a_reason_that_is_too_long_changes_nothing(): void
    {
        $this->createYears();
        try {
            $this->years()->setLocked(2027, true, $this->auditContext(), str_repeat('a', 251));
            $this->fail('No debe guardarse.');
        } catch (InvalidFormulario $e) {
            $this->assertSame('El motivo admite hasta 250 caracteres.', $e->getMessage());
        }
        $this->assertSame([], $this->audited());
    }

    #[TestWith(['add', 2027, 'El año 2027 ya existe.'])]
    #[TestWith(['add', 2030, 'Seleccione uno de los años de la lista.'])]
    #[TestWith(['lock', 2026, 'El año 2026 ya estaba bloqueado.'])]
    #[TestWith(['lock', 2020, 'El año 2020 no existe.'])]
    public function test_what_cannot_be_done_changes_nothing(string $action, int $year, string $message): void
    {
        $this->createYears();
        $before = $this->years()->all();
        try {
            $action === 'add' ? $this->years()->add($year, $this->auditContext()) : $this->years()->setLocked($year, true, $this->auditContext());
            $this->fail('No debe guardarse.');
        } catch (InvalidFormulario $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame($before, $this->years()->all());
        $this->assertSame([], $this->audited());
    }

    private function createYears(): void
    {
        $con = $this->createAdministracion();
        $con->query('CREATE TABLE admbloqueoanio (anio VARCHAR(10) PRIMARY KEY, bloqueado VARCHAR(2) NOT NULL)');
        $con->query("INSERT INTO admbloqueoanio VALUES ('2026', 'S'), ('2027', 'N')");
    }

    private function years(): BloqueoAnios
    {
        return new BloqueoAnios($this->throwawayConnection());
    }
}
