<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\Certificado;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\CertificadoPdf;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\CertificadoRepository;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\InvalidCertificado;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\OrigenCertificado;

/**
 * The certificate of income and withholdings (DIAN form 220), from a saved run
 * of the 2276 or of the 1001. Replaces cont-certificadoIngresosRet220*.php and
 * contabilidad_vue/certificado_220*. See
 * docs/es/contabilidad/exogena-tesoreria.md.
 */
class CertificadoExogenaController extends Controller
{
    use PantallaExogenaTesoreria;

    public function index(string $certificado): void
    {
        $this->requirePermission('r');

        $origin = OrigenCertificado::from($certificado);
        $url = URL.self::BASE_URL.'/'.$origin->value;
        $this->render('certificado', 'Certificado 220 (exógena '.$origin->formato().')', 'Reporte', 1, [
            'js' => 'Informes/Contabilidad/exogena_tesoreria_certificado.js',
            'certificado' => $origin->value,
            'formato' => $origin->formato(),
            'exogenas' => $this->repository()->exogenas($origin),
            'hoy' => self::now()->format('Y-m-d'),
            'botones' => [
                'nuevo' => ['mostrar' => true, 'url' => $url],
                'duplicar_ventana' => ['mostrar' => true, 'url' => $url],
                'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
                'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'/documento-origen'],
            ],
        ]);
    }

    /**
     * POST exogena.
     */
    public function terceros(string $certificado): void
    {
        $this->requirePermission('r', json: true);

        $this->save(fn (): array => ['terceros' => $this->certificate()->terceros(OrigenCertificado::from($certificado), self::text('exogena'))]);
    }

    /**
     * POST exogena, documento.
     */
    public function datos(string $certificado): void
    {
        $this->requirePermission('r', json: true);

        $this->save(fn (): array => ['certificado' => $this->certificate()->of(OrigenCertificado::from($certificado), self::text('exogena'), self::text('documento'))]);
    }

    /**
     * POST exogena, documento.
     */
    public function pdf(string $certificado): void
    {
        $this->requirePermission('r');

        try {
            $data = $this->certificate()->of(OrigenCertificado::from($certificado), self::text('exogena'), self::text('documento'));
        } catch (InvalidCertificado $e) {
            http_response_code(422);
            header('Content-Type: text/plain; charset=utf-8');
            echo $e->getMessage();
            die();
        }

        CertificadoPdf::build($data, self::now()->format('Y-m-d'), dirname(__DIR__, 5).'/imagenes/logo-dian-220.png')
            ->Output(CertificadoPdf::fileName($data['vigencia']), 'I');
        die();
    }

    private function certificate(): Certificado
    {
        return new Certificado($this->repository());
    }

    private function repository(): CertificadoRepository
    {
        return new CertificadoRepository(Database::connection());
    }
}
