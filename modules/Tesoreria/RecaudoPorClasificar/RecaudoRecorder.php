<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use App\LegacyNumber;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Guarda y cambia los recaudos por clasificar como lo hacía el botón Guardar
 * de teso-sinidentificar.php: el recaudo (`tesosinidentificar`, movimiento
 * 201), sus líneas (`tesosinidentificar_det`) y su comprobante (tipo 27, con el
 * número del recaudo). No escribe en el presupuesto, y tampoco lo hace
 * identificarlo (Identificacion\IdentificacionRecorder).
 *
 * Se conserva a propósito, cada cosa con su prueba:
 * - la vigencia es la del usuario, no la de la fecha; el banco de la cabecera
 *   es el NIT del titular, y el total, lo digitado y no lo que reparte el
 *   porcentaje del ingreso;
 * - por cada línea, cada fila de la última vigencia del ingreso
 *   (`tesoingresos_det`) y cada cuenta de su concepto (módulo 4, tipo C) con
 *   `debito = 'N'` y el centro de costo del recaudo dan un crédito a esa cuenta
 *   y un débito a la del banco, por valor x porcentaje / 100. La
 *   parametrización es la más nueva del concepto hasta la fecha del recaudo,
 *   tenga o no cuentas para el centro de costo;
 * - la cabecera del comprobante lleva la suma de sus débitos y créditos;
 * - sin ingresos no se guarda nada.
 *
 * Cambia a propósito (docs/es/tesoreria/recaudo-por-clasificar.md): el número
 * se toma al guardar; un concepto sin cuenta para el centro de costo se rechaza
 * diciendo cuál es; se puede editar mientras esté activo y sin identificar; y
 * todo queda en la auditoría. La fecha no tiene que seguir el orden de los
 * demás recaudos: se registran al conocer el extracto, casi siempre después de
 * otros más nuevos.
 */
final class RecaudoRecorder
{
    public const int VOUCHER_TYPE = 27;

    public const string MOVEMENT = '201';

    public const string AUDIT_FUNCTION = 'Recaudo por clasificar';

    public const string NOT_ALLOWED = 'No es posible guardar: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ACTIVE = 'Solo se pueden cambiar los recaudos pendientes de identificar.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly RecaudoCatalog $catalog,
    ) {
    }

    /**
     * @param  string  $userName  quién lo guarda (`$_SESSION['usuario']`), que queda en la cabecera
     * @return int el número del recaudo
     *
     * @throws InvalidRecaudo si la fecha está cerrada o el ingreso está mal parametrizado
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(Recaudo $collection, WriteGuard $guard, AuditContext $audit, string $userName): int
    {
        self::assertOpen($guard, [$collection->date]);
        $voucherLines = $this->voucherLines($collection);

        return $this->atomically(function () use ($collection, $voucherLines, $guard, $audit, $userName): int {
            $number = $this->catalog->nextNumber();
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $collection->date, strtoupper($collection->concept), $voucherLines, CabeceraTotals::DebitCredit, $guard);
            Query::execute(
                $this->connection,
                "INSERT INTO tesosinidentificar (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, tipo_mov, usuario)
                 VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?)",
                [
                    $number,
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
            $this->insertLines($number, $collection);

            $saved = $this->snapshot($number);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(['Recaudo' => (string) $number] + $saved['fields'], ['Tipo', 'Código', 'Valor'], $saved['lines']));

            return $number;
        });
    }

    /**
     * Cambia un recaudo activo y sin identificar, y vuelve a escribir sus
     * líneas y su comprobante. Conserva el número, la vigencia y quién lo creó.
     *
     * @throws InvalidRecaudo si no se puede cambiar, una de las fechas está cerrada o el ingreso está mal parametrizado
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, Recaudo $collection, WriteGuard $guard, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $collection, $guard, $audit): void {
            $stored = $this->catalog->lockPending($number, self::NOT_ACTIVE);
            self::assertOpen($guard, [$stored['date'], $collection->date]);
            $voucherLines = $this->voucherLines($collection);

            $before = $this->snapshot($number);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $collection->date, strtoupper($collection->concept), $voucherLines, CabeceraTotals::DebitCredit, $guard);
            Query::execute(
                $this->connection,
                'UPDATE tesosinidentificar SET fecha = ?, banco = ?, ncuentaban = ?, concepto = ?, tercero = ?, cc = ?, valortotal = ? WHERE id_recaudo = ? AND tipo_mov = ?',
                [
                    $collection->date,
                    $collection->bankHolder,
                    $collection->bankAccountNumber,
                    strtoupper($collection->concept),
                    $collection->thirdParty,
                    $collection->costCenter,
                    (string) $collection->total(),
                    $number,
                    self::MOVEMENT,
                ],
            );
            Query::execute($this->connection, 'DELETE FROM tesosinidentificar_det WHERE id_recaudo = ? AND tipo_mov = ?', [$number, self::MOVEMENT]);
            $this->insertLines($number, $collection);
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(['Recaudo' => (string) $number], $before['fields'], $after['fields'], ['Tipo', 'Código', 'Valor'], $before['lines'], $after['lines']));
        });
    }

    /**
     * Las líneas del comprobante que quedaría. No escribe nada.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidRecaudo si el ingreso está mal parametrizado: guardarlo así dejaría su parte por fuera del comprobante
     */
    public function voucherLines(Recaudo $collection): array
    {
        $refusal = IngresoParametrizacionCheck::forMysqli($this->connection)->refusal(
            array_values(array_unique(array_map(static fn (RecaudoLine $line): string => $line->incomeCode, $collection->lines))),
            AccountMark::DebitNo,
            false,
            $collection->date,
        );
        if ($refusal !== null) {
            throw new InvalidRecaudo($refusal);
        }

        $voucherLines = [];
        foreach ($collection->lines as $line) {
            $detail = 'Ingreso por Identificar '.strtoupper($line->incomeName);
            $incomes = Query::select(
                $this->connection,
                'SELECT concepto, porcentaje FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?) ORDER BY id_det',
                [$line->incomeCode, $line->incomeCode],
            );
            foreach ($incomes as $income) {
                $accounts = $this->conceptAccounts((string) $income['concepto'], $collection->date, $collection->costCenter);
                if ($accounts === []) {
                    throw new InvalidRecaudo("El concepto contable {$income['concepto']} del ingreso {$line->incomeCode} - {$line->incomeName} no tiene cuenta con Débito = N para el centro de costo {$collection->costCenter} en esa fecha.");
                }
                $value = (float) ($line->amount() * (LegacyNumber::of($income['porcentaje']) / 100));
                foreach ($accounts as $account) {
                    $voucherLines[] = ComprobanteLine::of($account, $collection->thirdParty, $collection->costCenter, $detail, 0.0, $value);
                    $voucherLines[] = ComprobanteLine::of($collection->bankAccount, $collection->thirdParty, $collection->costCenter, $detail, $value, 0.0);
                }
            }
        }

        return $voucherLines;
    }

    /**
     * @return list<string>
     */
    private function conceptAccounts(string $concept, string $date, string $costCenter): array
    {
        $accounts = Query::select(
            $this->connection,
            "SELECT cuenta, cc, debito FROM conceptoscontables_det
              WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C'
                AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C' AND fechainicial <= ?)
              ORDER BY id_det",
            [$concept, $concept, $date],
        );

        // La página vieja comparaba los centros de costo con ==: "01" y "1" son el mismo.
        return array_values(array_map(
            static fn (array $account): string => (string) $account['cuenta'],
            array_filter($accounts, static fn (array $account): bool => $costCenter == $account['cc'] && $account['debito'] == 'N'),
        ));
    }

    private function insertLines(int $number, Recaudo $collection): void
    {
        foreach ($collection->lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesosinidentificar_det (id_recaudo, ingreso, valor, estado, tipo_mov) VALUES (?, ?, ?, 'S', ?)",
                [$number, $line->incomeCode, $line->value, self::MOVEMENT],
            );
        }
    }

    /**
     * Lo que la auditoría muestra y compara: la cabecera, los ingresos y el
     * comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, 'SELECT fecha, ncuentaban, concepto, tercero, cc, valortotal FROM tesosinidentificar WHERE id_recaudo = ? AND tipo_mov = ?', [$number, self::MOVEMENT])[0];
        $header['tercero'] = trim($header['tercero'].' - '.(new LegacyNames($this->connection))->thirdParty((string) $header['tercero']), ' -');
        $header['valortotal'] = (float) $header['valortotal'];
        $lines = array_map(
            static fn (array $row): array => ['Ingreso', (string) $row['ingreso'], AuditDetail::amount((float) $row['valor'])],
            Query::select($this->connection, 'SELECT ingreso, valor FROM tesosinidentificar_det WHERE id_recaudo = ? AND tipo_mov = ? ORDER BY id_det', [$number, self::MOVEMENT]),
        );
        foreach (Query::select($this->connection, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [self::VOUCHER_TYPE, $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], AuditDetail::amount((float) $row[$column])];
                }
            }
        }

        return [
            'fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'ncuentaban' => 'Cuenta bancaria', 'concepto' => 'Concepto', 'tercero' => 'Contribuyente', 'cc' => 'Centro de costo', 'valortotal' => 'Valor']),
            'lines' => $lines,
        ];
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidRecaudo
     */
    private static function assertOpen(WriteGuard $guard, array $dates): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidRecaudo(self::NOT_ALLOWED);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
