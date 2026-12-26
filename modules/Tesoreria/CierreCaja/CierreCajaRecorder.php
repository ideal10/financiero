<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Guarda y anula los cierres de caja: `tesocierrecaja` y, por ingreso,
 * `tesocierrecajadetalle`. No escribe comprobantes ni presupuesto, como antes.
 *
 * Se conserva: un solo cierre activo por día, y la vigencia es el año en que se
 * hace, no el del día cerrado.
 *
 * Cambia a propósito (docs/es/tesoreria/cierre-caja.md): los totales se
 * calculan aquí, dentro de la transacción; un día sin recaudo no se cierra; una
 * diferencia exige una observación; y un cierre errado se puede anular.
 */
final class CierreCajaRecorder
{
    public const string AUDIT_FUNCTION = 'Cierre de caja';

    public const string NOTHING_COLLECTED = 'Ese día no tiene recaudos: no hay nada que cerrar.';

    public const string NEEDS_OBSERVATION = 'Lo contado no coincide con lo recaudado: escriba en la observación a qué se debe.';

    public const string NOT_ACTIVE = 'El cierre ya está anulado.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly RecaudoDiaReader $reader,
    ) {
    }

    /**
     * @param  string  $userDocument  quien hace el cierre
     * @return int el número del cierre
     *
     * @throws InvalidCierreCaja si el día ya está cerrado, no tuvo recaudo, cambió desde que se mostró o le falta la observación
     */
    public function create(CierreCaja $closing, string $userDocument, AuditContext $audit): int
    {
        return $this->atomically(function () use ($closing, $userDocument, $audit): int {
            $existing = $this->activeOn($closing->date, lock: true);
            if ($existing !== null) {
                throw new InvalidCierreCaja("Ese día ya está cerrado con el cierre {$existing}. Si está mal, anúlelo y haga otro.");
            }
            $day = $this->reader->read($closing->date);
            if ($day->counted() === []) {
                throw new InvalidCierreCaja(self::NOTHING_COLLECTED);
            }
            if ($day->total() !== $closing->seenTotal) {
                throw new InvalidCierreCaja('El recaudo del día cambió mientras hacía el cierre: ahora suma $'.AuditDetail::amount($day->total()).'. Revíselo y guarde otra vez.');
            }
            if ($closing->observation === '' && $closing->differsFrom($day)) {
                throw new InvalidCierreCaja(self::NEEDS_OBSERVATION);
            }

            $number = $this->insert($closing, $day, $userDocument, substr($audit->recordedAt, 0, 10));
            $incomes = $day->incomes();
            foreach ($incomes as $income) {
                Query::execute(
                    $this->connection,
                    'INSERT INTO tesocierrecajadetalle (id_cierre, fecha, ingreso, nombreingreso, valor) VALUES (?, ?, ?, ?, ?)',
                    [$number, $closing->date, $income['code'], $income['name'], $income['value']],
                );
            }

            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(
                $this->auditedFields($number),
                ['Código', 'Ingreso', 'Valor'],
                array_map(static fn (array $income): array => [$income['code'], $income['name'], AuditDetail::amount($income['value'])], $incomes),
            ));

            return $number;
        });
    }

    /**
     * Anula un cierre: el día queda libre para cerrarlo otra vez. No toca los
     * recibos.
     *
     * @throws InvalidCierreCaja si no existe o ya está anulado
     */
    public function annul(int $number, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $audit): void {
            $row = Query::select($this->connection, 'SELECT estado FROM tesocierrecaja WHERE id_cierre = ? FOR UPDATE', [$number])[0]
                ?? throw new InvalidCierreCaja("El cierre {$number} no existe.");
            if ($row['estado'] !== 'S') {
                throw new InvalidCierreCaja(self::NOT_ACTIVE);
            }
            Query::execute($this->connection, "UPDATE tesocierrecaja SET estado = 'N' WHERE id_cierre = ?", [$number]);

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail($this->auditedFields($number) + ['Estado' => 'Cerrado → Anulado']));
        });
    }

    /**
     * El número del cierre activo de un día, o null si no se ha cerrado.
     */
    public function activeOn(string $date, bool $lock = false): ?int
    {
        $row = Query::select($this->connection, "SELECT id_cierre FROM tesocierrecaja WHERE fechacierre = ? AND estado = 'S' LIMIT 1".($lock ? ' FOR UPDATE' : ''), [$date])[0] ?? null;

        return $row === null ? null : (int) $row['id_cierre'];
    }

    private function insert(CierreCaja $closing, RecaudoDia $day, string $userDocument, string $today): int
    {
        $columns = [
            'fecha' => $today,
            'fechacierre' => $closing->date,
            'vigencia' => substr($today, 0, 4),
            'billetes' => $closing->bills,
            'monedas' => $closing->coins,
            'cheques' => $closing->checks,
            'consignaciones' => $closing->deposits,
            'totalconteo' => $closing->counted(),
            'totrecaudo' => $day->total(),
            'totefectivo' => $day->total(isCash: true),
            'totbancos' => $day->total(isCash: false),
            'totpredial' => $day->total(ReciboDia::PROPERTY_TAX),
            'totpredialefe' => $day->total(ReciboDia::PROPERTY_TAX, true),
            'totpredialban' => $day->total(ReciboDia::PROPERTY_TAX, false),
            'totindustria' => $day->total(ReciboDia::INDUSTRY_AND_COMMERCE),
            'totindustriaefe' => $day->total(ReciboDia::INDUSTRY_AND_COMMERCE, true),
            'totindustriaban' => $day->total(ReciboDia::INDUSTRY_AND_COMMERCE, false),
            'tototros' => $day->total(ReciboDia::OTHER),
            'tototrosefe' => $day->total(ReciboDia::OTHER, true),
            'tototrosban' => $day->total(ReciboDia::OTHER, false),
            'estado' => 'S',
            'usuario' => $userDocument,
            'observacion' => $closing->observation,
        ];
        Query::execute(
            $this->connection,
            'INSERT INTO tesocierrecaja ('.implode(', ', array_keys($columns)).') VALUES ('.implode(', ', array_fill(0, count($columns), '?')).')',
            array_values($columns),
        );

        return (int) $this->connection->insert_id;
    }

    /**
     * Lo guardado, leído de la base, para la auditoría.
     *
     * @return array<string, string>
     */
    private function auditedFields(int $number): array
    {
        $row = Query::select($this->connection, 'SELECT * FROM tesocierrecaja WHERE id_cierre = ?', [$number])[0];
        $fields = ['Cierre' => (string) $number, 'Día cerrado' => (string) $row['fechacierre']];
        foreach ([
            'billetes' => 'Billetes', 'monedas' => 'Monedas', 'cheques' => 'Cheques', 'consignaciones' => 'Consignaciones',
            'totalconteo' => 'Total contado', 'totrecaudo' => 'Total recaudado', 'totefectivo' => 'Recaudado en caja', 'totbancos' => 'Recaudado en bancos',
        ] as $column => $label) {
            $fields[$label] = AuditDetail::amount((float) $row[$column]);
        }

        return $fields + [
            'Diferencia' => AuditDetail::amount(round((float) $row['totalconteo'] - (float) $row['totrecaudo'], 2)),
            'Observación' => $row['observacion'] !== '' ? (string) $row['observacion'] : AuditDetail::EMPTY,
        ];
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
