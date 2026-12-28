<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\MedioPago;

use Closure;
use Modules\Tesoreria\MedioPago\InvalidMedioPago;
use Modules\Tesoreria\MedioPago\MedioPagoForm;
use Modules\Tesoreria\MedioPago\MedioPagoRecorder;
use Modules\Tesoreria\MedioPago\UsoMedio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MedioPagoRecorderTest extends TestCase
{
    use MediosTables;

    public function test_crear_asigna_el_numero_y_audita(): void
    {
        $con = $this->mediosDatabase();

        $this->assertSame('T6', $this->medioRecorder()->create(self::form(), $this->medioAudit()));
        $this->assertSame('N3', $this->medioRecorder()->create(new MedioPagoForm(UsoMedio::Nomina, 'EMSA', '2424'), $this->medioAudit()));

        $this->assertSame([['6', 'EMSA', '1904', '902', 'S', 'O']], $con->query('SELECT * FROM tesomediodepago WHERE id = 6')->fetch_all());
        $this->assertSame([['3', 'EMSA', '2424', '', 'S', 'N']], $con->query('SELECT * FROM tesomediodepagossf WHERE id = 3')->fetch_all());
        $this->assertSame(
            ['crear', 'Medios de pago', 'T6', '{"cabecera":["Código|6","Uso|Tesorería","Nombre|EMSA","Cuenta contable|1904","Tercero|902","Estado|Activo"],"detalle":{"columnas":[],"contenido":[]}}'],
            $con->query('SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria')->fetch_row(),
        );
    }

    public function test_editar_audita_solo_lo_que_cambio(): void
    {
        $con = $this->mediosDatabase();

        $this->medioRecorder()->update('T2', self::form(), $this->medioAudit());

        $this->assertSame([['EMSA', '1904', '902']], $con->query('SELECT nombre, cuentacontable, tercero FROM tesomediodepago WHERE id = 2')->fetch_all());
        $this->assertSame(
            [['editar', 'T2', '{"cabecera":["Código|2","Medio|Tesorería - ADRES","Nombre|ADRES → EMSA","Tercero|901 → 902"],"detalle":{"columnas":[],"contenido":[]}}']],
            $con->query('SELECT accion, consecutivo, detalle FROM auditoria')->fetch_all(),
        );
    }

    public function test_desactivar_se_audita_una_vez(): void
    {
        $con = $this->mediosDatabase();

        $this->medioRecorder()->setActive('N1', false, $this->medioAudit());
        $this->medioRecorder()->setActive('N1', false, $this->medioAudit());

        $this->assertSame([['N']], $con->query('SELECT estado FROM tesomediodepagossf')->fetch_all());
        $this->assertSame([['{"cabecera":["Código|1","Medio|Nómina - FECEDA","Estado|Activo → Inactivo"],"detalle":{"columnas":[],"contenido":[]}}']], $con->query('SELECT detalle FROM auditoria')->fetch_all());
    }

    /**
     * @param  Closure(MedioPagoRecorder, \App\Audit\AuditContext): mixed  $action
     */
    #[DataProvider('refused')]
    public function test_lo_que_no_sirve_no_escribe_nada(Closure $action, string $message): void
    {
        $con = $this->mediosDatabase();
        $con->query("INSERT INTO tesomediodepagossf VALUES (8, 'A', '2424', '', 'S', 'N'), (8, 'B', '2424', '', 'S', 'N')");
        $state = fn (): array => [$con->query('SELECT * FROM tesomediodepago')->fetch_all(), $con->query('SELECT * FROM tesomediodepagossf')->fetch_all(), $con->query('SELECT * FROM auditoria')->fetch_all()];
        $before = $state();

        try {
            $action($this->medioRecorder(), $this->medioAudit());
            $this->fail('Se guardó.');
        } catch (InvalidMedioPago $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame($before, $state());
    }

    /**
     * @return iterable<string, array{Closure, string}>
     */
    public static function refused(): iterable
    {
        $create = static fn (MedioPagoForm $form): Closure => static fn (MedioPagoRecorder $recorder, $audit) => $recorder->create($form, $audit);
        $update = static fn (string $code, MedioPagoForm $form): Closure => static fn (MedioPagoRecorder $recorder, $audit) => $recorder->update($code, $form, $audit);

        yield 'nombre repetido' => [$create(self::form(name: 'FONPET')), 'El medio 1 de Tesorería ya tiene ese nombre.'];
        yield 'cuenta que no es auxiliar' => [$create(self::form(account: '19')), 'La cuenta contable debe ser auxiliar y estar activa.'];
        yield 'tercero inactivo' => [$create(self::form(thirdParty: '903')), 'El tercero no existe o está inactivo.'];
        yield 'tercero de otro' => [$create(self::form(thirdParty: '901')), 'Ese tercero ya es del medio ADRES'];
        yield 'tercero ya usado en recaudos' => [$update('T1', self::form()), 'Ya hay recaudos con este tercero'];
        yield 'cambio de uso' => [$update('T2', new MedioPagoForm(UsoMedio::Nomina, 'ADRES', '1904')), 'no cambia de uso'];
        yield 'no existe' => [$update('T77', self::form()), 'El medio de pago no existe.'];
        yield 'número repetido en nómina' => [$update('N8', new MedioPagoForm(UsoMedio::Nomina, 'C', '2424')), 'Hay 2 medios de Nómina con el número 8'];
        yield 'activar con el tercero de otro' => [static fn (MedioPagoRecorder $recorder, $audit) => $recorder->setActive('T5', true, $audit), 'Ese tercero ya es del medio FONPET'];
    }

    private static function form(string $name = 'EMSA', string $account = '1904', string $thirdParty = '902'): MedioPagoForm
    {
        return new MedioPagoForm(UsoMedio::Tesoreria, $name, $account, $thirdParty);
    }
}
