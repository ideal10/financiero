<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use DateTimeImmutable;
use mysqli;
use Throwable;

/**
 * Makes a property tax agreement (`tesoacuerdopredial*`) from an AMS account
 * statement, for tesoreria/predial_acuerdos/crear. The screen chooses the
 * statement, its fiscal years and the installments; the property, who owes it
 * and every amount are those of AMS.
 */
final readonly class AcuerdoPredialRecorder
{
    public function __construct(private mysqli $connection, private EstadosCuentaAms $statements = new EstadosCuentaAms())
    {
    }

    /**
     * @param  list<int>  $fiscalYears
     * @param  array<array{fecha?: mixed, valor?: mixed}>  $installments  in order
     * @param  string  $user  the document of who makes it (`cedulausu`)
     * @return int its number
     *
     * @throws InvalidAcuerdo when nothing was saved
     */
    public function record(int $statementNumber, array $fiscalYears, array $installments, string $user, AuditContext $audit): int
    {
        if ($statementNumber <= 0) {
            throw new InvalidAcuerdo('Elija el estado de cuenta del que se hace el acuerdo.');
        }
        $statement = $this->statements->find($statementNumber);
        $years = self::chosen($statement, $fiscalYears);
        $total = array_sum(array_column($years, 'total'));
        $installments = self::installments($installments, $total);
        $cadastralCode = (string) ($statement['property']['cadastral_code'] ?? '');
        $payer = trim((string) ($statement['property']['owners'][0]['identification_number'] ?? ''));
        if ($cadastralCode === '' || $payer === '') {
            throw new InvalidAcuerdo('El predio no tiene propietario en AMS: asígnelo allá para poder hacer el acuerdo.');
        }

        $this->connection->begin_transaction();
        try {
            $number = $this->save($cadastralCode, $payer, $statementNumber, $years, $installments, $total, $user, substr($audit->recordedAt, 0, 10));
            (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Create, 'Acuerdo de pago predial', (string) $number, new AuditDetail(
                [
                    'Acuerdo' => (string) $number,
                    'Código catastral' => $cadastralCode,
                    'Contribuyente' => $payer,
                    'Estado de cuenta de AMS' => (string) $statementNumber,
                    'Valor' => self::money($total),
                    'Cuotas' => implode(', ', array_map(static fn (array $installment): string => "{$installment['date']}: ".self::money($installment['amount']), $installments)),
                ],
                ['Vigencia', 'Valor'],
                array_map(static fn (VigenciaAcuerdo $year): array => [(string) $year->fiscalYear, self::money($year->total)], $years),
            )));
            $this->connection->commit();
        } catch (InvalidAcuerdo $e) {
            $this->connection->rollback();

            throw $e;
        } catch (Throwable $e) {
            $this->connection->rollback();
            error_log("Acuerdo de pago predial: {$e}");

            throw new InvalidAcuerdo('No se guardó el acuerdo: ocurrió un error inesperado. Intente de nuevo.', previous: $e);
        }

        return $number;
    }

    /**
     * @param  non-empty-list<VigenciaAcuerdo>  $years
     * @param  list<array{date: string, amount: int}>  $installments
     */
    private function save(string $cadastralCode, string $payer, int $statement, array $years, array $installments, int $total, string $user, string $today): int
    {
        // The agreement is known by its first fiscal year, as the screen did.
        $first = (string) $years[0]->fiscalYear;
        if (Query::select($this->connection, "SELECT idacuerdo FROM tesoacuerdopredial WHERE codcatastral = ? AND vigencia = ? AND estado = 'S' FOR UPDATE", [$cadastralCode, $first]) !== []) {
            throw new InvalidAcuerdo('Este predio ya tiene un acuerdo de pago. Anular el anterior si debe generar uno nuevo.');
        }

        $this->insert('tesoacuerdopredial', [
            'codcatastral' => $cadastralCode, 'vigencia' => $first, 'tipinteres' => 'C', 'cuotas' => count($installments),
            'fecha_acuerdo' => $today, 'valor_pago' => $total, 'estado' => 'S', 'tercero' => $payer, 'recibo' => $statement, 'usuario' => $user,
        ]);
        $number = (int) $this->connection->insert_id;
        foreach ($installments as $index => $installment) {
            $this->insert('tesoacuerdopredial_pagos', [
                'cuota' => $index + 1, 'idacuerdo' => $number, 'fecha_pago' => $installment['date'],
                'valor_pago' => $installment['amount'], 'porcentaje_valor' => 1, 'estado' => 'S',
            ]);
        }
        foreach ($years as $year) {
            $this->insert('tesoacuerdopredial_det', [
                'idacuerdo' => $number, 'predial' => $year->property, 'intpredial' => $year->propertyInterest,
                'descuenint' => $year->propertyInterestDiscount, 'bomberil' => $year->fireDepartment, 'intbomberil' => $year->fireDepartmentInterest,
                'ambiente' => $year->environmental, 'intambiente' => $year->environmentalInterest, 'descuento' => $year->incentiveDiscount,
                'valtotal' => $year->total, 'tasa' => $year->rate, 'vigencia' => $year->fiscalYear, 'estado' => 'S',
                'diasmora' => $year->daysOfDelay, 'alumbrado' => $year->streetLighting,
            ]);
        }

        return $number;
    }

    /**
     * @param  array<string, int|string>  $columns
     */
    private function insert(string $table, array $columns): void
    {
        Query::execute(
            $this->connection,
            "INSERT INTO {$table} (".implode(', ', array_keys($columns)).') VALUES ('.implode(', ', array_fill(0, count($columns), '?')).')',
            array_values($columns),
        );
    }

    /**
     * @param  array<string, mixed>  $statement
     * @param  list<int>  $fiscalYears
     * @return non-empty-list<VigenciaAcuerdo> from the oldest one
     */
    private static function chosen(array $statement, array $fiscalYears): array
    {
        $fiscalYears = array_unique($fiscalYears);
        $years = array_intersect_key(EstadosCuentaAms::years($statement), array_flip($fiscalYears));
        if ($years === []) {
            throw new InvalidAcuerdo('Debe seleccionar al menos una vigencia.');
        }
        if (count($years) !== count($fiscalYears)) {
            throw new InvalidAcuerdo('El estado de cuenta no liquida todas las vigencias elegidas. Recargue la pantalla.');
        }
        ksort($years);

        return array_values($years);
    }

    /**
     * @param  array<array{fecha?: mixed, valor?: mixed}>  $installments
     * @return list<array{date: string, amount: int}>
     */
    private static function installments(array $installments, int $total): array
    {
        $read = [];
        foreach ($installments as $installment) {
            $date = (string) ($installment['fecha'] ?? '');
            $amount = (string) ($installment['valor'] ?? '');
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                throw new InvalidAcuerdo('Una de las cuotas no tiene una fecha válida.');
            }
            if (! ctype_digit($amount) || (int) $amount === 0) {
                throw new InvalidAcuerdo('Las cuotas van en pesos enteros y mayores que cero.');
            }
            $read[] = ['date' => $date, 'amount' => (int) $amount];
        }
        if ($read === []) {
            throw new InvalidAcuerdo('Debe generar las cuotas del acuerdo.');
        }
        if (array_sum(array_column($read, 'amount')) !== $total) {
            throw new InvalidAcuerdo('Las cuotas no suman el total del acuerdo ('.self::money($total).'). Genérelas otra vez.');
        }

        return $read;
    }

    private static function money(int $pesos): string
    {
        return '$'.number_format($pesos);
    }
}
