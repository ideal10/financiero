<?php

namespace App\Http\Controllers\Mipg\Procesos;

use AMS\MenuModule;
use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Middleware\MenuOption;
use App\Identity\Identity;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\Tareas\TareaRepository;
use Modules\Mipg\Agenda\AgendaCatalog;
use Modules\Mipg\Agenda\AgendaFormat;
use Modules\Mipg\Agenda\AgendaTime;
use Modules\Mipg\Agenda\Aviso;
use Modules\Mipg\Agenda\AvisoRecorder;
use Modules\Mipg\Agenda\Evento;
use Modules\Mipg\Agenda\EventoCalendario;
use Modules\Mipg\Agenda\EventoInput;
use Modules\Mipg\Agenda\EventoPresentacion;
use Modules\Mipg\Agenda\EventoRecorder;
use Modules\Mipg\Agenda\EventoRepository;
use Modules\Mipg\Agenda\EventoSearch;
use Modules\Mipg\Agenda\InvalidAgendaInput;
use Modules\Mipg\Agenda\Recordatorio;
use Modules\Mipg\Agenda\RecordatorioInput;
use Modules\Mipg\Agenda\RecordatorioRecorder;
use Modules\Mipg\Agenda\RecordatorioRepository;
use Modules\Mipg\Agenda\Repeticion;
use Modules\Mipg\Agenda\ValorDominio;
use Modules\Mipg\Agenda\VistaAgenda;
use Throwable;

/**
 * Herramientas MIPG › Procesos › Agenda (/mipg/procesos/agenda): the agenda of
 * the logged-in user, also opened from the home page and the Agenda button of
 * the legacy screens. Everybody has one, so it asks for no menu permission,
 * which only decides who sees the option; every query is limited to the
 * user's document. Replaces the plan-agenda*.php, plan-alertas*.php and
 * alertas.php pages. The logic lives in Modules\Mipg\Agenda.
 */
class AgendaController extends Controller
{
    private const string PAGE = '/mipg/procesos/agenda';

    private const string MODULE_URL = '/principal/modulo/herramientas-mipg';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (! isset($_SESSION['login'])) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                http_response_code(401);
                $this->respond(['status' => false, 'msg' => MenuOption::SESSION_ENDED]);
            }
            header('location: '.URL);
            die();
        }
    }

    /**
     * ?fecha=Y-m-d opens that day; ?evento=<id> and ?recordatorio=<codigo>
     * open one of them.
     */
    public function index(): void
    {
        $menu = $this->hasModuleMenu();
        $back = URL.($menu ? self::MODULE_URL : '/principal/inicio');
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'evento' => '@click', 'funcion' => 'nuevoEvento()'],
            'ventana' => ['mostrar' => true, 'url' => $back],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::PAGE],
            'atras' => ['mostrar' => true, 'url' => $back],
        ];
        if (! $menu) {
            // With the menu, the top bar names the module instead.
            $data['titulo'] = 'Agenda';
        }
        $data['titulo_pagina'] = 'Agenda';
        $data['tipo_pagina'] = 3;
        $data['menu'] = $menu;
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = 'Mipg/Procesos/agenda.js';
        $this->view->getView($this, 'Mipg/Procesos/Agenda/calendario', $data, true);
    }

    /**
     * Whether the user has options of Herramientas MIPG, whose menu goes
     * beside the page, even if the agenda is not one of them. The last module
     * visited is not taken into account: it would show another one's menu.
     */
    private function hasModuleMenu(): bool
    {
        return MenuModule::resolve(
            $_SESSION['navegacion'] ?? [],
            $_SESSION['opciones_permisos'] ?? [],
            $_SESSION['url_permisos'] ?? [],
            null,
            '',
            URL.self::PAGE,
        )['module'] !== null;
    }

    /**
     * The old addresses: principal/agenda, in saved links and open pages, and
     * plan-agenda.php and plan-agendabusca.php, which the legacy screens
     * still open.
     */
    public function redirigir(): RedirectResponse
    {
        $query = array_filter([
            'fecha' => AgendaTime::date($_GET['fecha'] ?? $_GET['fechamen'] ?? null),
            'evento' => (int) $this->queryText('evento'),
            'recordatorio' => $this->queryText('recordatorio'),
            'nuevo' => (int) $this->queryText('nuevo'),
        ]);

        return new RedirectResponse(URL.self::PAGE.($query === [] ? '' : '?'.http_build_query($query)));
    }

    private function queryText(string $name): string
    {
        return is_scalar($_GET[$name] ?? null) ? (string) $_GET[$name] : '';
    }

    /**
     * What the forms and filters choose from.
     */
    public function getOpciones(): void
    {
        $this->respond([
            'status' => true,
            'types' => self::choices($this->catalog()->eventTypes()),
            'priorities' => self::choices($this->catalog()->priorities()),
            'notices' => array_map(fn (int $minutes, string $label): array => ['code' => (string) $minutes, 'label' => $label], array_keys(AgendaTime::noticeTimes()), AgendaTime::noticeTimes()),
            'frequencies' => AgendaTime::reminderFrequencies(),
            'repeats' => array_map(fn (string $code, string $label): array => ['code' => $code, 'label' => $label], array_keys(Repeticion::labels()), Repeticion::labels()),
            'hours' => array_map(fn (int $hour): array => ['code' => $hour, 'label' => AgendaFormat::twelveHour(sprintf('%02d:00', $hour))], range(Recordatorio::FIRST_HOUR, Recordatorio::LAST_HOUR)),
        ]);
    }

    /**
     * POST view (mes, semana or dia) and date: the calendar, and the panel
     * beside it for that date.
     */
    public function getPeriodo(): void
    {
        $now = $this->now();
        $view = VistaAgenda::tryFrom($this->text('view')) ?? VistaAgenda::Month;
        $selected = new DateTimeImmutable(AgendaTime::date($this->text('date')) ?? $now->format('Y-m-d'));
        [$from, $to] = array_map(fn (DateTimeImmutable $day): string => $day->format('Y-m-d'), $view->range($selected));
        $user = $this->userDocument();

        $this->respond([
            'status' => true,
            'title' => AgendaFormat::periodTitle($view, $selected),
            'date' => $selected->format('Y-m-d'),
            'previous' => $view->move($selected, -1),
            'next' => $view->move($selected, 1),
            'today' => $now->format('Y-m-d'),
            'from' => $from,
            'to' => $to,
            ...$this->presentation()->days(
                $view,
                $selected,
                $this->events()->between($user, $from, $to),
                (new TareaRepository(Database::connection(), $now->format('Y-m-d')))->deadlines($user, $from, $to),
            ),
            ...$this->panel($selected->format('Y-m-d')),
        ]);
    }

    /**
     * POST the filters (see EventoSearch::fromInput()): a page of the list.
     */
    public function getListado(): void
    {
        $this->answer(function (): array {
            $search = EventoSearch::fromInput($_POST);
            $result = $this->events()->search($this->userDocument(), $search, $this->now());

            return [
                'rows' => array_map($this->presentation()->row(...), $result['rows']),
                'total' => $result['total'],
                'pages' => max(1, (int) ceil($result['total'] / EventoSearch::PER_PAGE)),
                ...$this->panel($this->now()->format('Y-m-d')),
            ];
        });
    }

    /**
     * POST id: an event with its guests and its links to other calendars.
     */
    public function getEvento(): void
    {
        $this->answer(function (): array {
            $event = $this->events()->find($this->userDocument(), (int) $this->text('id')) ?? throw new InvalidAgendaInput(EventoRecorder::NOT_YOURS);

            return ['event' => [
                ...$this->presentation()->row($event),
                'long_date' => AgendaFormat::longDate($event->date),
                'owner' => $event->isOwn() ? '' : ($this->events()->names([$event->owner])[$event->owner] ?? $event->owner),
                'guests' => array_map(fn (array $guest): array => ['document' => $guest['document'], 'name' => $guest['name'], 'answer' => $guest['answer']->value, 'answer_label' => $guest['answer']->label()], $this->events()->guests($event->id)),
                'google_url' => EventoCalendario::googleUrl($event),
                'outlook_url' => EventoCalendario::outlookUrl($event),
                'file_url' => URL.self::PAGE.'/calendario?evento='.$event->id,
            ]];
        });
    }

    /**
     * The employees who can be invited: those with an active user.
     */
    public function getFuncionarios(): void
    {
        $this->respond(['status' => true, 'data' => $this->employees()]);
    }

    /**
     * POST the form (see EventoInput::parse()); with id it changes that
     * event, and with scope=siguientes the later ones of its series too.
     */
    public function guardar(): void
    {
        $this->answer(function (): array {
            $user = $this->userDocument();
            $id = (int) $this->text('id');
            $current = $id === 0 ? null : $this->events()->find($user, $id);
            $types = array_filter($this->catalog()->eventTypes(), fn (ValorDominio $type, int|string $code): bool => $type->active || (string) $code === $current?->typeCode, ARRAY_FILTER_USE_BOTH);
            $input = EventoInput::parse($_POST, $types, $this->catalog()->priorities());
            $known = [...array_column($this->employees(), 'document'), ...($current === null ? [] : array_column($this->events()->guests($id), 'document'))];
            if (array_diff($input->guests, $known) !== []) {
                throw new InvalidAgendaInput('Solo puede invitar a otros funcionarios con usuario activo.');
            }

            if ($id === 0) {
                $id = $this->recorder()->create($user, $input, $this->audit());

                return ['msg' => count($input->dates) > 1 ? 'Guardados '.count($input->dates).' eventos.' : 'Evento guardado.', 'id' => $id];
            }
            $this->recorder()->update($user, $id, $input, $this->isFollowing(), $this->audit());

            return ['msg' => 'Evento modificado.', 'id' => $id];
        });
    }

    /**
     * POST id and done (1 or 0).
     */
    public function cumplir(): void
    {
        $this->answer(function (): array {
            $done = $this->text('done') === '1';
            $this->recorder()->setDone($this->userDocument(), (int) $this->text('id'), $done, $this->audit());

            return ['msg' => $done ? 'Evento cumplido.' : 'El evento está pendiente otra vez.'];
        });
    }

    /**
     * POST id, date and start_time.
     */
    public function aplazar(): void
    {
        $this->answer(function (): array {
            $date = AgendaTime::date($this->text('date'));
            $time = AgendaTime::time($this->text('start_time'));
            if ($date === null || $time === null) {
                throw new InvalidAgendaInput('Escriba la nueva fecha y hora.');
            }
            $this->recorder()->postpone($this->userDocument(), (int) $this->text('id'), $date, $time, $this->now(), $this->audit());

            return ['msg' => 'Evento aplazado para el '.AgendaFormat::shortDate($date).' a las '.AgendaFormat::twelveHour($time).'.'];
        });
    }

    /**
     * POST id and scope.
     */
    public function eliminar(): void
    {
        $this->answer(function (): array {
            $this->recorder()->delete($this->userDocument(), (int) $this->text('id'), $this->isFollowing(), $this->audit());

            return ['msg' => 'Evento eliminado.'];
        });
    }

    /**
     * POST id, accepts (1 or 0) and scope: the answer to an invitation.
     */
    public function invitacion(): void
    {
        $this->answer(function (): array {
            $accepts = $this->text('accepts') === '1';
            $this->recorder()->answer($this->userDocument(), (int) $this->text('id'), $accepts, $this->isFollowing(), $this->now(), $this->audit());

            return ['msg' => $accepts ? 'Invitación aceptada.' : 'Invitación rechazada. El evento salió de su agenda.'];
        });
    }

    public function getRecordatorios(): void
    {
        $this->respond(['status' => true, 'data' => array_map($this->reminderRow(...), $this->reminders()->all($this->userDocument()))]);
    }

    /**
     * POST the form (see RecordatorioInput::parse()); with id it changes that
     * reminder.
     */
    public function guardarRecordatorio(): void
    {
        $this->answer(function (): array {
            $input = RecordatorioInput::parse($_POST);
            $id = $this->text('id');
            if ($id === '') {
                $this->reminderRecorder()->create($this->userDocument(), $input, $this->audit());
            } else {
                $this->reminderRecorder()->update($this->userDocument(), $id, $input, $this->audit());
            }

            return ['msg' => $id === '' ? 'Recordatorio guardado.' : 'Recordatorio modificado.'];
        });
    }

    /**
     * POST id and done (1 or 0).
     */
    public function cumplirRecordatorio(): void
    {
        $this->answer(function (): array {
            $done = $this->text('done') === '1';
            $this->reminderRecorder()->setDone($this->userDocument(), $this->text('id'), $done, $this->audit());

            return ['msg' => $done ? 'Recordatorio cumplido.' : 'El recordatorio está activo otra vez.'];
        });
    }

    /**
     * POST id.
     */
    public function eliminarRecordatorio(): void
    {
        $this->answer(function (): array {
            $this->reminderRecorder()->delete($this->userDocument(), $this->text('id'), $this->audit());

            return ['msg' => 'Recordatorio eliminado.'];
        });
    }

    /**
     * ?evento=<id>, or ?desde= and ?hasta= (Y-m-d): the events as an
     * iCalendar file.
     */
    public function calendario(): void
    {
        $id = (int) ($_GET['evento'] ?? 0);
        $from = AgendaTime::date($_GET['desde'] ?? null);
        $to = AgendaTime::date($_GET['hasta'] ?? null);
        $event = $id === 0 ? null : $this->events()->find($this->userDocument(), $id);
        $events = match (true) {
            $event !== null => [$event],
            $id === 0 && $from !== null && $to !== null => $this->events()->between($this->userDocument(), $from, $to),
            default => null,
        };
        if ($events === null) {
            header('location: '.URL.self::PAGE);
            die();
        }

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.EventoCalendario::FILE_NAME.'"');
        echo (new EventoCalendario((string) parse_url(URL, PHP_URL_HOST)))->ics($events, $this->now());
        die();
    }

    /**
     * The notices for the user right now; assets/js/utils/avisos_agenda.js
     * asks from every page. The session is let go without being written, so
     * asking neither holds the user's other requests nor keeps alive a
     * session nobody uses. A failure shows no notices.
     */
    public function avisos(): void
    {
        $user = $this->userDocument();
        session_abort();

        try {
            $notices = (new AvisoRecorder(Database::connection(), $this->events()))->take($user, $this->now());
        } catch (Throwable $e) {
            error_log('Agenda notices: '.$e->getMessage());
            $notices = [];
        }

        $this->respond(['status' => true, 'data' => array_map(fn (Aviso $notice): array => [
            'kind' => $notice->kind, 'title' => $notice->title, 'detail' => $notice->detail, 'url' => URL.self::PAGE.'?'.$notice->target,
        ], $notices)]);
    }

    /**
     * The counters, the invitations to answer and the reminders of a day.
     *
     * @return array<string, mixed>
     */
    private function panel(string $date): array
    {
        $user = $this->userDocument();
        $now = $this->now();
        $invitations = $this->events()->invitations($user, $now);
        $names = $invitations === [] ? [] : $this->events()->names(array_map(fn (Evento $event): string => $event->owner, $invitations));

        return [
            'counts' => $this->events()->counts($user, $now),
            'invitations' => array_map(fn (Evento $event): array => [...$this->presentation()->row($event), 'owner' => $names[$event->owner] ?? $event->owner], $invitations),
            'reminders' => array_map($this->reminderRow(...), $this->reminders()->activeOn($user, $date)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reminderRow(Recordatorio $reminder): array
    {
        return [
            'id' => $reminder->id,
            'event_date' => $reminder->eventDate,
            'event_date_label' => AgendaFormat::shortDate($reminder->eventDate),
            'remind_from_date' => $reminder->remindFromDate,
            'remind_from_hour' => $reminder->remindFromHour,
            'remind_from_label' => AgendaFormat::shortDate($reminder->remindFromDate).' '.AgendaFormat::twelveHour(sprintf('%02d:00', $reminder->remindFromHour)),
            'frequency' => $reminder->frequency,
            'description' => $reminder->description,
            'active' => $reminder->isActive,
            'overdue' => $reminder->isActive && $reminder->eventDate < $this->now()->format('Y-m-d'),
        ];
    }

    /**
     * @return list<array{document: string, name: string, position: string}>
     */
    private function employees(): array
    {
        $employees = [];
        foreach ((new RadicacionCatalog(Database::connection()))->employees() as $employee) {
            $employees[$employee['document']] ??= ['document' => $employee['document'], 'name' => $employee['name'], 'position' => $employee['position_name']];
        }
        unset($employees[$this->userDocument()]);
        $users = Identity::users()->manyByDocuments(array_column($employees, 'document'));

        return array_values(array_filter($employees, fn (array $employee): bool => ($users[$employee['document']] ?? null)?->active ?? false));
    }

    /**
     * @param  array<array-key, ValorDominio>  $values
     * @return list<array{code: string, label: string, color: string, active: bool}>
     */
    private static function choices(array $values): array
    {
        return array_map(fn (int|string $code, ValorDominio $value): array => ['code' => (string) $code, 'label' => $value->label, 'color' => $value->color, 'active' => $value->active], array_keys($values), $values);
    }

    /**
     * @param  callable(): array<string, mixed>  $action
     */
    private function answer(callable $action): never
    {
        try {
            $data = $action();
        } catch (InvalidAgendaInput $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, ...$data]);
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die();
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function isFollowing(): bool
    {
        return $this->text('scope') === 'siguientes';
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone(AgendaTime::TIME_ZONE));
    }

    private function audit(): AuditContext
    {
        $option = $this->catalog()->auditOption();

        return new AuditContext($option['module'], $option['option'], (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), $this->now()->format('Y-m-d H:i:s'));
    }

    private function catalog(): AgendaCatalog
    {
        return new AgendaCatalog(Database::connection());
    }

    private function presentation(): EventoPresentacion
    {
        return new EventoPresentacion($this->catalog()->eventTypes(), $this->catalog()->priorities(), $this->now());
    }

    private function events(): EventoRepository
    {
        return new EventoRepository(Database::connection());
    }

    private function recorder(): EventoRecorder
    {
        return new EventoRecorder(Database::mysqli(), $this->catalog());
    }

    private function reminders(): RecordatorioRepository
    {
        return new RecordatorioRepository(Database::connection());
    }

    private function reminderRecorder(): RecordatorioRecorder
    {
        return new RecordatorioRecorder(Database::mysqli());
    }
}
