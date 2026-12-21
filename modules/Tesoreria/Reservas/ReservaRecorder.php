<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Saves a reserve collection as the Guardar button of teso-reservas-ccpet.php
 * did (vue/presupuesto_ccp/teso-reservas-ccpet.php):
 * - the header in `tesoreservas` (estado S) with the agreement, concept,
 *   date, fiscal year and, as total, the sum of the lines' whole parts
 *   (the legacy screen added parseInt() of each value);
 * - one `tesoreservas_det` row per income line of the agreement and year
 *   (ReservaCatalog::incomeLines()), with the value typed or the
 *   addition's: rubro = account, fuente, vigencia_gasto, clasificador = the
 *   payment method and clasificacion 16 (the legacy screen wrote that budget
 *   section for every line, and the income auxiliary filters on it);
 * - an audit entry "crear" (new: the legacy screen left none).
 *
 * Kept from the legacy screen: an agreement may be collected more than
 * once, and one without income lines saves a header of 0. Unlike it, the
 * number is taken when saving (the highest plus one, under a row lock,
 * instead of when the page opened), the lines are read on the server,
 * everything goes in one transaction with bound values, and a concept with
 * commas or quotes is saved whole.
 */
final class ReservaRecorder
{
    public const string AUDIT_FUNCTION = 'Reservas';

    /** The budget section the legacy screen wrote in `clasificacion`. */
    public const string BUDGET_SECTION = '16';

    public const string NO_AGREEMENT = 'El acuerdo no existe o no tiene adiciones en la vigencia.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly ReservaCatalog $catalog,
    ) {
    }

    /**
     * @return int the collection's number
     *
     * @throws InvalidReserva when the agreement has no addition that year or a value is out of range
     */
    public function record(Reserva $reserve, AuditContext $audit): int
    {
        if (! $this->catalog->offersAgreement($reserve->agreement, $reserve->fiscalYear)) {
            throw new InvalidReserva(self::NO_AGREEMENT);
        }
        $lines = [];
        $total = 0;
        foreach ($this->catalog->incomeLines($reserve->agreement, $reserve->fiscalYear) as $line) {
            $value = $reserve->valueOf($line);
            $lines[] = [$line, $value];
            $total += (int) $value;
        }

        $this->connection->begin_transaction();
        try {
            $number = (int) (Query::select($this->connection, 'SELECT COALESCE(MAX(id), 0) + 1 AS siguiente FROM tesoreservas FOR UPDATE')[0]['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoreservas (id, id_acuerdo, concepto, fecha, vigencia, valor, estado) VALUES (?, ?, ?, ?, ?, ?, 'S')",
                [(string) $number, (string) $reserve->agreement, $reserve->concept, $reserve->date, $reserve->fiscalYear, (string) $total],
            );
            foreach ($lines as [$line, $value]) {
                Query::execute(
                    $this->connection,
                    'INSERT INTO tesoreservas_det (id_reserva, rubro, fuente, vigencia_gasto, clasificacion, clasificador, valor) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [(string) $number, $line->account, $line->source, $line->expenseValidity, self::BUDGET_SECTION, $line->paymentMethod, (string) $value],
                );
            }
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Create,
                self::AUDIT_FUNCTION,
                (string) $number,
                new AuditDetail(
                    [
                        'Reserva' => (string) $number,
                        'Fecha' => $reserve->date,
                        'Vigencia' => $reserve->fiscalYear,
                        'Acuerdo' => (string) $reserve->agreement,
                        'Concepto' => $reserve->concept,
                        'Valor' => number_format($total, 2),
                    ],
                    ['Rubro', 'Fuente', 'Valor'],
                    array_map(fn (array $pair): array => [$pair[0]->account, $pair[0]->source, number_format($pair[1], 2)], $lines),
                ),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }
}
