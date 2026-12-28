<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Carga;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Exogena\Catalogo\Catalogo;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoRepository;
use Modules\Contabilidad\Exogena\Catalogo\RegistroCatalogo;
use Modules\Contabilidad\Exogena\InvalidExogena;

/**
 * Leaves the three catalogs as the file has them. Replaces the upload of
 * cont-conceptosExogenaCarga.php.
 *
 * Deliberate differences: the legacy screen emptied the tables before reading
 * the file, so a wrong one left them empty, and it wrote everything again,
 * which gave the columns other ids and activated what was inactive. Here a
 * record already in the catalog keeps its id and its state, one in use cannot
 * be missing from the file, and nothing changes unless everything does.
 */
final readonly class CargaBaseRecorder
{
    public const string AUDIT_FUNCTION = 'Información base de exógena';

    /** More lines than these are only counted: `auditoria.detalle` is limited. */
    private const int AUDITED_LINES = 150;

    /** How many records in use the message names. */
    private const int NAMED = 5;

    public function __construct(private Connection $db, private CatalogoRepository $repository)
    {
    }

    /** What the template is filled with. */
    public function current(): CargaBase
    {
        $rows = fn (Catalogo $catalog): array => $this->db->table($catalog->table())->orderBy('id')->get()->all();

        return new CargaBase(
            array_map(static fn (object $row): array => ['format' => (string) $row->formato, 'name' => (string) $row->nombre], $rows(Catalogo::Formatos)),
            array_map(static fn (object $row): array => ['format' => (string) $row->formato, 'code' => (string) $row->codigo, 'name' => (string) $row->nombre], $rows(Catalogo::Conceptos)),
            array_map(static fn (object $row): array => ['calculated' => (int) $row->tipo === 2, 'name' => (string) $row->nombre], $rows(Catalogo::Columnas)),
        );
    }

    /**
     * @param  string  $year  the current year, which new concepts keep as their `vigencia`
     * @return array{added: int, updated: int, removed: int}
     *
     * @throws InvalidExogena
     */
    public function replace(CargaBase $data, string $year, AuditContext $audit): array
    {
        return $this->db->transaction(function () use ($data, $year, $audit): array {
            $changes = [
                Catalogo::Formatos->value => $this->plan(Catalogo::Formatos, array_map(static fn (array $row): array => ['formato' => $row['format'], 'nombre' => $row['name']], $data->formats)),
                Catalogo::Conceptos->value => $this->plan(Catalogo::Conceptos, array_map(static fn (array $row): array => ['formato' => $row['format'], 'codigo' => $row['code'], 'nombre' => $row['name']], $data->concepts)),
                Catalogo::Columnas->value => $this->plan(Catalogo::Columnas, array_map(static fn (array $row): array => ['tipo' => $row['calculated'] ? '2' : '1', 'nombre' => $row['name']], $data->columns)),
            ];

            $summary = ['added' => 0, 'updated' => 0, 'removed' => 0];
            $lines = [];
            foreach (Catalogo::cases() as $catalog) {
                $plan = $changes[$catalog->value];
                $table = $catalog->table();
                foreach (array_chunk(array_keys($plan['removed']), 500) as $ids) {
                    $this->db->table($table)->whereIn('id', $ids)->delete();
                }
                foreach ($plan['updated'] as $id => $change) {
                    $this->db->table($table)->where('id', $id)->update(['nombre' => $change['after']['nombre']]);
                }
                foreach ($plan['added'] as $row) {
                    $this->db->table($table)->insert($row + ['estado' => 'S'] + ($catalog === Catalogo::Conceptos ? ['vigencia' => $year] : []));
                }
                foreach ($summary as $kind => $count) {
                    $summary[$kind] = $count + count($plan[$kind]);
                }
                $describe = static fn (string $change, array $row): array => [$change, ucfirst($catalog->value), trim(($row['formato'] ?? '').' '.($row['codigo'] ?? '')), $row['nombre']];
                $lines = [
                    ...$lines,
                    ...array_map(static fn (array $row): array => $describe('Eliminado', $row), array_values($plan['removed'])),
                    ...array_map(static fn (array $change): array => $describe('Renombrado', ['nombre' => "{$change['before']['nombre']} → {$change['after']['nombre']}"] + $change['after']), array_values($plan['updated'])),
                    ...array_map(static fn (array $row): array => $describe('Agregado', $row), $plan['added']),
                ];
            }

            $header = [
                'Formatos en el archivo' => (string) count($data->formats),
                'Conceptos en el archivo' => (string) count($data->concepts),
                'Columnas en el archivo' => (string) count($data->columns),
                'Agregados' => (string) $summary['added'],
                'Renombrados' => (string) $summary['updated'],
                'Eliminados' => (string) $summary['removed'],
            ];
            $isListed = $lines !== [] && count($lines) <= self::AUDITED_LINES;
            (new ConnectionAuditLog($this->db))->record(new AuditEntry(
                $audit,
                AuditAction::Edit,
                self::AUDIT_FUNCTION,
                '1',
                new AuditDetail($header, $isListed ? ['Cambio', 'Lista', 'Código', 'Nombre'] : [], $isListed ? $lines : []),
            ));

            return $summary;
        });
    }

    /**
     * What has to change for the catalog to be as the file: formats and
     * concepts are matched by their code, calculated columns by their name and
     * fixed ones by their position, which is how the report fills them.
     *
     * @param  list<array<string, string>>  $rows  as the table's columns
     * @return array{added: list<array<string, string>>, updated: array<int, array{before: array<string, string>, after: array<string, string>}>, removed: array<int, array<string, string>>}
     *
     * @throws InvalidExogena when one in use is missing
     */
    private function plan(Catalogo $catalog, array $rows): array
    {
        $columns = match ($catalog) {
            Catalogo::Formatos => ['formato', 'nombre'],
            Catalogo::Conceptos => ['formato', 'codigo', 'nombre'],
            Catalogo::Columnas => ['tipo', 'nombre'],
        };
        $position = 0;
        $keyOf = static function (array $row) use ($catalog, &$position): string {
            return mb_strtolower(match (true) {
                $catalog === Catalogo::Formatos => $row['formato'],
                $catalog === Catalogo::Conceptos => "{$row['formato']}|{$row['codigo']}",
                $row['tipo'] === '1' => 'fija '.(++$position),
                default => 'calculada '.trim($row['nombre']),
            });
        };

        $current = [];
        $removed = [];
        foreach ($this->db->table($catalog->table())->orderBy('id')->lockForUpdate()->get() as $row) {
            $values = array_map(strval(...), array_intersect_key((array) $row, array_flip($columns)));
            $key = $keyOf($values);
            // A repeated record is dropped with the rest: the first one stays.
            if (isset($current[$key])) {
                $removed[(int) $row->id] = $values;
            } else {
                $current[$key] = ['id' => (int) $row->id, 'values' => $values];
            }
        }

        $position = 0;
        $added = [];
        $updated = [];
        foreach ($rows as $row) {
            $key = $keyOf($row);
            $existing = $current[$key] ?? null;
            unset($current[$key]);
            if ($existing === null) {
                $added[] = $row;
            } elseif (trim($existing['values']['nombre']) !== $row['nombre']) {
                $updated[$existing['id']] = ['before' => $existing['values'], 'after' => $row];
            }
        }

        foreach ($current as $record) {
            $removed[$record['id']] = $record['values'];
        }
        $this->assertNotUsed($catalog, array_intersect_key($removed, array_flip(array_column($current, 'id'))));

        return ['added' => $added, 'updated' => $updated, 'removed' => $removed];
    }

    /**
     * @param  array<int, array<string, string>>  $removed
     *
     * @throws InvalidExogena
     */
    private function assertNotUsed(Catalogo $catalog, array $removed): void
    {
        $used = $catalog === Catalogo::Formatos ? $this->configuredFormats() : $this->repository->usedKeys($catalog);
        $missing = [];
        foreach ($removed as $id => $row) {
            $record = new RegistroCatalogo($catalog, $id, $row['formato'] ?? '', $row['codigo'] ?? '', $row['nombre'], true);
            if (isset($used[CatalogoRepository::key($record)])) {
                $missing[] = $catalog === Catalogo::Columnas ? $record->name : $record->label();
            }
        }
        if ($missing !== []) {
            $more = count($missing) - self::NAMED;
            throw new InvalidExogena("Faltan en el archivo {$catalog->value} que ya están configurados: ".implode(', ', array_slice($missing, 0, self::NAMED)).($more > 0 ? " y {$more} más" : '').'. Inclúyalos, o quítelos primero de la configuración.');
        }
    }

    /**
     * A format is in use here only when it is configured: its concepts leave with it.
     *
     * @return array<string, true>
     */
    private function configuredFormats(): array
    {
        $formats = [
            ...$this->db->table('contexogenaconce_cab')->distinct()->pluck('formato')->all(),
            ...$this->db->table('contexogenaparametros_cab')->distinct()->pluck('formato')->all(),
        ];

        return array_fill_keys(array_map(static fn (mixed $format): string => 'k'.mb_strtolower((string) $format), $formats), true);
    }
}
