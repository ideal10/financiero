<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\EventosAgenda;

use App\Query;
use Modules\Mipg\EventosAgenda\TipoEventoForm;
use Modules\Mipg\EventosAgenda\TipoEventoRecorder;
use Modules\Mipg\EventosAgenda\TipoEventoRepository;
use Modules\Mipg\InvalidParametroMipg;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\Agenda\AgendaTables;

#[RunTestsInSeparateProcesses]
final class TipoEventoRecorderTest extends TestCase
{
    use AgendaTables;

    private static function form(string $name = "Taller d'archivo", string $active = '1'): TipoEventoForm
    {
        return TipoEventoForm::fromInput(['nombre' => $name, 'descripcion' => 'Talleres', 'activo' => $active]);
    }

    public function test_a_type_never_switched_off_is_active(): void
    {
        $this->agendaDatabase();

        $this->assertSame([['2', true], ['3', false], ['10', true]], array_map(fn (array $type): array => [$type['code'], $type['active']], (new TipoEventoRepository($this->throwawayConnection()))->all()));
    }

    public function test_a_new_type_takes_the_next_code_by_number(): void
    {
        $con = $this->agendaDatabase();

        $this->assertSame('11', (new TipoEventoRecorder($con))->create(self::form(), self::auditContext()));
        $this->assertSame(['code' => '11', 'name' => "Taller d'archivo", 'description' => 'Talleres', 'active' => true], (new TipoEventoRepository($this->throwawayConnection()))->find('11'));
        $this->assertSame(['crear', ['Código|11', "Nombre|Taller d'archivo", 'Descripción|Talleres', 'Estado|Activo']], [self::lastAudit($con)['accion'], self::lastAudit($con)['cabecera']]);
    }

    public function test_changing_one_leaves_the_other_catalogs_alone(): void
    {
        $con = $this->agendaDatabase();
        $recorder = new TipoEventoRecorder($con);

        $recorder->update('2', self::form('Reuniones'), self::auditContext());
        $this->assertContains('Nombre|Reunión → Reuniones', self::lastAudit($con)['cabecera']);
        $recorder->changeStatus('2', false, self::auditContext());
        $this->assertContains('Estado|Activo → Inactivo', self::lastAudit($con)['cabecera']);
        $this->assertSame([['descripcion_valor' => 'Ajena', 'tipo' => null], ['descripcion_valor' => 'Media', 'tipo' => '']], Query::select($con, "SELECT descripcion_valor, tipo FROM dominios WHERE valor_inicial = '2' AND nombre_dominio <> 'TIPO_EVENTO_AG' ORDER BY 1"));

        $this->expectException(InvalidParametroMipg::class);
        $recorder->update('1', self::form(), self::auditContext());
    }

    public function test_a_type_needs_a_name(): void
    {
        $this->expectExceptionMessage('Falta el nombre.');
        self::form(' ');
    }
}
