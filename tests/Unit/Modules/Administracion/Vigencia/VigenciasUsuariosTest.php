<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Vigencia;

use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Vigencia\VigenciasUsuarios;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Administracion\AdministracionDatabase;

final class VigenciasUsuariosTest extends TestCase
{
    use AdministracionDatabase;

    private const array GENERAL = ['fecha' => '2026-10-01', 'anio' => '2026'];

    public function test_it_lists_the_users_with_a_profile_and_a_year(): void
    {
        $this->createDominios();

        $this->assertSame(self::GENERAL, $this->years()->general());
        $this->assertSame([
            ['id' => 2, 'nombre' => 'Ana ruiz', 'documento' => '200', 'usuario' => 'ANA', 'perfil' => 'Presupuesto', 'fecha' => '2026-03-01', 'anio' => '2026'],
            ['id' => 3, 'nombre' => 'Beto gil', 'documento' => '300', 'usuario' => 'BETO', 'perfil' => 'Presupuesto', 'fecha' => '2026-05-01', 'anio' => '2026'],
        ], $this->years()->users(), 'De quien tiene varias, la más reciente.');
    }

    public function test_only_what_changed_is_saved_and_audited(): void
    {
        $con = $this->createDominios();
        $changed = $this->years()->save(self::GENERAL, ['200' => ['fecha' => '2026-03-01', 'anio' => '2026'], '300' => ['fecha' => '2027-01-01', 'anio' => '2027']], $this->auditContext());

        $this->assertSame(1, $changed);
        $this->assertSame([['2027-01-01', '2027'], ['2027-01-01', '2027']], $con->query("SELECT valor_final, tipo FROM dominios WHERE valor_inicial = '300'")->fetch_all(), 'Todas las filas de su documento.');
        $this->assertSame([['Bloqueo vigencia usuarios', 'editar', '300', [
            'Operación' => 'Cambio individual', 'Nombre' => 'Beto gil', 'Documento' => '300', 'Usuario' => 'BETO', 'Perfil' => 'Presupuesto',
            'Fecha bloqueo' => '2026-05-01 → 2027-01-01', 'Vigencia de trabajo' => '2026 → 2027',
        ], []]], $this->audited());
    }

    public function test_each_user_that_changed_has_an_entry_that_names_the_others(): void
    {
        $this->createDominios();
        $general = ['fecha' => '2026-11-01', 'anio' => '2026'];
        $this->assertSame(2, $this->years()->save($general, ['200' => [...$general, 'general' => true], '300' => ['fecha' => '2026-06-01', 'anio' => '2026']], $this->auditContext()));

        $audited = $this->audited();
        $both = 'Ana ruiz (200), Beto gil (300)';
        $this->assertSame(['GENERAL', '200', '300'], array_column($audited, 2));
        $this->assertSame(['Operación' => 'Cambio de los valores generales', 'Usuarios que cambiaron' => $both, 'Vigencia de trabajo general' => '2026', 'Fecha general' => '2026-10-01 → 2026-11-01'], $audited[0][3]);
        $this->assertSame(['Bloqueo general: tomó los valores generales', 'Cambio individual'], [$audited[1][3]['Operación'], $audited[2][3]['Operación']]);
        $this->assertSame(['2026-03-01 → 2026-11-01', '2026-05-01 → 2026-06-01'], [$audited[1][3]['Fecha bloqueo'], $audited[2][3]['Fecha bloqueo']]);
        $this->assertSame([$both, $both], array_column(array_column(array_slice($audited, 1), 3), 'Usuarios que cambiaron en el mismo guardado'));
        $this->assertSame('2026', $audited[1][3]['Vigencia de trabajo'], 'Lo que no cambió va sin flecha.');
    }

    public function test_the_general_values_change_without_touching_the_users(): void
    {
        $this->createDominios();
        $before = $this->years()->users();

        $this->assertSame(0, $this->years()->save(['fecha' => '2027-02-01', 'anio' => '2027'], [], $this->auditContext()));
        $this->assertSame(['fecha' => '2027-02-01', 'anio' => '2027'], $this->years()->general());
        $this->assertSame($before, $this->years()->users());
        $this->assertCount(1, $this->audited());
        $this->assertSame(['2026-10-01 → 2027-02-01', 'Ninguno'], [$this->audited()[0][3]['Fecha general'], $this->audited()[0][3]['Usuarios que cambiaron']]);
    }

    /**
     * @param  array{fecha: string, anio: string}  $general
     * @param  array<array-key, array{fecha: string, anio: string}>  $changes
     */
    #[DataProvider('refused')]
    public function test_nothing_is_saved_when_something_is_wrong(array $general, array $changes, string $message): void
    {
        $this->createDominios();
        $before = [$this->years()->general(), $this->years()->users()];
        try {
            $this->years()->save($general, $changes, $this->auditContext());
            $this->fail('No debe guardarse.');
        } catch (InvalidFormulario $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame($before, [$this->years()->general(), $this->years()->users()]);
        $this->assertSame([], $this->audited());
    }

    /**
     * @return iterable<string, array{array{fecha: string, anio: string}, array<array-key, array{fecha: string, anio: string}>, string}>
     */
    public static function refused(): iterable
    {
        yield 'sin cambios' => [self::GENERAL, ['200' => ['fecha' => '2026-03-01', 'anio' => '2026']], VigenciasUsuarios::NO_CHANGES];
        yield 'fecha general' => [['fecha' => '', 'anio' => '2026'], [], 'Escriba la fecha general.'];
        yield 'año de un usuario' => [['fecha' => '2027-01-01', 'anio' => '2027'], ['300' => ['fecha' => '2027-01-01', 'anio' => '']], 'Seleccione la vigencia de Beto gil.'];
    }

    private function createDominios(): mysqli
    {
        $con = $this->createAdministracion();
        $con->query("INSERT INTO dominios (valor_inicial, valor_final, descripcion_valor, nombre_dominio, tipo) VALUES
            ('2026-10-01', '2026', '', 'FECHA_LIMITE_MODIFICA_DOC', ''),
            ('300', '2026-05-01', 'BETO', 'PERMISO_MODIFICA_DOC', '2026'), ('300', '2025-01-01', 'BETO', 'PERMISO_MODIFICA_DOC', '2025'),
            ('999', '2026-01-01', 'YANOESTA', 'PERMISO_MODIFICA_DOC', '2026')");

        return $con;
    }

    private function years(): VigenciasUsuarios
    {
        return new VigenciasUsuarios($this->throwawayConnection(), $this->accounts());
    }
}
