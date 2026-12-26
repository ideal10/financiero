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
 * Guarda una reserva: la cabecera en `tesoreservas` y, en
 * `tesoreservas_det`, una línea por cada ingreso del acto que tenga algo por
 * recaudar. No hace comprobante contable. La ejecución de ingresos lee las
 * líneas, por eso el total es su suma exacta.
 *
 * El acto queda bloqueado mientras se guarda, para que dos usuarios no
 * recauden el mismo ingreso. En estas tablas la sección presupuestal va en
 * `clasificacion` y el medio de pago en `clasificador`, que es de donde los lee
 * la ejecución.
 */
final class ReservaRecorder
{
    public const string AUDIT_FUNCTION = 'Reservas';

    public const string NO_AGREEMENT = 'El acto administrativo no existe o está anulado.';

    public const string NOTHING_PENDING = 'El acto administrativo no tiene ingresos por recaudar.';

    public const string NO_VALUE = 'La reserva no puede quedar en 0.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly ReservaCatalog $catalog,
        private readonly FechaReserva $dates,
    ) {
    }

    /**
     * @return int el número de la reserva
     *
     * @throws InvalidReserva
     */
    public function record(Reserva $reserve, AuditContext $audit): int
    {
        $this->connection->begin_transaction();
        try {
            Query::select($this->connection, 'SELECT id_acuerdo FROM ccpetacuerdos WHERE id_acuerdo = ? FOR UPDATE', [(string) $reserve->agreement]);
            $agreement = $this->catalog->agreement($reserve->agreement);
            if ($agreement === null || $agreement->status === 'N') {
                throw new InvalidReserva(self::NO_AGREEMENT);
            }
            $refusal = $this->dates->refusal($reserve->date, $agreement);
            if ($refusal !== '') {
                throw new InvalidReserva($refusal);
            }
            $lines = $this->lines($reserve, $agreement);
            $total = round(array_sum(array_column($lines, 1)), 2);
            if ($total <= 0) {
                throw new InvalidReserva(self::NO_VALUE);
            }

            $number = (int) (Query::select($this->connection, 'SELECT COALESCE(MAX(id), 0) + 1 AS siguiente FROM tesoreservas FOR UPDATE')[0]['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoreservas (id, id_acuerdo, concepto, fecha, vigencia, valor, estado) VALUES (?, ?, ?, ?, ?, ?, 'S')",
                [(string) $number, (string) $agreement->id, $reserve->concept, $reserve->date, $agreement->fiscalYear, (string) $total],
            );
            foreach ($lines as [$line, $value]) {
                Query::execute(
                    $this->connection,
                    "INSERT INTO tesoreservas_det (id_reserva, rubro, fuente, vigencia_gasto, clasificacion, clasificador, valor) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [(string) $number, $line->account, $line->source, $line->expenseValidity, $line->budgetSection, $line->paymentMethod, (string) $value],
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
                        'Vigencia' => $agreement->fiscalYear,
                        'Acto administrativo' => $agreement->label,
                        'Concepto' => $reserve->concept,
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
    private function lines(Reserva $reserve, ActoAdicion $agreement): array
    {
        $lines = [];
        foreach ($this->catalog->incomeLines($agreement) as $line) {
            $value = $reserve->valueOf($line);
            if ($line->pending() > 0) {
                $lines[] = [$line, $value];
            }
        }
        if ($lines === []) {
            throw new InvalidReserva(self::NOTHING_PENDING);
        }

        return $lines;
    }
}
