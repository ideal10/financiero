<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\RevisionRecaudo\EstadoRevision;
use Modules\Presupuesto\RevisionRecaudo\FiltrosRevision;
use Modules\Presupuesto\RevisionRecaudo\InvalidRevisionRecaudo;
use Modules\Presupuesto\RevisionRecaudo\OrigenRecaudo;
use Modules\Presupuesto\RevisionRecaudo\RecaudoRevisado;
use Modules\Presupuesto\RevisionRecaudo\RevisionRecaudo;
use Modules\Presupuesto\RevisionRecaudo\RevisionRecaudoQuery;
use Modules\Presupuesto\RevisionRecaudo\RevisionRecaudoSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Herramientas > Revisión recaudo vs presupuesto. Solo lee. La
 * lógica está en Modules\Presupuesto\RevisionRecaudo (ver
 * docs/es/presupuesto/revision-recaudo-presupuesto.md).
 */
final class RevisionRecaudoController extends Controller
{
    private const string OPCION = 'presupuesto/herramientas/revision-recaudo/ver';

    private const string BASE_URL = '/presupuesto/herramientas/revision-recaudo/';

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

    public function ver(): void
    {
        $this->exigir();
        $opciones = static fn (array $nombres): array => array_map(static fn (int|string $valor): array => ['value' => (string) $valor, 'label' => $nombres[$valor]], array_keys($nombres));
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => RevisionRecaudo::TITULO,
            'js' => 'Presupuesto/Herramientas/revision_recaudo.js',
            'acciones' => (new Toolbar(URL.self::BASE_URL))->windows(URL.'/principal/modulo/presupuesto')->action('excel')->toArray(),
            'pantalla' => [
                'hoy' => $this->ahora('Y-m-d'),
                'origenes' => $opciones(OrigenRecaudo::nombres()),
                'estados' => $opciones([FiltrosRevision::POR_REVISAR => 'Lo que hay que revisar', FiltrosRevision::TODOS => 'Todos']
                    + array_column(array_map(static fn (EstadoRevision $estado): array => [$estado->value, $estado->etiqueta()], EstadoRevision::cases()), 1, 0)),
            ],
        ], true);
    }

    /** POST los filtros (FiltrosRevision::desde()): los documentos, el resumen por origen y los totales. */
    public function getReporte(): void
    {
        $this->exigir(json: true);
        try {
            $revision = $this->revision();
            $this->responder([
                'status' => true,
                'filas' => array_map(static fn (RecaudoRevisado $fila): array => $fila->toArray(), $revision->filas),
                'total_filas' => $revision->total($revision->filas),
                'resumen' => $revision->resumen(),
                'total' => $revision->total(),
                'no_leidos' => $revision->noLeidos,
            ]);
        } catch (InvalidRevisionRecaudo $error) {
            $this->responder(['status' => false, 'msg' => $error->getMessage()]);
        } catch (Throwable $error) {
            error_log(RevisionRecaudo::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->responder(['status' => false, 'msg' => 'No se pudo hacer la revisión, inténtelo de nuevo.']);
        }
    }

    /** POST los mismos filtros. */
    public function excel(): void
    {
        $this->exigir();
        try {
            $revision = $this->revision();
        } catch (InvalidRevisionRecaudo $error) {
            http_response_code(422);
            header('Content-Type: text/html; charset=utf-8');
            die(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        $libro = (new RevisionRecaudoSpreadsheet(Issuer::current(Database::mysqli()), $revision, $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$revision->nombreArchivo().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    private function revision(): RevisionRecaudo
    {
        return (new RevisionRecaudoQuery(Database::connection()))->revision(FiltrosRevision::desde($_POST));
    }

    private function ahora(string $formato): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($formato);
    }

    private function exigir(bool $json = false): void
    {
        if (checkPermiso('r', self::OPCION)) {
            return;
        }
        if ($json) {
            $this->responder(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $respuesta
     */
    private function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        die();
    }
}
