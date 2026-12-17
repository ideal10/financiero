<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja\Anulacion;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use Modules\Tesoreria\CambioBanco\ReceiptType;
use mysqli;

/**
 * Reads a cash receipt as Anular recibo de caja › Ver
 * (teso-anularrecibover.php) showed it, quirks included, and tells the
 * receipts of agreement payments apart.
 */
final class AnnulmentRepository
{
    /** `tesoabono.tipomovimiento` of an agreement payment (AgreementPaymentService). */
    private const string AGREEMENT_PAYMENT_MOVEMENT = '201';

    /** The incomes whose line names the year of the settlement it paid. */
    private const array YEAR_INCOMES = ['01', '03'];

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
    }

    /**
     * The receipt as Ver shows it, or null when it does not exist.
     *
     * Header: the receipt's date (d/m/Y), year, type, settlement, collection
     * mode and status (ANULADO when 'N', ACTIVO otherwise, ANULADO for an
     * unknown type); the concept, value and taxpayer from its settlement.
     * Lines: the receipt's saved lines, only when the settlement was found.
     *
     * @return array{number: string, date: string, fiscal_year: string, type: string, type_label: string, settlement: string, mode: string, bank_account: string, bank_account_number: string, bank_account_label: string, bank_name: string, concept: string, third_party: string, third_party_name: string, value: string, status: string, lines: list<array{code: string, name: string, value: float}>, total: float}|null
     */
    public function find(string $number): ?array
    {
        $receipt = Query::select(
            $this->connection,
            'SELECT id_recibos, fecha, vigencia, CAST(id_recaudo AS CHAR) AS id_recaudo, recaudado, cuentacaja, cuentabanco, estado, tipo
               FROM tesoreciboscaja WHERE id_recibos = ?',
            [$number],
        )[0] ?? null;
        if ($receipt === null) {
            return null;
        }

        $number = self::number($receipt['id_recibos']);
        $settlement = self::number($receipt['id_recaudo']);
        $type = (string) $receipt['tipo'];
        $isKnownType = ReceiptType::tryFrom($type) !== null;
        $header = match ($type) {
            '1' => $this->propertyTaxHeader($settlement),
            '2' => $this->industryAndCommerceHeader($settlement),
            '3' => $this->otherCollectionHeader($settlement),
            default => null,
        };

        $mode = (string) $receipt['recaudado'];
        $bankAccount = $isKnownType ? (string) $receipt['cuentabanco'] : '';
        // The legacy screen kept the cash account of an other-collection receipt as the bank account number.
        $bankAccountNumber = $type === '3' && $header !== null ? (string) $receipt['cuentacaja'] : '';
        $bankAccountLabel = '';
        $bankName = '';
        if ($mode === 'banco') {
            $bank = $this->bank($bankAccount);
            if ($bank !== null) {
                [$bankAccountNumber, $bankAccountLabel, $bankName] = $bank;
            }
        }

        $lines = $header === null ? [] : $this->lines($number, $settlement);

        return [
            'number' => $number,
            'date' => $isKnownType ? self::displayDate((string) $receipt['fecha']) : '',
            'fiscal_year' => (string) $receipt['vigencia'],
            'type' => $type,
            'type_label' => $isKnownType ? ReceiptType::labelOf($type) : '',
            'settlement' => $settlement,
            'mode' => $mode,
            'bank_account' => $bankAccount,
            'bank_account_number' => $bankAccountNumber,
            'bank_account_label' => $bankAccountLabel,
            'bank_name' => $bankName,
            'concept' => $header['concept'] ?? '',
            'third_party' => $header['third_party'] ?? '',
            'third_party_name' => $header['third_party_name'] ?? '',
            'value' => $header['value'] ?? '',
            'status' => $isKnownType && (string) $receipt['estado'] !== 'N' ? 'ACTIVO' : 'ANULADO',
            'lines' => $lines,
            'total' => array_sum(array_column($lines, 'value')),
        ];
    }

    /**
     * Whether the receipt was written for a property tax agreement payment
     * (`tesoabono.recibo`), at the financiero cash desk or booked from AMS.
     * Its settlement number is the payment's, not an invoice's.
     */
    public function isAgreementPayment(string $number): bool
    {
        return Query::select(
            $this->connection,
            'SELECT 1 AS found FROM tesoabono WHERE recibo = ? AND tipomovimiento = ? LIMIT 1',
            [$number, self::AGREEMENT_PAYMENT_MOVEMENT],
        ) !== [];
    }

    /**
     * @return array{concept: string, value: string, third_party: string, third_party_name: string}|null
     */
    private function propertyTaxHeader(string $settlement): ?array
    {
        $row = self::last(Query::select(
            $this->connection,
            'SELECT codigocatastral, tercero, CAST(totaliquida AS CHAR) AS totaliquida, concepto FROM tesoliquidapredial WHERE idpredial = ?',
            [$settlement],
        ));
        if ($row === null) {
            return null;
        }
        $thirdParty = (string) $row['tercero'];
        $name = $this->names->thirdParty($thirdParty);
        if ($name === '') {
            $name = (string) (Query::select(
                $this->connection,
                'SELECT nombrepropietario FROM tesopredios WHERE cedulacatastral = ? LIMIT 1',
                [(string) $row['codigocatastral']],
            )[0]['nombrepropietario'] ?? '');
        }

        return [
            'concept' => $row['concepto'].' Cod Catastral No '.$row['codigocatastral'],
            'value' => (string) $row['totaliquida'],
            'third_party' => $thirdParty,
            'third_party_name' => $name,
        ];
    }

    /**
     * @return array{concept: string, value: string, third_party: string, third_party_name: string}|null
     */
    private function industryAndCommerceHeader(string $settlement): ?array
    {
        $row = self::last(Query::select(
            $this->connection,
            'SELECT ageliquidado, CAST(valortotal AS CHAR) AS valortotal, tercero FROM tesoindustria WHERE id_industria = ?',
            [$settlement],
        ));

        return $row === null ? null : [
            'concept' => 'Liquidacion Industria y Comercio avisos y tableros - '.$row['ageliquidado'],
            'value' => (string) $row['valortotal'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
        ];
    }

    /**
     * @return array{concept: string, value: string, third_party: string, third_party_name: string}|null
     */
    private function otherCollectionHeader(string $settlement): ?array
    {
        $row = self::last(Query::select(
            $this->connection,
            'SELECT concepto, CAST(valortotal AS CHAR) AS valortotal, tercero FROM tesorecaudos WHERE id_recaudo = ?',
            [$settlement],
        ));

        return $row === null ? null : [
            'concept' => (string) $row['concepto'],
            'value' => (string) $row['valortotal'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
        ];
    }

    /**
     * The receipt's saved lines with their income name; a property tax
     * income (01, 03) adds the settled year whose total equals the line.
     *
     * @return list<array{code: string, name: string, value: float}>
     */
    private function lines(string $number, string $settlement): array
    {
        return array_map(function (array $line) use ($settlement): array {
            $code = (string) $line['ingreso'];
            $name = (string) (self::last(Query::select($this->connection, 'SELECT nombre FROM tesoingresos WHERE codigo = ?', [$code]))['nombre'] ?? '');
            if (in_array($code, self::YEAR_INCOMES, true)) {
                $year = Query::select(
                    $this->connection,
                    'SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial = ? AND totaliquidavig = ? LIMIT 1',
                    [$settlement, (string) $line['valor']],
                )[0]['vigliquidada'] ?? '';
                $name .= ' '.$year;
            }

            return ['code' => $code, 'name' => $name, 'value' => (float) $line['valor']];
        }, Query::select($this->connection, 'SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesoreciboscaja_det WHERE id_recibos = ?', [$number]));
    }

    /**
     * The active bank account the receipt was collected into: its number,
     * its label (number - Cuenta type) and its bank.
     *
     * @return array{string, string, string}|null
     */
    private function bank(string $account): ?array
    {
        $row = self::last(Query::select(
            $this->connection,
            "SELECT TB1.ncuentaban, TB1.tipo, TB2.razonsocial FROM tesobancosctas TB1, terceros TB2
              WHERE TB1.tercero = TB2.cedulanit AND TB1.estado = 'S' AND TB1.cuenta = ?",
            [$account],
        ));

        return $row === null ? null : [(string) $row['ncuentaban'], $row['ncuentaban'].' - Cuenta '.$row['tipo'], (string) $row['razonsocial']];
    }

    /**
     * The last row, as the legacy loops kept the last row they read.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>|null
     */
    private static function last(array $rows): ?array
    {
        return $rows === [] ? null : $rows[array_key_last($rows)];
    }

    /**
     * A Y-m-d date as d/m/Y, as the legacy screen rewrote it.
     */
    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : '//';
    }

    /**
     * A number kept in a float or double column, as text without decimals.
     */
    private static function number(mixed $value): string
    {
        return is_numeric($value) ? (string) (int) $value : (string) $value;
    }
}
