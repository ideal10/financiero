<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Closure;
use Modules\Mipg\AtencionCiudadano\ArchivosRadicacion;
use Modules\Mipg\AtencionCiudadano\EstadoRadicado;
use Modules\Mipg\AtencionCiudadano\InvalidRadicacion;
use Modules\Mipg\AtencionCiudadano\PlazoRespuesta;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\AtencionCiudadano\RadicacionRepository;
use mysqli;
use Throwable;

/**
 * Assigns internal tasks and records what each responsible does with
 * theirs, as plan-tareaasignar.php, plan-actareasmirar.php and
 * plan-actareasresponder.php did, over `planacradicacion`,
 * `planacresponsables` and their files.
 *
 * Kept on purpose, each with a test: the number is the greatest task of the
 * year plus one, starting at <year>000001; the first answer marks the whole
 * task as answered (`planacradicacion.estado`), even when others have not;
 * after a consult the task stays open for who asked; who redirects it is
 * done, and the receiver answers; nobody gets the same task twice; a consult
 * received cannot be redirected.
 *
 * Changed on purpose: a task is of the position, not of the employee
 * (AlcanceTarea). Who answers, redirects, consults or reads it is left as
 * its employee (`usuariocon`); the audit entry says who had it before.
 *
 * Fixed on purpose (docs/es/mipg/tareas.md): the number, the date and the
 * time are taken when saving, in one transaction; a task is only changed by
 * who has it, while it is open; sharing it alone is saved; a consult about
 * a filing does not touch the task with the same number; the hour of an
 * answer is kept. New: an audit entry for each action.
 */
final readonly class TareaRecorder
{
    public const string AUDIT_FUNCTION = 'Tareas';

    public const string NOT_YOURS = 'La tarea no existe o no está asignada a usted ni a su cargo.';

    public const string CLOSED = 'La tarea ya fue contestada o anulada, o no permite esa acción. Actualice la bandeja.';

    /** `respuesta` of who asked others and has not answered yet. */
    private const string CONSULTED = 'Realizo Consulta';

    /**
     * @param  Closure(string): ArchivosRadicacion  $files  the files of a kind (RadicacionRepository::TASK or FILING)
     */
    public function __construct(private mysqli $connection, private RadicacionCatalog $catalog, private Closure $files)
    {
    }

    /**
     * @param  list<array{name: string, tmp_name: string, error: int, size: int}>  $uploads
     * @param  string  $userDocument  who assigns it (`usuarios.cc_usu`)
     * @param  string  $now  Y-m-d H:i:s
     * @return int the task's number
     *
     * @throws InvalidTarea|InvalidRadicacion
     */
    public function create(NuevaTarea $new, array $uploads, string $userDocument, string $now, AuditContext $audit): int
    {
        [$today, $time] = explode(' ', $now);
        $type = $this->one("SELECT nombre FROM plantiporadicacion WHERE codigo = ? AND radotar = 'TA' AND estado = 'S'", [$new->type])
            ?? throw new InvalidTarea('El tipo de tarea no existe o no está activo.');
        if ($new->limit !== PlazoRespuesta::NO_LIMIT && $new->limit < $today) {
            throw new InvalidTarea('La fecha límite no puede ser anterior a hoy.');
        }
        $positions = array_map($this->position(...), $new->responsibles);
        $files = ($this->files)(RadicacionRepository::TASK);

        $number = 0;
        $stored = [];
        try {
            $this->connection->begin_transaction();
            $last = (int) ($this->one("SELECT MAX(numeror) AS ultimo FROM planacradicacion WHERE tipot = 'TR' AND YEAR(fechar) = ? FOR UPDATE", [substr($today, 0, 4)])['ultimo'] ?? 0);
            $number = $last === 0 ? (int) (substr($today, 0, 4).'000001') : $last + 1;
            Query::execute(
                $this->connection,
                "INSERT INTO planacradicacion (numeror, codigobarras, fechar, horar, usuarior, tipor, fechalimite, idtercero, descripcionr, tescrito, ttelefono, temail,
                    telefonot, celulart, direcciont, emailt, documento, numeromod, nfolios, narchivosad, estado, tipot, horalimite, estado2, mrecepcion, id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, '', ?, '0', '0', '0', '', '', '', '', ?, '0', '0', '0', 'AN', 'TR', '00:00:00', '0', 'N', ?)",
                [$number, $number, $today, $time, $userDocument, $new->type, $new->limit, $new->description, $uploads === [] ? 'Sin Archivo' : $number.'.zip', $this->next('planacradicacion', 'id')],
            );
            foreach ($new->responsibles as $responsible) {
                $this->addResponsible(RadicacionRepository::TASK, $number, $responsible, $responsible['answers'] ? 'AN' : 'LN', $userDocument, $today, $time, activity: $responsible['activity']);
            }
            $stored = $files->store($number, $uploads);
            foreach ($stored as $name) {
                Query::execute($this->connection, "INSERT INTO planacarchivosad (idarchivoad, idradicacion, nomarchivo, tipot) VALUES (?, ?, ?, 'TR')", [$this->next('planacarchivosad', 'idarchivoad'), $number, $name]);
            }
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(
                [
                    'Tarea' => (string) $number,
                    'Tipo' => trim((string) $type['nombre']),
                    'Descripción' => $new->description,
                    'Fecha límite' => $new->limit === PlazoRespuesta::NO_LIMIT ? 'Sin límite' : $new->limit,
                    'Archivos' => $stored === [] ? 'Ninguno' : implode(', ', $stored),
                ],
                ['Funcionario', 'Cargo', 'Tipo', 'Actividad'],
                array_map(fn (array $responsible, string $position): array => [$responsible['document'], $position, $responsible['answers'] ? 'Responder' : 'Solo lectura', $responsible['activity']], $new->responsibles, $positions),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();
            $files->discard($number, $stored);

            throw $e;
        }
        if ($stored !== []) {
            $files->pack($number, $stored);
        }

        return $number;
    }

    /**
     * Marks as read a task that only had to be read; any other is left as it
     * is.
     *
     * @param  int  $code  `planacresponsables.codigo`
     *
     * @throws InvalidTarea
     */
    public function markRead(int $code, string $userDocument, string $now, AuditContext $audit): void
    {
        [$today, $time] = explode(' ', $now);
        $this->transaction(function () use ($code, $userDocument, $today, $time, $audit): void {
            [$own, $filing] = $this->locked($code, $userDocument);
            if ((string) $own['estado'] !== 'LN' || (string) $filing['estado2'] === EstadoRadicado::ANNULLED) {
                return;
            }
            Query::execute($this->connection, "UPDATE planacresponsables SET estado = 'LS', usuariocon = ?, fechares = ?, horresp = ? WHERE codigo = ?", [$userDocument, $today, $time, $code]);
            $this->touch($filing);
            if ((string) $filing['estado'] === 'LN'
                && $this->one("SELECT codigo FROM planacresponsables WHERE codradicacion = ? AND tipot = ? AND estado = 'LN' LIMIT 1", [$filing['numeror'], $filing['tipot']]) === null) {
                Query::execute($this->connection, "UPDATE planacradicacion SET estado = 'LS' WHERE numeror = ? AND tipot = ?", [$filing['numeror'], $filing['tipot']]);
            }
            $this->audit($audit, AuditAction::Edit, (int) $filing['numeror'], AuditDetail::changes($this->context($filing), ['Estado' => 'Sin leer', 'Funcionario' => (string) $own['usuariocon']], ['Estado' => 'Leída', 'Funcionario' => $userDocument]));
        });
    }

    /**
     * @param  int  $code  `planacresponsables.codigo`
     * @param  list<array{name: string, tmp_name: string, error: int, size: int}>  $uploads
     *
     * @throws InvalidTarea|InvalidRadicacion
     */
    public function respond(int $code, RespuestaTarea $answer, array $uploads, string $userDocument, string $now, AuditContext $audit): void
    {
        [$today, $time] = explode(' ', $now);
        if ($uploads !== [] && $answer->action === AccionTarea::Share) {
            throw new InvalidTarea('Al compartir no se pueden adjuntar archivos.');
        }

        $files = null;
        $stored = [];
        try {
            $this->transaction(function () use ($code, $answer, $uploads, $userDocument, $today, $time, $audit, &$files, &$stored): void {
                [$own, $filing] = $this->locked($code, $userDocument);
                $kind = (string) $filing['tipot'];
                $number = (int) $filing['numeror'];
                $isConsult = (string) $own['estado'] === 'CN';
                $status = EstadoTarea::of((string) $own['estado'], (string) $filing['estado2'] === EstadoRadicado::ANNULLED, (string) $filing['fechalimite'], '', $today);
                if (! $status->allows($answer->action)) {
                    throw new InvalidTarea(self::CLOSED);
                }

                $lines = [];
                foreach ($answer->recipients as $recipient) {
                    if ($recipient['document'] === $userDocument) {
                        throw new InvalidTarea('No puede enviarse la tarea a usted mismo.');
                    }
                    if ($this->one('SELECT codigo FROM planacresponsables WHERE codradicacion = ? AND tipot = ? AND usuariocon = ? LIMIT 1', [$number, $kind, $recipient['document']]) !== null) {
                        throw new InvalidTarea("El funcionario {$recipient['document']} ya tiene esta tarea.");
                    }
                    $lines[] = [$recipient['document'], $this->position($recipient)];
                    $message = $answer->action === AccionTarea::Answer ? '' : $answer->text;
                    $this->addResponsible($kind, $number, $recipient, $answer->action->recipientStatus(), $userDocument, $today, $time, $message, history: $this->nextHistory($number, $kind));
                }

                $files = ($this->files)($kind);
                $stored = $files->storeAnswer($code, $uploads);
                foreach ($stored as $name) {
                    Query::execute($this->connection, 'INSERT INTO planarchresponsables (codigo, codresponsable, nomarchivo) VALUES (?, ?, ?)', [$this->next('planarchresponsables', 'codigo'), $code, $name]);
                }

                $newLabel = match ($answer->action) {
                    AccionTarea::Answer => 'Contestada',
                    AccionTarea::Redirect => 'Redirigida',
                    default => $status->label,
                };
                match ($answer->action) {
                    AccionTarea::Answer, AccionTarea::Redirect => Query::execute(
                        $this->connection,
                        'UPDATE planacresponsables SET estado = ?, usuariocon = ?, fechares = ?, horresp = ?, respuesta = ?, idhistory = ? WHERE codigo = ?',
                        [$isConsult ? 'CS' : 'AC', $userDocument, $today, $time, $answer->text, $this->nextHistory($number, $kind), $code],
                    ),
                    AccionTarea::Consult => Query::execute(
                        $this->connection,
                        'UPDATE planacresponsables SET usuariocon = ?, respuesta = ?, horresp = ?, idhistory = ? WHERE codigo = ?',
                        [$userDocument, self::CONSULTED, $time, $this->nextHistory($number, $kind), $code],
                    ),
                    AccionTarea::Share => null,
                };
                if ($answer->action === AccionTarea::Answer && ! $isConsult) {
                    Query::execute($this->connection, "UPDATE planacradicacion SET estado = 'AC' WHERE numeror = ? AND tipot = ?", [$number, $kind]);
                }
                $this->touch($filing);

                $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(
                    [
                        ...$this->context($filing),
                        'Acción' => $answer->action->label(),
                        'Texto' => $answer->text === '' ? AuditDetail::EMPTY : $answer->text,
                        ...($stored === [] ? [] : ['Archivos' => implode(', ', $stored)]),
                    ],
                    ['Estado' => $status->label, 'Funcionario' => (string) $own['usuariocon']],
                    ['Estado' => $newLabel, 'Funcionario' => $answer->action === AccionTarea::Share ? (string) $own['usuariocon'] : $userDocument],
                    ['Funcionario', 'Cargo'],
                    [],
                    $lines,
                ));
            });
        } catch (Throwable $e) {
            $files?->discardAnswer($code, $stored);

            throw $e;
        }
    }

    /**
     * Annuls an internal task the user assigned. The rows of its
     * responsibles are left as they are.
     *
     * @throws InvalidTarea
     */
    public function annul(int $number, string $userDocument, AuditContext $audit): void
    {
        $this->transaction(function () use ($number, $userDocument, $audit): void {
            $task = $this->one("SELECT * FROM planacradicacion WHERE numeror = ? AND tipot = 'TR' AND usuarior = ? FOR UPDATE", [$number, $userDocument])
                ?? throw new InvalidTarea('La tarea no existe o no la asignó usted.');
            if ((string) $task['estado2'] === EstadoRadicado::ANNULLED) {
                throw new InvalidTarea('La tarea ya está anulada.');
            }
            Query::execute($this->connection, "UPDATE planacradicacion SET estado2 = '3' WHERE numeror = ? AND tipot = 'TR'", [$number]);
            $this->audit($audit, AuditAction::Annul, $number, AuditDetail::changes($this->context($task), ['Estado' => 'Activa'], ['Estado' => 'Anulada']));
        });
    }

    /**
     * The row of the user or of their position and its filing, locked until
     * the transaction ends. Whose it is is checked once locked: somebody else
     * in the position may have just answered it.
     *
     * @return array{array<string, mixed>, array<string, mixed>}
     */
    private function locked(int $code, string $userDocument): array
    {
        $own = $this->one('SELECT codradicacion, tipot FROM planacresponsables WHERE codigo = ?', [$code]);
        $filing = $own === null ? null : $this->one('SELECT * FROM planacradicacion WHERE numeror = ? AND tipot = ? ORDER BY id DESC LIMIT 1 FOR UPDATE', [$own['codradicacion'], $own['tipot']]);
        $own = $filing === null ? null : $this->one('SELECT p.* FROM planacresponsables p WHERE p.codigo = ? AND '.AlcanceTarea::SQL.' FOR UPDATE', [$code, ...AlcanceTarea::bindings($userDocument)]);

        return $own === null || $filing === null ? throw new InvalidTarea(self::NOT_YOURS) : [$own, $filing];
    }

    /**
     * Marks the filing as seen, so it cannot be edited any more.
     *
     * @param  array<string, mixed>  $filing
     */
    private function touch(array $filing): void
    {
        Query::execute($this->connection, "UPDATE planacradicacion SET estado2 = ? WHERE numeror = ? AND tipot = ? AND estado2 = '0'", [EstadoRadicado::TOUCHED, $filing['numeror'], $filing['tipot']]);
    }

    /**
     * @param  array<string, mixed>  $filing
     * @return array<string, string>
     */
    private function context(array $filing): array
    {
        return [
            (string) $filing['tipot'] === RadicacionRepository::TASK ? 'Tarea' : 'Radicación' => (string) $filing['numeror'],
            'Descripción' => (string) $filing['descripcionr'],
        ];
    }

    /**
     * @param  array{document: string, position: int, ...}  $person
     * @return string the name of their position
     */
    private function position(array $person): string
    {
        return $this->catalog->findEmployee($person['document'], $person['position'])['position_name']
            ?? throw new InvalidTarea("{$person['document']} no es un funcionario activo con ese cargo.");
    }

    /**
     * @param  array{document: string, position: int, ...}  $person
     */
    private function addResponsible(string $kind, int $number, array $person, string $status, string $assignedBy, string $today, string $time, string $message = '', string $activity = '', int $history = 0): void
    {
        Query::execute(
            $this->connection,
            "INSERT INTO planacresponsables (codigo, codradicacion, fechasig, fechares, usuarioasig, usuariocon, estado, archivos, respuesta, codcargo, tipot, consulta, idhistory, horasig, horresp, proceso)
             VALUES (?, ?, ?, '0000-00-00', ?, ?, ?, '', '', ?, ?, ?, ?, ?, '00:00:00', ?)",
            [$this->next('planacresponsables', 'codigo'), $number, $today, $assignedBy, $person['document'], $status, $person['position'], $kind, $message, $history, $time, $activity],
        );
    }

    private function nextHistory(int $number, string $kind): int
    {
        return (int) ($this->one('SELECT COALESCE(MAX(idhistory), 0) + 1 AS siguiente FROM planacresponsables WHERE codradicacion = ? AND tipot = ?', [$number, $kind])['siguiente'] ?? 1);
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @param  Closure(): void  $write
     */
    private function transaction(Closure $write): void
    {
        $this->connection->begin_transaction();
        try {
            $write();
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /** The tables do not number their rows in every database. */
    private function next(string $table, string $column): int
    {
        return (int) ($this->one("SELECT COALESCE(MAX({$column}), 0) + 1 AS siguiente FROM {$table} FOR UPDATE")['siguiente'] ?? 1);
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return array<string, mixed>|null
     */
    private function one(string $sql, array $parameters = []): ?array
    {
        return Query::select($this->connection, $sql, $parameters)[0] ?? null;
    }
}
