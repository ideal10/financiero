<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CodigoNotaBancaria;

use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaForm;
use Modules\Tesoreria\CodigoNotaBancaria\ConfiguracionNota;
use Modules\Tesoreria\CodigoNotaBancaria\InvalidCodigoNota;
use Modules\Tesoreria\CodigoNotaBancaria\TipoCodigo;
use Modules\Tesoreria\NotaBancaria\NotaBancariaCatalog;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodigoNotaRecorderTest extends TestCase
{
    use CodigoNotaTables;

    private const string SETTINGS = 'SELECT vigencia, concepto, modulo, tipoconce, cuentapres, fuente, cuenta_clasificadora, estado FROM tesogastosbancarios_det';

    public function test_crear_guarda_el_codigo_que_la_nota_puede_usar_y_lo_audita(): void
    {
        $con = $this->codeDatabase();

        $code = $this->codeRecorder()->create(self::income(), $this->incomeAudit());

        $this->assertSame('08', $code);
        $this->assertSame([['08', 'REINTEGROS', 'I', 'S']], $this->rows($con, "SELECT * FROM tesogastosbancarios WHERE codigo = '08'"));
        $this->assertSame([['2026', '04', '4', 'GB', '1.1.01', '1.2.1', 'C-1', 'S']], $this->rows($con, self::SETTINGS." WHERE codigo = '08'"));
        $this->assertSame(
            [['crear', 'Códigos de notas bancarias', '08', '{"cabecera":["Código|08","Nombre|REINTEGROS","Tipo|Ingreso","Estado|Activo","Rige desde|2026","Concepto contable|04","Cuenta presupuestal|1.1.01","Fuente|1.2.1","Cuenta clasificadora|C-1"],"detalle":{"columnas":[],"contenido":[]}}']],
            $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria'),
        );

        $notes = new NotaBancariaCatalog($this->throwawayConnection());
        $this->assertSame('4802', $notes->bankCharge('08', '2026-12-27', '02')->account);
        $this->assertSame(['account' => '1.1.01', 'source' => '1.2.1', 'classifier' => 'C-1'], $notes->budgetLine('08', '2026'));
    }

    public function test_editar_reemplaza_la_fila_del_ano_y_deja_las_demas(): void
    {
        $con = $this->codeDatabase();

        $this->codeRecorder()->update('04', new CodigoNotaForm('INTERESES', TipoCodigo::Ingreso, new ConfiguracionNota('2026', '04', '1.9', '1.2.1')), $this->incomeAudit());

        $this->assertSame([['2022', '1.9'], ['2026', '1.9']], $this->rows($con, "SELECT vigencia, cuentapres FROM tesogastosbancarios_det WHERE codigo = '04' ORDER BY vigencia"));
        $this->assertSame(
            [['{"cabecera":["Código|04","Cuenta presupuestal|1.1.01 → 1.9","Cuenta clasificadora|C-1 → (vacío)"],"detalle":{"columnas":[],"contenido":[]}}']],
            $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'"),
        );
    }

    public function test_editar_solo_el_nombre_no_agrega_una_fila_del_ano(): void
    {
        $con = $this->codeDatabase();

        $this->codeRecorder()->update('01', new CodigoNotaForm('CUATRO POR MIL', TipoCodigo::Gasto, new ConfiguracionNota('2026', '01')), $this->incomeAudit());

        $this->assertSame([['CUATRO POR MIL']], $this->rows($con, "SELECT nombre FROM tesogastosbancarios WHERE codigo = '01'"));
        $this->assertSame([['2022']], $this->rows($con, "SELECT vigencia FROM tesogastosbancarios_det WHERE codigo = '01'"));
        $this->assertSame([['{"cabecera":["Código|01","Nombre|GRAVAMEN → CUATRO POR MIL"],"detalle":{"columnas":[],"contenido":[]}}']], $this->rows($con, 'SELECT detalle FROM auditoria'));
    }

    public function test_configurar_un_ano_nuevo_no_cambia_el_anterior(): void
    {
        $this->codeDatabase();

        $this->codeRecorder()->update('01', new CodigoNotaForm('GRAVAMEN', TipoCodigo::Gasto, new ConfiguracionNota('2027', '08')), $this->incomeAudit());

        $this->assertSame(['2022', '01'], [$this->codeRepository()->find('01')->settings->year, $this->codeRepository()->find('01')->settings->concept]);
        $this->assertSame('08', $this->codeRepository()->find('01', '2027')->settings->concept);
    }

    public function test_no_cambia_de_tipo_el_que_ya_esta_en_notas(): void
    {
        $con = $this->codeDatabase();
        $this->codeRecorder()->update('07', new CodigoNotaForm('VIEJO', TipoCodigo::Ingreso, new ConfiguracionNota('2026', '04')), $this->incomeAudit());
        $this->assertSame([['I']], $this->rows($con, "SELECT tipo FROM tesogastosbancarios WHERE codigo = '07'"));

        $this->expectExceptionMessage('no se puede cambiar de gasto a ingreso');
        $this->codeRecorder()->update('01', new CodigoNotaForm('GRAVAMEN', TipoCodigo::Ingreso, new ConfiguracionNota('2026', '04')), $this->incomeAudit());
    }

    public function test_activar_y_desactivar_se_auditan_una_vez(): void
    {
        $con = $this->codeDatabase();

        $this->codeRecorder()->setActive('01', false, $this->incomeAudit());
        $this->codeRecorder()->setActive('01', false, $this->incomeAudit());

        $this->assertSame([['N']], $this->rows($con, "SELECT estado FROM tesogastosbancarios WHERE codigo = '01'"));
        $this->assertSame([['editar', '{"cabecera":["Código|01","Código de nota|GRAVAMEN","Estado|Activo → Inactivo"],"detalle":{"columnas":[],"contenido":[]}}']], $this->rows($con, 'SELECT accion, detalle FROM auditoria'));
        $this->assertNull((new NotaBancariaCatalog($this->throwawayConnection()))->bankCharge('01', '2026-12-27', '01'));
    }

    #[DataProvider('refused')]
    public function test_lo_que_no_sirve_no_escribe_nada(CodigoNotaForm $form, string $message): void
    {
        $con = $this->codeDatabase();

        try {
            $this->codeRecorder()->create($form, $this->incomeAudit());
            $this->fail('Se guardó.');
        } catch (InvalidCodigoNota $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([['3', '3']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesogastosbancarios), (SELECT COUNT(*) FROM tesogastosbancarios_det)'));
    }

    /**
     * @return iterable<string, array{CodigoNotaForm, string}>
     */
    public static function refused(): iterable
    {
        yield 'nombre repetido' => [self::income(name: 'GRAVAMEN'), 'El código 01 ya tiene ese nombre.'];
        yield 'concepto de otro tipo' => [self::income(new ConfiguracionNota('2026', '13')), 'El concepto 13 no es un concepto contable de notas bancarias.'];
        yield 'cuenta' => [self::income(new ConfiguracionNota('2026', '04', '7.7', '1.2.1')), 'La cuenta presupuestal 7.7 no es una cuenta de ingresos seleccionada de detalle.'];
        yield 'fuente' => [self::income(new ConfiguracionNota('2026', '04', '1.9', '8')), 'La fuente 8 no existe.'];
        yield 'falta la clasificadora' => [self::income(new ConfiguracionNota('2026', '04', '1.1.01', '1.2.1')), 'Seleccione la cuenta de CUIN de la cuenta presupuestal.'];
        yield 'clasificadora' => [self::income(new ConfiguracionNota('2026', '04', '1.1.01', '1.2.1', 'X')), 'La cuenta clasificadora X no corresponde al clasificador de la cuenta presupuestal.'];
    }

    public function test_un_codigo_que_no_existe_se_rechaza(): void
    {
        $this->codeDatabase();
        $this->expectExceptionObject(new InvalidCodigoNota('El código no existe.'));

        $this->codeRecorder()->update('55', self::income(), $this->incomeAudit());
    }

    private static function income(ConfiguracionNota $settings = new ConfiguracionNota('2026', '04', '1.1.01', '1.2.1', 'C-1'), string $name = 'REINTEGROS'): CodigoNotaForm
    {
        return new CodigoNotaForm($name, TipoCodigo::Ingreso, $settings);
    }
}
