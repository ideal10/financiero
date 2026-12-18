<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Saves a surplus as the Guardar button of teso-superavit-ccpet.php did
 * (vue/presupuesto_ccp/teso-superavit-ccpet.php):
 * - the header in `tesosuperavit` (estado S) with the agreement, concept,
 *   date, fiscal year and, as total, the sum of the lines' whole parts
 *   (the legacy screen added parseInt() of each value);
 * - one `tesosuperavit_det` row per income line of the agreement and year
 *   (SuperavitCatalog::incomeLines()), with the value typed or the
 *   addition's: rubro = account, fuente, vigencia_gasto, seccion_presupuestal,
 *   medio_pago, clasificador_superavit = the addition's classifier, while
 *   clasificador stays empty and clasificacion 0 (the legacy screen sent
 *   the payment method into that integer column, which stored 0);
 * - an audit entry "crear" (new: the legacy screen left none).
 *
 * Kept from the legacy screen: an agreement may be collected more than
 * once, and one without income lines saves a header of 0. Unlike it, the
 * number is taken when saving (the highest plus one, under a row lock,
 * instead of when the page opened), everything goes in one transaction
 * with bound values, and a concept with commas or quotes is saved whole.
 */
final class SuperavitRecorder
{
    public const string AUDIT_FUNCTION = 'Superavit';

    public const string NO_AGREEMENT = 'El acuerdo no existe o no tiene adiciones.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly SuperavitCatalog $catalog,
    ) {
    }

    /**
     * @return int the surplus number
     *
     * @throws InvalidSuperavit when the agreement has no addition or a value is out of range
     */
    public function record(Superavit $surplus, AuditContext $audit): int
    {
        if ($this->catalog->agreementYear($surplus->agreement) === null) {
            throw new InvalidSuperavit(self::NO_AGREEMENT);
        }
        $lines = [];
        $total = 0;
        foreach ($this->catalog->incomeLines($surplus->agreement, $surplus->fiscalYear) as $line) {
            $value = $surplus->valueOf($line);
            $lines[] = [$line, $value];
            $total += (int) $value;
        }

        $this->connection->begin_transaction();
        try {
            $number = (int) (Query::select($this->connection, 'SELECT COALESCE(MAX(id), 0) + 1 AS siguiente FROM tesosuperavit FOR UPDATE')[0]['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesosuperavit (id, id_acuerdo, concepto, fecha, vigencia, valor, estado) VALUES (?, ?, ?, ?, ?, ?, 'S')",
                [(string) $number, (string) $surplus->agreement, $surplus->concept, $surplus->date, $surplus->fiscalYear, (string) $total],
            );
            foreach ($lines as [$line, $value]) {
                Query::execute(
                    $this->connection,
                    "INSERT INTO tesosuperavit_det (id_tesosuperavit, rubro, fuente, vigencia_gasto, clasificacion, clasificador, valor, seccion_presupuestal, medio_pago, clasificador_superavit)
                     VALUES (?, ?, ?, ?, 0, '', ?, ?, ?, ?)",
                    [(string) $number, $line->account, $line->source, $line->expenseValidity, (string) $value, $line->budgetSection, $line->paymentMethod, $line->classifier],
                );
            }
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Create,
                self::AUDIT_FUNCTION,
                (string) $number,
                new AuditDetail(
                    [
                        'Superávit' => (string) $number,
                        'Fecha' => $surplus->date,
                        'Vigencia' => $surplus->fiscalYear,
                        'Acuerdo' => (string) $surplus->agreement,
                        'Concepto' => $surplus->concept,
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
