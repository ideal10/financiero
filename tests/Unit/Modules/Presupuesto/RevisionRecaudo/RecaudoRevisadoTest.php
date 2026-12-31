<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\RevisionRecaudo;

use Modules\Presupuesto\RevisionRecaudo\EstadoRevision;
use Modules\Presupuesto\RevisionRecaudo\RecaudoRevisado;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecaudoRevisadoTest extends TestCase
{
    /**
     * @return array<string, array{float, float, float, float, EstadoRevision, float, float}>
     */
    public static function casos(): array
    {
        // tesorería, presupuesto, de terceros, sin rubro => estado, lo que no lleva, lo que falta
        return [
            'completo' => [100, 100, 0, 0, EstadoRevision::Completo, 0, 0],
            'un redondeo es completo' => [100, 101.85, 0, 0, EstadoRevision::Completo, 0, -1.85],
            'no pasó' => [100, 0, 0, 0, EstadoRevision::NoPaso, 0, 100],
            'pasó de menos' => [100, 60, 0, 0, EstadoRevision::PasoDeMenos, 0, 40],
            'pasó de más' => [100, 130, 0, 0, EstadoRevision::PasoDeMas, 0, -30],
            'lo de terceros no lleva presupuesto' => [100, 70, 30, 0, EstadoRevision::NoLleva, 30, 0],
            'un concepto propio sin rubro se revisa' => [100, 70, 10, 20, EstadoRevision::SinRubro, 30, 0],
            'además de lo de terceros falta lo propio' => [100, 0, 30, 0, EstadoRevision::NoPaso, 30, 70],
            'el concepto tenía rubro cuando se recaudó' => [100, 100, 30, 0, EstadoRevision::Completo, 0, 0],
        ];
    }

    #[DataProvider('casos')]
    public function test_el_estado_sale_de_lo_que_falta(float $tesoreria, float $presupuesto, float $terceros, float $sinRubro, EstadoRevision $estado, float $noLleva, float $falta): void
    {
        $recaudo = self::recaudo($tesoreria, $presupuesto, $terceros, $sinRubro);

        $this->assertSame([$estado, $noLleva, $falta], [$recaudo->estado(), $recaudo->noLleva(), $recaudo->diferencia()]);
    }

    public function test_dice_el_motivo_cuando_se_sabe(): void
    {
        $this->assertSame('', self::recaudo(100, 60)->motivo());
        $this->assertSame('Pasó dos veces', self::recaudo(100, 200)->motivo());
        $this->assertSame('Sin rubro: 84 PROUNILLANOS', self::recaudo(100, 70, 30)->motivo());
        $this->assertSame('', self::recaudo(100, 100, 30)->motivo());
        $this->assertSame('Está en el presupuesto con otra vigencia', self::recaudo(100, 0, otraVigencia: 100)->motivo());
    }

    public function test_solo_lo_completo_y_lo_de_terceros_no_se_revisan(): void
    {
        $this->assertSame(
            [EstadoRevision::NoLleva, EstadoRevision::Completo],
            array_values(array_filter(EstadoRevision::cases(), static fn (EstadoRevision $estado): bool => ! $estado->porRevisar())),
        );
    }

    private static function recaudo(float $tesoreria, float $presupuesto, float $terceros = 0, float $sinRubro = 0, float $otraVigencia = 0): RecaudoRevisado
    {
        return new RecaudoRevisado('tesoreciboscaja', '1', '2026-01-01', '', '', $tesoreria, $presupuesto, $terceros, $sinRubro, ['84 PROUNILLANOS'], $otraVigencia);
    }
}
