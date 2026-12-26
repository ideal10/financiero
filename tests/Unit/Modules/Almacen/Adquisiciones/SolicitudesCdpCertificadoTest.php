<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use App\Audit\AuditContext;
use Modules\Almacen\Adquisiciones\CertificadoPaaRecorder;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\SolicitudesCdpCertificado;
use mysqli;
use PHPUnit\Framework\TestCase;

final class SolicitudesCdpCertificadoTest extends TestCase
{
    use TablasPaa;

    public function test_un_certificado_con_solicitud_de_cdp_no_se_anula_ni_queda_con_fecha_posterior(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO inve_certificado_paa (id, codigo, codigo_paa, vigencia, fecha, estado, valor_solicitado) VALUES (1, 31, 10, '2026', '2026-05-01', 'S', 100), (2, 32, 10, '2026', '2026-05-01', 'S', 100)");
        $con->query("INSERT INTO plan_solicitud_cdp (vigencia, consecutivo, fecha_solicitud, certificado_paa_id, estado) VALUES ('2026', 7, '2026-05-10', 1, 'A'), ('2026', 8, '2026-05-02', 1, 'N'), ('2026', 9, '2026-05-02', 2, 'N')");

        $this->assertSame([['number' => 7, 'year' => '2026', 'date' => '2026-05-10']], (new SolicitudesCdpCertificado($con))->of(1));
        $this->assertRefused('El certificado 31 no se puede anular: lo usa la solicitud de CDP 7. Anúlela primero.', fn () => $this->recorder($con)->annul(1, $this->context()));
        $this->assertRefused('La fecha del certificado no puede ser posterior a la de la solicitud de CDP 7 (10/05/2026).', fn () => $this->recorder($con)->changeUnrequestedDate(1, '2026-05-11', $this->context()));

        $this->recorder($con)->changeUnrequestedDate(1, '2026-05-10', $this->context());
        $this->recorder($con)->annul(2, $this->context());
        $this->assertSame([['S', '2026-05-10'], ['N', '2026-05-01']], $con->query('SELECT estado, fecha FROM inve_certificado_paa ORDER BY id')->fetch_all());
    }

    private function assertRefused(string $message, \Closure $action): void
    {
        try {
            $action();
            $this->fail('No se rechazó.');
        } catch (InvalidPaa $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    private function recorder(mysqli $con): CertificadoPaaRecorder
    {
        return new CertificadoPaaRecorder($con, new PaaCatalog($con));
    }

    private function context(): AuditContext
    {
        return new AuditContext(5, 217, 1, '10.0.0.1', '2026-12-26 10:00:00');
    }
}
