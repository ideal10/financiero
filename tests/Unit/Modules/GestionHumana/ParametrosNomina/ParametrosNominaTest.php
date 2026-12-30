<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\ParametrosNomina;

use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\ParametrosNomina\ParametrosNomina;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRecorder;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Catalogo\CatalogoNominaTables;

final class ParametrosNominaTest extends TestCase
{
    use CatalogoNominaTables;

    private const array GUARDADOS = ['sueldo' => '01', 'pension_empleador' => '25', 'arl' => '29', 'retencion' => '36'];

    /** Antes se borraba la fila y se insertaba otra: un error entre las dos dejaba la nómina sin parámetros. */
    public function test_guardar_cambia_la_misma_fila_y_solo_lo_que_cambio(): void
    {
        $con = $this->catalogoDatabase();

        $this->assertFalse($this->guardar(self::GUARDADOS));
        $this->assertTrue($this->guardar(['aprueba' => '860', 'retencion' => ''] + self::GUARDADOS));

        $this->assertSame([['9', '860', '0', '', '0']], $con->query('SELECT id, aprueba, retencion, icbf, aprendiz_sena FROM humparametrosliquida')->fetch_all());
        $this->assertSame(['editar 9', 'Aprueba la nómina|(vacío) → 860', 'Retención de salarios|36 → (vacío)'], $this->auditado($con));
    }

    public function test_sin_fila_la_crea(): void
    {
        $con = $this->catalogoDatabase();
        $con->query('DELETE FROM humparametrosliquida');

        $this->assertTrue($this->guardar(self::GUARDADOS));

        $this->assertSame([['01', '29', '0', '']], $con->query('SELECT sueldo, arp, icbf, prima_navidad FROM humparametrosliquida')->fetch_all());
        $this->assertSame('crear 10', $this->auditado($con)[0]);
    }

    public function test_formulario_dice_como_se_pide_cada_campo(): void
    {
        $campos = ParametrosNomina::formulario();

        $this->assertSame(array_keys(ParametrosNomina::CAMPOS), array_keys($campos));
        $this->assertSame(['sueldo'], array_keys(array_filter($campos, static fn (array $campo): bool => $campo['requerido'])));
        $this->assertSame(ConceptoNorma::Arl->value, $campos['arl']['norma']);
        $this->assertNull($campos['sueldo']['norma']);
    }

    /**
     * @param  array<string, string>  $cambios
     */
    #[DataProvider('rechazados')]
    public function test_lo_que_no_se_puede_guardar(array $cambios, string $campo, string $mensaje): void
    {
        $con = $this->catalogoDatabase();
        try {
            $this->guardar($cambios + self::GUARDADOS);
            $this->fail('Se guardó.');
        } catch (InvalidParametroNomina $error) {
            $this->assertSame([$campo, $mensaje], [$error->campo, $error->getMessage()]);
        }
        $this->assertSame([], $this->auditado($con));
    }

    /**
     * @return iterable<string, array{array<string, string>, string, string}>
     */
    public static function rechazados(): iterable
    {
        yield 'sin sueldo' => [['sueldo' => ''], 'sueldo', 'Sueldo: escoja un valor.'];
        yield 'variable inactiva' => [['transporte' => '50'], 'transporte', 'Auxilio de transporte: lo escogido no existe o está inactivo.'];
        yield 'variable de pago en un aporte' => [['icbf' => '01'], 'icbf', 'ICBF: lo escogido no existe o está inactivo.'];
        yield 'retención que no es de nómina' => [['retencion' => '37'], 'retencion', 'Retención de salarios: lo escogido no existe o está inactivo.'];
        yield 'tercero inactivo' => [['aprueba' => '903'], 'aprueba', 'Aprueba la nómina: el tercero no existe o está inactivo.'];
    }

    public function test_dice_en_que_parametros_esta_un_codigo(): void
    {
        $this->catalogoDatabase();
        $repository = new ParametrosNominaRepository($this->throwawayConnection());

        $this->assertSame([['Sueldo'], [], ['ARL']], [$repository->usos('pagos', '01'), $repository->usos('parafiscales', '01'), $repository->usos('parafiscales', '29')]);
        $this->assertSame(['code' => '860', 'name' => 'ALCALDIA'], $repository->tercero('860'));
    }

    public function test_cada_aporte_trae_su_norma_y_sin_parametro_vienen_todas(): void
    {
        $todas = [ConceptoNorma::Salud, ConceptoNorma::Pension, ConceptoNorma::Arl, ConceptoNorma::Parafiscales];

        $this->assertSame([ConceptoNorma::Pension], ParametrosNomina::normasDe(['pension_empleador']));
        $this->assertSame([$todas, $todas], [ParametrosNomina::normasDe(), ParametrosNomina::normasDe([])]);
    }

    /**
     * @param  array<string, string>  $entrada
     */
    private function guardar(array $entrada): bool
    {
        return (new ParametrosNominaRecorder($this->throwawayConnection()))->guardar(ParametrosNomina::fromInput($entrada), $this->auditoria());
    }
}
