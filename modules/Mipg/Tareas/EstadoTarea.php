<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

use DateTimeImmutable;
use Modules\Mipg\AtencionCiudadano\EstadoRadicado;
use Modules\Mipg\AtencionCiudadano\PlazoRespuesta;

/**
 * How a task is going for one of its responsibles: the group of the inbox it
 * goes in, what is expected from them and what they can do, from
 * `planacresponsables.estado` (AN to answer, AR redirected to them, CN a
 * consult, LN to be read; AC, CS and LS once done), whether it was annulled
 * and its deadline.
 *
 * Kept on purpose, with a test: a task is already overdue on the day of its
 * deadline, and so is an answer given that day.
 *
 * Changed, each with a test: a redirected task and a consult are overdue
 * too; an annulled one is finished (the legacy list left it as pending).
 */
final readonly class EstadoTarea
{
    public const string OVERDUE = 'vencidas';

    public const string SOON = 'pronto';

    public const string PENDING = 'pendientes';

    public const string UNREAD = 'leer';

    public const string FINISHED = 'terminadas';

    /** The groups of the pending tasks in the order of the inbox, value => title. */
    public const array GROUPS = [
        self::OVERDUE => 'Vencidas',
        self::SOON => 'Vencen pronto',
        self::PENDING => 'Pendientes',
        self::UNREAD => 'Por leer',
    ];

    /** `estado` of who still has something to do. */
    public const array OPEN = ['AN', 'AR', 'CN', 'LN'];

    /** Days before the deadline a task is said to be due soon. */
    private const int SOON_DAYS = 3;

    /**
     * @param  string  $expects  what the task asks from them: Responder, Redirigida, Consulta or Leer
     * @param  string  $label  the state as the badge says it
     * @param  string  $light  EstadoRadicado's DANGER, WARNING, SUCCESS or OFF
     * @param  string  $dueLabel  the deadline in words
     * @param  list<AccionTarea>  $actions
     */
    private function __construct(
        public string $group,
        public string $expects,
        public string $label,
        public string $light,
        public string $dueLabel,
        public array $actions,
    ) {
    }

    /**
     * @param  string  $limit  Y-m-d; empty or 0000-00-00 for none
     * @param  string  $answered  Y-m-d they finished on, empty or 0000-00-00 while they have not
     * @param  string  $today  Y-m-d
     */
    public static function of(string $status, bool $annulled, string $limit, string $answered, string $today): self
    {
        $limit = $limit === PlazoRespuesta::NO_LIMIT ? '' : $limit;
        $answered = $answered === PlazoRespuesta::NO_LIMIT ? '' : $answered;
        $expects = match ($status) {
            'AR' => 'Redirigida',
            'CN', 'CS' => 'Consulta',
            'LN', 'LS' => 'Leer',
            default => 'Responder',
        };
        $limitDate = $limit === '' ? 'Sin límite' : 'Límite '.EstadoRadicado::displayDate($limit);

        if ($annulled) {
            return new self(self::FINISHED, $expects, 'Anulada', EstadoRadicado::OFF, $limitDate, []);
        }
        if (! in_array($status, self::OPEN, true)) {
            [$label, $light] = match (true) {
                $status === 'LS' => ['Leída', EstadoRadicado::SUCCESS],
                $limit !== '' && $answered !== '' && $limit <= $answered => ['Contestada vencida', EstadoRadicado::DANGER],
                default => ['Contestada', EstadoRadicado::SUCCESS],
            };

            return new self(self::FINISHED, $expects, $label, $light, $limitDate, []);
        }
        if ($status === 'LN') {
            return new self(self::UNREAD, $expects, 'Sin leer', EstadoRadicado::WARNING, 'No pide respuesta', []);
        }

        $actions = $status === 'CN'
            ? [AccionTarea::Answer, AccionTarea::Consult, AccionTarea::Share]
            : [AccionTarea::Answer, AccionTarea::Consult, AccionTarea::Redirect, AccionTarea::Share];
        if ($limit === '') {
            return new self(self::PENDING, $expects, 'Pendiente', EstadoRadicado::WARNING, 'Sin límite', $actions);
        }

        $days = (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($limit))->format('%r%a');
        [$group, $label, $light] = match (true) {
            $days <= 0 => [self::OVERDUE, 'Vencida', EstadoRadicado::DANGER],
            $days <= self::SOON_DAYS => [self::SOON, 'Vence pronto', EstadoRadicado::WARNING],
            default => [self::PENDING, 'Pendiente', EstadoRadicado::WARNING],
        };

        return new self($group, $expects, $label, $light, self::due($days, $limitDate), $actions);
    }

    public function isOpen(): bool
    {
        return $this->group !== self::FINISHED;
    }

    public function allows(AccionTarea $action): bool
    {
        return in_array($action, $this->actions, true);
    }

    private static function due(int $days, string $limitDate): string
    {
        return match (true) {
            $days === -1 => 'Venció ayer',
            $days < 0 => 'Venció hace '.abs($days).' días',
            $days === 0 => 'Vence hoy',
            $days === 1 => 'Vence mañana',
            $days <= self::SOON_DAYS => "Vence en {$days} días",
            default => $limitDate,
        };
    }
}
