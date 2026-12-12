<?php

declare(strict_types=1);

namespace App\Accounting\Voucher;

use App\Accounting\ClosedPeriod;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use mysqli;

/**
 * Creates a voucher from the Crear screen, or saves or annuls one from the
 * voucher search screen, once it passes VoucherChangeRules and the user may
 * change documents of its date: when saving, of both its stored and new
 * dates, so a voucher of a closed period can neither be moved out of it nor
 * into it.
 */
final class VoucherChanges
{
    public const string CLOSED_PERIOD = 'Fecha de comprobante se encuentra bloqueada!';

    private readonly VoucherRepository $vouchers;

    public function __construct(private readonly mysqli $connection)
    {
        $this->vouchers = new VoucherRepository($connection);
    }

    /**
     * Creates an active voucher with the next number of its type, logged in
     * the audit log when $audit is given.
     *
     * @param  list<VoucherLine>  $lines
     * @return VoucherHeader|string the saved voucher, or why it was not saved
     */
    public function create(string $user, string $type, string $date, string $concept, array $lines, ?AuditContext $audit = null): VoucherHeader|string
    {
        $error = VoucherChangeRules::createError($type, $this->vouchers->fixedFlag($type), $date, $concept, $lines)
            ?? $this->closedPeriodError($user, [$date]);
        if ($error !== null) {
            return $error;
        }

        $typeName = (string) $this->vouchers->typeName($type);
        $entry = $audit === null ? null : fn (VoucherHeader $header): AuditEntry => VoucherAudit::created($audit, new VoucherExport($header, $typeName, $lines));

        return (new VoucherEditor($this->connection))->create($type, $date, $concept, $lines, $entry);
    }

    /**
     * Replaces the voucher's lines, date and concept, logged in the audit
     * log when $audit is given.
     *
     * @param  list<VoucherLine>  $lines
     * @return string|null why it was not saved, null when it was
     */
    public function update(string $user, string $type, string $number, string $date, string $concept, array $lines, ?AuditContext $audit = null): ?string
    {
        $stored = $this->stored($type, $number);
        $error = VoucherChangeRules::updateError(
            $stored,
            $this->vouchers->fixedFlag($type),
            $stored !== null && $this->vouchers->reversal($type, $stored->number) !== null,
            $date,
            $concept,
            $lines,
        ) ?? $this->closedPeriodError($user, [$stored->date, $date]);
        if ($error !== null) {
            return $error;
        }

        $entry = $audit === null ? null : VoucherAudit::edited($audit, $this->before($stored, $type), $date, $concept, $lines);
        (new VoucherEditor($this->connection))->update($type, $number, $date, $concept, $lines, $entry);

        return null;
    }

    /**
     * Marks the voucher annulled, logged in the audit log when $audit is
     * given.
     *
     * @return string|null why it was not annulled, null when it was
     */
    public function annul(string $user, string $type, string $number, ?AuditContext $audit = null): ?string
    {
        $stored = $this->stored($type, $number);
        $error = VoucherChangeRules::annulError($stored, $this->vouchers->fixedFlag($type))
            ?? $this->closedPeriodError($user, [$stored->date]);
        if ($error !== null) {
            return $error;
        }

        $entry = $audit === null ? null : VoucherAudit::annulled($audit, $this->before($stored, $type));
        (new VoucherEditor($this->connection))->annul($type, $number, $entry);

        return null;
    }

    /**
     * The voucher being changed; never the last one of the type, as an empty
     * number would read.
     */
    private function stored(string $type, string $number): ?VoucherHeader
    {
        return $number === '' ? null : $this->vouchers->header($type, $number);
    }

    /**
     * The stored voucher with its type name and lines, for the audit log.
     */
    private function before(VoucherHeader $stored, string $type): VoucherExport
    {
        return new VoucherExport($stored, $this->vouchers->typeName($type) ?? '', $this->vouchers->lines($type, $stored->number, new VoucherNames($this->connection)));
    }

    /**
     * @param  list<string>  $dates
     */
    private function closedPeriodError(string $user, array $dates): ?string
    {
        $period = new ClosedPeriod($this->connection);
        foreach ($dates as $date) {
            if (! $period->isOpenFor($user, $date)) {
                return self::CLOSED_PERIOD;
            }
        }

        return null;
    }
}
