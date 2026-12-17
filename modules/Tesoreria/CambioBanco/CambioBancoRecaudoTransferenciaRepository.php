<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Pagination;
use App\Query;
use mysqli;
use Throwable;

/**
 * Reads and writes the bank changes of transfer collections: the
 * collection (`tesorecaudotransferencia`, movement 101), the bank lines of
 * its accounting voucher (`comprobante_det`, type 14) and the change log
 * (`tesorecaudotransferencia_banco`). Every value is a bound parameter.
 */
final class CambioBancoRecaudoTransferenciaRepository
{
    use CambioBancoQueries;

    /** The `tipo_mov` of a collection (301 is its reversal). */
    private const string MOVEMENT = '101';

    /** The `comprobante_det.tipo_comp` of a transfer collection's voucher. */
    private const string VOUCHER_TYPE = '14';

    /** The accounts of the bank side of a voucher. */
    private const string BANK_ACCOUNTS = '1110%';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The collections matching the search, newest first, whatever their
     * state (as the legacy screen listed them).
     *
     * @return array{rows: list<RecaudoTransferenciaSummary>, pagination: Pagination}
     */
    public function collections(CambioBancoSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', r.id_recaudo, r.concepto)", 'r.tercero');
        $from = "FROM tesorecaudotransferencia AS r WHERE r.tipo_mov = ? AND r.estado <> ''{$where}";
        array_unshift($parameters, self::MOVEMENT);

        $pagination = new Pagination($this->count($from, $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT r.id_recaudo, r.idcomp, r.mediopago, r.fecha, r.tercero, r.valortotal, r.concepto, r.estado, '.$this->thirdPartyName('r.tercero')." AS nombre_tercero
               {$from}
              ORDER BY r.id_recaudo DESC".$this->limit($pagination),
            $parameters,
        );

        return ['rows' => array_map(RecaudoTransferenciaSummary::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The bank changes matching the search, newest first.
     *
     * @return array{rows: list<CambioBancoRecaudoTransferenciaRecord>, pagination: Pagination}
     */
    public function changes(CambioBancoSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', r.id_recaudo, r.idcomp, r.concepto)", 'r.tercero');
        $from = "FROM tesorecaudotransferencia_banco AS b
                 INNER JOIN tesorecaudotransferencia AS r ON r.id_recaudo = b.id_recaudo AND r.tipo_mov = ?
                 WHERE 1 = 1{$where}";
        array_unshift($parameters, self::MOVEMENT);

        $pagination = new Pagination($this->count($from, $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT b.*, r.fecha AS fecha_recaudo, '.$this->thirdPartyName('r.tercero').' AS nombre_tercero,
                    (SELECT u.nom_usu FROM usuarios AS u WHERE u.cc_usu = b.usuario LIMIT 1) AS nom_usu
               '.$from.'
              ORDER BY b.id DESC'.$this->limit($pagination),
            $parameters,
        );

        return ['rows' => array_map(CambioBancoRecaudoTransferenciaRecord::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The collection as the view shows it, or null when there is none with
     * that number.
     */
    public function collection(int $number): ?BancoRecaudoTransferenciaDetails
    {
        $row = Query::select(
            $this->connection,
            'SELECT r.*, '.$this->thirdPartyName('r.tercero').' AS nombre_tercero FROM tesorecaudotransferencia AS r WHERE r.id_recaudo = ? AND r.tipo_mov = ?',
            [$number, self::MOVEMENT],
        )[0] ?? null;
        if ($row === null) {
            return null;
        }

        $bankAccountNumber = trim((string) $row['ncuentaban']);

        return new BancoRecaudoTransferenciaDetails(
            number: $number,
            fiscalYear: (string) $row['vigencia'],
            date: (string) $row['fecha'],
            status: (string) $row['estado'],
            settlement: (int) $row['idcomp'],
            paymentMedium: trim((string) $row['mediopago']),
            concept: trim((string) $row['concepto']),
            value: (float) $row['valortotal'],
            bank: (string) $row['banco'],
            bankAccountNumber: $bankAccountNumber,
            bankAccount: $bankAccountNumber === '' ? null : (new CuentaBancariaDirectory($this->connection))->findByNumber($bankAccountNumber),
            voucherBankAccounts: $this->voucherBankAccounts($number),
            thirdParty: (string) $row['tercero'],
            thirdPartyName: (string) ($row['nombre_tercero'] ?? ''),
            items: $this->items($number),
            changes: $this->collectionChanges($number),
        );
    }

    /**
     * The collections before and after this one, to step through them.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbours(int $number): array
    {
        $row = Query::select(
            $this->connection,
            'SELECT (SELECT MAX(id_recaudo) FROM tesorecaudotransferencia WHERE tipo_mov = ? AND id_recaudo < ?) AS previous,
                    (SELECT MIN(id_recaudo) FROM tesorecaudotransferencia WHERE tipo_mov = ? AND id_recaudo > ?) AS next',
            [self::MOVEMENT, $number, self::MOVEMENT, $number],
        )[0];

        return [
            'previous' => $row['previous'] === null ? null : (int) $row['previous'],
            'next' => $row['next'] === null ? null : (int) $row['next'],
        ];
    }

    /**
     * Moves the collection and the bank lines of its voucher to the
     * requested account, and logs the change (and its audit entry, when
     * given), all or nothing.
     *
     * @param  string  $user  the user's ID document, as the change log keeps it
     * @param  string  $changedAt  Y-m-d H:i:s
     *
     * @throws InvalidCambioBanco when the collection or its voucher changed meanwhile
     */
    public function record(CambioBancoRecaudoTransferenciaRequest $request, BancoRecaudoTransferenciaDetails $current, string $user, string $changedAt, WriteGuard $guard, ?AuditEntry $audit = null): void
    {
        $voucherAccount = $current->voucherAccount();
        if ($voucherAccount === null) {
            throw new InvalidCambioBanco((string) $current->changeBlocker());
        }

        $this->connection->begin_transaction();
        try {
            $stored = Query::select(
                $this->connection,
                'SELECT banco, ncuentaban FROM tesorecaudotransferencia WHERE id_recaudo = ? AND tipo_mov = ? FOR UPDATE',
                [$current->number, self::MOVEMENT],
            )[0] ?? null;
            if ($stored === null
                || [(string) $stored['banco'], trim((string) $stored['ncuentaban'])] !== [$current->bank, $current->bankAccountNumber]
                || $this->voucherBankAccounts($current->number) !== $current->voucherBankAccounts) {
                throw new InvalidCambioBanco('El banco del recaudo cambió mientras lo editaba. Vuelva a cargarlo.');
            }

            Query::execute(
                $this->connection,
                'UPDATE tesorecaudotransferencia SET ncuentaban = ?, banco = ? WHERE id_recaudo = ? AND tipo_mov = ?',
                [$request->account->number, $request->account->bankDocument, $current->number, self::MOVEMENT],
            );
            try {
                (new ComprobanteStore($this->connection))->reassignLines(new ComprobanteKey((int) self::VOUCHER_TYPE, (int) $current->number), $voucherAccount, $request->account->account, $guard);
            } catch (InvalidComprobanteWrite $e) {
                throw new InvalidCambioBanco($e->getMessage());
            }
            Query::execute(
                $this->connection,
                'INSERT INTO tesorecaudotransferencia_banco (id_recaudo, fecha, usuario, cuentabanco_ant, cuentabanco_nu, concepto)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$current->number, $changedAt, $user, $current->bankAccountNumber, $request->account->number, $request->reason],
            );
            if ($audit !== null) {
                (new AuditLog($this->connection))->record($audit);
            }

            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * @return list<string>
     */
    private function voucherBankAccounts(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT DISTINCT cuenta FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? AND cuenta LIKE ? ORDER BY cuenta',
            [self::VOUCHER_TYPE, $number, self::BANK_ACCOUNTS],
        );

        return array_map(fn (array $row): string => (string) $row['cuenta'], $rows);
    }

    /**
     * @return list<array{code: string, name: string, value: float}>
     */
    private function items(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT d.ingreso, d.valor, (SELECT t.nombre FROM tesoingresos AS t WHERE t.codigo = d.ingreso LIMIT 1) AS nombre
               FROM tesorecaudotransferencia_det AS d
              WHERE d.id_recaudo = ?
              ORDER BY d.id_det',
            [$number],
        );

        return array_map(fn (array $row): array => [
            'code' => (string) $row['ingreso'],
            'name' => (string) ($row['nombre'] ?? ''),
            'value' => (float) $row['valor'],
        ], $rows);
    }

    /**
     * @return list<CambioBancoRecaudoTransferenciaRecord>
     */
    private function collectionChanges(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT b.*, (SELECT u.nom_usu FROM usuarios AS u WHERE u.cc_usu = b.usuario LIMIT 1) AS nom_usu
               FROM tesorecaudotransferencia_banco AS b
              WHERE b.id_recaudo = ?
              ORDER BY b.id',
            [$number],
        );

        return array_map(CambioBancoRecaudoTransferenciaRecord::fromRow(...), $rows);
    }
}
