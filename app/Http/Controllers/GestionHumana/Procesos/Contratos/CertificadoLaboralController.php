<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Contratos;

use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosLaborales\ContratosLaboralesController;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\GestionHumana\Certificado\CertificadoLaboralPdf;
use Modules\GestionHumana\Certificado\CertificadoRepository;
use Modules\GestionHumana\Certificado\InvalidCertificado;
use Modules\GestionHumana\DocumentoFirmado;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;

/**
 * El certificado laboral de un contrato, desde su pestaña en Contratos laborales > Ver.
 * Ver uno pide permiso de consultar contratos; expedirlo, el de crear.
 * Guía: docs/es/gestion-humana/certificado-laboral.md.
 */
class CertificadoLaboralController extends Controller
{
    private const string OPCION = ContratosLaboralesController::OPCION;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPCION);
        if (!isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /** Lo que diría hoy, o por qué no se puede expedir, y los que ya tiene. */
    public function datos(string $contrato): void
    {
        $certificados = $this->certificados('r');
        $respuesta = [
            'normas' => (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::CertificadoLaboral),
            'expedidos' => $certificados->delContrato((int) $contrato),
            'puede_expedir' => (bool) checkPermiso('w', self::OPCION),
        ];
        try {
            $certificado = $certificados->preparar((int) $contrato, $this->hoy());
            $this->response($respuesta + [
                'status' => true,
                'con_salario' => $certificado->parrafos(),
                'sin_salario' => $certificado->con(false, '', '')->parrafos(),
                'funciones' => $certificados->funcionesDelCargo($certificado->cargoId),
            ]);
        } catch (InvalidCertificado $e) {
            $this->response($respuesta + ['status' => false, 'msg' => $e->getMessage()]);
        }
    }

    /** POST contrato, con_salario, dirigido_a y funciones. Los demás datos los pone el servidor. */
    public function expedir(): void
    {
        $certificados = $this->certificados('w');
        try {
            $certificado = $certificados->expedir($certificados->preparar((int) ($_POST['contrato'] ?? 0), $this->hoy())->con(
                ($_POST['con_salario'] ?? '') === '1',
                (string) ($_POST['dirigido_a'] ?? ''),
                (string) ($_POST['funciones'] ?? ''),
            ));
        } catch (InvalidCertificado $e) {
            $this->response(['status' => false, 'msg' => $e->getMessage()]);
        }
        insertAuditoria('hum_auditoria', 'hum_funciones_id', 9, 'Crear', (string) $certificado->numero, 'Certificado laboral', 'hum_funciones', json_decode($certificados->auditar($certificado)->toJson(), true));
        $this->response(['status' => true, 'numero' => $certificado->numero]);
    }

    /** El PDF, siempre de lo guardado al expedirlo. */
    public function pdf(string $numero): void
    {
        $certificado = checkPermiso('r', self::OPCION) ? (new CertificadoRepository(Database::connection()))->encontrar((int) $numero) : null;
        if ($certificado === null) {
            header('location: '.URL.'/gestion-humana/procesos/contratos/contratos-laborales/buscar');
            die();
        }
        date_default_timezone_set('America/Bogota');
        (new CertificadoLaboralPdf(
            Issuer::current(Database::mysqli()),
            $certificado,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::CertificadoLaboral, $certificado->numero, $certificado->fecha),
        ))->render()->Output('certificado_laboral_'.$certificado->numero.'.pdf', 'I');
        die();
    }

    private function certificados(string $permiso): CertificadoRepository
    {
        $certificados = new CertificadoRepository(Database::connection());
        if (!checkPermiso($permiso, self::OPCION)) {
            $this->response(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        if (!$certificados->actualizada()) {
            $this->response(['status' => false, 'msg' => 'Hay una actualización pendiente. Cierre la sesión y vuelva a entrar para terminarla.']);
        }

        return $certificados;
    }

    private function hoy(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
    }
}
