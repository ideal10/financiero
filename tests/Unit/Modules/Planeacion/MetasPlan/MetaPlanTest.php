<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\MetasPlan;

use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\MetasPlan\RecursosPorMetaQuery;
use PHPUnit\Framework\TestCase;

final class MetaPlanTest extends TestCase
{
    public function test_una_acumulada_suma_los_anos_y_una_no_acumulada_los_promedia(): void
    {
        $certificado = ['2025' => ['2024' => 8.0], '2026' => ['2024' => 1.0, '2025' => 1.0]];

        $this->assertSame([0.5, 0.5], [self::meta(true, $certificado)->avance('2026'), self::meta(true, $certificado)->avanceCuatrienio()]);
        // 2025 va en 200 %, pero cuenta como 100 %.
        $this->assertSame(0.75, self::meta(false, $certificado)->avanceCuatrienio());
    }

    public function test_sin_nada_programado_no_hay_avance(): void
    {
        $this->assertNull(self::meta(true, [])->avance('2024'));
        $this->assertNull(self::meta(true, [])->avance('2030'));
        $this->assertSame(0.0, self::meta(true, [])->avanceCuatrienio());
    }

    public function test_las_partes_suman_el_valor_exacto(): void
    {
        $this->assertSame([33.33, 33.33, 33.34], RecursosPorMetaQuery::repartir(100.0, [5.0, 5.0, 5.0]));
        $this->assertSame([50.0, 50.0], RecursosPorMetaQuery::repartir(100.0, [0.0, 0.0]));
        $this->assertSame([75.0, 25.0], RecursosPorMetaQuery::repartir(100.0, [300.0, 100.0]));
    }

    /** @param  array<array-key, array<array-key, float>>  $certificado */
    private static function meta(bool $acumulada, array $certificado): MetaPlan
    {
        return new MetaPlan(1, '240900100', '24.1', 'Vías', 'Km', true, $acumulada, 0.0, 20.0, ['2024' => 0.0, '2025' => 4.0, '2026' => 4.0], $certificado, []);
    }
}
