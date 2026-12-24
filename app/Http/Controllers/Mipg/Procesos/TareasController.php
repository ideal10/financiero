<?php

namespace App\Http\Controllers\Mipg\Procesos;

use App\Database;
use App\Http\Controllers\Parametrizacion\Mipg\PantallaMipgController;
use App\Identity\Identity;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Mipg\AtencionCiudadano\ArchivosRadicacion;
use Modules\Mipg\AtencionCiudadano\InvalidRadicacion;
use Modules\Mipg\AtencionCiudadano\PlazoRespuesta;
use Modules\Mipg\AtencionCiudadano\Radicacion;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\AtencionCiudadano\RadicacionRepository;
use Modules\Mipg\Tareas\AccionTarea;
use Modules\Mipg\Tareas\EstadoTarea;
use Modules\Mipg\Tareas\InvalidTarea;
use Modules\Mipg\Tareas\NuevaTarea;
use Modules\Mipg\Tareas\RespuestaTarea;
use Modules\Mipg\Tareas\TareaListado;
use Modules\Mipg\Tareas\TareaRecorder;
use Modules\Mipg\Tareas\TareaRepository;
use Modules\Mipg\Tareas\TareaSearch;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Herramientas MIPG > Procesos > Tareas: the inbox of each employee, where a
 * task is read and answered without leaving it, the internal tasks they
 * assigned, and crear. Replaces plan-actareasbusca.php,
 * plan-actareasmirar.php, plan-actareasresponder.php, plan-tareaasignar.php,
 * plan-tareabuscar.php and plan-tareamirar.php, which were deleted. The
 * logic lives in Modules\Mipg\Tareas.
 *
 * With the permission to open it (r) everybody answers what was assigned to
 * them or to the position they hold; assigning and annulling ask for w.
 */
class TareasController extends PantallaMipgController
{
    protected const string OPTION = 'mipg/procesos/tareas/buscar';

    protected const string LEGACY_OPTION = 'plan-actareasbusca';

    protected const string MODULE_URL = '/principal/modulo/herramientas-mipg';

    private const string SEARCH_URL = '/mipg/procesos/tareas/buscar';

    private const string CREATE_URL = '/mipg/procesos/tareas/crear';

    /**
     * ?tarea=<planacresponsables.codigo> opens that task of the user;
     * ?asignada=<number>, one they assigned.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'atras' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
        ];
        $this->render('buscar', 'Bandeja', 3, $data);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $this->render('crear', 'Nueva tarea', 1, $data);
    }

    /**
     * POST the filters (see TareaSearch::fromInput()): the tasks of the view
     * and how many wait in each one.
     */
    public function getListado(): void
    {
        $this->requirePermission('r', json: true);

        $search = TareaSearch::fromInput($_POST);
        $result = $this->repository()->search($this->userDocument(), $search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $search->finished ? max(1, (int) ceil($result['total'] / TareaSearch::PER_PAGE)) : 1,
            'grupos' => EstadoTarea::GROUPS,
            'pendientes' => [
                TareaSearch::MINE => $this->repository()->pendingCount($this->userDocument()),
                TareaSearch::ASSIGNED => $this->repository()->search($this->userDocument(), new TareaSearch(TareaSearch::ASSIGNED))['total'],
            ],
        ]);
    }

    /**
     * POST vista and codigo: a task of the user, or with vista=asignadas one
     * they assigned, by its number.
     */
    public function getDetalle(): void
    {
        $this->requirePermission('r', json: true);

        $code = (int) $this->text('codigo');
        $isAssigned = $this->text('vista') === TareaSearch::ASSIGNED;
        $task = $isAssigned ? $this->repository()->findAssigned($this->userDocument(), $code) : $this->repository()->find($this->userDocument(), $code);
        if ($task === null) {
            $this->respond(['status' => false, 'msg' => TareaRecorder::NOT_YOURS]);
        }

        /** @var Radicacion $filing */
        $filing = $task['filing'];
        /** @var EstadoTarea $status */
        $status = $task['status'];
        $isExternal = $task['kind'] === RadicacionRepository::FILING;
        $files = $this->files($task['kind']);
        $withLinks = fn (array $row): array => [...$row, 'files' => array_map(fn (string $name): array => ['name' => $name, 'url' => $files->answerUrl($row['id'], $name)], $row['files'])];
        $own = $task['own'] ?? null;
        $this->respond([
            'status' => true,
            'tarea' => [
                'code' => $code,
                'number' => $filing->number,
                'external' => $isExternal,
                'type' => $filing->type['name'],
                'description' => $filing->description,
                'date' => $filing->date,
                'filed_by' => $filing->filedBy,
                'due_label' => $status->dueLabel,
                'limit' => $filing->limit === PlazoRespuesta::NO_LIMIT ? '' : $filing->limit,
                'group' => $status->group,
                'expects' => $isAssigned ? '' : $status->expects,
                'status_label' => $task['status_label'] ?? $status->label,
                'light' => $status->light,
                'progress' => $task['progress'] ?? '',
                'holder' => $own === null || $own['document'] === $this->userDocument() ? '' : ($own['name'] ?: $own['document']),
                'position' => $own['position_name'] ?? '',
                'assigned_by' => $own['assigned_by'] ?? '',
                'assigned_date' => trim(($own['assigned_date'] ?? '').' '.($own['assigned_time'] ?? '')),
                'message' => $own['query'] ?? '',
                'activity' => $own['process'] ?? '',
                'sender' => $isExternal ? [
                    'name' => $filing->name, 'document' => $filing->document, 'address' => $filing->address, 'email' => $filing->email,
                    'phone' => $filing->phone, 'mobile' => $filing->mobile, 'answer' => $filing->answerLabel(),
                ] : null,
                'files' => array_map(fn (array $file): array => ['name' => $file['name'], 'url' => $files->attachmentUrl($filing->number, $file['name'])], $filing->files),
                'history' => array_map($withLinks, $task['history']),
                'actions' => $isAssigned ? [] : array_map(fn (AccionTarea $action): string => $action->value, $status->actions),
                'can_annul' => $isAssigned && $filing->status->annullable && $this->can('w'),
            ],
        ]);
    }

    /**
     * The employees a task can be sent to: everybody but the user.
     */
    public function getFuncionarios(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => array_values(array_filter($this->employees(), fn (array $employee): bool => $employee['document'] !== $this->userDocument()))]);
    }

    /**
     * What the form of a new task needs. Each type brings the deadline it
     * suggests, counted from today.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $today = $this->now()->format('Y-m-d');
        $limit = function (array $type) use ($today): string {
            $date = PlazoRespuesta::limit($today, $type['days'], $type['day_type']);

            return $date === PlazoRespuesta::NO_LIMIT ? '' : $date;
        };
        $this->respond([
            'status' => true,
            'fecha' => $today,
            'tipos' => array_map(fn (array $type): array => [...$type, 'limit' => $limit($type)], $this->catalog()->types(use: 'TA')),
            'funcionarios' => $this->employees(),
        ]);
    }

    /**
     * POST codigo: the user opened a task that only had to be read.
     */
    public function leer(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['codigo' => 'required|integer|min:1']);

        $this->write(fn () => $this->recorder()->markRead((int) $input['codigo'], $this->userDocument(), $this->now()->format('Y-m-d H:i:s'), $this->audit()), 'Leída.');
    }

    /**
     * POST codigo, the answer (see RespuestaTarea::fromInput()) and
     * archivos[].
     */
    public function responder(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['codigo' => 'required|integer|min:1', 'accion' => 'required|string']);

        $this->write(function () use ($input): void {
            $this->recorder()->respond(
                (int) $input['codigo'],
                RespuestaTarea::fromInput($_POST),
                ArchivosRadicacion::fromUpload($_FILES['archivos'] ?? null),
                $this->userDocument(),
                $this->now()->format('Y-m-d H:i:s'),
                $this->audit(),
            );
        }, match (AccionTarea::tryFrom($input['accion'])) {
            AccionTarea::Consult => 'Consulta enviada. La tarea sigue pendiente para usted.',
            AccionTarea::Redirect => 'Tarea redirigida.',
            AccionTarea::Share => 'Tarea compartida.',
            default => 'Respuesta guardada.',
        });
    }

    /**
     * POST the form (see NuevaTarea::fromInput()) and archivos[].
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $number = 0;
        $this->write(function () use (&$number): void {
            $number = $this->recorder()->create(
                NuevaTarea::fromInput($_POST),
                ArchivosRadicacion::fromUpload($_FILES['archivos'] ?? null),
                $this->userDocument(),
                $this->now()->format('Y-m-d H:i:s'),
                $this->audit(),
            );
        }, function () use (&$number): array {
            return ['msg' => "Asignada la tarea {$number}.", 'numero' => $number];
        });
    }

    /**
     * POST numero: annuls an internal task the user assigned.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['numero' => 'required|integer|min:1']);

        $this->write(fn () => $this->recorder()->annul((int) $input['numero'], $this->userDocument(), $this->audit()), "Anulada la tarea {$input['numero']}.");
    }

    /**
     * POST the filters: every task of the view, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $spreadsheet = $this->listing()->spreadsheet();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.TareaListado::EXCEL_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST the filters: every task of the view, as a PDF.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $this->listing()->pdf((string) ($_SESSION['nickusu'] ?? ''), (string) getRealIP())->Output(TareaListado::PDF_NAME, 'I');
        die();
    }

    /**
     * @param  callable(): mixed  $save
     * @param  string|callable(): array<string, mixed>  $answer  the message, or what is answered besides the status
     */
    private function write(callable $save, string|callable $answer): never
    {
        try {
            $save();
        } catch (InvalidTarea|InvalidRadicacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, ...(is_string($answer) ? ['msg' => $answer] : $answer())]);
    }

    private function listing(): TareaListado
    {
        $search = TareaSearch::fromInput($_POST)->all();

        return new TareaListado(
            Issuer::current(Database::mysqli()),
            $search->labels(),
            $this->repository()->search($this->userDocument(), $search)['rows'],
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
    }

    /**
     * @return list<array{document: string, name: string, position: int, position_name: string, user_active: bool}>
     */
    private function employees(): array
    {
        $employees = $this->catalog()->employees();
        $users = Identity::users()->manyByDocuments(array_column($employees, 'document'));

        return array_map(fn (array $employee): array => [...$employee, 'user_active' => ($users[$employee['document']] ?? null)?->active ?? false], $employees);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Tareas';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = 'Mipg/Procesos/tareas.js';
        $this->view->getView($this, 'Mipg/Procesos/Tareas/'.$view, $data, true);
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function catalog(): RadicacionCatalog
    {
        return new RadicacionCatalog(Database::connection());
    }

    private function files(string $kind): ArchivosRadicacion
    {
        return new ArchivosRadicacion(Storage::uploads(), $kind);
    }

    private function recorder(): TareaRecorder
    {
        return new TareaRecorder(Database::mysqli(), $this->catalog(), $this->files(...));
    }

    private function repository(): TareaRepository
    {
        return new TareaRepository(Database::connection(), $this->now()->format('Y-m-d'));
    }
}
