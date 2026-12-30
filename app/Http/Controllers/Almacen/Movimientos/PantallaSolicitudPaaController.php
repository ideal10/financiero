<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\Identity;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Almacen\Adquisiciones\CamposPaa;
use Modules\Almacen\Adquisiciones\LineaPaa;
use Modules\Almacen\Adquisiciones\Paa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaRepository;
use Modules\Almacen\SolicitudPaa\SaldoPaaQuery;
use Modules\Almacen\SolicitudPaa\SolicitudPaa;
use Modules\Almacen\SolicitudPaa\SolicitudPaaPdf;
use Modules\Almacen\SolicitudPaa\SolicitudPaaRecorder;
use Modules\Almacen\SolicitudPaa\SolicitudPaaRepository;
use Modules\Almacen\SolicitudPaa\SolicitudPaaSearch;
use Modules\Almacen\SolicitudPaa\TipoSolicitudPaa;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;

/**
 * What the two screens of the procurement plan requests share: the
 * requester's (SolicitudPaaController) and the warehouse keeper's
 * (AprobarSolicitudPaaController). Each is a menu option of its own, whose
 * permissions its actions run under, and they show the same views.
 */
abstract class PantallaSolicitudPaaController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.$this->option());
        if (empty($_SESSION['cedulausu'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * The menu option, which is also the path of its search screen.
     */
    abstract protected function option(): string;

    /**
     * Whose requests are seen: the user's own, or null for everybody's.
     */
    abstract protected function requesterId(): ?int;

    /**
     * POST the filters (see SolicitudPaaSearch::fromInput()): one page.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = SolicitudPaaSearch::fromInput($_POST, $this->requesterId());
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'estados' => $this->repository()->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST id: the request, its entry, the balance without counting the
     * request itself, and what it certifies or changes.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $request = $this->requested();
        $entry = $request === null ? null : $this->entries()->find($request->planId);
        if ($request === null || $entry === null) {
            $this->respond(['status' => false, 'msg' => 'La solicitud no existe.']);
        }

        $this->respond([
            'status' => true,
            'solicitud' => $request->toArray(),
            'vecinos' => $this->repository()->neighbors($request, $this->requesterId()),
            ...$this->entryData($entry, $request->id),
            ...($request->type === TipoSolicitudPaa::Certificate
                ? $this->certificateData($request, $entry)
                : $this->modificationData($request, $entry)),
            ...($this->isEditable($request) ? $this->formOptions() : []),
        ]);
    }

    /**
     * POST vigencia and numero: the id that number has in that year, among
     * the requests the user sees.
     */
    public function getNumero(): void
    {
        $this->requirePermission('r', json: true);

        $id = $this->repository()->idOf($this->text('vigencia'), $this->text('numero'), $this->requesterId());
        $this->respond($id === null ? ['status' => false, 'msg' => "La solicitud {$this->text('numero')} no existe en la vigencia {$this->text('vigencia')}."] : ['status' => true, 'id' => $id]);
    }

    /**
     * POST id: the PDF of the request, to be signed by the employee who asks
     * and the warehouse keeper: who signs the certificates on the day it was
     * made.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $request = $this->requested();
        $entry = $request === null ? null : $this->entries()->find($request->planId);
        if ($request === null || $entry === null) {
            http_response_code(404);
            die();
        }
        $isCertificate = $request->type === TipoSolicitudPaa::Certificate;
        ['before' => $before, 'after' => $after] = $isCertificate
            ? ['before' => $request->entry ?? $entry, 'after' => $request->entry ?? $entry]
            : $this->repository()->modification($request, $entry);
        $pdf = new SolicitudPaaPdf(
            Issuer::current(Database::mysqli()),
            $request,
            $entry->number,
            (new CamposPaa($this->catalog()))->of($before),
            $isCertificate ? $this->catalog()->products($this->repository()->codes($request->id)) : [],
            $this->differences($before, $after),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) getRealIP(),
            'assets/img/anulado.png',
            $this->entries()->signatories(substr($request->createdAt, 0, 10)),
        );
        $pdf->render()->Output("solicitud_paa_{$request->number}_{$request->fiscalYear}.pdf", 'I');
        die();
    }

    /**
     * Whether this screen edits that request.
     */
    protected function isEditable(SolicitudPaa $request): bool
    {
        return false;
    }

    protected function requested(): ?SolicitudPaa
    {
        return $this->repository()->find((int) $this->text('id'), $this->requesterId());
    }

    /**
     * An entry with its codes and what it still has to certify.
     *
     * @return array{paa: array<string, mixed>, saldo: array<string, float>}
     */
    protected function entryData(Paa $entry, int $exceptRequest = 0): array
    {
        return [
            'paa' => [...$entry->toArray(), 'codes' => $this->catalog()->products($entry->codes)],
            'saldo' => (new SaldoPaaQuery(Database::mysqli()))->of($entry, $exceptRequest)->toArray(),
        ];
    }

    /**
     * @return array{modalidades: list<array<string, string>>, fuentes: list<array<string, string>>, estados: list<string>, empleados: list<array<string, int|string>>}
     */
    protected function formOptions(): array
    {
        return ['modalidades' => $this->catalog()->methods(), 'fuentes' => $this->catalog()->sources(), 'estados' => LineaPaa::FUTURE_STATUSES, 'empleados' => $this->staff()->employees()];
    }

    /**
     * What it certifies: its codes, the entry as it was when asked for, what
     * was modified since then, while that can still be answered, and the
     * certificate it got.
     *
     * @return array<string, mixed>
     */
    private function certificateData(SolicitudPaa $request, Paa $entry): array
    {
        $requested = $request->entry ?? $entry;
        $fields = (new CamposPaa($this->catalog()))->of($requested);

        return [
            'codigos' => $this->repository()->codes($request->id),
            'certificado' => $this->repository()->certificate($request),
            'paa_solicitado' => [...$requested->toArray(), 'method_name' => $fields['Modalidad'], 'source_name' => $fields['Fuente']],
            ...$this->differences($requested, $request->status->isOpen() ? $entry : $requested),
        ];
    }

    /**
     * The proposal, for the form, and what it changes, to read.
     *
     * @return array<string, mixed>
     */
    private function modificationData(SolicitudPaa $request, Paa $entry): array
    {
        ['before' => $before, 'after' => $after] = $this->repository()->modification($request, $entry);

        return ['propuesta' => [...$after->toArray(), 'codes' => $this->catalog()->products($after->codes)], ...$this->differences($before, $after)];
    }

    /**
     * @return array{cambios: list<array{label: string, before: string, after: string}>, codigos_agregados: list<array<string, string>>, codigos_quitados: list<array<string, string>>}
     */
    private function differences(Paa $before, Paa $after): array
    {
        $fields = new CamposPaa($this->catalog());
        $old = $fields->of($before);
        $new = $fields->of($after);

        return [
            'cambios' => array_values(array_filter(
                array_map(static fn (string $label): array => ['label' => $label, 'before' => $old[$label], 'after' => $new[$label]], array_keys($new)),
                static fn (array $field): bool => $field['before'] !== $field['after'],
            )),
            'codigos_agregados' => $this->catalog()->products(array_values(array_diff($after->codes, $before->codes))),
            'codigos_quitados' => $this->catalog()->products(array_values(array_diff($before->codes, $after->codes))),
        ];
    }

    /**
     * The search, whose filters start in the user's year.
     */
    protected function searchPage(string $title, Toolbar $toolbar): void
    {
        $current = (string) (getVigenciaUsuario((string) $_SESSION['cedulausu']) ?: $this->now()->format('Y'));
        $years = array_values(array_unique([...$this->repository()->fiscalYears(), ...$this->catalog()->fiscalYears(), $current]));
        rsort($years);
        $this->page($title, 'buscar.js', $toolbar, [
            'vigencia' => $current,
            'vigencias' => $years,
            'tipos' => array_map(static fn (TipoSolicitudPaa $type): array => ['code' => $type->value, 'label' => $type->label()], TipoSolicitudPaa::cases()),
        ]);
    }

    /**
     * @param  array<string, mixed>  $screen  what the script needs from the server
     */
    protected function page(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => 'Almacen/Movimientos/SolicitudPaa/'.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => ['ruta' => dirname($this->option()), 'es_revisor' => $this->requesterId() === null, ...$screen],
            'menu_option' => $this->option(),
        ], true);
    }

    protected function toolbar(): Toolbar
    {
        return new Toolbar(URL.'/'.dirname($this->option()).'/');
    }

    protected function catalog(): PaaCatalog
    {
        return new PaaCatalog(Database::mysqli());
    }

    /** The employees with an active position, who may make a request. */
    protected function staff(): RadicacionCatalog
    {
        return new RadicacionCatalog(Database::connection());
    }

    protected function entries(): PaaRepository
    {
        return new PaaRepository(Database::connection());
    }

    protected function repository(): SolicitudPaaRepository
    {
        return new SolicitudPaaRepository(Database::connection(), Identity::users());
    }

    protected function requests(): SolicitudPaaRecorder
    {
        return new SolicitudPaaRecorder(Database::mysqli(), $this->catalog());
    }

    protected function userId(): int
    {
        return (int) ($_SESSION['id'] ?? 0);
    }

    /**
     * Who acts, from where and when, under this screen's menu option.
     */
    protected function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditContext((int) ($option['modulo'] ?? 0), (int) ($option['id_opcion'] ?? 0), $this->userId(), (string) getRealIP(), $this->now()->format('Y-m-d H:i:s'));
    }

    protected function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    protected function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    protected function canWrite(): bool
    {
        return (bool) checkPermiso('w', $this->option());
    }

    protected function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->option())) {
            return;
        }

        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    protected function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die();
    }
}
