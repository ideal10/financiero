<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use Modules\Tesoreria\NotaBancaria\CuentaBancaria;
use Modules\Tesoreria\NotaBancaria\GastoBancario;
use PHPUnit\Framework\TestCase;

final class NotaBancariaCatalogTest extends TestCase
{
    use BankNoteTables;

    public function test_los_centros_de_costo_activos_de_la_entidad(): void
    {
        $this->bankNoteDatabase();

        $this->assertSame(['01', '02'], array_column($this->catalog()->costCenters(), 'code'));
    }

    public function test_la_ventana_trae_las_cuentas_activas_y_una_inactiva_solo_se_encuentra_si_se_pide(): void
    {
        $con = $this->bankNoteDatabase();

        $this->assertSame([
            ['number' => '123-45', 'account' => '111005', 'account_name' => 'AGRARIO CORRIENTE', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO', 'type' => 'Corriente'],
            ['number' => '678', 'account' => '111006', 'account_name' => 'POPULAR AHORROS', 'holder' => '801', 'holder_name' => 'BANCO POPULAR', 'type' => 'Ahorros'],
        ], array_map(static fn (CuentaBancaria $account): array => $account->toArray(), $this->catalog()->bankAccounts()));
        $this->assertNull($this->catalog()->bankAccount('999'));
        $this->assertSame('111007', $this->catalog()->bankAccount('999', withInactive: true)?->account);
        $this->assertNull($this->catalog()->bankAccount('1'));

        // Dos cuentas con el mismo número en bancos distintos: manda la contable.
        $con->query("INSERT INTO tesobancosctas VALUES ('111999', '801', '123-45', 'Ahorros', 'S')");
        $this->assertSame('111999', $this->catalog()->bankAccount('123-45', '111999')?->account);
        $this->assertNull($this->catalog()->bankAccount('678', '111999'));
    }

    public function test_un_gasto_toma_el_concepto_vigente_en_el_ano_de_la_nota_y_su_cuenta_para_el_centro_de_costo_y_la_fecha(): void
    {
        $this->bankNoteDatabase();

        $this->assertSame(
            [['01', 'G', '5105'], ['04', 'I', '4805']],
            array_map(static fn (GastoBancario $charge): array => [$charge->code, $charge->type, $charge->account], $this->catalog()->bankCharges('2026-03-10', '01')),
        );
        $this->assertSame('04', $this->catalog()->bankCharge('04', '2026-03-10', '01')?->concept);
        // Una nota de 2025 no toma lo configurado para 2026.
        $this->assertSame(['09', '4899'], [$this->catalog()->bankCharge('04', '2025-12-31', '01')?->concept, $this->catalog()->bankCharge('04', '2025-12-31', '01')?->account]);
        // Antes de la primera configuración, la más reciente.
        $this->assertSame('04', $this->catalog()->bankCharge('04', '2021-12-31', '01')?->concept);
        $this->assertSame('5199', $this->catalog()->bankCharge('01', '2026-06-01', '01')?->account);
        $this->assertSame('', $this->catalog()->bankCharge('01', '2026-03-10', '02')?->account);
        $this->assertSame('', $this->catalog()->bankCharge('01', '2019-12-31', '01')?->account);
        $this->assertSame('4806', $this->catalog()->bankCharge('04', '2026-03-10', '02')?->account);
        $this->assertNull($this->catalog()->bankCharge('03', '2026-03-10', '01'));
        $this->assertSame('', $this->catalog()->bankCharge('03', '2026-03-10', '01', withInactive: true)?->account);
        $this->assertNull($this->catalog()->bankCharge('99', '2026-03-10', '01'));
    }

    public function test_entre_dos_cuentas_de_la_misma_fecha_gana_la_primera_por_credito(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES ('04', 'GB', 'N', '1110', '01', 'S', 'N', 'S', '4', '2020-01-01', '', '')");

        $this->assertSame('1110', $this->catalog()->bankCharge('04', '2026-03-10', '01')?->account);
    }

    public function test_el_rubro_es_el_vigente_en_el_ano_de_la_nota_si_tiene_cuenta_y_fuente(): void
    {
        $con = $this->bankNoteDatabase();

        $this->assertSame(['account' => '1.2.05.03', 'source' => '1.3.2.2.03', 'classifier' => 'CL2'], $this->catalog()->budgetLine('04', '2026'));
        $this->assertSame(['account' => '1.2.05.02', 'source' => '1.3.2.2.08', 'classifier' => 'CL1'], $this->catalog()->budgetLine('04', '2025'));
        $this->assertNull($this->catalog()->budgetLine('01', '2026'));

        $con->query("UPDATE tesogastosbancarios_det SET fuente = '' WHERE vigencia = '2026'");
        $this->assertNull($this->catalog()->budgetLine('04', '2026'));
    }

    public function test_encuentra_las_notas_activas_de_la_misma_fecha_con_un_movimiento_igual(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);

        $this->assertSame([$number], $this->catalog()->repeatedIn($this->newNote()));
        $this->assertSame([], $this->catalog()->repeatedIn($this->newNote(), $number), 'la misma que se edita');
        $this->assertSame([], $this->catalog()->repeatedIn($this->newNote(['fecha' => '2026-03-11'])));
        $this->assertSame([], $this->catalog()->repeatedIn($this->newNote(['lineas' => json_encode([['centro_costo' => '01', 'documento' => 'EXT-1', 'cuenta_bancaria' => '123-45', 'gasto' => '01', 'valor' => '999']])])));

        $con->query("UPDATE tesonotasbancarias_cab SET estado = 'N'");
        $this->assertSame([], $this->catalog()->repeatedIn($this->newNote()));
    }
}
