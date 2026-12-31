<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Vigencia;

use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Vigencia\VigenciaActual;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Administracion\AdministracionDatabase;

final class VigenciaActualTest extends TestCase
{
    use AdministracionDatabase;

    public function test_the_next_year_is_created_active_with_the_income_parameters_of_the_previous_one(): void
    {
        $con = $this->createVigencias();
        $this->assertSame(2025, $this->years()->year(), 'Si hay varias activas, la última.');
        $this->assertSame(2026, $this->years()->startNext(2025, $this->auditContext()));

        $this->assertSame(2026, $this->years()->year());
        $this->assertSame([['2016', 'S'], ['2025', 'N'], ['2026', 'S']], $con->query('SELECT vigencia, estado FROM parametros ORDER BY id_para')->fetch_all(), 'Se conserva: otra que quedó activa no se toca.');
        $this->assertSame([['01', '10', '4', '100', 'S'], ['02', '20', '2', '50', 'S']], $con->query("SELECT codigo, concepto, modulo, porcentaje, estado FROM tesoingresos_det WHERE vigencia = '2026' ORDER BY codigo")->fetch_all(), 'Sin repetidos.');
        $this->assertSame([['Iniciar año', 'crear', '2026', [
            'Vigencia iniciada' => '2026', 'Vigencia actual' => '2025 → 2026', 'Resultado' => 'Completado: 2026 quedó como la vigencia actual',
            'Vigencia 2026' => 'Se creó', 'Vigencia 2025' => 'Se desactivó', 'Parámetros de ingresos de Tesorería' => 'Se copiaron 2 de 2025', 'Otras vigencias que siguen activas' => '2016',
        ], []]], $this->audited());
    }

    public function test_a_year_that_exists_is_activated_and_keeps_its_income_parameters(): void
    {
        $con = $this->createVigencias();
        $con->query("INSERT INTO parametros (vigencia, libre, libre2, estado) VALUES ('2026', 'a', '', 'N')");
        $con->query("INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES ('01', '99', '4', 'C', '100', '', '', 'S', '2026', '', '')");
        $this->years()->startNext(2025, $this->auditContext());

        $this->assertSame([['2026', 'a', 'S']], $con->query("SELECT vigencia, libre, estado FROM parametros WHERE vigencia = '2026'")->fetch_all());
        $this->assertSame([['99']], $con->query("SELECT concepto FROM tesoingresos_det WHERE vigencia = '2026'")->fetch_all());
        [$entry] = $this->audited();
        $this->assertSame('editar', $entry[1]);
        $this->assertSame(['Ya existía: se activó', '2026 ya los tenía: no se copiaron'], [$entry[3]['Vigencia 2026'], $entry[3]['Parámetros de ingresos de Tesorería']]);
    }

    public function test_it_is_not_recorded_as_done_if_another_year_would_stay_as_the_current_one(): void
    {
        $con = $this->createVigencias();
        // La de 2026 se creó antes que la 2016 que sigue activa, y manda la última.
        $con->query("UPDATE parametros SET id_para = 9 WHERE vigencia = '2025'");
        $con->query("UPDATE parametros SET id_para = 8 WHERE vigencia = '2016'");
        $con->query("INSERT INTO parametros (id_para, vigencia, libre, libre2, estado) VALUES (5, '2026', '', '', 'N')");
        try {
            $this->years()->startNext(2025, $this->auditContext());
            $this->fail('No debe iniciar el año.');
        } catch (InvalidFormulario $e) {
            $this->assertSame(VigenciaActual::NOT_CURRENT, $e->getMessage());
        }
        $this->assertSame(2025, $this->years()->year());
        $this->assertSame([], $this->audited());
    }

    public function test_nothing_changes_if_the_current_year_is_not_the_one_that_was_shown(): void
    {
        $con = $this->createVigencias();
        try {
            $this->years()->startNext(2024, $this->auditContext());
            $this->fail('No debe iniciar otro año.');
        } catch (InvalidFormulario $e) {
            $this->assertSame(VigenciaActual::CHANGED, $e->getMessage());
        }
        $this->assertSame([['2016', 'S'], ['2025', 'S']], $con->query('SELECT vigencia, estado FROM parametros ORDER BY id_para')->fetch_all());
        $this->assertSame([], $this->audited());
    }

    private function createVigencias(): mysqli
    {
        $con = $this->createAdministracion();
        foreach ([
            'CREATE TABLE parametros (id_para INT AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL UNIQUE, libre VARCHAR(2) NOT NULL, libre2 VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL)',
            'CREATE TABLE tesoingresos_det (id_det INT AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL)',
            "INSERT INTO parametros (vigencia, libre, libre2, estado) VALUES ('2016', '', '', 'S'), ('2025', '', '', 'S')",
            "INSERT INTO tesoingresos VALUES ('01'), ('02')",
            "INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES
                ('01', '10', '4', 'C', '100', 'x', '', 'S', '2025', '', ''), ('01', '10', '4', 'C', '100', 'y', '', 'S', '2025', '', ''), ('02', '20', '2', 'C', '50', '', '', 'S', '2025', '', ''), ('01', '1', '4', 'C', '100', '', '', 'S', '2016', '', '')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function years(): VigenciaActual
    {
        return new VigenciaActual($this->throwawayConnection());
    }
}
