<?php

declare(strict_types=1);

namespace App\Treasury\CashReceipt;

use App\Accounting\LegacyNames;
use App\Pagination;
use App\Query;
use App\Treasury\BankChange\ReceiptType;
use App\Treasury\Settings\CashBoxRepository;
use mysqli;

/**
 * Reads cash receipts (`tesoreciboscaja`) as teso-buscarecibocaja.php and
 * teso-recibocajaver.php did, and edits a receipt's note as
 * notaspararevelacioneditar.php did.
 */
final class CashReceiptRepository
{
    /** The taxpayer of a receipt, from its settlement's table by type. */
    private const string THIRD_PARTY = "(CASE r.tipo
            WHEN '1' THEN (SELECT l.tercero FROM tesoliquidapredial AS l WHERE l.idpredial = r.id_recaudo LIMIT 1)
            WHEN '2' THEN (SELECT i.tercero FROM tesoindustria AS i WHERE i.id_industria = r.id_recaudo LIMIT 1)
            WHEN '3' THEN (SELECT c.tercero FROM tesorecaudos AS c WHERE c.id_recaudo = r.id_recaudo LIMIT 1)
        END)";

    private readonly LegacyNames $names;

    private readonly CashReceiptCatalog $catalog;

    /** @var array<string, string> */
    private array $nameCache = [];

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
        $this->catalog = new CashReceiptCatalog($connection);
    }

    /**
     * The receipts that match, newest first, but reversal documents
     * (movement 301). Nothing when the search has no number and no date.
     *
     * @return array{rows: list<array{number: string, concept: string, date: string, third_party: string, third_party_name: string, address: string, value: float, settlement: string, type: string, type_label: string, status: string}>, pagination: Pagination}
     */
    public function search(CashReceiptSearch $search, bool $withAddress = false): array
    {
        if (! $search->isFiltered()) {
            return ['rows' => [], 'pagination' => new Pagination(0, 1, $search->perPage)];
        }

        $where = " WHERE r.estado <> '' AND r.tipo_mov != '301'";
        $parameters = [];
        if ($search->number !== '') {
            $where .= ' AND r.id_recibos LIKE ?';
            $parameters[] = $search->number;
        }
        if ($search->type !== '') {
            $where .= ' AND r.tipo = ?';
            $parameters[] = $search->type;
        }
        if ($search->hasDateRange()) {
            $where .= ' AND r.fecha BETWEEN ? AND ?';
            $parameters[] = $search->dateFrom;
            $parameters[] = $search->dateTo;
        }

        $total = (int) (Query::select($this->connection, "SELECT COUNT(*) AS total FROM tesoreciboscaja AS r{$where}", $parameters)[0]['total'] ?? 0);
        $pagination = new Pagination($total, $search->page, $search->perPage);
        $limit = $search->perPage === null ? '' : " LIMIT {$pagination->offset()}, {$search->perPage}";
        $rows = Query::select(
            $this->connection,
            'SELECT r.id_recibos, r.descripcion, r.fecha, CAST(r.valor AS CHAR) AS valor, r.id_recaudo, r.tipo, r.estado, '.self::THIRD_PARTY." AS tercero
               FROM tesoreciboscaja AS r{$where}
              ORDER BY r.id_recibos DESC{$limit}",
            $parameters,
        );

        return [
            'rows' => array_map(function (array $row) use ($withAddress): array {
                $thirdParty = (string) ($row['tercero'] ?? '');

                return [
                    'number' => self::number($row['id_recibos']),
                    'concept' => (string) $row['descripcion'],
                    'date' => (string) $row['fecha'],
                    'third_party' => $thirdParty,
                    'third_party_name' => $this->names->thirdParty($thirdParty),
                    'address' => $withAddress ? $this->address($thirdParty) : '',
                    'value' => (float) $row['valor'],
                    'settlement' => self::number($row['id_recaudo']),
                    'type' => (string) $row['tipo'],
                    'type_label' => ReceiptType::labelOf((string) $row['tipo']),
                    'status' => (string) $row['estado'],
                ];
            }, $rows),
            'pagination' => $pagination,
        ];
    }

    /**
     * The receipts the arrows of the Ver screen go to: the closest existing
     * number below and above, or null at either end. The legacy screen went
     * to the number less and plus one, whether a receipt had it or not.
     *
     * @return array{previous: ?string, next: ?string}
     */
    public function neighbors(string $number): array
    {
        $row = Query::select(
            $this->connection,
            'SELECT (SELECT MAX(id_recibos) FROM tesoreciboscaja WHERE id_recibos < ?) AS previous, (SELECT MIN(id_recibos) FROM tesoreciboscaja WHERE id_recibos > ?) AS next',
            [$number, $number],
        )[0];

        return [
            'previous' => $row['previous'] === null ? null : self::number($row['previous']),
            'next' => $row['next'] === null ? null : self::number($row['next']),
        ];
    }

    /**
     * The receipt as the Ver screen showed it, or null when it does not
     * exist. $userYear is the user's year (`dominios` PERMISO_MODIFICA_DOC):
     * the screen chose the property tax income of each line and the year of
     * the charge per receipt by it, not by the receipt's.
     */
    public function find(string $number, string $userYear, ReceiptFee $fee): ?CashReceiptDetail
    {
        $receipt = Query::select(
            $this->connection,
            'SELECT id_recibos, fecha, vigencia, CAST(id_recaudo AS CHAR) AS id_recaudo, recaudado, cuentacaja, cuentabanco, CAST(valor AS CHAR) AS valor, estado, tipo, descripcion, usuario
               FROM tesoreciboscaja WHERE id_recibos = ?',
            [$number],
        )[0] ?? null;
        if ($receipt === null) {
            return null;
        }

        $number = self::number($receipt['id_recibos']);
        $settlement = self::number($receipt['id_recaudo']);
        $header = match ((string) $receipt['tipo']) {
            '1' => $this->propertyTaxHeader($number, $settlement),
            '2' => $this->industryAndCommerceHeader($number, $receipt),
            '3' => $this->otherCollectionHeader($number, $receipt),
            default => self::emptyHeader(),
        };

        $lines = [];
        if ($header['found']) {
            if ($fee->applies) {
                $lines[] = new CashReceiptLine($fee->incomeCode, $this->catalog->incomeName($fee->incomeCode).' '.$userYear, $fee->value);
            }
            $lines = [...$lines, ...match ((string) $receipt['tipo']) {
                '1' => $header['agreement'] ? $this->agreementLines($number, $settlement) : $this->propertyTaxLines($settlement, $userYear),
                '2' => $this->industryAndCommerceLines($number),
                default => $this->otherCollectionLines($settlement),
            }];
        }

        [$bankAccountNumber, $bankAccountLabel, $bankName] = $this->bank((string) $receipt['recaudado'], $header['bank_account'], $header['bank_account_number']);
        $note = Query::select($this->connection, "SELECT nota FROM teso_notasrevelaciones WHERE modulo = 'teso' AND tipo_documento = '5' AND numero_documento = ? LIMIT 1", [$number])[0]['nota'] ?? '';

        return new CashReceiptDetail(
            $number,
            (string) $receipt['tipo'],
            $header['agreement'],
            $settlement,
            $header['date'],
            (string) $receipt['vigencia'],
            (string) $receipt['recaudado'],
            $header['bank_account'],
            $bankAccountNumber,
            $bankAccountLabel,
            $bankName,
            $header['concept'],
            $header['third_party'],
            $header['third_party_name'],
            $header['value'],
            $header['installment'],
            $header['installments'],
            $header['status'],
            $header['status_found'],
            (string) $note,
            (string) $receipt['usuario'],
            $lines,
            $this->budget($number, substr($header['date'], 0, 4)),
            (string) $receipt['recaudado'] === CashReceipt::CASH ? (new CashBoxRepository($this->connection))->nameByAccount((string) $receipt['cuentacaja']) : '',
        );
    }

    /**
     * Replaces the receipt's note, as the notes window of the Ver screen did:
     * the note is deleted and inserted again with the receipt's value, and
     * its date is written empty (0000-00-00).
     *
     * @param  string  $hour  H:M without leading zeros
     */
    public function saveNote(string $number, string $note, string $value, string $userName, string $hour): void
    {
        Query::execute($this->connection, "DELETE FROM teso_notasrevelaciones WHERE modulo = 'teso' AND numero_documento = ? AND tipo_documento = '5'", [$number]);
        Query::execute(
            $this->connection,
            "INSERT INTO teso_notasrevelaciones (hora, fecha, usuario, modulo, tipo_documento, numero_documento, valor_total_transaccion, nota)
             VALUES (?, '0000-00-00', ?, 'teso', '5', ?, ?, ?)",
            [$hour, $userName, $number, $value, $note],
        );
    }

    /**
     * A property tax receipt: by its agreement when an agreement lists the
     * receipt among its receipts, otherwise by its settlement.
     *
     * @return array<string, mixed>
     */
    private function propertyTaxHeader(string $number, string $settlement): array
    {
        $header = self::emptyHeader();
        $agreement = Query::select($this->connection, 'SELECT idacuerdo FROM tesoacuerdopredial WHERE FIND_IN_SET(?, recibo) != 0 LIMIT 1', [$number])[0]['idacuerdo'] ?? null;
        $statusSettlement = '';
        if ($agreement !== null) {
            $header['agreement'] = true;
            $statusSettlement = (string) $agreement;
            $years = array_column(Query::select($this->connection, 'SELECT vigencia FROM tesoacuerdopredial_det WHERE idacuerdo = ?', [$statusSettlement]), 'vigencia');
            $rows = Query::select($this->connection, "SELECT codcatastral, cuotas, CAST(valor_pago AS CHAR) AS valor_pago, cuota_pagada, tercero FROM tesoacuerdopredial WHERE idacuerdo = ? AND estado <> 'N'", [$statusSettlement]);
            if ($rows !== []) {
                $row = $rows[array_key_last($rows)];
                $header = [
                    ...$header,
                    'found' => true,
                    'installment' => (string) ((int) $row['cuota_pagada'] + 1),
                    'installments' => (string) $row['cuotas'],
                    'concept' => 'Años liquidados: '.implode('-', $years).' Cod Catastral No '.$row['codcatastral'],
                    'value' => (string) $row['valor_pago'],
                    'third_party' => (string) $row['tercero'],
                ];
            }
            // The legacy screen looked the owner up with the row of a loop that had ended.
            $header['third_party_name'] = $this->catalog->ownerName('');
        } else {
            $rows = Query::select(
                $this->connection,
                "SELECT l.codigocatastral, l.tercero, CAST(l.totaliquida AS CHAR) AS totaliquida, l.concepto
                   FROM tesoliquidapredial AS l, tesoreciboscaja AS r
                  WHERE l.idpredial = r.id_recaudo AND r.estado != '' AND r.id_recibos = ?",
                [$number],
            );
            if ($rows !== []) {
                $row = $rows[array_key_last($rows)];
                $thirdParty = (string) $row['tercero'];
                $name = $this->names->thirdParty($thirdParty);
                $statusSettlement = $settlement;
                $header = [
                    ...$header,
                    'found' => true,
                    'concept' => $row['concepto'].' Cod Catastral No '.$row['codigocatastral'],
                    'value' => (string) $row['totaliquida'],
                    'third_party' => $thirdParty,
                    'third_party_name' => $name !== '' ? $name : $this->catalog->ownerName((string) $row['codigocatastral']),
                ];
            }
        }

        $status = Query::select($this->connection, "SELECT estado, fecha, cuentabanco FROM tesoreciboscaja WHERE tipo = '1' AND id_recaudo = ? AND id_recibos = ?", [$statusSettlement, $number])[0] ?? null;

        return [
            ...$header,
            'status' => (string) ($status['estado'] ?? ''),
            'status_found' => true,
            'date' => (string) ($status['fecha'] ?? ''),
            'bank_account' => (string) ($status['cuentabanco'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $receipt
     * @return array<string, mixed>
     */
    private function industryAndCommerceHeader(string $number, array $receipt): array
    {
        $row = Query::select(
            $this->connection,
            'SELECT i.ageliquidado, i.tercero, i.ncuotas FROM tesoindustria AS i, tesoreciboscaja AS r WHERE r.id_recibos = ? AND r.id_recaudo = i.id_industria',
            [$number],
        );
        if ($row === []) {
            return self::emptyHeader();
        }
        $row = $row[array_key_last($row)];

        return [
            ...self::emptyHeader(),
            'found' => true,
            'date' => (string) $receipt['fecha'],
            'concept' => 'Liquidacion Industria y Comercio avisos y tableros - '.$row['ageliquidado'],
            'value' => (string) $receipt['valor'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
            'bank_account' => (string) $receipt['cuentabanco'],
            'status' => (string) $receipt['estado'],
            'status_found' => true,
            'installments' => (string) $row['ncuotas'],
        ];
    }

    /**
     * @param  array<string, mixed>  $receipt
     * @return array<string, mixed>
     */
    private function otherCollectionHeader(string $number, array $receipt): array
    {
        $row = Query::select(
            $this->connection,
            'SELECT c.tercero FROM tesoreciboscaja AS r, tesorecaudos AS c WHERE c.id_recaudo = r.id_recaudo AND r.id_recibos = ?',
            [$number],
        );
        if ($row === []) {
            return self::emptyHeader();
        }
        $thirdParty = (string) $row[array_key_last($row)]['tercero'];

        return [
            ...self::emptyHeader(),
            'found' => true,
            'date' => (string) $receipt['fecha'],
            'concept' => (string) $receipt['descripcion'],
            'value' => (string) $receipt['valor'],
            'third_party' => $thirdParty,
            'third_party_name' => $this->names->thirdParty($thirdParty),
            'bank_account' => (string) $receipt['cuentabanco'],
            'bank_account_number' => (string) $receipt['cuentacaja'],
            'status' => (string) $receipt['estado'],
            'status_found' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function emptyHeader(): array
    {
        return [
            'found' => false,
            'agreement' => false,
            'date' => '',
            'concept' => '',
            'value' => '',
            'third_party' => '',
            'third_party_name' => '',
            'installment' => '',
            'installments' => '',
            'bank_account' => '',
            'bank_account_number' => '',
            'status' => '',
            'status_found' => false,
        ];
    }

    /**
     * A property tax receipt's lines: each active year of its settlement,
     * with the current or previous year income by the user's year.
     *
     * @return list<CashReceiptLine>
     */
    private function propertyTaxLines(string $settlement, string $userYear): array
    {
        return array_map(function (array $year) use ($userYear): CashReceiptLine {
            $income = $this->catalog->propertyTaxIncomeRow(CashReceiptCatalog::propertyTaxIncome($year['cadastral_code'], CashReceiptCatalog::isSameYear($year['year'], $userYear)));

            return new CashReceiptLine($income['code'], $income['name'].' '.$year['year'], $year['value']);
        }, $this->catalog->propertyTaxYears($settlement));
    }

    /**
     * An agreement receipt's lines: each year of the agreement whose number
     * is the receipt's settlement, paired by position with the receipt's
     * saved lines.
     *
     * @return list<CashReceiptLine>
     */
    private function agreementLines(string $number, string $settlement): array
    {
        $saved = Query::select($this->connection, 'SELECT CAST(valor AS CHAR) AS valor, ingreso FROM tesoreciboscaja_det WHERE id_recibos = ?', [$number]);
        $lines = [];
        foreach (Query::select($this->connection, 'SELECT vigencia FROM tesoacuerdopredial_det WHERE idacuerdo = ?', [$settlement]) as $index => $year) {
            $income = $this->catalog->propertyTaxIncomeRow((string) ($saved[$index]['ingreso'] ?? ''));
            $lines[] = new CashReceiptLine($income['code'], $income['name'].' '.$year['vigencia'], (string) ($saved[$index]['valor'] ?? ''));
        }

        return $lines;
    }

    /**
     * @return list<CashReceiptLine>
     */
    private function industryAndCommerceLines(string $number): array
    {
        return array_map(function (array $row): CashReceiptLine {
            $income = Query::select($this->connection, "SELECT codigo, nombre FROM tesoingresos_ica WHERE estado = 'S' AND codigo = ? LIMIT 1", [(string) $row['ingreso']])[0] ?? [];

            return new CashReceiptLine((string) ($income['codigo'] ?? ''), (string) ($income['nombre'] ?? ''), (string) $row['valor']);
        }, Query::select($this->connection, 'SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesoreciboscaja_det WHERE id_recibos = ?', [$number]));
    }

    /**
     * @return list<CashReceiptLine>
     */
    private function otherCollectionLines(string $settlement): array
    {
        return array_map(function (array $row): CashReceiptLine {
            $name = Query::select($this->connection, 'SELECT nombre FROM tesoingresos WHERE codigo = ? LIMIT 1', [(string) $row['ingreso']])[0]['nombre'] ?? '';

            return new CashReceiptLine((string) $row['ingreso'], (string) $name, (string) $row['valor']);
        }, Query::select($this->connection, 'SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesorecaudos_det WHERE id_recaudo = ?', [$settlement]));
    }

    /**
     * The bank account's number, its label (number - Cuenta type) and its
     * bank, for a receipt collected into a bank: the last active account
     * that posts to the receipt's accounting account.
     *
     * @return array{string, string, string}
     */
    private function bank(string $mode, string $bankAccount, string $defaultNumber): array
    {
        if ($mode !== CashReceipt::BANK) {
            return [$defaultNumber, '', ''];
        }
        $rows = Query::select(
            $this->connection,
            "SELECT TB1.ncuentaban, TB1.tipo, TB2.razonsocial FROM tesobancosctas TB1, terceros TB2 WHERE TB1.tercero = TB2.cedulanit AND TB1.estado = 'S' AND TB1.cuenta = ?",
            [$bankAccount],
        );
        if ($rows === []) {
            return [$defaultNumber, '', ''];
        }
        $row = $rows[array_key_last($rows)];

        return [(string) $row['ncuentaban'], $row['ncuentaban'].' - Cuenta '.$row['tipo'], (string) $row['razonsocial']];
    }

    /**
     * The budget execution of the Afectación Presupuestal tab: the receipt's
     * budget lines of the year of its date, with an account.
     *
     * @return list<array{account: string, name: string, source: string, source_name: string, section: string, section_name: string, value: float}>
     */
    private function budget(string $number, string $year): array
    {
        return array_map(fn (array $row): array => [
            'account' => (string) $row['cuenta'],
            'name' => $this->cached('account', (string) $row['cuenta'], fn (string $code): string => $this->lastName(
                'SELECT nombre FROM cuentasingresosccpet WHERE codigo = ? AND version = (SELECT MAX(version) FROM cuentasingresosccpet)',
                $code,
            )),
            'source' => (string) $row['fuente'],
            'source_name' => $this->cached('source', (string) $row['fuente'], function (string $code): string {
                $name = $this->lastName('SELECT fuente_financiacion AS nombre FROM ccpet_fuentes WHERE id_fuente = ?', $code);

                return $name !== '' ? $name : $this->lastName('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', $code);
            }),
            'section' => (string) $row['seccion_presupuestal'],
            'section_name' => $this->cached('section', (string) $row['seccion_presupuestal'], fn (string $code): string => $this->lastName(
                'SELECT nombre FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = ?',
                $code,
            )),
            'value' => (float) $row['valor'],
        ], Query::select(
            $this->connection,
            "SELECT cuenta, CAST(valor AS CHAR) AS valor, fuente, seccion_presupuestal FROM pptorecibocajappto WHERE vigencia = ? AND cuenta != '' AND idrecibo = ?",
            [$year, $number],
        ));
    }

    /**
     * The name of the last row a lookup returns, as the legacy helpers kept
     * the last row they read.
     */
    private function lastName(string $sql, string $code): string
    {
        $rows = Query::select($this->connection, $sql, [$code]);

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['nombre'];
    }

    /**
     * @param  callable(string): string  $lookup
     */
    private function cached(string $kind, string $code, callable $lookup): string
    {
        return $this->nameCache["{$kind}:{$code}"] ??= $lookup($code);
    }

    /**
     * The taxpayer's address, for the Excel file.
     */
    private function address(string $thirdParty): string
    {
        return $this->cached('address', $thirdParty, fn (string $document): string => (string) (Query::select($this->connection, 'SELECT direccion FROM terceros WHERE cedulanit = ? LIMIT 1', [$document])[0]['direccion'] ?? ''));
    }

    /**
     * A number kept in a float or double column, as text without decimals.
     */
    private static function number(mixed $value): string
    {
        return is_numeric($value) ? (string) (int) $value : (string) $value;
    }
}
