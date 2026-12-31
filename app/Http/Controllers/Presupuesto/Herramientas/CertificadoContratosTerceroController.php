<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\ReadsCdpAudit;
use App\Identity\Identity;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\TerceroSearch;
use Modules\Contratacion\CertificadoContratos\CertificadoContratos;
use Modules\Contratacion\CertificadoContratos\CertificadoContratosPdf;
use Modules\Contratacion\CertificadoContratos\CertificadoContratosQuery;
use Modules\Contratacion\CertificadoContratos\FiltrosCertificado;
use Modules\Contratacion\CertificadoContratos\FuncionesContrato;
use Modules\Contratacion\CertificadoContratos\InvalidCertificadoContratos;
use Modules\Contratacion\DocumentoFirmado;
use Throwable;

/**
 * Presupuesto > Herramientas > Certificados de contratos por tercero. La lógica
 * está en Modules\Contratacion\CertificadoContratos (ver
 * docs/es/presupuesto/certificado-contratos-tercero.md).
 */
final class CertificadoContratosTerceroController extends Controller
{
    use ReadsCdpAudit;

    private const string OPCION = 'presupuesto/herramientas/certificado-contratos-tercero/buscar';

    private const string BASE_URL = '/presupuesto/herramientas/certificado-contratos-tercero/';

    /** El módulo de Presupuesto en `configbasica_modulos`, con su correo. */
    private const int PRESUPUESTO = 11;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPCION);
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /** Con los filtros en la URL, la pantalla se genera de una vez. */
    public function buscar(): void
    {
        $this->exigir();
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => CertificadoContratos::TITULO,
            'js' => 'Presupuesto/Herramientas/certificado_contratos_tercero.js',
            'acciones' => (new Toolbar(URL.self::BASE_URL))->windows(URL.'/principal/modulo/presupuesto')->action('pdf')->toArray(),
            'pantalla' => ['hoy' => $this->hoy(), 'maximo_funciones' => FuncionesContrato::MAXIMO, 'puede_escribir' => (bool) checkPermiso('w', self::OPCION)],
        ], true);
    }

    /** POST los filtros (FiltrosCertificado::desde()): los contratos y quién firma, o null. */
    public function getReporte(): void
    {
        $this->exigir(json: true);
        try {
            $certificado = $this->certificado();
            $firmante = $this->firmante($certificado->filtros->fechaExpedicion);
            $this->responder(['status' => true, ...$certificado->toArray(), 'firmante' => $firmante === null ? null : ['nombre' => $firmante->name, 'cargo' => $firmante->position]]);
        } catch (InvalidCertificadoContratos $error) {
            $this->responder(['status' => false, 'msg' => $error->getMessage()]);
        } catch (Throwable $error) {
            error_log(CertificadoContratos::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->responder(['status' => false, 'msg' => 'No se pudieron leer los contratos, inténtelo de nuevo.']);
        }
    }

    /** POST buscar: los terceros, también los inactivos, cuyo documento o nombre lo tiene. */
    public function getTerceros(): void
    {
        $this->exigir(json: true);
        $buscar = $_POST['buscar'] ?? '';
        $this->responder(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search(is_string($buscar) ? $buscar : '', onlyActive: false)]);
    }

    /** POST contrato (su id) y funciones, una por renglón: las que quedaron guardadas. Pide el permiso de crear. */
    public function guardarFunciones(): void
    {
        $this->exigir(json: true, permiso: 'w');
        try {
            $funciones = (new FuncionesContrato(Database::connection()))->guardar((int) ($_POST['contrato'] ?? 0), is_string($_POST['funciones'] ?? null) ? $_POST['funciones'] : '', $this->auditFor(self::OPCION));
            $this->responder(['status' => true, 'funciones' => $funciones]);
        } catch (InvalidCertificadoContratos $error) {
            $this->responder(['status' => false, 'msg' => $error->getMessage()]);
        } catch (Throwable $error) {
            error_log(CertificadoContratos::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->responder(['status' => false, 'msg' => 'No se pudieron guardar las funciones, inténtelo de nuevo.']);
        }
    }

    /**
     * POST los filtros, con_funciones (1 para incluirlas) y, si nadie firma en "Firmas pdf" ese día, firma_nombre y
     * firma_cargo.
     */
    public function pdf(): void
    {
        $this->exigir();
        try {
            $certificado = $this->certificado();
        } catch (InvalidCertificadoContratos $error) {
            $this->rechazar($error->getMessage());
        }
        if ($certificado->contratos === []) {
            $this->rechazar('El tercero no tiene contratos aprobados que certificar en ese periodo.');
        }

        date_default_timezone_set('America/Bogota');
        (new CertificadoContratosPdf(
            Issuer::current(Database::mysqli())->withEmail((string) (getEntidadModulo(self::PRESUPUESTO)['correo'] ?? '')),
            $certificado,
            $this->firmante($certificado->filtros->fechaExpedicion) ?? self::firmanteEscrito(),
            $this->query()->departamento(),
            trim(Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))->displayName ?? (string) ($_SESSION['nickusu'] ?? '')),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ($_POST['con_funciones'] ?? '') === '1',
        ))->render()->Output($certificado->nombreArchivo(), 'I');
        die();
    }

    private function certificado(): CertificadoContratos
    {
        return $this->query()->certificado(FiltrosCertificado::desde($_POST, $this->hoy()));
    }

    private function query(): CertificadoContratosQuery
    {
        return new CertificadoContratosQuery(Database::connection());
    }

    /** Firma uno solo: el primero en el orden de "Firmas pdf". */
    private function firmante(string $fecha): ?Signatory
    {
        return (new DocumentSigners(Database::connection()))->onDate(DocumentoFirmado::CertificadoContratos, $fecha, Identity::users())[0] ?? null;
    }

    private static function firmanteEscrito(): ?Signatory
    {
        [$nombre, $cargo] = array_map(static fn (string $campo): string => is_string($_POST[$campo] ?? null) ? mb_substr(trim($_POST[$campo]), 0, 200) : '', ['firma_nombre', 'firma_cargo']);

        return $nombre === '' && $cargo === '' ? null : new Signatory($nombre, $cargo);
    }

    private function hoy(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
    }

    private function exigir(bool $json = false, string $permiso = 'r'): void
    {
        if (checkPermiso($permiso, self::OPCION)) {
            return;
        }
        if ($json) {
            $this->responder(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    private function rechazar(string $mensaje): never
    {
        http_response_code(422);
        header('Content-Type: text/html; charset=utf-8');
        die(htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'));
    }

    /**
     * @param  array<string, mixed>  $respuesta
     */
    private function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        die();
    }
}
