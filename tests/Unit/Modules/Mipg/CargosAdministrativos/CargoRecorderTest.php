<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\CargosAdministrativos;

use App\Query;
use Modules\Mipg\CargosAdministrativos\CargoForm;
use Modules\Mipg\CargosAdministrativos\CargoRecorder;
use Modules\Mipg\CargosAdministrativos\CargoRepository;
use Modules\Mipg\InvalidParametroMipg;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\ParametroTables;

final class CargoRecorderTest extends TestCase
{
    use ParametroTables;

    /**
     * @param  array<string, string>  $changes
     */
    private static function form(array $changes = []): CargoForm
    {
        return CargoForm::fromInput(['nombre' => 'Técnico de presupuesto', 'jefe' => '2', 'dependencia' => '2', 'nivel' => '5', 'tipo' => '1.10', 'grado' => '3', 'requisitos' => '[1,2]', ...$changes]);
    }

    public function test_a_new_position_is_saved_with_its_requirements_and_audit(): void
    {
        $con = $this->parameterDatabase();

        $this->assertSame('3', (new CargoRecorder($con))->create(self::form(), self::auditContext()));

        $this->assertSame(
            ['code' => '3', 'name' => 'Tecnico de presupuesto', 'boss' => 2, 'dependency' => 2, 'level' => 5, 'type' => '1.10', 'grade' => 3, 'active' => true, 'requirements' => [1, 2]],
            (new CargoRepository($this->throwawayConnection()))->find('3'),
        );
        $this->assertSame([
            'accion' => 'crear',
            'consecutivo' => '3',
            'cabecera' => ['Código|3', 'Nombre|Tecnico de presupuesto', 'Jefe directo|Tesorero', 'Dependencia|HACIENDA', 'Nivel salarial|SECRETARIO', 'Tipo de cargo|1.10 - TÉCNICO', 'Grado|3', 'Estado|Activo'],
            'lineas' => ['Llevar el control de ingresos', 'Contaduría'],
        ], self::lastAudit($con));
    }

    public function test_an_edit_replaces_the_active_requirements_and_keeps_the_inactive_ones(): void
    {
        $con = $this->parameterDatabase();
        $con->query('INSERT INTO planaccargos_requisitos (cargo_id, requisito_id) VALUES (2, 1), (2, 3), (1, 1)');

        (new CargoRecorder($con))->update('2', self::form(['nombre' => 'Tesorero', 'jefe' => '0', 'tipo' => '0', 'grado' => '0', 'requisitos' => '[2,3,99]']), self::auditContext());

        $this->assertSame([[1, 1], [2, 2], [2, 3]], array_map(array_values(...), Query::select($con, 'SELECT cargo_id, requisito_id FROM planaccargos_requisitos ORDER BY 1, 2')));
        $audit = self::lastAudit($con);
        $this->assertSame(['Código|2', 'Jefe directo|Alcalde → (vacío)'], $audit['cabecera']);
        $this->assertSame(['Eliminada|Llevar el control de ingresos', 'Agregada|Contaduría'], $audit['lineas']);
    }

    public function test_quirk_a_position_may_be_its_own_boss(): void
    {
        $con = $this->parameterDatabase();

        (new CargoRecorder($con))->update('1', self::form(['nombre' => 'Alcalde', 'jefe' => '1']), self::auditContext());

        $this->assertSame(1, (new CargoRepository($this->throwawayConnection()))->find('1')['boss']);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function refused(): array
    {
        return [
            'no name' => [['nombre' => ' '], 'Falta el nombre.'],
            'repeated name' => [['nombre' => 'ALCALDE'], 'Ya existe un cargo con ese nombre.'],
            'no dependency' => [['dependencia' => '0'], 'Falta la dependencia.'],
            'no level' => [['nivel' => ''], 'Falta el nivel salarial.'],
            'unknown boss' => [['jefe' => '9'], 'El jefe directo no existe.'],
            'unknown dependency' => [['dependencia' => '9'], 'La dependencia no existe.'],
            'unknown level' => [['nivel' => '9'], 'El nivel salarial no existe.'],
            'unknown type' => [['tipo' => '7'], 'El tipo de cargo no es válido.'],
            'unknown grade' => [['grado' => '6'], 'El grado no es válido.'],
        ];
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('refused')]
    public function test_it_refuses(array $changes, string $message): void
    {
        $con = $this->parameterDatabase();

        $this->expectException(InvalidParametroMipg::class);
        $this->expectExceptionMessage($message);
        (new CargoRecorder($con))->create(self::form($changes), self::auditContext());
    }

    public function test_the_listing_names_the_boss_the_dependency_and_the_level(): void
    {
        $con = $this->parameterDatabase();
        $con->query("INSERT INTO planaccargos VALUES (3, 0, 'Asesor', 9, 9, 'N', '0', 0)");

        $this->assertSame([
            ['code' => '1', 'name' => 'Alcalde', 'boss' => 'Alcalde', 'dependency' => 'DESPACHO', 'level' => 'ALCALDE', 'active' => true],
            ['code' => '2', 'name' => 'Tesorero', 'boss' => 'Alcalde', 'dependency' => 'HACIENDA', 'level' => 'SECRETARIO', 'active' => true],
            ['code' => '3', 'name' => 'Asesor', 'boss' => 'NINGUNO', 'dependency' => '', 'level' => '', 'active' => false],
        ], (new CargoRepository($this->throwawayConnection()))->all());
    }

    public function test_the_form_offers_only_active_requirements_in_the_order_of_their_section(): void
    {
        $this->parameterDatabase();

        $this->assertSame([
            ['name' => 'Requisitos', 'types' => [['name' => 'Carrera', 'requirements' => [['id' => 2, 'name' => 'Contaduría']]]]],
            ['name' => 'Funciones', 'types' => [['name' => 'Responsabilidades', 'requirements' => [['id' => 1, 'name' => 'Llevar el control de ingresos']]]]],
        ], (new CargoRepository($this->throwawayConnection()))->requirements());
    }

    public function test_the_switch_changes_the_status(): void
    {
        $con = $this->parameterDatabase();

        (new CargoRecorder($con))->changeStatus('2', false, self::auditContext());

        $this->assertFalse((new CargoRepository($this->throwawayConnection()))->find('2')['active']);
        $this->assertSame(['Código|2', 'Nombre|Tesorero', 'Estado|Activo → Inactivo'], self::lastAudit($con)['cabecera']);
    }
}
