<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use App\Ideal10\Ideal10ApiUnavailable;
use Modules\GestionHumana\Norma\Cita;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\CopiaNormas;
use mysqli;
use PHPUnit\Framework\TestCase;

final class CopiaNormasTest extends TestCase
{
    use NormasTables;

    private int $consultas = 0;

    /** @var list<Cita>|null  null: el sitio no responde */
    private ?array $publicadas = null;

    public function test_la_copia_queda_igual_a_lo_publicado(): void
    {
        $con = $this->normasDatabase();
        $sesion = [];
        // La 1 cambia, la 20 es nueva y las demás ya no están.
        $this->publicadas = [$this->cita(20, 2027), $this->cita(1, 2026)];

        $this->assertTrue($this->copia()->actualizar($sesion, 1000));

        $this->assertSame([['1', '2026', 'Norma 1'], ['20', '2027', 'Norma 20']], $this->guardadas($con));
    }

    public function test_pregunta_una_vez_cada_cinco_minutos_por_sesion(): void
    {
        $con = $this->normasDatabase();
        $sesion = [];
        $this->publicadas = [$this->cita(1, 2026)];

        $this->copia()->actualizar($sesion, 1000);
        $this->publicadas = [$this->cita(2, 2026)];
        $this->assertTrue($this->copia()->actualizar($sesion, 1299));
        $this->assertSame([1, '1'], [$this->consultas, $this->guardadas($con)[0][0]]);

        $this->copia()->actualizar($sesion, 1300);
        $this->assertSame([2, '2'], [$this->consultas, $this->guardadas($con)[0][0]]);
    }

    public function test_si_el_sitio_no_responde_conserva_la_copia_y_reintenta_al_minuto(): void
    {
        $con = $this->normasDatabase();
        $antes = $this->guardadas($con);
        $sesion = [];

        $errorLog = (string) ini_set('error_log', '/dev/null');
        try {
            $this->assertFalse($this->copia()->actualizar($sesion, 1000));
            $this->assertFalse($this->copia()->actualizar($sesion, 1059));
            $this->assertSame(1, $this->consultas);
            $this->publicadas = [$this->cita(1, 2026)];
            $this->assertCount(12, $antes);
            $this->assertSame($antes, $this->guardadas($con));
            $this->assertTrue($this->copia()->actualizar($sesion, 1060));
        } finally {
            ini_set('error_log', $errorLog);
        }
    }

    private function copia(): CopiaNormas
    {
        return new CopiaNormas($this->throwawayConnection(), function (): array {
            $this->consultas++;

            return $this->publicadas ?? throw new Ideal10ApiUnavailable('caído');
        });
    }

    private function cita(int $id, int $vigencia): Cita
    {
        return new Cita($id, ConceptoNorma::Uvt, $vigencia, "Norma {$id}", 'Artículo 1', 'https://www.dian.gov.co', 'Dice.');
    }

    /**
     * @return list<array{string, string|null, string}>
     */
    private function guardadas(mysqli $con): array
    {
        return $con->query('SELECT id, vigencia, norma FROM hum_normas ORDER BY id')->fetch_all();
    }
}
