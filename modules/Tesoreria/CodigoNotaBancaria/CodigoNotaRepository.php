<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;

/**
 * Lee los códigos de notas bancarias (`tesogastosbancarios` y
 * `tesogastosbancarios_det`) para Buscar, Ver y Editar, con lo que rige en el
 * año de $today.
 */
final readonly class CodigoNotaRepository
{
    /** `pptonotasbanppto.condigo` solo guarda dos cifras. */
    private const int LAST_CODE = 99;

    /**
     * @param  string  $today  Y-m-d
     */
    public function __construct(private Connection $db, private CodigoNotaCatalog $catalog, private string $today)
    {
    }

    /**
     * Por código, como en la nota.
     *
     * @return list<array{code: string, name: string, type: string, type_label: string, active: bool, since: string, concept: string, accounts: list<string>, budget: string, source: string, uses: int, last_use: string, anomalies: list<array{type: string, message: string, error: bool}>}>
     */
    public function search(FiltroListado $filter = new FiltroListado()): array
    {
        $uses = $this->activeNoteLines()->groupBy('d.gastoban')
            ->selectRaw('d.gastoban, COUNT(DISTINCT c.id_comp) AS notas, MAX(c.fecha) AS ultima')->get()->keyBy('gastoban');
        $names = array_column($this->catalog->concepts(), 'name', 'code');

        $found = [];
        foreach ($this->db->table('tesogastosbancarios')->orderBy('codigo')->get()->all() as $row) {
            $code = CodigoNota::fromRow($row, $this->catalog->notes->settings((string) $row->codigo, $this->year()));
            $anomalias = $this->catalog->diagnose($code, $this->today);
            if (! $filter->matches($code->code, $code->name, $code->isActive, $anomalias)) {
                continue;
            }
            $concept = $code->settings->concept ?? '';
            $found[] = [
                'code' => $code->code,
                'name' => $code->name,
                'type' => $code->type->value,
                'type_label' => $code->type->label(),
                'active' => $code->isActive,
                'since' => $code->settings->year ?? '',
                'concept' => isset($names[$concept]) ? "{$concept} - {$names[$concept]}" : $concept,
                'accounts' => array_values(array_unique(array_filter($this->catalog->accountsOf($concept, $this->today), static fn (string $account): bool => $account !== ''))),
                'budget' => $code->settings->account ?? '',
                'source' => $code->settings->source ?? '',
                'uses' => (int) ($uses[$code->code]->notas ?? 0),
                'last_use' => (string) ($uses[$code->code]->ultima ?? ''),
                'anomalies' => array_map(static fn (Anomalia $anomalia): array => $anomalia->toArray(), $anomalias),
            ];
        }

        return $found;
    }

    /**
     * @param  string|null  $year  el año cuya configuración se quiere; null, el de hoy
     */
    public function find(string $code, ?string $year = null): ?CodigoNota
    {
        $row = $code === '' ? null : $this->db->table('tesogastosbancarios')->where('codigo', $code)->first();

        return $row === null ? null : CodigoNota::fromRow($row, $this->catalog->notes->settings((string) $row->codigo, $year ?? $this->year()));
    }

    /**
     * Todas sus configuraciones, la más nueva primero. `current` es la que rige hoy.
     *
     * @return list<array{year: string, current: bool, concept: string, concept_name: string, account: array{code: string, name: string}, source: array{code: string, name: string}, classifier: string, classifier_account: array{code: string, name: string}}>
     */
    public function history(CodigoNota $code): array
    {
        $history = [];
        foreach ($this->db->table('tesogastosbancarios_det')->where('codigo', $code->code)->where('modulo', '4')->where('tipoconce', 'GB')->where('estado', 'S')->orderByDesc('vigencia')->orderBy('id_det')->get()->all() as $row) {
            $settings = ConfiguracionNota::fromRow($row);
            // Si un año tiene dos filas, la nota solo usa la primera.
            $history[$settings->year] ??= ['current' => $settings->year === $code->settings?->year] + $this->catalog->describe($settings);
        }

        return array_values($history);
    }

    /**
     * Las notas activas que lo usan, por año, el más nuevo primero.
     *
     * @return list<array{year: string, notes: int, value: float}>
     */
    public function uses(string $code): array
    {
        return $this->activeNoteLines()->where('d.gastoban', $code)
            ->selectRaw('YEAR(c.fecha) AS anio, COUNT(DISTINCT c.id_comp) AS notas, SUM(d.valor) AS valor')
            ->groupByRaw('YEAR(c.fecha)')->orderByDesc('anio')->get()
            ->map(static fn (object $row): array => ['year' => (string) $row->anio, 'notes' => (int) $row->notas, 'value' => round((float) $row->valor, 2)])->all();
    }

    /**
     * Si alguna nota, aun anulada, lo usa: entonces ya no puede cambiar de tipo.
     */
    public function isUsed(string $code): bool
    {
        return $this->db->table('tesonotasbancarias_det')->where('gastoban', $code)->exists();
    }

    /**
     * El código del otro que ya tiene ese nombre, o null.
     */
    public function codeNamed(string $name, string $except = ''): ?string
    {
        $code = $this->db->table('tesogastosbancarios')->whereRaw('TRIM(nombre) = ?', [$name])->where('codigo', '<>', $except)->value('codigo');

        return $code === null ? null : (string) $code;
    }

    /**
     * El código que tomará Crear: el mayor más uno, con dos cifras. Se calcula
     * otra vez al guardar.
     *
     * @throws InvalidCodigoNota cuando se acaban
     */
    public function nextCode(): string
    {
        $next = 1 + (int) $this->db->table('tesogastosbancarios')->whereRaw("codigo REGEXP '^[0-9]+$'")->selectRaw('MAX(CAST(codigo AS UNSIGNED)) AS ultimo')->value('ultimo');
        if ($next > self::LAST_CODE) {
            throw new InvalidCodigoNota('No quedan códigos disponibles: el presupuesto solo guarda dos cifras. Use uno inactivo.');
        }

        return str_pad((string) $next, 2, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{previous: string|null, next: string|null}
     */
    public function neighbors(string $code): array
    {
        $previous = $this->db->table('tesogastosbancarios')->where('codigo', '<', $code)->max('codigo');
        $next = $this->db->table('tesogastosbancarios')->where('codigo', '>', $code)->min('codigo');

        return ['previous' => $previous === null ? null : (string) $previous, 'next' => $next === null ? null : (string) $next];
    }

    /**
     * Las líneas de las notas activas (d) con su nota (c). Una nota con la
     * cabecera repetida (datos de 2019 a 2022) cuenta una vez. Las tablas no
     * tienen índice por número: agrupada, la cabecera se busca mucho más rápido.
     */
    private function activeNoteLines(): Builder
    {
        return $this->db->table('tesonotasbancarias_det as d')->joinSub(
            $this->db->table('tesonotasbancarias_cab')->selectRaw('id_comp, MAX(fecha) AS fecha')->where('estado', 'S')->groupBy('id_comp'),
            'c',
            'c.id_comp',
            '=',
            'd.id_notabancab',
        );
    }

    private function year(): string
    {
        return substr($this->today, 0, 4);
    }
}
