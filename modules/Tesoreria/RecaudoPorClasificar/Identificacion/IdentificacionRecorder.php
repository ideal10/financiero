<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Contabilidad\VigenciaUsuario;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\LegacyNumber;
use App\Query;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Saves the identification of an unclassified collection as the Guardar
 * button of teso-identificar.php did: the voucher (type 35), the
 * identification (`tesoidentificar`, movement 201) with its lines
 * (`tesoidentificar_det`) and the collection marked as identified.
 *
 * It writes the same rows as the legacy screen, including what the legacy
 * screen did oddly, so a fix is a deliberate change:
 * - nothing but the date and the concept comes from the form. The lines,
 *   the taxpayer, the cost center and the bank are those of the collection,
 *   so the cost center cannot be changed, and the delete links of the lines
 *   never kept a line out: every row of the collection's lines (whatever
 *   its movement and status) is identified;
 * - the user is checked against the period lock only through the voucher
 *   store (no check of its own), which refuses the date with its own
 *   message;
 * - the header takes the user's fiscal year, not the date's, the bank
 *   holder's NIT as its bank and the sum of the lines, not what the
 *   income's percentage books, as its total;
 * - the voucher gets, for each line, each row of the latest version of the
 *   income (`tesoingresos_det`) and each account of the income's concept
 *   (module 4, type C) of the latest parametrization on or before the
 *   identification's date that has an account, when the account is of the
 *   collection's cost center and marked as credit-side (`debito = 'N'`): a
 *   debit to that account and a credit to the bank account, both of value
 *   x percentage / 100, described with the upper-cased name of the income.
 *   That is the opposite of the collection's own voucher (type 27), which
 *   this one cancels;
 * - the date of that parametrization is kept from one income or line to the
 *   next when a concept has none, as the legacy variable was;
 * - the concept is compared as a number, so 57 finds the parametrization
 *   "057"; a concept that is not a number made the legacy query fail, and
 *   books nothing;
 * - the voucher's header carries the sums of its lines as debit and credit;
 *   without a voucher line nothing is saved, as the voucher store refuses a
 *   voucher without them.
 *
 * Unlike the legacy screen, everything is saved in one transaction: a line
 * that cannot be saved no longer leaves the identification half written.
 *
 * Se corrigió a propósito:
 * - el recaudo se bloquea y debe seguir por clasificar y sin otro ingreso
 *   identificado activo: antes se podía identificar dos veces, y el
 *   comprobante 27 quedaba cancelado dos veces;
 * - el comprobante lleva el número que recibe el ingreso. Antes era el mayor
 *   más uno, que podía ser otro, y Anular (que busca el comprobante por el
 *   número del ingreso) habría anulado el de otro ingreso;
 * - solo las filas activas del recaudo pasan a identificadas;
 * - la fecha no puede ser anterior a la del recaudo;
 * - la parametrización rige desde su misma fecha, como en el comprobante 27
 *   (antes, desde el día siguiente);
 * - queda en la auditoría.
 */
final class IdentificacionRecorder
{
    public const int VOUCHER_TYPE = 35;

    public const string MOVEMENT = '201';

    public const string COLLECTION_MISSING = 'El recaudo por clasificar no existe.';

    public const string NOT_PENDING = 'El recaudo ya no está por clasificar. Consúltelo de nuevo.';

    public const string TOO_EARLY = 'La fecha no puede ser anterior a la del recaudo por clasificar.';

    /** Como sale en el reporte de auditoría. */
    public const string AUDIT_FUNCTION = 'Identificar recaudo por clasificar';

    public function __construct(
        private readonly mysqli $connection,
        private readonly IdentificacionRepository $repository,
    ) {
    }

    /**
     * @param  AuditContext|null  $audit  quién guarda; null no deja auditoría (una sesión sin módulo)
     * @return int el número del ingreso identificado, que es también el de su comprobante
     *
     * @throws InvalidIdentificacion when the collection does not exist, has no bank to show or has an income that cannot be posted as parametrized
     * @throws InvalidComprobanteWrite when the voucher store refuses the voucher
     */
    public function record(Identificacion $identification, WriteGuard $guard, ?AuditContext $audit = null): int
    {
        [$collection, $voucherLines] = $this->prepare($identification);

        $this->connection->begin_transaction();
        try {
            $this->lockPending($identification->collectionNumber);
            $number = $this->save($identification, $collection, $voucherLines, $guard);
            $this->audit($audit, $number, $identification, $collection);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }

    /**
     * Las líneas del comprobante que quedaría, las mismas que escribe record();
     * no guarda nada. El concepto no hace falta: no va en las líneas.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidIdentificacion lo mismo que impediría guardar con ese recaudo y esa fecha
     */
    public function preview(Identificacion $identification): array
    {
        return $this->prepare($identification)[1];
    }

    /**
     * @return array{RecaudoPorIdentificar, list<ComprobanteLine>}
     *
     * @throws InvalidIdentificacion
     */
    private function prepare(Identificacion $identification): array
    {
        $collection = $this->repository->collection((string) $identification->collectionNumber)
            ?? throw new InvalidIdentificacion(self::COLLECTION_MISSING);
        if (! $collection->hasBank()) {
            throw new InvalidIdentificacion(Identificacion::MISSING_DATA);
        }
        if ($identification->date < $collection->date) {
            throw new InvalidIdentificacion(self::TOO_EARLY);
        }
        $refusal = IngresoParametrizacionCheck::forMysqli($this->connection)->refusal(
            array_values(array_unique(array_map(static fn ($line): string => $line->incomeCode, $collection->lines))),
            AccountMark::DebitNo,
            false,
            $identification->date,
        );
        if ($refusal !== null) {
            throw new InvalidIdentificacion($refusal);
        }

        return [$collection, $this->voucherLines(
            $identification->collectionNumber,
            $identification->date,
            $identification->concept,
            $collection->costCenter,
            $collection->lines,
        )];
    }

    /**
     * @param  list<ComprobanteLine>  $voucherLines
     */
    private function save(Identificacion $identification, RecaudoPorIdentificar $collection, array $voucherLines, WriteGuard $guard): int
    {
        Query::execute($this->connection, "UPDATE tesosinidentificar SET estado = 'I' WHERE id_recaudo = ? AND estado = 'S'", [$identification->collectionNumber]);
        Query::execute(
            $this->connection,
            "INSERT INTO tesoidentificar (idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, tipo_mov)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?)",
            [
                $identification->collectionNumber,
                $identification->date,
                (new VigenciaUsuario($this->connection))->of($guard->userDocument),
                $collection->bankHolder,
                $collection->bankAccountNumber,
                strtoupper($identification->concept),
                $collection->thirdParty,
                $collection->costCenter,
                (string) $collection->total(),
                self::MOVEMENT,
            ],
        );
        $id = (int) $this->connection->insert_id;
        foreach ($collection->lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesoidentificar_det (id_identificar, ingreso, valor, estado, tipo_mov) VALUES (?, ?, ?, 'S', ?)",
                [$id, $line->incomeCode, $line->value, self::MOVEMENT],
            );
        }

        (new ComprobanteStore($this->connection))->create(
            self::VOUCHER_TYPE,
            $id,
            $identification->date,
            strtoupper($identification->concept),
            $voucherLines,
            CabeceraTotals::DebitCredit,
            $guard,
        );

        return $id;
    }

    /**
     * @throws InvalidIdentificacion si el recaudo ya no está por clasificar o ya tiene un ingreso identificado activo
     */
    private function lockPending(int $collection): void
    {
        $states = array_column(Query::select($this->connection, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = ? FOR UPDATE', [$collection]), 'estado');
        $active = Query::select($this->connection, "SELECT id FROM tesoidentificar WHERE idcomp = ? AND tipo_mov = '201' AND estado IN ('S', 'P') LIMIT 1", [$collection])[0]['id'] ?? null;
        if ($active !== null) {
            throw new InvalidIdentificacion("El recaudo {$collection} ya se identificó con el ingreso {$active}.");
        }
        if (! in_array('S', $states, true)) {
            throw new InvalidIdentificacion(self::NOT_PENDING);
        }
    }

    private function audit(?AuditContext $audit, int $number, Identificacion $identification, RecaudoPorIdentificar $collection): void
    {
        if ($audit === null) {
            return;
        }
        (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Create, self::AUDIT_FUNCTION, (string) $number, new AuditDetail(
            [
                'Ingreso' => (string) $number,
                'Recaudo por clasificar' => $collection->number,
                'Fecha' => $identification->date,
                'Concepto' => strtoupper($identification->concept),
                'Contribuyente' => trim($collection->thirdParty.' - '.$collection->thirdPartyName, ' -'),
                'Centro de costo' => trim($collection->costCenter.' - '.$collection->costCenterName, ' -'),
                'Cuenta bancaria' => trim($collection->bankAccountNumber.' - '.$collection->bankHolderName, ' -'),
                'Valor' => AuditDetail::amount((float) $collection->total()),
            ],
            ['Ingreso', 'Nombre', 'Valor'],
            array_map(static fn (IdentificacionLine $line): array => [$line->incomeCode, $line->incomeName, AuditDetail::amount((float) $line->amount())], $collection->lines),
        )));
    }

    /**
     * The lines of the voucher of an identification of the lines of a
     * collection, as teso-identificar.php built them. The taxpayer and the
     * bank account are those of the collection; the concept is the voucher
     * header's, which has no part in its lines.
     *
     * Private to keep the screen's one entry point, record(): it is what
     * parity checks against stored vouchers call (by reflection) with what a
     * stored identification keeps (`idcomp`, `fecha`, `concepto`, `cc` and
     * its lines).
     *
     * @param  list<IdentificationLine>  $lines
     * @return list<ComprobanteLine>
     */
    private function voucherLines(int $collectionNumber, string $date, string $concept, string $costCenter, array $lines): array
    {
        $collection = $this->repository->collection((string) $collectionNumber);
        if ($collection === null) {
            return [];
        }

        $voucherLines = [];
        // The legacy screen kept it in a variable that outlived each line and income.
        $startsOn = null;
        foreach ($lines as $line) {
            $detail = 'Ingreso por Identificar '.strtoupper($line->incomeName);
            $incomes = Query::select(
                $this->connection,
                'SELECT concepto, porcentaje FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?) ORDER BY id_det',
                [$line->incomeCode, $line->incomeCode],
            );
            foreach ($incomes as $income) {
                // The legacy queries wrote the concept without quotes: a number, and a failed query when it is none.
                if (! is_numeric($income['concepto'])) {
                    continue;
                }
                $startsOn = Query::select(
                    $this->connection,
                    "SELECT MAX(fechainicial) AS starts_on FROM conceptoscontables_det WHERE (codigo + 0) = (? + 0) AND modulo = '4' AND tipo = 'C' AND fechainicial <= ? AND cuenta != ''",
                    [$income['concepto'], $date],
                )[0]['starts_on'] ?? $startsOn;
                $accounts = Query::select(
                    $this->connection,
                    "SELECT cuenta, cc, debito FROM conceptoscontables_det
                      WHERE estado = 'S' AND modulo = '4' AND (codigo + 0) = (? + 0) AND tipo = 'C' AND fechainicial = ?
                      ORDER BY id_det",
                    [$income['concepto'], (string) $startsOn],
                );
                foreach ($accounts as $account) {
                    // The legacy screen compared the cost centers with ==, so "01" and "1" are the same one.
                    if ($costCenter == $account['cc'] && $account['debito'] == 'N') {
                        $value = (float) ($line->amount() * (LegacyNumber::of($income['porcentaje']) / 100));
                        $voucherLines[] = ComprobanteLine::of((string) $account['cuenta'], $collection->thirdParty, $costCenter, $detail, $value, 0.0);
                        $voucherLines[] = ComprobanteLine::of($collection->bankAccount, $collection->thirdParty, $costCenter, $detail, 0.0, $value);
                    }
                }
            }
        }

        return $voucherLines;
    }
}
