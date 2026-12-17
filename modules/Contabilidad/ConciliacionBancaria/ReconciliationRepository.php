<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Pdf\Signatory;
use App\Query;
use mysqli;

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
final class ReconciliationRepository
{
    /** The `firmaspdf` set of the bank reconciliation PDF. */
    private const string SIGNATURE_SET = '14';

    /** What a date the database cannot read is stored as, as MySQL did with the legacy values. */
    private const string ZERO_DATE = '0000-00-00';

    public function __construct(private readonly mysqli $entity)
    {
    }

    /**
     * The NICSP auxiliary accounts linked to a bank account, in the database's
     * order.
     *
     * @return list<array{code: string, name: string, bank_account: string}>
     */
    public function bankAccounts(): array
    {
        $rows = Query::select(
            $this->entity,
            "SELECT nic.cuenta, nic.nombre, ban.ncuentaban
               FROM cuentasnicsp nic
              INNER JOIN tesobancosctas AS ban ON ban.cuenta = nic.cuenta
              WHERE nic.tipo = 'Auxiliar' AND nic.estado = 'S'",
        );

        return array_map(fn (array $row): array => [
            'code' => (string) $row['cuenta'],
            'name' => (string) $row['nombre'],
            'bank_account' => (string) $row['ncuentaban'],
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
        $rows = $noteType === 'D'
            ? Query::select(
                $this->entity,
                "SELECT id, nota, debito, credito, fechaaux FROM conciliacion_registros
                  WHERE cuenta = ? AND num_comprobante = ? AND tipo_comprobante = ? AND tiponota = 'D'",
                [$account, $voucherNumber, $voucherType],
            )
            : Query::select(
                $this->entity,
                "SELECT id, nota, debito, credito, fechaaux FROM conciliacion_registros WHERE cuenta = ? AND tiponota = 'G'",
                [$account],
            );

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
        $rows = Query::select(
            $this->entity,
            'SELECT num_comprobante, nom_comprobante, nota, tiponota, debito, credito, fechaaux
               FROM conciliacion_registros WHERE cuenta = ? ORDER BY tiponota DESC',
            [$account],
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
        Query::execute(
            $this->entity,
            "INSERT INTO conciliacion_registros (tipo_comprobante, fecha, cuenta, num_comprobante, nom_comprobante, nota, estado, tiponota, debito, credito, fechaaux)
             VALUES (?, ?, ?, ?, ?, ?, 'S', ?, ?, ?, ?)",
            [
                (int) $voucherType, self::storedDate($date), $account, (int) $voucherNumber, $voucherName, $note, $noteType,
                $movement === 'debito' ? $value : 0.0, $movement === 'debito' ? 0.0 : $value, self::storedDate($auxiliaryDate),
            ],
        );

        return (int) $this->entity->insert_id;
    }

    public function deleteNote(int $id): void
    {
        Query::execute($this->entity, 'DELETE FROM conciliacion_registros WHERE id = ?', [$id]);
    }

    /**
     * The file of the latest active statement uploaded for exactly the
     * period, blank with none.
     */
    public function latestStatementFile(string $account, string $dateFrom, string $dateTo): string
    {
        $row = Query::select(
            $this->entity,
            "SELECT archivo FROM cont_extractos_conciliacion
              WHERE cuenta = ? AND fechaini = ? AND fechafin = ? AND estado = 'S' ORDER BY id DESC LIMIT 1",
            [$account, $dateFrom, $dateTo],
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
        $rows = Query::select(
            $this->entity,
            "SELECT id, archivo, saldo, usuario, creado FROM cont_extractos_conciliacion
              WHERE cuenta = ? AND fechaini = ? AND fechafin = ? AND estado = 'S' ORDER BY id DESC",
            [$account, $dateFrom, $dateTo],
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
        $row = Query::select($this->entity, 'SELECT cuenta, fechaini, fechafin FROM cont_extractos_conciliacion WHERE id = ? LIMIT 1', [$id])[0] ?? null;

        return $row === null ? null : [
            'account' => (string) $row['cuenta'],
            'date_from' => (string) $row['fechaini'],
            'date_to' => (string) $row['fechafin'],
        ];
    }

    public function deleteStatement(int $id): void
    {
        Query::execute($this->entity, 'DELETE FROM cont_extractos_conciliacion WHERE id = ?', [$id]);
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
        $nextId = (int) (Query::select($this->entity, 'SELECT MAX(CONVERT(id, INT)) AS id FROM cont_extractos_conciliacion')[0]['id'] ?? 0) + 1;

        Query::execute(
            $this->entity,
            "UPDATE cont_extractos_conciliacion SET estado = 'N' WHERE cuenta = ? AND fechaini >= ? AND fechafin <= ?",
            [$account, $dateFrom, $dateTo],
        );
        Query::execute(
            $this->entity,
            "INSERT INTO cont_extractos_conciliacion (id, cuenta, archivo, saldo, fechaini, fechafin, usuario, creado, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S')",
            [$nextId, $account, $file, $statementBalance, $dateFrom, $dateTo, $userDocument, $today],
        );
        Query::execute(
            $this->entity,
            'DELETE FROM conciliacion_cab WHERE cuenta = ? AND periodo1 = ? AND periodo2 = ?',
            [$account, $dateFrom, $dateTo],
        );
        Query::execute(
            $this->entity,
            'INSERT INTO conciliacion_cab (cuenta, extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$account, $statementBalance, $calculatedBalance, $difference, $today, substr($today, 0, 4), $dateFrom, $dateTo],
        );
    }

    /**
     * The active signers of the PDF; it prints the first two.
     *
     * @return list<Signatory>
     */
    public function signatories(): array
    {
        $rows = Query::select(
            $this->entity,
            "SELECT funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas = ? AND estado = 'S'",
            [self::SIGNATURE_SET],
        );

        return array_map(fn (array $row): Signatory => new Signatory((string) $row['funcionario'], (string) $row['nomcargo']), $rows);
    }

    /**
     * The name of a user (`usuarios.nom_usu`), blank when there is none.
     */
    public function userName(string $document): string
    {
        $row = Query::select($this->entity, 'SELECT nom_usu FROM usuarios WHERE cc_usu = ? LIMIT 1', [$document])[0] ?? null;

        return (string) ($row['nom_usu'] ?? '');
    }

    /**
     * The name of the first third party whose document starts with
     * $document, as the legacy getNombreTercero() looked it up.
     */
    private function thirdPartyName(string $document): string
    {
        $row = Query::select(
            $this->entity,
            "SELECT CASE WHEN razonsocial IS NULL OR razonsocial = ''
                         THEN CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2)
                         ELSE razonsocial END AS nombre
               FROM terceros WHERE cedulanit LIKE ? LIMIT 1",
            [$document.'%'],
        )[0] ?? null;

        return $row === null ? '' : (string) preg_replace('/\s+/', ' ', trim((string) $row['nombre']));
    }

    private static function storedDate(string $date): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : self::ZERO_DATE;
    }
}
