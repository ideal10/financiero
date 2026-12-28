<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Concepto;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * Reads the concepts with their accounts. Unlike the legacy list, those whose
 * concept or format is no longer in the catalogs show too, as an error.
 */
final readonly class ConfiguracionConceptoRepository
{
    /** The longest account code a concept takes: the report adds up those under it. */
    private const int ACCOUNT_LENGTH = 8;

    public function __construct(private Connection $db)
    {
    }

    /**
     * The newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function search(): array
    {
        $accounts = $this->db->table('contexogenaconce_det')->selectRaw('codigo, COUNT(*) AS cuentas')->groupBy('codigo')->pluck('cuentas', 'codigo');

        return array_map(
            static function (object $row) use ($accounts): array {
                $count = (int) ($accounts[$row->id] ?? 0);
                $anomalies = array_values(array_filter([
                    $row->concepto_nombre !== null ? null : ['type' => 'Sin concepto', 'message' => "El concepto {$row->codigo} del formato {$row->formato} ya no está en el catálogo: no se puede asignar a un formato.", 'error' => true],
                    $count > 0 ? null : ['type' => 'Sin cuentas', 'message' => 'No tiene cuentas contables.', 'error' => true],
                ]));

                return [
                    'id' => (int) $row->id,
                    'code' => trim("{$row->formato}-{$row->codigo}", '-'),
                    'format' => (string) $row->formato,
                    'concept' => (string) $row->codigo,
                    'name' => (string) ($row->concepto_nombre ?? $row->nombre),
                    'search' => "{$row->formato} {$row->codigo} ".($row->concepto_nombre ?? $row->nombre),
                    'date' => substr((string) $row->fecha, 0, 10),
                    'accounts' => $count,
                    'active' => $row->estado === 'S',
                    'anomalies' => $anomalies,
                ];
            },
            $this->query()->orderByDesc('cab.id')->get()->all(),
        );
    }

    public function find(int $id): ?ConfiguracionConcepto
    {
        $row = $this->query()->where('cab.id', $id)->first();
        if ($row === null) {
            return null;
        }

        return new ConfiguracionConcepto(
            $id,
            (string) $row->formato,
            (string) $row->codigo,
            $row->concepto_nombre,
            substr((string) $row->fecha, 0, 10),
            $row->estado === 'S',
            array_map(CuentaConcepto::fromRow(...), $this->db->table('contexogenaconce_det')->where('codigo', $id)->orderBy('id')->get()->all()),
        );
    }

    /**
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $id): array
    {
        $previous = $this->db->table('contexogenaconce_cab')->where('id', '<', $id)->max('id');
        $next = $this->db->table('contexogenaconce_cab')->where('id', '>', $id)->min('id');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    public function exists(string $format, string $code, int $exceptId = 0): bool
    {
        return $this->db->table('contexogenaconce_cab')->where('formato', $format)->where('codigo', $code)->where('id', '<>', $exceptId)->exists();
    }

    /**
     * The active concepts of the catalog.
     *
     * @return list<array{format: string, code: string, name: string}>
     */
    public function concepts(): array
    {
        return array_map(
            static fn (object $row): array => ['format' => (string) $row->formato, 'code' => (string) $row->codigo, 'name' => (string) $row->nombre],
            $this->db->table('contexogenaconceptos')->where('estado', 'S')->orderBy('codigo')->get(['formato', 'codigo', 'nombre'])->all(),
        );
    }

    /**
     * The accounts that can be added: active Mayor ones of up to eight digits.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        return array_map(
            static fn (object $row): array => ['code' => (string) $row->cuenta, 'name' => trim((string) $row->nombre)],
            $this->db->table('cuentasnicsp')->where('tipo', 'Mayor')->where('estado', 'S')->whereRaw('CHAR_LENGTH(cuenta) <= '.self::ACCOUNT_LENGTH)->orderBy('cuenta')->get(['cuenta', 'nombre'])->all(),
        );
    }

    /**
     * The accounts of the active concepts of a format, which its configuration
     * gives a column to. Those whose concept is not in the catalog are left out.
     * They are saved in this order, by concept as in the legacy screen, and the
     * report reads them in it.
     *
     * @return list<array{concept: string, concept_name: string, account: string, name: string, type: int, type_label: string}>
     */
    public function linesOf(string $format): array
    {
        $rows = $this->query()
            ->join('contexogenaconce_det as det', 'det.codigo', '=', 'cab.id')
            ->where('cab.formato', $format)
            ->where('cab.estado', 'S')
            ->whereNotNull('co.id')
            ->orderBy('cab.codigo')
            ->orderBy('cab.id')
            ->orderBy('det.id')
            ->select('cab.codigo', 'co.nombre as concepto_nombre', 'det.cuenta', 'det.nombre', 'det.tipo')
            ->get();

        return array_map(
            static fn (object $row): array => ['concept' => (string) $row->codigo, 'concept_name' => (string) $row->concepto_nombre] + CuentaConcepto::fromRow($row)->toArray(),
            $rows->all(),
        );
    }

    private function query(): Builder
    {
        return $this->db->table('contexogenaconce_cab as cab')
            ->leftJoin('contexogenaconceptos as co', static fn (JoinClause $join): JoinClause => $join->on('co.codigo', '=', 'cab.codigo')->on('co.formato', '=', 'cab.formato'))
            ->select('cab.id', 'cab.codigo', 'cab.formato', 'cab.nombre', 'cab.estado', 'cab.fecha', 'co.nombre as concepto_nombre');
    }
}
