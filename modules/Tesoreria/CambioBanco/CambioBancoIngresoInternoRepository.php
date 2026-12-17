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
 * Reads and writes the bank changes of internal income receipts: the
 * receipt (`tesosinreciboscaja`, movement 101) with its collection
 * (`tesosinrecaudos`), the bank lines of its accounting voucher
 * (`comprobante_det`, type 25) and the change log
 * (`tesosinreciboscaja_banco`). Every value is a bound parameter.
 */
final class CambioBancoIngresoInternoRepository
{
    use CambioBancoQueries;

    /** The `tipo_mov` of a receipt or collection (301 is its reversal). */
    private const string MOVEMENT = '101';

    /** The `comprobante_det.tipo_comp` of an internal income receipt's voucher. */
    private const string VOUCHER_TYPE = '25';

    /** The receipt's collection, which holds its concept and third party. */
    private const string COLLECTION = 'INNER JOIN tesosinrecaudos AS c ON c.id_recaudo = r.id_recaudo AND c.tipo_mov = r.tipo_mov';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The receipts matching the search, newest first, whatever their state
     * (as the legacy screen listed them).
     *
     * @return array{rows: list<ReciboIngresoInternoSummary>, pagination: Pagination}
     */
    public function receipts(CambioBancoSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', r.id_recibos, c.concepto)", 'c.tercero');
        $from = 'FROM tesosinreciboscaja AS r '.self::COLLECTION." WHERE r.tipo_mov = ? AND r.estado <> ''{$where}";
        array_unshift($parameters, self::MOVEMENT);

        $pagination = new Pagination($this->count($from, $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT r.id_recibos, r.id_recaudo, r.fecha, r.recaudado, r.valor, r.estado, c.concepto, c.tercero, '.$this->thirdPartyName('c.tercero')." AS nombre_tercero
               {$from}
              ORDER BY r.id_recibos DESC".$this->limit($pagination),
            $parameters,
        );

        return ['rows' => array_map(ReciboIngresoInternoSummary::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The bank changes matching the search, newest first.
     *
     * @return array{rows: list<CambioBancoReciboRecord>, pagination: Pagination}
     */
    public function changes(CambioBancoSearch $search): array
    {
        [$where, $parameters] = $this->filters($search, "CONCAT_WS(' ', r.id_recibos, r.id_recaudo, c.concepto)", 'c.tercero');
        $from = 'FROM tesosinreciboscaja_banco AS b
                 INNER JOIN tesosinreciboscaja AS r ON r.id_recibos = b.id_recibos AND r.tipo_mov = ?
                 '.self::COLLECTION."
                 WHERE 1 = 1{$where}";
        array_unshift($parameters, self::MOVEMENT);

        $pagination = new Pagination($this->count($from, $parameters), $search->page, $search->perPage);
        $rows = Query::select(
            $this->connection,
            'SELECT b.*, r.fecha, '.$this->thirdPartyName('c.tercero').' AS nombre_tercero,
                    (SELECT u.nom_usu FROM usuarios AS u WHERE u.cc_usu = b.usuario LIMIT 1) AS nom_usu
               '.$from.'
              ORDER BY b.id DESC'.$this->limit($pagination),
            $parameters,
        );

        return ['rows' => array_map(CambioBancoReciboRecord::fromRow(...), $rows), 'pagination' => $pagination];
    }

    /**
     * The receipt as the view shows it, or null when there is none with
     * that number.
     */
    public function receipt(int $number): ?ReciboIngresoInternoDetails
    {
        $row = Query::select(
            $this->connection,
            'SELECT r.*, c.concepto, c.tercero, '.$this->thirdPartyName('c.tercero').' AS nombre_tercero
               FROM tesosinreciboscaja AS r '.self::COLLECTION.'
              WHERE r.id_recibos = ? AND r.tipo_mov = ?',
            [$number, self::MOVEMENT],
        )[0] ?? null;
        if ($row === null) {
            return null;
        }

        $account = trim((string) $row['cuentabanco']);

        return new ReciboIngresoInternoDetails(
            number: $number,
            fiscalYear: (string) $row['vigencia'],
            date: (string) $row['fecha'],
            status: (string) $row['estado'],
            collectedBy: (string) $row['recaudado'],
            settlement: (int) $row['id_recaudo'],
            concept: trim((string) $row['concepto']),
            value: (float) $row['valor'],
            account: $account,
            bankAccount: $account === '' ? null : (new CuentaBancariaDirectory($this->connection))->find($account),
            voucherPostsToAccount: $account !== '' && $this->voucherPostsTo($number, $account),
            thirdParty: (string) $row['tercero'],
            thirdPartyName: (string) ($row['nombre_tercero'] ?? ''),
            items: $this->items($number),
            changes: $this->receiptChanges($number),
        );
    }

    /**
     * The receipts before and after this one, to step through them.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbours(int $number): array
    {
        $row = Query::select(
            $this->connection,
            'SELECT (SELECT MAX(id_recibos) FROM tesosinreciboscaja WHERE tipo_mov = ? AND id_recibos < ?) AS previous,
                    (SELECT MIN(id_recibos) FROM tesosinreciboscaja WHERE tipo_mov = ? AND id_recibos > ?) AS next',
            [self::MOVEMENT, $number, self::MOVEMENT, $number],
        )[0];

        return [
            'previous' => $row['previous'] === null ? null : (int) $row['previous'],
            'next' => $row['next'] === null ? null : (int) $row['next'],
        ];
    }

    /**
     * Moves the receipt and the lines of its voucher on its bank account to
     * the requested account, and logs the change (and its audit entry, when
     * given), all or nothing.
     *
     * @param  string  $user  the user's ID document, as the change log keeps it
     * @param  string  $changedAt  Y-m-d H:i:s
     *
     * @throws InvalidCambioBanco when the receipt or its voucher changed meanwhile
     */
    public function record(CambioBancoReciboRequest $request, ReciboIngresoInternoDetails $current, string $user, string $changedAt, WriteGuard $guard, ?AuditEntry $audit = null): void
    {
        $this->connection->begin_transaction();
        try {
            $stored = Query::select(
                $this->connection,
                'SELECT cuentabanco, recaudado, estado FROM tesosinreciboscaja WHERE id_recibos = ? AND tipo_mov = ? FOR UPDATE',
                [$current->number, self::MOVEMENT],
            )[0] ?? null;
            if ($stored === null
                || [trim((string) $stored['cuentabanco']), (string) $stored['recaudado'], (string) $stored['estado']] !== [$current->account, $current->collectedBy, $current->status]
                || ! $this->voucherPostsTo($current->number, $current->account)) {
                throw new InvalidCambioBanco('El banco del recibo cambió mientras lo editaba. Vuelva a cargarlo.');
            }

            Query::execute(
                $this->connection,
                'UPDATE tesosinreciboscaja SET cuentabanco = ? WHERE id_recibos = ? AND tipo_mov = ?',
                [$request->account->account, $current->number, self::MOVEMENT],
            );
            try {
                (new ComprobanteStore($this->connection))->reassignLines(new ComprobanteKey((int) self::VOUCHER_TYPE, (int) $current->number), $current->account, $request->account->account, $guard);
            } catch (InvalidComprobanteWrite $e) {
                throw new InvalidCambioBanco($e->getMessage());
            }
            Query::execute(
                $this->connection,
                'INSERT INTO tesosinreciboscaja_banco (id_recibos, fecha_mod, usuario, cuentabanco_ant, cuentabanco_nu, concepto)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$current->number, $changedAt, $user, $current->bankAccountNumber(), $request->account->number, $request->reason],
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

    private function voucherPostsTo(int $number, string $account): bool
    {
        return Query::select(
            $this->connection,
            'SELECT 1 FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? AND cuenta = ? LIMIT 1',
            [self::VOUCHER_TYPE, $number, $account],
        ) !== [];
    }

    /**
     * @return list<array{code: string, name: string, value: float}>
     */
    private function items(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT d.ingreso, d.valor, (SELECT t.nombre FROM tesoingresos AS t WHERE t.codigo = d.ingreso LIMIT 1) AS nombre
               FROM tesosinreciboscaja_det AS d
              WHERE d.id_recibos = ?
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
     * @return list<CambioBancoReciboRecord>
     */
    private function receiptChanges(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT b.*, (SELECT u.nom_usu FROM usuarios AS u WHERE u.cc_usu = b.usuario LIMIT 1) AS nom_usu
               FROM tesosinreciboscaja_banco AS b
              WHERE b.id_recibos = ?
              ORDER BY b.id',
            [$number],
        );

        return array_map(CambioBancoReciboRecord::fromRow(...), $rows);
    }
}
