<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Tesoreria\RecaudoAdiciones\IngresosRecaudados;
use mysqli;
use Throwable;

/**
 * Edita un superávit activo: la fecha, el concepto y el valor de sus líneas.
 *
 * Una línea sube hasta lo que el acto adicionó para ese ingreso y no han
 * recaudado los demás superávit ni las otras líneas iguales de este; si ya
 * tenía más, puede quedar como está. El total se vuelve a sumar solo si cambia
 * un valor: hay superávit viejos con menos líneas que su total, y cambiarles el
 * concepto no debe cambiarles el valor.
 */
final class SuperavitEditor
{
    public const string NOT_ACTIVE = 'Solo se pueden editar los superávit activos.';

    public const string NO_CHANGES = 'No hay cambios para guardar.';

    private const array HEADER_LABELS = ['fecha' => 'Fecha', 'concepto' => 'Concepto', 'valor' => 'Valor'];

    private const array LINE_LABELS = ['rubro' => 'Rubro', 'fuente' => 'Fuente', 'valor' => 'Valor'];

    public function __construct(
        private readonly mysqli $connection,
        private readonly SuperavitCatalog $catalog,
        private readonly FechaSuperavit $dates,
    ) {
    }

    /**
     * Hasta dónde puede subir cada línea, por su id.
     *
     * @return array<int, float>
     */
    public function ceilings(int $number): array
    {
        $header = $this->header($number);

        return $header === null ? [] : $this->ceilingsOf($number, $header, $this->lines($number));
    }

    /**
     * @throws InvalidSuperavit
     */
    public function edit(SuperavitEdicion $edit, AuditContext $audit): void
    {
        $this->connection->begin_transaction();
        try {
            $header = $this->header($edit->number, lock: true);
            if ($header === null) {
                throw new InvalidSuperavit("El superávit {$edit->number} no existe.");
            }
            if ($header['estado'] !== SuperavitDetail::ACTIVE) {
                throw new InvalidSuperavit(self::NOT_ACTIVE);
            }
            Query::select($this->connection, 'SELECT id_acuerdo FROM ccpetacuerdos WHERE id_acuerdo = ? FOR UPDATE', [(string) $header['id_acuerdo']]);
            $agreement = $this->catalog->agreement((int) $header['id_acuerdo']);
            $refusal = $this->dates->refusal($edit->date, $agreement, $edit->number, (string) $header['fecha']);
            if ($refusal !== '') {
                throw new InvalidSuperavit($refusal);
            }

            $lines = $this->lines($edit->number);
            $updates = $this->updates($edit, $header, $lines);
            if ($updates === [] && $edit->date === $header['fecha'] && $edit->concept === trim((string) $header['concepto'])) {
                throw new InvalidSuperavit(self::NO_CHANGES);
            }
            foreach ($updates as $id => $value) {
                Query::execute($this->connection, 'UPDATE tesosuperavit_det SET valor = ? WHERE id = ?', [(string) $value, (string) $id]);
            }
            $after = $this->lines($edit->number);
            $total = $updates === [] ? (float) $header['valor'] : round(array_sum(array_map(floatval(...), array_column($after, 'valor'))), 2);
            if ($updates !== [] && $total <= 0) {
                throw new InvalidSuperavit(SuperavitRecorder::NO_VALUE);
            }
            Query::execute(
                $this->connection,
                'UPDATE tesosuperavit SET fecha = ?, concepto = ?, valor = ? WHERE id = ?',
                [$edit->date, $edit->concept, (string) $total, (string) $edit->number],
            );
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Edit,
                SuperavitRecorder::AUDIT_FUNCTION,
                (string) $edit->number,
                AuditDetail::changes(
                    ['Superávit' => (string) $edit->number],
                    self::fields($header),
                    self::fields($this->header($edit->number) ?? []),
                    array_values(self::LINE_LABELS),
                    self::cells($lines),
                    self::cells($after),
                ),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * Los valores que cambian, ya revisados.
     *
     * @param  array<string, mixed>  $header
     * @param  list<array<string, mixed>>  $lines
     * @return array<int, float> por id de la línea
     */
    private function updates(SuperavitEdicion $edit, array $header, array $lines): array
    {
        $ceilings = $this->ceilingsOf($edit->number, $header, $lines);
        $updates = [];
        foreach ($lines as $line) {
            $id = (int) $line['id'];
            if (isset($edit->values[$id]) && round($edit->values[$id], 2) !== round((float) $line['valor'], 2)) {
                $updates[$id] = Superavit::checkedValue($edit->values[$id], $ceilings[$id]);
            }
        }

        return $updates;
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  list<array<string, mixed>>  $lines
     * @return array<int, float>
     */
    private function ceilingsOf(int $number, array $header, array $lines): array
    {
        $available = $this->catalog->available((int) $header['id_acuerdo'], (string) $header['vigencia'], $number);
        $own = [];
        foreach ($lines as $line) {
            $key = IngresosRecaudados::keyOf($line, 'rubro', 'vigencia_gasto');
            $own[$key] = ($own[$key] ?? 0.0) + (float) $line['valor'];
        }
        $ceilings = [];
        foreach ($lines as $line) {
            $key = IngresosRecaudados::keyOf($line, 'rubro', 'vigencia_gasto');
            $value = (float) $line['valor'];
            $ceilings[(int) $line['id']] = max($value, round(($available[$key] ?? 0.0) - ($own[$key] - $value), 2));
        }

        return $ceilings;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function header(int $number, bool $lock = false): ?array
    {
        return Query::select($this->connection, 'SELECT id_acuerdo, fecha, vigencia, concepto, valor, estado FROM tesosuperavit WHERE id = ?'.($lock ? ' FOR UPDATE' : ''), [(string) $number])[0] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lines(int $number): array
    {
        return Query::select($this->connection, 'SELECT id, rubro, fuente, seccion_presupuestal, medio_pago, vigencia_gasto, valor FROM tesosuperavit_det WHERE id_tesosuperavit = ? ORDER BY id', [(string) $number]);
    }

    /**
     * @param  array<string, mixed>  $header
     * @return array<string, string>
     */
    private static function fields(array $header): array
    {
        return AuditSnapshot::fields(['valor' => number_format((float) ($header['valor'] ?? 0), 2)] + $header, self::HEADER_LABELS);
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<list<string>>
     */
    private static function cells(array $lines): array
    {
        return AuditSnapshot::lines(array_map(static fn (array $line): array => ['valor' => number_format((float) $line['valor'], 2)] + $line, $lines), self::LINE_LABELS);
    }
}
