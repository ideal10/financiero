<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Mipg\AtencionCiudadano\EstadoRadicado;
use Modules\Mipg\AtencionCiudadano\PlazoRespuesta;
use Modules\Mipg\AtencionCiudadano\Radicacion;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\AtencionCiudadano\RadicacionRepository;

/**
 * Reads the tasks of a person (`planacresponsables`, one row for each
 * responsible of a filing or an internal task), which are those of the
 * position they hold (AlcanceTarea), and the internal ones they assigned
 * (`planacradicacion`, tipot TR), as plan-actareasbusca.php,
 * plan-actareasmirar.php and plan-tareabuscar.php did.
 */
final readonly class TareaRepository
{
    /** `estado` of who has to answer and has not. */
    private const array UNANSWERED = ['AN', 'AR'];

    /**
     * @param  string  $today  Y-m-d, what the deadlines are compared with
     */
    public function __construct(private Connection $db, private string $today)
    {
    }

    /**
     * How many tasks wait for the person, those to be read included.
     */
    public function pendingCount(string $document): int
    {
        return $this->mine($document, new TareaSearch())->count();
    }

    /**
     * One row for each task; the pending ones ordered as the inbox groups
     * them (EstadoTarea::GROUPS), the closest deadline first, and the
     * finished ones newest first. `holder` names the employee of a task the
     * person has through their position, empty in their own.
     *
     * @return array{rows: list<array{code: int, number: int, external: bool, title: string, person: string, assigned: string, group: string, expects: string, status_label: string, light: string, due_label: string, progress: string, holder: string}>, total: int}
     */
    public function search(string $document, TareaSearch $search): array
    {
        $isMine = $search->view === TareaSearch::MINE;
        $query = $isMine ? $this->mine($document, $search) : $this->assigned($document, $search);
        $total = $query->count();
        $query->orderByDesc($isMine ? 'p.codigo' : 'r.numeror');
        if ($search->finished && $search->paged) {
            $query->offset(($search->page - 1) * TareaSearch::PER_PAGE)->limit(TareaSearch::PER_PAGE);
        }
        $rows = $isMine ? $this->mineRows($query, $document) : $this->assignedRows($query);
        if (! $search->finished) {
            $rank = array_flip(array_keys(EstadoTarea::GROUPS));
            usort($rows, fn (array $a, array $b): int => [$rank[$a['group']], $a['sort'], $a['code']] <=> [$rank[$b['group']], $b['sort'], $b['code']]);
        }

        return ['rows' => array_map(fn (array $row): array => array_diff_key($row, ['sort' => true]), $rows), 'total' => $total];
    }

    /**
     * The deadlines of the person's pending tasks between two dates, for
     * their agenda.
     *
     * @return list<array{date: string, title: string, external: bool, code: int}>
     */
    public function deadlines(string $document, string $from, string $to): array
    {
        return $this->mine($document, new TareaSearch())->whereBetween('r.fechalimite', [$from, $to])
            ->select('p.codigo', 'p.tipot', 'r.fechalimite', 'r.descripcionr')->orderBy('r.fechalimite')->orderBy('p.codigo')->get()
            ->map(fn (object $row): array => [
                'date' => (string) $row->fechalimite,
                'title' => trim((string) $row->descripcionr),
                'external' => self::kind((string) $row->tipot) === RadicacionRepository::FILING,
                'code' => (int) $row->codigo,
            ])->values()->all();
    }

    /**
     * A task of the person: their row, how it is going and the filing it
     * belongs to with its history. Null when it is neither theirs nor of the
     * position they hold.
     *
     * @param  int  $code  `planacresponsables.codigo`
     * @return array{own: array<string, mixed>, status: EstadoTarea, filing: Radicacion, kind: string, history: list<array<string, mixed>>}|null
     */
    public function find(string $document, int $code): ?array
    {
        $row = $this->db->table('planacresponsables as p')->select('p.codradicacion', 'p.tipot', 'p.estado', 'p.fechares')->where('p.codigo', $code)
            ->whereRaw(AlcanceTarea::SQL, AlcanceTarea::bindings($document))->first();
        $kind = $row === null ? '' : self::kind((string) $row->tipot);
        $filing = $row === null ? null : $this->filings($kind)->find((int) $row->codradicacion);
        $own = $filing === null ? null : array_find($filing->responsibles, fn (array $responsible): bool => $responsible['id'] === $code);
        if ($row === null || $filing === null || $own === null) {
            return null;
        }

        return [
            'own' => $own,
            'status' => EstadoTarea::of((string) $row->estado, ! $filing->status->annullable, $filing->limit, (string) $row->fechares, $this->today),
            'filing' => $filing,
            'kind' => $kind,
            'history' => self::history($filing),
        ];
    }

    /**
     * An internal task the person assigned. Null when they did not.
     *
     * @return array{status: EstadoTarea, status_label: string, light: string, progress: string, filing: Radicacion, kind: string, history: list<array<string, mixed>>}|null
     */
    public function findAssigned(string $document, int $number): ?array
    {
        $isTheirs = $this->db->table('planacradicacion')->where('numeror', $number)->where('tipot', RadicacionRepository::TASK)->where('usuarior', $document)->exists();
        $filing = $isTheirs ? $this->filings(RadicacionRepository::TASK)->find($number) : null;
        if ($filing === null) {
            return null;
        }

        $statuses = array_column($filing->responsibles, 'status');
        $status = $this->assignedStatus($statuses, ! $filing->status->annullable, $filing->limit);

        return [
            'status' => $status,
            'status_label' => self::assignedLabel($status),
            'light' => $status->light,
            'progress' => self::progress($statuses),
            'filing' => $filing,
            'kind' => RadicacionRepository::TASK,
            'history' => self::history($filing),
        ];
    }

    private function mine(string $document, TareaSearch $search): Builder
    {
        $query = $this->db->table('planacresponsables as p')
            ->join('planacradicacion as r', fn ($join) => $join->on('r.numeror', '=', 'p.codradicacion')->on('r.tipot', '=', 'p.tipot'))
            ->whereRaw(AlcanceTarea::SQL, AlcanceTarea::bindings($document))
            ->when($search->kind !== '', fn (Builder $kind): Builder => $kind->where('p.tipot', $search->kind))
            ->when($search->from !== '', fn (Builder $dates): Builder => $dates->whereBetween('p.fechasig', [$search->from, $search->to]));
        $this->whereText($query, $search->text);

        return $search->finished
            ? $query->where(fn (Builder $done): Builder => $done->whereNotIn('p.estado', EstadoTarea::OPEN)->orWhere('r.estado2', EstadoRadicado::ANNULLED))
            : $query->whereIn('p.estado', EstadoTarea::OPEN)->where('r.estado2', '<>', EstadoRadicado::ANNULLED);
    }

    private function assigned(string $document, TareaSearch $search): Builder
    {
        $query = $this->db->table('planacradicacion as r')->where('r.tipot', RadicacionRepository::TASK)->where('r.usuarior', $document)
            ->when($search->from !== '', fn (Builder $dates): Builder => $dates->whereBetween('r.fechar', [$search->from, $search->to]));
        $this->whereText($query, $search->text);
        $unanswered = fn (Builder $responsible): Builder => $responsible->from('planacresponsables as p')->selectRaw('1')
            ->whereColumn('p.codradicacion', 'r.numeror')->where('p.tipot', RadicacionRepository::TASK)->whereIn('p.estado', self::UNANSWERED);

        return $search->finished
            ? $query->where(fn (Builder $done): Builder => $done->whereNotExists($unanswered)->orWhere('r.estado2', EstadoRadicado::ANNULLED))
            : $query->whereExists($unanswered)->where('r.estado2', '<>', EstadoRadicado::ANNULLED);
    }

    private function whereText(Builder $query, string $text): void
    {
        if ($text !== '') {
            $query->whereRaw("CONCAT_WS(' ', r.numeror, r.codigobarras, r.descripcionr) LIKE ?", ['%'.addcslashes($text, '%_\\').'%']);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mineRows(Builder $query, string $document): array
    {
        $rows = $query->select('p.codigo', 'p.fechasig', 'p.fechares', 'p.usuarioasig', 'p.usuariocon', 'p.estado', 'p.tipot', 'r.numeror', 'r.fechalimite', 'r.descripcionr', 'r.estado2')->get()->all();
        $names = $this->names(array_merge(...array_map(fn (object $row): array => [(string) $row->usuarioasig, (string) $row->usuariocon], $rows)));

        return array_map(function (object $row) use ($names, $document): array {
            $status = EstadoTarea::of((string) $row->estado, (string) $row->estado2 === EstadoRadicado::ANNULLED, (string) $row->fechalimite, (string) $row->fechares, $this->today);

            return [
                'code' => (int) $row->codigo,
                'number' => (int) $row->numeror,
                'external' => self::kind((string) $row->tipot) === RadicacionRepository::FILING,
                'title' => trim((string) $row->descripcionr),
                'person' => $names[(string) $row->usuarioasig] ?? (string) $row->usuarioasig,
                'assigned' => EstadoRadicado::displayDate((string) $row->fechasig),
                'group' => $status->group,
                'expects' => $status->expects,
                'status_label' => $status->label,
                'light' => $status->light,
                'due_label' => $status->dueLabel,
                'progress' => '',
                'holder' => (string) $row->usuariocon === $document ? '' : ($names[(string) $row->usuariocon] ?? (string) $row->usuariocon),
                'sort' => self::sortKey($status, (string) $row->fechalimite, (string) $row->fechasig),
            ];
        }, $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function assignedRows(Builder $query): array
    {
        $rows = $query->select('r.numeror', 'r.fechar', 'r.fechalimite', 'r.descripcionr', 'r.estado2')->get()->all();
        $responsibles = [];
        foreach ($this->db->table('planacresponsables')->select('codradicacion', 'usuariocon', 'estado')->where('tipot', RadicacionRepository::TASK)
            ->whereIn('codradicacion', array_map(fn (object $row): string => (string) $row->numeror, $rows))->orderBy('codigo')->get() as $responsible) {
            $responsibles[(int) $responsible->codradicacion][] = $responsible;
        }
        $names = $this->names(array_map(fn (object $responsible): string => (string) $responsible->usuariocon, array_merge(...$responsibles)));

        return array_map(function (object $row) use ($responsibles, $names): array {
            $own = $responsibles[(int) $row->numeror] ?? [];
            $statuses = array_map(fn (object $responsible): string => (string) $responsible->estado, $own);
            $status = $this->assignedStatus($statuses, (string) $row->estado2 === EstadoRadicado::ANNULLED, (string) $row->fechalimite);

            return [
                'code' => (int) $row->numeror,
                'number' => (int) $row->numeror,
                'external' => false,
                'title' => trim((string) $row->descripcionr),
                'person' => implode(', ', array_map(fn (object $responsible): string => $names[(string) $responsible->usuariocon] ?? (string) $responsible->usuariocon, $own)),
                'assigned' => EstadoRadicado::displayDate((string) $row->fechar),
                'group' => $status->group,
                'expects' => '',
                'status_label' => self::assignedLabel($status),
                'light' => $status->light,
                'due_label' => $status->dueLabel,
                'progress' => self::progress($statuses),
                'holder' => '',
                'sort' => self::sortKey($status, (string) $row->fechalimite, (string) $row->fechar),
            ];
        }, $rows);
    }

    /**
     * An assigned task waits while somebody who has to answer has not.
     *
     * @param  list<string>  $statuses  `estado` of its responsibles
     */
    private function assignedStatus(array $statuses, bool $annulled, string $limit): EstadoTarea
    {
        return EstadoTarea::of(array_intersect($statuses, self::UNANSWERED) === [] ? 'AC' : 'AN', $annulled, $limit, '', $this->today);
    }

    private static function assignedLabel(EstadoTarea $status): string
    {
        return $status->label === 'Contestada' ? 'Terminada' : $status->label;
    }

    /**
     * "2 de 3 contestaron", over who had to answer.
     *
     * @param  list<string>  $statuses
     */
    private static function progress(array $statuses): string
    {
        $done = count(array_keys($statuses, 'AC', true));
        $total = $done + count(array_intersect($statuses, self::UNANSWERED));

        return $total === 1 ? ($done === 1 ? 'Contestada' : 'Sin contestar') : "{$done} de {$total} contestaron";
    }

    /** The deadline, or the assignment date where only that tells which is older. */
    private static function sortKey(EstadoTarea $status, string $limit, string $assigned): string
    {
        return match (true) {
            $status->group === EstadoTarea::UNREAD => $assigned,
            $limit === PlazoRespuesta::NO_LIMIT || $limit === '' => '9999-'.$assigned,
            default => $limit,
        };
    }

    /**
     * The movements, newest first. Who handed the task over is said to have
     * redirected it instead of answered: they sent it, with a message, to
     * somebody who has to answer.
     *
     * @return list<array<string, mixed>>
     */
    private static function history(Radicacion $filing): array
    {
        $redirected = [];
        foreach ($filing->responsibles as $responsible) {
            if ($responsible['query'] !== '' && in_array($responsible['status'], ['AR', 'AC'], true)) {
                $redirected[$responsible['assigned_by_document']] = $responsible['name'];
            }
        }

        return array_map(fn (array $row): array => [
            ...$row,
            'open' => in_array($row['status'], EstadoTarea::OPEN, true),
            'status_label' => $row['status'] === 'AC' && isset($redirected[$row['document']]) ? 'Redirigida a '.$redirected[$row['document']] : $row['status_label'],
        ], $filing->history());
    }

    private function filings(string $kind): RadicacionRepository
    {
        return new RadicacionRepository($this->db, $this->today, $kind);
    }

    private static function kind(string $value): string
    {
        return $value === RadicacionRepository::TASK ? RadicacionRepository::TASK : RadicacionRepository::FILING;
    }

    /**
     * @param  list<string>  $documents
     * @return array<array-key, string> document => name
     */
    private function names(array $documents): array
    {
        return $this->db->table('terceros as t')->select('t.cedulanit')->selectRaw(RadicacionCatalog::PERSON_NAME.' AS nombre')
            ->whereIn('t.cedulanit', array_values(array_unique($documents)))->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->cedulanit => trim((string) $row->nombre)])->all();
    }
}
