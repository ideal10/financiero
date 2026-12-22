<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use mysqli;
use Throwable;

/**
 * Creates, edits and annuls one entry of the procurement plan, as
 * paa_model.php and plan-buscarPlanAnualCompras.php did.
 *
 * Changed on purpose (docs/es/almacen/plan-adquisiciones.md): the rules are
 * the bulk load's, an entry in use (UsoPaa) is read-only, and everything is
 * checked, saved and audited in one transaction.
 */
final readonly class RegistroPaaRecorder
{
    public const string AUDIT_FUNCTION = 'Plan anual de adquisiciones';

    private const array FIELDS = [
        'registeredOn' => 'Fecha de creación',
        'startDate' => 'Fecha estimada de inicio',
        'duration' => 'Duración estimada',
        'description' => 'Descripción',
        'method' => 'Modalidad',
        'source' => 'Fuente',
        'total' => 'Valor total estimado',
        'currentYear' => 'Valor estimado en la vigencia',
        'futureYears' => 'Requiere vigencias futuras',
        'futureStatus' => 'Estado de vigencias futuras',
        'responsible' => 'Responsable',
    ];

    private PaaStore $store;

    public function __construct(private mysqli $connection, private PaaCatalog $catalog)
    {
        $this->store = new PaaStore($connection);
    }

    /**
     * @param  string  $userDocument  who registers it
     * @return array{id: int, number: int}
     *
     * @throws InvalidPaa
     */
    public function create(DatosPaa $entry, string $fiscalYear, string $userDocument, AuditContext $audit): array
    {
        if (! in_array($fiscalYear, $this->catalog->fiscalYears(), true)) {
            throw new InvalidPaa('La vigencia no existe o está bloqueada.');
        }

        return $this->transaction(function () use ($entry, $fiscalYear, $userDocument, $audit): array {
            $number = $this->store->nextNumber($fiscalYear);
            // Under the lock, so the same entry sent twice finds the first one.
            $entry->assertValid($this->catalog->validator([$entry->line], $fiscalYear));
            $id = $this->store->insert($number, $fiscalYear, $entry, $userDocument);
            $saved = $this->locked($id);
            $this->record($audit, AuditAction::Create, $saved, new AuditDetail(
                [...$this->context($saved), ...$this->fields($saved)],
                ['Código UNSPSC'],
                self::codes($saved),
            ));

            return ['id' => $id, 'number' => $number];
        });
    }

    /**
     * @throws InvalidPaa
     */
    public function update(int $id, DatosPaa $entry, AuditContext $audit): void
    {
        $this->transaction(function () use ($id, $entry, $audit): void {
            $before = $this->editable($id);
            $entry->assertValid($this->catalog->validator([$entry->line], $before->fiscalYear, $id));
            $this->store->update($id, $entry);
            $after = $this->locked($id);
            $this->record($audit, AuditAction::Edit, $after, AuditDetail::changes(
                $this->context($after),
                $this->fields($before),
                $this->fields($after),
                ['Código UNSPSC'],
                self::codes($before),
                self::codes($after),
            ));
        });
    }

    /**
     * @throws InvalidPaa
     */
    public function annul(int $id, AuditContext $audit): Paa
    {
        return $this->transaction(function () use ($id, $audit): Paa {
            $entry = $this->editable($id);
            $this->store->annul($id);
            $this->record($audit, AuditAction::Annul, $entry, new AuditDetail([
                ...$this->context($entry),
                'Descripción' => $entry->description,
                'Valor total estimado' => AuditDetail::amount($entry->total),
                'Estado' => 'Activo → Anulado',
            ]));

            return $entry;
        });
    }

    /**
     * The entry, locked, when it may still change.
     *
     * @throws InvalidPaa
     */
    private function editable(int $id): Paa
    {
        $entry = $this->locked($id);
        $reason = $entry->lockReason((new UsoPaa($this->connection))->of($entry->number, $entry->fiscalYear), $this->catalog->fiscalYears());
        if ($reason !== '') {
            throw new InvalidPaa($reason);
        }

        return $entry;
    }

    /**
     * @throws InvalidPaa
     */
    private function locked(int $id): Paa
    {
        $row = $this->store->lock($id);

        return $row === null ? throw new InvalidPaa('El PAA no existe.') : Paa::fromRow($row);
    }

    /**
     * @return array<string, string>
     */
    private function context(Paa $entry): array
    {
        return ['PAA' => $entry->number, 'Vigencia' => $entry->fiscalYear];
    }

    /**
     * @return array<string, string>
     */
    private function fields(Paa $entry): array
    {
        return AuditSnapshot::fields([
            ...get_object_vars($entry),
            'duration' => $entry->duration(),
            'method' => array_column($this->catalog->methods(), 'label', 'code')[$entry->method] ?? $entry->method,
            'source' => array_column($this->catalog->sources(), 'label', 'code')[$entry->source] ?? $entry->source,
        ], self::FIELDS);
    }

    /**
     * @return list<list<string>>
     */
    private static function codes(Paa $entry): array
    {
        return array_map(static fn (string $code): array => [$code], $entry->codes);
    }

    private function record(AuditContext $audit, AuditAction $action, Paa $entry, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, $entry->number, $detail));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    private function transaction(callable $work): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $work();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
