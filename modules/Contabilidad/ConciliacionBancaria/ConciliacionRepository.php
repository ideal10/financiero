<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * What the Conciliación bancaria screen reads and writes around the
 * reconciliation itself, with the queries of the legacy screen
 * (contabilidad_vue/procesos ConciliacionModel and the helpers it called):
 *
 * - the bank accounts it can reconcile;
 * - the notes on the differences (`conciliacion_registros`): one voucher's
 *   ('D') or the account's general ones ('G');
 * - the bank statements uploaded (`cont_extractos_conciliacion`);
 * - the people who sign its PDF (`firmaspdf_det` 14).
 */
final class ConciliacionRepository
{
    /** The `firmaspdf` set of the bank reconciliation PDF. */
    private const string SIGNATURE_SET = '14';

    /** What a date the database cannot read is stored as, as MySQL did with the legacy values. */
    private const string ZERO_DATE = '0000-00-00';

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The NICSP auxiliary accounts linked to a bank account, in the database's
     * order.
     *
     * @return list<array{code: string, name: string, bank_account: string, holder: string, holder_name: string, type: string}>
     */
    public function bankAccounts(): array
    {
        $rows = $this->rows(
            $this->db->table('cuentasnicsp as nic')
                ->select('nic.cuenta', 'nic.nombre', 'ban.ncuentaban', 'ban.tercero', 'ban.tipo')
                ->selectRaw('(SELECT t.razonsocial FROM terceros t WHERE t.cedulanit = ban.tercero LIMIT 1) AS banco')
                ->join('tesobancosctas as ban', 'ban.cuenta', '=', 'nic.cuenta')
                ->where('nic.tipo', 'Auxiliar')
                ->where('nic.estado', 'S'),
        );

        return array_map(fn (array $row): array => [
            'code' => (string) $row['cuenta'],
            'name' => (string) $row['nombre'],
            'bank_account' => (string) $row['ncuentaban'],
            'holder' => (string) $row['tercero'],
            'holder_name' => (string) $row['banco'],
            'type' => (string) $row['tipo'],
        ], $rows);
    }

    /**
     * The notes of a voucher on the account ('D', by its type and number) or,
     * for any other note type, all the account's general notes whatever their
     * date.
     *
     * @return list<array{id: int, note: string, debit: float, credit: float, date: string}>
     */
    public function notes(string $account, string $noteType, string $voucherType = '', string $voucherNumber = ''): array
    {
        $query = $this->db->table('conciliacion_registros')
            ->select('id', 'nota', 'debito', 'credito', 'fechaaux')
            ->where('cuenta', $account);
        $rows = $this->rows($noteType === 'D'
            ? $query->where('num_comprobante', $voucherNumber)->where('tipo_comprobante', $voucherType)->where('tiponota', 'D')
            : $query->where('tiponota', 'G'));

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'note' => (string) $row['nota'],
            'debit' => (float) $row['debito'],
            'credit' => (float) $row['credito'],
            'date' => (string) ($row['fechaaux'] ?? ''),
        ], $rows);
    }

    /**
     * Every note of the account, whatever its date, the general ones first,
     * as the PDF lists them.
     *
     * @return list<array{date: string, type: string, voucher_name: string, voucher_number: string, note: string, debit: float, credit: float}>
     */
    public function allNotes(string $account): array
    {
        $rows = $this->rows(
            $this->db->table('conciliacion_registros')
                ->select('num_comprobante', 'nom_comprobante', 'nota', 'tiponota', 'debito', 'credito', 'fechaaux')
                ->where('cuenta', $account)
                ->orderByDesc('tiponota'),
        );

        return array_map(fn (array $row): array => [
            'date' => (string) ($row['fechaaux'] ?? ''),
            'type' => (string) $row['tiponota'],
            'voucher_name' => (string) $row['nom_comprobante'],
            'voucher_number' => (string) $row['num_comprobante'],
            'note' => (string) $row['nota'],
            'debit' => (float) $row['debito'],
            'credit' => (float) $row['credito'],
        ], $rows);
    }

    /**
     * Adds a note: the value goes to the debit when the movement is 'debito'
     * and to the credit otherwise (no movement chosen included).
     *
     * @param  string  $date  Y-m-d; anything else is stored as a zero date
     * @param  string  $auxiliaryDate  Y-m-d; anything else is stored as a zero date
     * @return int the note's id
     */
    public function addNote(
        string $account,
        string $noteType,
        string $voucherType,
        string $voucherNumber,
        string $voucherName,
        string $date,
        string $note,
        string $movement,
        float $value,
        string $auxiliaryDate,
    ): int {
        return (int) $this->db->table('conciliacion_registros')->insertGetId([
            'tipo_comprobante' => (int) $voucherType,
            'fecha' => self::storedDate($date),
            'cuenta' => $account,
            'num_comprobante' => (int) $voucherNumber,
            'nom_comprobante' => $voucherName,
            'nota' => $note,
            'estado' => 'S',
            'tiponota' => $noteType,
            'debito' => $movement === 'debito' ? $value : 0.0,
            'credito' => $movement === 'debito' ? 0.0 : $value,
            'fechaaux' => self::storedDate($auxiliaryDate),
        ]);
    }

    public function deleteNote(int $id): void
    {
        $this->db->table('conciliacion_registros')->where('id', $id)->delete();
    }

    /**
     * The file of the latest active statement uploaded for exactly the
     * period, blank with none.
     */
    public function latestStatementFile(string $account, string $dateFrom, string $dateTo): string
    {
        $row = $this->rows(
            $this->db->table('cont_extractos_conciliacion')
                ->select('archivo')
                ->where('cuenta', $account)
                ->where('fechaini', $dateFrom)
                ->where('fechafin', $dateTo)
                ->where('estado', 'S')
                ->orderByDesc('id')
                ->limit(1),
        )[0] ?? null;

        return (string) ($row['archivo'] ?? '');
    }

    /**
     * The active statements uploaded for exactly the period, the latest first,
     * with the name of the user who uploaded each.
     *
     * @return list<array{id: int, file: string, balance: string, user: string, user_name: string, created: string}>
     */
    public function statements(string $account, string $dateFrom, string $dateTo): array
    {
        $rows = $this->rows(
            $this->db->table('cont_extractos_conciliacion')
                ->select('id', 'archivo', 'saldo', 'usuario', 'creado')
                ->where('cuenta', $account)
                ->where('fechaini', $dateFrom)
                ->where('fechafin', $dateTo)
                ->where('estado', 'S')
                ->orderByDesc('id'),
        );

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'file' => (string) $row['archivo'],
            'balance' => (string) $row['saldo'],
            'user' => (string) $row['usuario'],
            'user_name' => $this->thirdPartyName((string) $row['usuario']),
            'created' => (string) $row['creado'],
        ], $rows);
    }

    /**
     * The account and dates of an uploaded statement, null when there is none
     * with that id.
     *
     * @return array{account: string, date_from: string, date_to: string}|null
     */
    public function statementPeriod(int $id): ?array
    {
        $row = $this->rows($this->db->table('cont_extractos_conciliacion')->select('cuenta', 'fechaini', 'fechafin')->where('id', $id)->limit(1))[0] ?? null;

        return $row === null ? null : [
            'account' => (string) $row['cuenta'],
            'date_from' => (string) $row['fechaini'],
            'date_to' => (string) $row['fechafin'],
        ];
    }

    public function deleteStatement(int $id): void
    {
        $this->db->table('cont_extractos_conciliacion')->where('id', $id)->delete();
    }

    /**
     * Records an uploaded statement for the period as the legacy screen did:
     * deactivates the account's statements within the period, adds this one
     * with the next id, and replaces the period's reconciliation header with
     * the balances on the screen.
     *
     * @param  string  $file  the stored file name, blank when the upload failed
     * @param  string  $today  Y-m-d
     */
    public function recordStatement(
        string $account,
        string $dateFrom,
        string $dateTo,
        string $file,
        float $statementBalance,
        float $calculatedBalance,
        float $difference,
        string $userDocument,
        string $today,
    ): void {
        $nextId = (int) ($this->rows($this->db->table('cont_extractos_conciliacion')->selectRaw('MAX(CONVERT(id, INT)) AS id'))[0]['id'] ?? 0) + 1;

        $this->db->table('cont_extractos_conciliacion')
            ->where('cuenta', $account)
            ->where('fechaini', '>=', $dateFrom)
            ->where('fechafin', '<=', $dateTo)
            ->update(['estado' => 'N']);
        $this->db->table('cont_extractos_conciliacion')->insert([
            'id' => $nextId,
            'cuenta' => $account,
            'archivo' => $file,
            'saldo' => $statementBalance,
            'fechaini' => $dateFrom,
            'fechafin' => $dateTo,
            'usuario' => $userDocument,
            'creado' => $today,
            'estado' => 'S',
        ]);
        $this->db->table('conciliacion_cab')
            ->where('cuenta', $account)
            ->where('periodo1', $dateFrom)
            ->where('periodo2', $dateTo)
            ->delete();
        $this->db->table('conciliacion_cab')->insert([
            'cuenta' => $account,
            'extractobanc' => $statementBalance,
            'extractocalc' => $calculatedBalance,
            'diferencia' => $difference,
            'fecha' => $today,
            'vigencia' => substr($today, 0, 4),
            'periodo1' => $dateFrom,
            'periodo2' => $dateTo,
        ]);
    }

    /**
     * The active signers of the PDF; it prints the first two.
     *
     * @return list<Signatory>
     */
    public function signatories(): array
    {
        $rows = $this->rows(
            $this->db->table('firmaspdf_det')
                ->select('funcionario', 'nomcargo')
                ->where('idfirmas', self::SIGNATURE_SET)
                ->where('estado', 'S'),
        );

        return array_map(fn (array $row): Signatory => new Signatory((string) $row['funcionario'], (string) $row['nomcargo']), $rows);
    }

    /**
     * The name of a user (`usuarios.nom_usu`), blank when there is none.
     */
    public function userName(string $document): string
    {
        $row = $this->rows($this->db->table('usuarios')->select('nom_usu')->where('cc_usu', $document)->limit(1))[0] ?? null;

        return (string) ($row['nom_usu'] ?? '');
    }

    /**
     * The name of the first third party whose document starts with
     * $document, as the legacy getNombreTercero() looked it up.
     */
    private function thirdPartyName(string $document): string
    {
        $row = $this->rows(
            $this->db->table('terceros')
                ->selectRaw("CASE WHEN razonsocial IS NULL OR razonsocial = ''
                         THEN CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2)
                         ELSE razonsocial END AS nombre")
                ->where('cedulanit', 'like', $document.'%')
                ->limit(1),
        )[0] ?? null;

        return $row === null ? '' : (string) preg_replace('/\s+/', ' ', trim((string) $row['nombre']));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    private static function storedDate(string $date): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : self::ZERO_DATE;
    }
}
