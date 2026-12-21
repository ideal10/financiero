<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\LegacyNumber;
use App\Query;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Saves an unclassified collection as the Guardar button of
 * teso-sinidentificar.php did: the collection (`tesosinidentificar`,
 * movement 201), its lines (`tesosinidentificar_det`) and its voucher
 * (type 27, with the collection's number).
 *
 * It writes the same rows as the legacy screen, including what the legacy
 * screen did oddly, so a fix is a deliberate change:
 * - the user is checked against the period lock of the collection's date
 *   before anything else, and a number already used is refused after it;
 * - the header takes the user's fiscal year, not the date's, the bank
 *   holder's NIT as its bank and the sum of the typed values, not what the
 *   income's percentage books, as its total;
 * - the voucher gets, for each line, each row of the latest version of the
 *   income (`tesoingresos_det`) and each account of the income's concept
 *   (module 4, type C) of the latest parametrization dated on or before
 *   the collection (the latest of the concept, whatever the cost center),
 *   when the account is of the collection's cost center and marked as
 *   credit-side (`debito = 'N'`): a credit to that account and a debit to
 *   the bank account, both of value x percentage / 100, described with the
 *   upper-cased name of the income;
 * - the voucher's header carries the sums of its lines as debit and credit;
 * - without a voucher line nothing is saved, as the voucher store refuses a
 *   voucher without them.
 *
 * Unlike the legacy screen, everything is saved in one transaction: a line
 * that cannot be saved no longer leaves the collection half written.
 */
final class RecaudoRecorder
{
    public const int VOUCHER_TYPE = 27;

    public const string MOVEMENT = '201';

    public const string NOT_ALLOWED = 'No Tiene los Permisos para Modificar este Documento';

    public const string NUMBER_TAKEN = 'Ya Existe un Recibo con este numero';

    public function __construct(
        private readonly mysqli $connection,
        private readonly RecaudoCatalog $catalog,
    ) {
    }

    /**
     * @param  string  $userName  who saves it (`$_SESSION['usuario']`), kept in the header
     * @return int the collection's number
     *
     * @throws InvalidRecaudo when the user may not change documents of the date or the number is taken
     * @throws InvalidComprobanteWrite when the voucher store refuses the voucher
     */
    public function record(Recaudo $collection, WriteGuard $guard, string $userName): int
    {
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($guard->userDocument, $collection->date)) {
            throw new InvalidRecaudo(self::NOT_ALLOWED);
        }
        if ($this->catalog->exists($collection->number)) {
            throw new InvalidRecaudo(self::NUMBER_TAKEN);
        }
        $this->refuseUnparametrized($collection);

        $this->connection->begin_transaction();
        try {
            $this->save($collection, $guard, $userName);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $collection->number;
    }

    /**
     * Refuses a collection whose income cannot be posted as parametrized: the
     * voucher is built from the lines of the income (`tesoingresos_det`) and
     * the accounts of their concepts marked N, and an income without lines,
     * with a percentage that does not add up or with a concept without such
     * an account would leave its part of the voucher out without a word.
     *
     * @throws InvalidRecaudo
     */
    private function refuseUnparametrized(Recaudo $collection): void
    {
        $refusal = IngresoParametrizacionCheck::forMysqli($this->connection)->refusal(
            array_values(array_unique(array_map(static fn ($line): string => $line->incomeCode, $collection->lines))),
            AccountMark::DebitNo,
            false,
            $collection->date,
        );
        if ($refusal !== null) {
            throw new InvalidRecaudo($refusal);
        }
    }

    private function save(Recaudo $collection, WriteGuard $guard, string $userName): void
    {
        (new ComprobanteStore($this->connection))->create(
            self::VOUCHER_TYPE,
            $collection->number,
            $collection->date,
            strtoupper($collection->concept),
            $this->voucherLines($collection),
            CabeceraTotals::DebitCredit,
            $guard,
        );

        Query::execute(
            $this->connection,
            "INSERT INTO tesosinidentificar (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, tipo_mov, usuario)
             VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?)",
            [
                $collection->number,
                $collection->date,
                (new VigenciaUsuario($this->connection))->of($guard->userDocument),
                $collection->bankHolder,
                $collection->bankAccountNumber,
                strtoupper($collection->concept),
                $collection->thirdParty,
                $collection->costCenter,
                (string) $collection->total(),
                self::MOVEMENT,
                $userName,
            ],
        );
        foreach ($collection->lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesosinidentificar_det (id_recaudo, ingreso, valor, estado, tipo_mov) VALUES (?, ?, ?, 'S', ?)",
                [$collection->number, $line->incomeCode, $line->value, self::MOVEMENT],
            );
        }
    }

    /**
     * @return list<ComprobanteLine>
     */
    private function voucherLines(Recaudo $collection): array
    {
        $voucherLines = [];
        foreach ($collection->lines as $line) {
            $detail = 'Ingreso por Identificar '.strtoupper($line->incomeName);
            $incomes = Query::select(
                $this->connection,
                'SELECT concepto, porcentaje FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?) ORDER BY id_det',
                [$line->incomeCode, $line->incomeCode],
            );
            foreach ($incomes as $income) {
                $accounts = Query::select(
                    $this->connection,
                    "SELECT cuenta, cc, debito FROM conceptoscontables_det
                      WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C'
                        AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C' AND fechainicial <= ?)
                      ORDER BY id_det",
                    [$income['concepto'], $income['concepto'], $collection->date],
                );
                foreach ($accounts as $account) {
                    // The legacy screen compared the cost centers with ==, so "01" and "1" are the same one.
                    if ($collection->costCenter == $account['cc'] && $account['debito'] == 'N') {
                        $value = (float) ($line->amount() * (LegacyNumber::of($income['porcentaje']) / 100));
                        $voucherLines[] = ComprobanteLine::of((string) $account['cuenta'], $collection->thirdParty, $collection->costCenter, $detail, 0.0, $value);
                        $voucherLines[] = ComprobanteLine::of($collection->bankAccount, $collection->thirdParty, $collection->costCenter, $detail, $value, 0.0);
                    }
                }
            }
        }

        return $voucherLines;
    }
}
