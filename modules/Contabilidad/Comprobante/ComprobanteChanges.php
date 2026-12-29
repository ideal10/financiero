<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\PeriodoCerrado;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use Illuminate\Database\Connection;
use mysqli;

/**
 * Creates a voucher from the Crear screen, or saves or annuls one from the
 * voucher search screen, once it passes ComprobanteChangeRules. VoucherStore
 * checks that the user may change documents of its dates: when saving, of
 * both its stored and new dates, so a voucher of a closed period can neither
 * be moved out of it nor into it.
 */
final class ComprobanteChanges
{
    public const string CLOSED_PERIOD = WriteGuard::CLOSED_PERIOD;

    private readonly ComprobanteRepository $vouchers;

    /**
     * @param  mysqli  $connection  the one the voucher is written on
     * @param  Connection  $db  the one it is read on, before and after the write
     */
    public function __construct(private readonly mysqli $connection, private readonly Connection $db)
    {
        $this->vouchers = new ComprobanteRepository($db, new ComprobanteReader($connection));
    }

    /**
     * Creates an active voucher with the next number of its type, logged in
     * the audit log when $audit is given.
     *
     * @param  list<VoucherLine>  $lines
     * @return CabeceraComprobante|string the saved voucher, or why it was not saved
     */
    public function create(string $user, string $type, string $date, string $concept, array $lines, ?AuditContext $audit = null): CabeceraComprobante|string
    {
        $error = ComprobanteChangeRules::createError($type, $this->vouchers->fixedFlag($type), $date, $concept, $lines);
        if ($error !== null) {
            return $error;
        }

        $typeName = (string) $this->vouchers->typeName($type);
        $entry = $audit === null ? null : fn (CabeceraComprobante $header): AuditEntry => ComprobanteAudit::created($audit, new ComprobanteExport($header, $typeName, $lines));

        try {
            return $this->editor($user)->create($type, $date, $concept, $lines, $entry);
        } catch (InvalidComprobanteWrite $e) {
            return $e->getMessage();
        }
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
        $error = ComprobanteChangeRules::updateError(
            $stored,
            $this->vouchers->fixedFlag($type),
            $stored !== null && $this->vouchers->reversal($type, $stored->number) !== null,
            $date,
            $concept,
            $lines,
        );
        if ($error !== null) {
            return $error;
        }

        $entry = $audit === null ? null : ComprobanteAudit::edited($audit, $this->before($stored, $type), $date, $concept, $lines);
        try {
            $this->editor($user)->update($type, $number, $date, $concept, $lines, $entry);
        } catch (InvalidComprobanteWrite $e) {
            return $e->getMessage();
        }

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
        $error = ComprobanteChangeRules::annulError($stored, $this->vouchers->fixedFlag($type));
        if ($error !== null) {
            return $error;
        }

        $entry = $audit === null ? null : ComprobanteAudit::annulled($audit, $this->before($stored, $type));
        try {
            $this->editor($user)->annul($type, $number, $entry);
        } catch (InvalidComprobanteWrite $e) {
            return $e->getMessage();
        }

        return null;
    }

    /**
     * Deletes the voucher with its lines, logged in the audit log when $audit
     * is given. Only for a type whose screen undoes its vouchers this way
     * (the closings): it does not look at who generates the type.
     *
     * @return string|null why it was not deleted, null when it was
     */
    public function delete(string $user, string $type, string $number, ?AuditContext $audit = null): ?string
    {
        $stored = $this->stored($type, $number);
        if ($stored === null) {
            return ComprobanteStore::NOT_FOUND;
        }

        $entry = $audit === null ? null : ComprobanteAudit::deleted($audit, $this->before($stored, $type));
        try {
            $this->editor($user)->delete($type, $number, $entry);
        } catch (InvalidComprobanteWrite $e) {
            return $e->getMessage();
        }

        return null;
    }

    /**
     * The voucher being changed; never the last one of the type, as an empty
     * number would read.
     */
    private function stored(string $type, string $number): ?CabeceraComprobante
    {
        return $number === '' ? null : $this->vouchers->header($type, $number);
    }

    /**
     * The stored voucher with its type name and lines, for the audit log.
     */
    private function before(CabeceraComprobante $stored, string $type): ComprobanteExport
    {
        return new ComprobanteExport($stored, $this->vouchers->typeName($type) ?? '', $this->vouchers->lines($type, $stored->number, new ComprobanteNames($this->db)));
    }

    private function editor(string $user): ComprobanteEditor
    {
        return new ComprobanteEditor($this->connection, WriteGuard::forUser(new PeriodoCerrado($this->connection), $user));
    }
}
