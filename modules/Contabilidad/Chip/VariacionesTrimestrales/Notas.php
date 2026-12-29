<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\VariacionesTrimestrales;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\VariacionesRelativas\NotaCuentaRepository;

/**
 * The notes of the variations (`conta_notas`), the ones the files report. They
 * are read and written as notascontabilidad.php did (NotaCuentaRepository, which
 * Variaciones relativas shares), with the transaction and the audit entry the
 * legacy window did not have.
 */
final readonly class Notas
{
    public const string AUDIT_FUNCTION = 'Notas de variaciones trimestrales CHIP';

    private NotaCuentaRepository $repository;

    public function __construct(private Connection $db)
    {
        $this->repository = new NotaCuentaRepository($db);
    }

    public function find(RangoChip $range, string $account): ?string
    {
        return $this->repository->find($range->year, $range->period->code, $account);
    }

    /**
     * @return array<string, true> by account
     */
    public function accountsWithNotes(RangoChip $range): array
    {
        return $this->repository->accountsWithNotes($range->year, $range->period->code);
    }

    /**
     * The notes of the period as the files carry them: of any module, in the
     * order the database returns them.
     *
     * @return list<array{account: string, text: string, balance: string}>
     */
    public function ofPeriod(RangoChip $range): array
    {
        return $this->db->table('conta_notas')->select('cuenta', 'notas', 'saldofinal')
            ->where('vigencia', $range->year)->where('periodo', $range->period->code)->get()
            ->map(static fn (object $row): array => ['account' => (string) $row->cuenta, 'text' => (string) $row->notas, 'balance' => (string) $row->saldofinal])
            ->all();
    }

    public function save(RangoChip $range, string $account, string $text, float $balance, string $user, DateTimeImmutable $now, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($range, $account, $text, $balance, $user, $now, $audit): void {
            $before = $this->find($range, $account);
            if ($before === null && $text === '') {
                return;
            }
            $this->repository->save($range->year, $range->period->code, $account, $text, $balance, $user, $now);
            $this->record($before === null ? AuditAction::Create : AuditAction::Edit, $range, $account, $before, $text, $audit);
        });
    }

    public function clear(RangoChip $range, string $account, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($range, $account, $audit): void {
            $before = $this->find($range, $account);
            if ($before === null) {
                return;
            }
            $this->repository->clear($range->year, $range->period->code, $account);
            $after = $this->find($range, $account);
            if ($after !== $before) {
                $this->record(AuditAction::Delete, $range, $account, $before, $after ?? '', $audit);
            }
        });
    }

    private function record(AuditAction $action, RangoChip $range, string $account, ?string $before, string $after, AuditContext $audit): void
    {
        $context = ['Cuenta' => $account, 'Vigencia' => (string) $range->year, 'Periodo' => $range->period->name];
        (new ConnectionAuditLog($this->db))->record(new AuditEntry(
            $audit,
            $action,
            self::AUDIT_FUNCTION,
            $account,
            AuditDetail::changes($context, ['Nota' => $before ?? ''], ['Nota' => $after]),
        ));
    }
}
