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
 * Guarda un superávit: la cabecera en `tesosuperavit` y, en
 * `tesosuperavit_det`, una línea por cada ingreso del acto que tenga algo por
 * recaudar. No hace comprobante contable. La ejecución de ingresos lee las
 * líneas, por eso el total es su suma exacta.
 *
 * El acto queda bloqueado mientras se guarda, para que dos usuarios no
 * recauden el mismo ingreso. Como la legacy, `clasificador` queda vacío y
 * `clasificacion` en 0; el clasificador de la adición va en
 * `clasificador_superavit`.
 */
final class SuperavitRecorder
{
    public const string AUDIT_FUNCTION = 'Superavit';

    public const string NO_AGREEMENT = 'El acto administrativo no existe o está anulado.';

    public const string NOTHING_PENDING = 'El acto administrativo no tiene ingresos por recaudar.';

    public const string NO_VALUE = 'El superávit no puede quedar en 0.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly SuperavitCatalog $catalog,
        private readonly FechaSuperavit $dates,
    ) {
    }

    /**
     * @return int el número del superávit
     *
     * @throws InvalidSuperavit
     */
    public function record(Superavit $surplus, AuditContext $audit): int
    {
        $this->connection->begin_transaction();
        try {
            Query::select($this->connection, 'SELECT id_acuerdo FROM ccpetacuerdos WHERE id_acuerdo = ? FOR UPDATE', [(string) $surplus->agreement]);
            $agreement = $this->catalog->agreement($surplus->agreement);
            if ($agreement === null || $agreement->status === 'N') {
                throw new InvalidSuperavit(self::NO_AGREEMENT);
            }
            $refusal = $this->dates->refusal($surplus->date, $agreement);
            if ($refusal !== '') {
                throw new InvalidSuperavit($refusal);
            }
            $lines = $this->lines($surplus, $agreement);
            $total = round(array_sum(array_column($lines, 1)), 2);
            if ($total <= 0) {
                throw new InvalidSuperavit(self::NO_VALUE);
            }

            $number = (int) (Query::select($this->connection, 'SELECT COALESCE(MAX(id), 0) + 1 AS siguiente FROM tesosuperavit FOR UPDATE')[0]['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesosuperavit (id, id_acuerdo, concepto, fecha, vigencia, valor, estado) VALUES (?, ?, ?, ?, ?, ?, 'S')",
                [(string) $number, (string) $agreement->id, $surplus->concept, $surplus->date, $agreement->fiscalYear, (string) $total],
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
                        'Vigencia' => $agreement->fiscalYear,
                        'Acto administrativo' => $agreement->label,
                        'Concepto' => $surplus->concept,
                        'Valor' => number_format($total, 2),
                    ],
                    ['Rubro', 'Fuente', 'Valor'],
                    array_map(static fn (array $pair): array => [$pair[0]->account, $pair[0]->source, number_format($pair[1], 2)], $lines),
                ),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }

    /**
     * Los ingresos con algo por recaudar y el valor de cada uno, que puede ser 0.
     *
     * @return list<array{0: AdicionIngreso, 1: float}>
     */
    private function lines(Superavit $surplus, ActoAdicion $agreement): array
    {
        $lines = [];
        foreach ($this->catalog->incomeLines($agreement) as $line) {
            $value = $surplus->valueOf($line);
            if ($line->pending() > 0) {
                $lines[] = [$line, $value];
            }
        }
        if ($lines === []) {
            throw new InvalidSuperavit(self::NOTHING_PENDING);
        }

        return $lines;
    }
}
