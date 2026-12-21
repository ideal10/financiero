<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use Illuminate\Database\ConnectionInterface;

/**
 * Reads the income codes of "otros tributos" for Buscar and Editar.
 *
 * search() keeps the query of
 * tesoreria/otros_tributos/buscar/teso-ingresosOtrosTributosBuscar.php
 * (deleted):
 *
 *   - rows whose `estado` is not empty, whose name or code STARTS with the
 *     text, ordered by the code as a number (CAST(codigo AS INT): codes
 *     with letters, as P07, count as 0 and come first);
 *   - each code's lines of module '4' (compared as text: "04" does not
 *     match) whose `vigencia` is the latest of ANY line of the code, the
 *     lines the receipts post with.
 *
 * Each row also carries the diagnosis of its parametrization
 * (IngresoParametrizacion), with the lines of its latest vigencia whatever
 * their module.
 *
 * Deliberate differences: one row per code (the legacy LEFT JOIN repeated a
 * compound code once per line), no pagination (the legacy total counted the
 * lines of the first code only, so it said "1" on most searches), and codes
 * with the same number keep their text order.
 *
 * find() loads a code for Editar: the lines of its latest year, in
 * `id_det` order (a simple code, its first one). The legacy page loaded the
 * first stored line of a simple code whatever its year (usually an old
 * year's line, not the one posted with) and the DISTINCT lines of every
 * year for a compound one; saving then rewrote the code with those.
 */
final readonly class IngresoRepository
{
    public function __construct(private ConnectionInterface $db, private ?IngresoCatalog $catalog = null)
    {
    }

    /**
     * @return list<Ingreso>
     */
    public function search(IngresoSearch $search): array
    {
        $query = $this->db->table('tesoingresos')
            ->select('codigo', 'nombre', 'tipo', 'terceros', 'tipoIngreso', 'is_tercero', 'is_cuenta')
            ->where('estado', '<>', '')
            ->orderByRaw('CAST(codigo AS INT)')
            ->orderBy('codigo');
        if ($search->text !== '') {
            $query->where(fn ($where) => $where->where('nombre', 'like', $search->text.'%')->orWhere('codigo', 'like', $search->text.'%'));
        }
        $rows = $query->get()->all();
        if ($rows === []) {
            return [];
        }

        $lines = [];
        foreach ($this->db->table('tesoingresos_det as d')
            ->select('d.codigo', 'd.concepto', 'd.cuentapres')
            ->where('d.modulo', '4')
            ->whereIn('d.codigo', array_map(static fn (object $row): string => (string) $row->codigo, $rows))
            ->whereRaw('d.vigencia = (SELECT MAX(m.vigencia) FROM tesoingresos_det m WHERE m.codigo = d.codigo)')
            ->orderBy('d.id_det')
            ->get()->all() as $line) {
            $lines[self::key((string) $line->codigo)][] = $line;
        }

        $diagnoses = IngresoParametrizacionCheck::forConnection($this->db)->diagnose(
            array_map(static fn (object $row): string => (string) $row->codigo, $rows),
        );
        $conceptNames = $this->catalog?->conceptNames() ?? [];
        $enabled = $this->catalog?->enabledAccounts(array_values(array_map(
            static fn (array $codeLines): string => (string) $codeLines[0]->cuentapres,
            $lines,
        ))) ?? [];

        return array_map(static function (object $row) use ($lines, $conceptNames, $enabled, $diagnoses): Ingreso {
            $codeLines = $lines[self::key((string) $row->codigo)] ?? [];
            $first = $codeLines[0] ?? null;

            return Ingreso::fromRow(
                $row,
                $codeLines,
                $first === null ? null : ($conceptNames[self::key((string) $first->concepto)] ?? null),
                $first !== null && isset($enabled[self::key((string) $first->cuentapres)]),
                $diagnoses[(string) $row->codigo] ?? null,
            );
        }, $rows);
    }

    public function find(string $code): ?IngresoDetalle
    {
        if ($code === '') {
            return null;
        }
        $row = $this->db->table('tesoingresos')
            ->select('codigo', 'nombre', 'tipo', 'estado', 'terceros', 'tipoIngreso', 'gravado', 'is_tercero', 'is_cuenta')
            ->where('codigo', $code)
            ->first();
        if ($row === null) {
            return null;
        }
        $code = (string) $row->codigo;
        $stored = array_map(IngresoLinea::fromRow(...), $this->db->table('tesoingresos_det')
            ->select('concepto', 'porcentaje', 'cuentapres', 'cuenta_clasificadora', 'fuente', 'seccion')
            ->where('codigo', $code)
            ->where('vigencia', (string) ($this->db->table('tesoingresos_det')->where('codigo', $code)->max('vigencia') ?? ''))
            ->orderBy('id_det')
            ->get()->all());
        if ((string) $row->tipo === IngresoForm::SIMPLE) {
            $stored = array_slice($stored, 0, 1);
        }
        $price = $this->db->table('tesoingresos_precios')->where('estado', 'S')->where('ingreso', $code)->orderBy('precio')->orderBy('fecha')->value('precio');
        $sources = $this->db->table('tesoingresos_fuentes')->where('codigo', $code)->where('estado', 'S')->orderBy('id')->pluck('fuente')->all();

        return new IngresoDetalle(
            $code,
            (string) $row->nombre,
            (string) $row->tipo,
            (string) $row->estado,
            $row->is_tercero === null ? null : (int) $row->is_tercero,
            (string) $row->terceros,
            (string) $row->tipoIngreso,
            (string) $row->gravado,
            $row->is_cuenta === null ? null : (int) $row->is_cuenta,
            self::number($price),
            array_map(fn (IngresoLinea $line): array => $this->describe($line), $stored),
            array_values(array_map(fn (string $source): array => [
                'code' => $source,
                'name' => (string) ($this->catalog?->source($source)['name'] ?? ''),
            ], array_values(array_unique(array_map('strval', $sources))))),
        );
    }

    /**
     * The code Crear will most likely save (IngresoRecorder numbers it again
     * when saving).
     */
    public function nextCode(): string
    {
        return IngresoRecorder::nextCode($this->db->table('tesoingresos')->whereRaw("codigo NOT REGEXP '^[a-z]'")->selectRaw('MAX(CAST(codigo AS INT)) AS ultimo')->value('ultimo'));
    }

    /**
     * The codes before and after $code in the order of the legacy arrows:
     * every code, sorted by PHP's sort() (numeric codes as numbers, the
     * others as text).
     *
     * @return array{previous: string|null, next: string|null}
     */
    public function neighbors(string $code): array
    {
        $codes = array_map('strval', $this->db->table('tesoingresos')->pluck('codigo')->all());
        sort($codes);
        $index = array_search($code, $codes, true);
        if ($index === false) {
            return ['previous' => null, 'next' => null];
        }

        return ['previous' => $codes[$index - 1] ?? null, 'next' => $codes[$index + 1] ?? null];
    }

    /**
     * A code as the collation compares it (case and trailing spaces ignored),
     * so a line matches its code as the legacy `codigo = '…'` did.
     */
    public static function key(string $code): string
    {
        return mb_strtolower(rtrim($code));
    }

    /**
     * @return array{line: IngresoLinea, concept_name: string, account_name: string, classifier: string, classifier_name: string, source_name: string, section_name: string}
     */
    private function describe(IngresoLinea $line): array
    {
        $classifier = $this->catalog?->classifierOf($line->budgetAccount) ?? '';

        return [
            'line' => $line,
            'concept_name' => (string) $this->catalog?->conceptName($line->concept),
            'account_name' => (string) ($this->catalog?->incomeAccount($line->budgetAccount)['name'] ?? ''),
            'classifier' => $classifier,
            'classifier_name' => (string) ($this->catalog?->classifierAccount($classifier === '' ? null : $classifier, $line->classifierAccount)['name'] ?? ''),
            'source_name' => (string) ($this->catalog?->source($line->source)['name'] ?? ''),
            'section_name' => (string) ($this->catalog?->section($line->section)['name'] ?? ''),
        ];
    }

    /**
     * A stored price as the form shows it: no trailing zeros, '0' when there is none.
     */
    public static function number(mixed $value): string
    {
        if ($value === null || ! is_numeric($value)) {
            return '0';
        }
        $text = rtrim(rtrim(sprintf('%.4F', (float) $value), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
