<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the filings (`planacradicacion`, tipot RA) as
 * plan-acradicacionbuscar.php and plan-acradicacionmirar.php did.
 *
 * Every query asks for tipot RA: the internal tasks (TR) share the tables
 * and may have the same number. Some databases kept `tipot` as a number, where
 * both were 0; EsquemaRadicacion turns it into the enum. Until it runs,
 * comparing with 'RA' still matches there.
 *
 * Kept on purpose, each with a test: the dependency filter looks at the
 * last responsible only; the "Vencidos" filter lists an answered filing
 * only when some answer came after the deadline, while the list marks as
 * "Vencida" one answered on the deadline too; the answer date is that of
 * the first responsible who finished, even when they only redirected it;
 * the sender filter does not find senders without document.
 */
final class RadicacionRepository
{
    public const string FILING = 'RA';

    /** The internal tasks, which share the tables. */
    public const string TASK = 'TR';

    private const string SENDER_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    private ?bool $keepsUndocumented = null;

    /**
     * @param  string  $today  Y-m-d, what the deadlines are compared with
     * @param  string  $kind  FILING, or TASK to read the internal tasks (Modules\Mipg\Tareas)
     */
    public function __construct(private readonly Connection $db, private readonly string $today, private readonly string $kind = self::FILING)
    {
    }

    /**
     * @return array{rows: list<array{number: int, date: string, limit_label: string, answered_label: string, sender: string, description: string, status_label: string, light: string, concluded_label: string}>, total: int}
     */
    public function search(RadicacionSearch $search): array
    {
        $total = $this->filtered($search)->count();
        $query = $this->filtered($search)
            ->select('r.numeror', 'r.fechar', 'r.fechalimite', 'r.descripcionr', 'r.estado', 'r.estado2', 'r.idtercero')
            ->selectRaw(self::SENDER_NAME.' AS nombre_tercero')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'r.idtercero')
            ->orderByDesc('r.numeror')->orderByDesc('r.id');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }
        $rows = $query->get()->all();
        $numbers = array_map(fn (object $row): int => (int) $row->numeror, $rows);
        $answers = $this->answerDates($numbers);
        $undocumented = $this->undocumentedNames($numbers);

        return [
            'rows' => array_map(function (object $row) use ($answers, $undocumented): array {
                $number = (int) $row->numeror;
                $status = EstadoRadicado::of((string) $row->estado, (string) $row->estado2, (string) $row->fechalimite, $answers[$number] ?? '', $this->today);

                return [
                    'number' => $number,
                    'date' => (string) $row->fechar,
                    'limit_label' => $status->limitLabel,
                    'answered_label' => $status->answeredLabel,
                    'sender' => (string) $row->idtercero !== '' ? (string) $row->nombre_tercero : ($undocumented[$number] ?? ''),
                    'description' => (string) $row->descripcionr,
                    'status_label' => $status->label,
                    'light' => $status->light,
                    'concluded_label' => $status->concludedLabel(),
                ];
            }, $rows),
            'total' => $total,
        ];
    }

    public function find(int $number): ?Radicacion
    {
        $row = $this->filings()->where('r.numeror', $number)->orderByDesc('r.id')->first();
        if ($row === null) {
            return null;
        }

        $type = $this->db->table('plantiporadicacion')->where('codigo', $row->tipor)->first();
        $sender = $this->sender($row);
        $answered = $this->answerDates([$number])[$number] ?? '';

        return new Radicacion(
            $number,
            (string) $row->fechar,
            (string) $row->horar,
            $this->personNames([(string) $row->usuarior])[(string) $row->usuarior] ?? (string) $row->usuarior,
            ['code' => (int) $row->tipor, 'name' => trim((string) ($type->nombre ?? '')), 'classification' => (string) ($type->clasificacion ?? 'N')],
            (string) $row->fechalimite,
            (string) $row->descripcionr,
            (int) $row->tescrito === 1,
            (int) $row->ttelefono === 1,
            (int) $row->temail === 1,
            (string) $row->nfolios,
            (string) $row->mrecepcion,
            (string) $row->idtercero,
            $sender['name'],
            $sender['address'],
            $sender['email'],
            $sender['phone'],
            $sender['mobile'],
            (int) $row->narchivosad === 0 ? '' : (string) $row->narchivosad,
            EstadoRadicado::of((string) $row->estado, (string) $row->estado2, (string) $row->fechalimite, $answered, $this->today),
            $this->responsibles($number),
            $this->db->table('planacarchivosad')->where('idradicacion', $number)->where('tipot', $this->kind)->orderBy('idarchivoad')->get()
                ->map(fn (object $file): array => ['id' => (int) $file->idarchivoad, 'name' => (string) $file->nomarchivo])->all(),
        );
    }

    /**
     * The closest existing numbers before and after.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->filings()->where('r.numeror', '<', $number)->max('r.numeror');
        $next = $this->filings()->where('r.numeror', '>', $number)->min('r.numeror');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    private function filings(): Builder
    {
        return $this->db->table('planacradicacion as r')->where('r.tipot', $this->kind);
    }

    private function filtered(RadicacionSearch $search): Builder
    {
        $query = $this->filings();
        if ($search->filtersByDate()) {
            $query->whereBetween('r.fechar', [$search->from, $search->to]);
        }
        if ($search->number !== '') {
            $query->whereRaw("CONCAT_WS(' ', r.codigobarras, r.idtercero) LIKE ?", ['%'.$search->number.'%']);
        }
        if ($search->sender !== '') {
            $query->whereExists(fn (Builder $sender): Builder => $sender->from('terceros as b')->selectRaw('1')
                ->whereColumn('b.cedulanit', 'r.idtercero')
                ->whereRaw("CONCAT_WS(' ', b.nombre1, b.nombre2, b.apellido1, b.apellido2, b.razonsocial, b.cedulanit) LIKE ?", ['%'.$search->sender.'%']));
        }
        if ($search->type !== '') {
            $query->where('r.tipor', $search->type);
        }
        if ($search->dependency !== '') {
            $query->whereIn('r.numeror', fn (Builder $last): Builder => $last->from('planacresponsables as p')
                ->selectRaw('CAST(p.codradicacion AS UNSIGNED)')
                ->join('planaccargos as c', 'c.codcargo', '=', 'p.codcargo')
                ->where('c.dependencia', $search->dependency)
                ->whereIn('p.codigo', fn (Builder $latest): Builder => $latest->from('planacresponsables')->selectRaw('MAX(codigo)')->where('tipot', $this->kind)->groupBy('codradicacion')));
        }

        match ($search->process) {
            'AN', 'AC' => $query->where('r.estado', $search->process),
            'LN' => $query->whereIn('r.estado', ['LN', 'LS']),
            'DL' => $query->where('r.estado2', EstadoRadicado::ANNULLED),
            'AV' => $query->where('r.fechalimite', '<>', PlazoRespuesta::NO_LIMIT)
                ->whereExists(fn (Builder $responsible): Builder => $responsible->from('planacresponsables as p')->selectRaw('1')
                    ->whereColumn('p.codradicacion', 'r.numeror')->where('p.tipot', $this->kind)
                    ->whereRaw("((r.estado = 'AC' AND p.fechares > r.fechalimite) OR (r.estado = 'AN' AND r.fechalimite <= ?))", [$this->today])),
            default => null,
        };

        return $query;
    }

    /**
     * @param  list<int>  $numbers
     * @return array<int, string> number => Y-m-d the first responsible finished on
     */
    private function answerDates(array $numbers): array
    {
        $dates = [];
        foreach ($this->db->table('planacresponsables')->select('codradicacion', 'fechares')->whereIn('codradicacion', $numbers)->where('tipot', $this->kind)->where('estado', 'AC')->orderBy('codigo')->get() as $row) {
            $dates[(int) $row->codradicacion] ??= (string) $row->fechares;
        }

        return $dates;
    }

    /**
     * @param  list<int>  $numbers
     * @return array<int, string>
     */
    private function undocumentedNames(array $numbers): array
    {
        if ($numbers === [] || ! $this->keepsUndocumented()) {
            return [];
        }

        return $this->db->table('planradicacionsindoc')->whereIn('numeror', $numbers)->pluck('nombre', 'numeror')
            ->map(fn (mixed $name): string => (string) $name)->all();
    }

    /**
     * Whether the database has the table of the senders without document;
     * a migration creates it where it was missing.
     */
    private function keepsUndocumented(): bool
    {
        return $this->keepsUndocumented ??= $this->db->getSchemaBuilder()->hasTable('planradicacionsindoc');
    }

    /**
     * @return array{name: string, address: string, email: string, phone: string, mobile: string}
     */
    private function sender(object $row): array
    {
        $contact = ['name' => '', 'address' => (string) $row->direcciont, 'email' => (string) $row->emailt, 'phone' => (string) $row->telefonot, 'mobile' => (string) $row->celulart];
        if ((string) $row->idtercero !== '') {
            $contact['name'] = (string) $this->db->table('terceros as t')->selectRaw(self::SENDER_NAME.' AS nombre')->where('t.cedulanit', $row->idtercero)->value('nombre');

            return $contact;
        }

        $undocumented = $this->keepsUndocumented() ? $this->db->table('planradicacionsindoc')->where('numeror', $row->numeror)->first() : null;

        return $undocumented === null ? $contact : [
            'name' => (string) $undocumented->nombre,
            'address' => (string) $undocumented->direccion,
            'email' => (string) $undocumented->email,
            'phone' => (string) $undocumented->telefono,
            'mobile' => (string) $undocumented->celular,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function responsibles(int $number): array
    {
        $rows = $this->db->table('planacresponsables as p')
            ->leftJoin('planaccargos as c', 'c.codcargo', '=', 'p.codcargo')
            ->select('p.*', 'c.nombrecargo')
            ->where('p.codradicacion', (string) $number)->where('p.tipot', $this->kind)->orderBy('p.codigo')->get()->all();
        $names = $this->personNames(array_merge(...array_map(fn (object $row): array => [(string) $row->usuariocon, (string) $row->usuarioasig], $rows)));
        $files = [];
        foreach ($this->db->table('planarchresponsables')->whereIn('codresponsable', array_map(fn (object $row): int => (int) $row->codigo, $rows))->orderBy('nomarchivo')->get() as $file) {
            $files[(int) $file->codresponsable][] = (string) $file->nomarchivo;
        }

        return array_map(function (object $row) use ($names, $files): array {
            $status = (string) $row->estado;
            [$kind, $label] = Radicacion::RESPONSIBLE_STATUSES[$status] ?? ['Tarea', $status];

            return [
                'id' => (int) $row->codigo,
                'document' => (string) $row->usuariocon,
                'name' => $names[(string) $row->usuariocon] ?? '',
                'position' => (int) $row->codcargo,
                'position_name' => (string) ($row->nombrecargo ?? ''),
                'status' => $status,
                'kind' => $kind,
                'status_label' => $label,
                'assigned_date' => EstadoRadicado::displayDate((string) $row->fechasig),
                'assigned_time' => self::displayTime((string) $row->horasig),
                'assigned_by' => $names[(string) $row->usuarioasig] ?? (string) $row->usuarioasig,
                'assigned_by_document' => (string) $row->usuarioasig,
                'answered_date' => EstadoRadicado::displayDate((string) $row->fechares),
                'answered_time' => self::displayTime((string) $row->horresp),
                'answer' => self::plain((string) $row->respuesta),
                'query' => self::plain((string) $row->consulta),
                'process' => self::plain((string) $row->proceso),
                'history' => (int) $row->idhistory,
                'files' => $files[(int) $row->codigo] ?? [],
            ];
        }, $rows);
    }

    /**
     * @param  list<string>  $documents
     * @return array<array-key, string> document => name
     */
    private function personNames(array $documents): array
    {
        return $this->db->table('terceros as t')->select('t.cedulanit')->selectRaw(RadicacionCatalog::PERSON_NAME.' AS nombre')
            ->whereIn('t.cedulanit', array_values(array_unique($documents)))->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->cedulanit => trim((string) $row->nombre)])->all();
    }

    private static function displayTime(string $time): string
    {
        return $time === '00:00:00' ? '' : substr($time, 0, 5);
    }

    /** The answer screen stores each line break as the text "&lt;br/&gt;". */
    private static function plain(string $text): string
    {
        return trim(str_replace('&lt;br/&gt;', "\n", $text));
    }
}
