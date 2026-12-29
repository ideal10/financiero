<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Preliquidacion;

use Modules\GestionHumana\Preliquidacion\HorasPreliquidacion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\VariablesGenerales\VariablesGeneralesTables;

final class HorasPreliquidacionTest extends TestCase
{
    use VariablesGeneralesTables;

    /** Antes todas usaban las de hoy: pasar de 230 a 190 cambiaba el valor de la hora de las anteriores. */
    public function test_la_guardada_conserva_sus_horas_y_la_nueva_usa_las_de_su_anio(): void
    {
        $con = $this->preliquidacionesDatabase();
        $con->query("UPDATE admfiscales SET horas_mensuales = 190 WHERE vigencia = '2026'");
        $horas = $this->horas();

        $this->assertSame([190, 230, 230], [$horas->de(2026), $horas->de(2025), $horas->de(2026, 1)]);
    }

    public function test_al_cambiarle_el_anio_usa_las_del_nuevo(): void
    {
        $con = $this->preliquidacionesDatabase();
        $con->query("UPDATE admfiscales SET horas_mensuales = 220 WHERE vigencia = '2025'");

        $this->assertSame(220, $this->horas()->de(2025, 1));
    }

    public function test_una_guardada_sin_horas_usa_las_del_anio(): void
    {
        $this->preliquidacionesDatabase();

        $this->assertSame(230, $this->horas()->de(2026, 2));
    }

    /** Con sus horas guardadas se puede abrir aunque el año ya no las tenga. */
    #[DataProvider('faltantes')]
    public function test_sin_horas_no_se_calcula_y_dice_que_falta(string $sql, string $mensaje): void
    {
        $con = $this->preliquidacionesDatabase();
        $con->query($sql);

        $this->assertSame(230, $this->horas()->de(2026, 1));
        $this->expectException(SinVariablesGenerales::class);
        $this->expectExceptionMessage($mensaje);
        $this->horas()->de(2026);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function faltantes(): array
    {
        return [
            'el año no tiene horas' => ['UPDATE admfiscales SET horas_mensuales = 0', 'Faltan las horas mensuales de 2026.'],
            'el año no existe' => ['DELETE FROM admfiscales', 'No existen las variables generales de 2026.'],
        ];
    }

    private function preliquidacionesDatabase(): mysqli
    {
        $con = $this->variablesDatabase();
        $con->query('CREATE TABLE hum_novedadespagos_cab (id DOUBLE NOT NULL PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, horas_mensuales SMALLINT NOT NULL DEFAULT 0)');
        $con->query("INSERT INTO hum_novedadespagos_cab VALUES (1, '2026', 230), (2, '2026', 0)");

        return $con;
    }

    private function horas(): HorasPreliquidacion
    {
        return new HorasPreliquidacion($this->throwawayConnection());
    }
}
