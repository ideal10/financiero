<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CuentaBancaria;

use Modules\Tesoreria\CuentaBancaria\CuentaBancariaForm;
use Modules\Tesoreria\CuentaBancaria\InvalidCuentaBancaria;
use Modules\Tesoreria\CuentaBancaria\TipoCuenta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CuentaBancariaRecorderTest extends TestCase
{
    use CuentasTables;

    private const string ACCOUNTS = 'SELECT cuenta, tercero, ncuentaban, tipo, estado FROM tesobancosctas';

    private const string AUDIT = 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria';

    public function test_crear_guarda_la_cuenta_activa_y_la_audita(): void
    {
        $con = $this->accountsDatabase();

        $this->accountRecorder()->create(self::form(), $this->accountAudit());

        $this->assertSame([['111006009', '860', '0099', 'Ahorros', 'S']], $con->query(self::ACCOUNTS." WHERE cuenta = '111006009'")->fetch_all());
        $this->assertSame(
            [['crear', 'Cuentas bancarias', '111006009', '{"cabecera":["Cuenta contable|111006009","Banco|860","Número|0099","Tipo|Ahorros","Estado|Activa"],"detalle":{"columnas":[],"contenido":[]}}']],
            $con->query(self::AUDIT)->fetch_all(),
        );
    }

    public function test_editar_una_sin_usar_cambia_todo_y_audita_solo_lo_que_cambio(): void
    {
        $con = $this->accountsDatabase();

        $this->accountRecorder()->update('111006002', self::form(bank: '860'), $this->accountAudit());

        $this->assertSame([['111006009', '860', '0099', 'Ahorros', 'N']], $con->query(self::ACCOUNTS." WHERE estado = 'N'")->fetch_all());
        $this->assertSame(
            [['editar', 'Cuentas bancarias', '111006009', '{"cabecera":["Cuenta|999","Cuenta contable|111006002 → 111006009","Número|999 → 0099"],"detalle":{"columnas":[],"contenido":[]}}']],
            $con->query(self::AUDIT)->fetch_all(),
        );
    }

    public function test_una_vieja_con_la_cuenta_contable_mal_se_puede_corregir_por_partes(): void
    {
        $con = $this->accountsDatabase();

        $this->accountRecorder()->update('111005003', self::form(account: '111005003', bank: '800', number: '777'), $this->accountAudit());

        $this->assertSame([['Ahorros']], $con->query("SELECT tipo FROM tesobancosctas WHERE cuenta = '111005003'")->fetch_all());
    }

    #[DataProvider('refusedUpdates')]
    public function test_lo_que_ya_se_usa_no_cambia(string $account, CuentaBancariaForm $form, string $message): void
    {
        $con = $this->accountsDatabase();
        $before = $con->query(self::ACCOUNTS)->fetch_all();

        try {
            $this->accountRecorder()->update($account, $form, $this->accountAudit());
            $this->fail('Se guardó.');
        } catch (InvalidCuentaBancaria $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame($before, $con->query(self::ACCOUNTS)->fetch_all());
        $this->assertSame([], $con->query(self::AUDIT)->fetch_all());
    }

    /**
     * @return iterable<string, array{string, CuentaBancariaForm, string}>
     */
    public static function refusedUpdates(): iterable
    {
        $used = static fn (string $account = '111005001', string $bank = '800', string $number = '0045', TipoCuenta $type = TipoCuenta::Corriente): CuentaBancariaForm => new CuentaBancariaForm($account, $bank, $number, $type);

        yield 'cuenta contable con movimientos' => ['111005001', $used(account: '111006009'), 'Ya tiene movimientos contables'];
        yield 'cuenta contable con fuentes' => ['111006001', self::form(number: '12345678'), 'Tiene fuentes en Relación fuente - banco'];
        yield 'número en documentos' => ['111005001', $used(number: '46'), 'El número 0045 ya está en documentos'];
        yield 'banco con chequera' => ['111005001', $used(bank: '860'), 'Tiene chequeras'];
        yield 'tipo con chequera' => ['111005001', $used(type: TipoCuenta::Ahorros), 'Tiene chequeras'];
        yield 'no existe' => ['1', $used(), 'La cuenta bancaria no existe.'];
    }

    #[DataProvider('refusedCreates')]
    public function test_lo_que_no_sirve_no_se_crea(CuentaBancariaForm $form, string $message): void
    {
        $con = $this->accountsDatabase();

        try {
            $this->accountRecorder()->create($form, $this->accountAudit());
            $this->fail('Se guardó.');
        } catch (InvalidCuentaBancaria $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertCount(4, $con->query(self::ACCOUNTS)->fetch_all());
    }

    /**
     * @return iterable<string, array{CuentaBancariaForm, string}>
     */
    public static function refusedCreates(): iterable
    {
        yield 'cuenta contable de otra' => [self::form(account: '111006001'), 'no estar en otra cuenta bancaria'];
        yield 'cuenta contable que no es de bancos' => [self::form(account: '5120'), 'de bancos (1110, 1132, 1223)'];
        yield 'cuenta contable inactiva' => [self::form(account: '111006010'), 'auxiliar, activa'];
        yield 'banco inactivo' => [self::form(bank: '890'), 'El banco no es un tercero activo.'];
        yield 'banco que no existe' => [self::form(bank: '1'), 'El banco no es un tercero activo.'];
        yield 'número repetido' => [self::form(number: '0045'), 'El número 0045 ya está en la cuenta contable 111005001.'];
    }

    public function test_desactivar_se_audita_una_vez(): void
    {
        $con = $this->accountsDatabase();

        $this->accountRecorder()->setActive('111005001', false, $this->accountAudit());
        $this->accountRecorder()->setActive('111005001', false, $this->accountAudit());

        $this->assertSame([['N']], $con->query("SELECT estado FROM tesobancosctas WHERE cuenta = '111005001'")->fetch_all());
        $this->assertSame([['{"cabecera":["Cuenta|0045","Estado|Activa → Inactiva"],"detalle":{"columnas":[],"contenido":[]}}']], $con->query('SELECT detalle FROM auditoria')->fetch_all());
    }

    public function test_solo_se_elimina_la_que_nunca_se_ha_usado(): void
    {
        $con = $this->accountsDatabase();

        $this->accountRecorder()->delete('111006002', $this->accountAudit());
        $this->assertSame([['eliminar', '111006002']], $con->query('SELECT accion, consecutivo FROM auditoria')->fetch_all());

        foreach (['111005001' => 'Ya se ha usado', '111006001' => 'Tiene fuentes', '111006002' => 'no existe'] as $account => $message) {
            try {
                $this->accountRecorder()->delete((string) $account, $this->accountAudit());
                $this->fail('Se eliminó.');
            } catch (InvalidCuentaBancaria $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
        $this->assertCount(3, $con->query(self::ACCOUNTS)->fetch_all());
    }

    private static function form(string $account = '111006009', string $bank = '860', string $number = '0099'): CuentaBancariaForm
    {
        return new CuentaBancariaForm($account, $bank, $number, TipoCuenta::Ahorros);
    }
}
