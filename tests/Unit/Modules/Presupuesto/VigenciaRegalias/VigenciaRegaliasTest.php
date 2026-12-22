<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\VigenciaRegalias;

use Modules\Presupuesto\VigenciaRegalias\InvalidVigenciaRegalias;
use Modules\Presupuesto\VigenciaRegalias\VigenciaRegalias;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VigenciaRegaliasTest extends TestCase
{
    public function test_el_bienio_termina_al_ano_siguiente(): void
    {
        $this->assertSame(['inicial' => '2025', 'final' => '2026', 'activa' => true], VigenciaRegalias::bienio(' 2025 ')->toArray());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidos(): iterable
    {
        yield 'vacío' => [''];
        yield 'texto' => ['abcd'];
        yield 'dos cifras' => ['25'];
        yield 'año par' => ['2026'];
        yield 'muy viejo' => ['2011'];
        yield 'muy lejano' => ['2101'];
        yield 'no es texto' => [['2025']];
    }

    #[DataProvider('invalidos')]
    public function test_rechaza(mixed $inicial): void
    {
        $this->expectException(InvalidVigenciaRegalias::class);

        VigenciaRegalias::bienio($inicial);
    }

    public function test_se_cruzan_si_comparten_un_ano_o_una_encierra_a_la_otra(): void
    {
        $vigencia = new VigenciaRegalias('2017', '2018', false);

        $this->assertTrue($vigencia->seCruza(new VigenciaRegalias('2018', '2019', false)));
        $this->assertTrue($vigencia->seCruza(new VigenciaRegalias('2016', '2021', false)));
        $this->assertFalse($vigencia->seCruza(new VigenciaRegalias('2019', '2020', false)));
    }
}
