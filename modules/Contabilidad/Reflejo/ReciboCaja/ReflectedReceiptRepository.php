<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use App\Query;
use mysqli;

/**
 * Reads a cash receipt as cont-recibocaja-reflejar.php did when it was
 * opened on it: the receipt, the settlement or payment agreement it
 * collects, the treasury parameters, the charge per receipt of the user's
 * year and the detail of incomes.
 *
 * Kept from the legacy page, on purpose:
 * - a property tax receipt listed in a payment agreement's receipts
 *   (`tesoacuerdopredial.recibo`) takes the agreement's number as its
 *   settlement, and the detail and the voucher look that number up among
 *   the settlements;
 * - the date, status and collection mode of a property tax receipt come
 *   from the receipt only when it is a property tax receipt of that
 *   settlement; otherwise it has no date and shows as active;
 * - a settlement with property tax payments (`tesoabono.cierre`) is
 *   collected through the treasury bridge account;
 * - the taxpayer's name falls back to the first property without a
 *   cadastral code when an agreement's property has no active owner.
 */
final class ReflectedReceiptRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The highest receipt number, the one the screen opened by default.
     */
    public function latestNumber(): ?int
    {
        $row = $this->first('SELECT id_recibos FROM tesoreciboscaja ORDER BY id_recibos DESC');

        return $row === null ? null : (int) $row['id_recibos'];
    }

    /**
     * @param  string  $userFiscalYear  the year the administrator gave the user (UserFiscalYear)
     */
    public function find(int $number, string $userFiscalYear): ?ReflectedReceipt
    {
        $receipt = $this->first('SELECT * FROM tesoreciboscaja WHERE id_recibos = ?', [$number]);
        if ($receipt === null) {
            return null;
        }

        $parameters = $this->last('SELECT cuentacaja, cobro_ambiental FROM tesoparametros') ?? [];
        $fee = $this->last("SELECT valor_inicial, valor_final, tipo FROM dominios WHERE nombre_dominio = 'COBRO_RECIBOS' AND descripcion_valor = ? AND tipo = 'S'", [$userFiscalYear]) ?? [];

        $collectionType = (string) $receipt['tipo'];
        $mode = (string) $receipt['recaudado'];
        $state = [
            'kind' => '',
            'settlement' => (string) $receipt['id_recaudo'],
            'date' => '',
            'fiscal_year' => (string) $receipt['vigencia'],
            'status_label' => '',
            'is_active' => true,
            'mode' => $mode,
            'bank' => '',
            'concept' => '',
            'third_party' => '',
            'third_party_name' => '',
            'value' => '',
            'cadastral_code' => '',
            'found' => false,
        ];

        $state = match ($collectionType) {
            ReflectedReceipt::PROPERTY_TAX => $this->propertyTax($number, $state),
            ReflectedReceipt::INDUSTRY_AND_COMMERCE => $this->industryAndCommerce($number, $state),
            ReflectedReceipt::OTHER_COLLECTIONS => $this->otherCollection($number, $state),
            default => $state,
        };

        $hasSettlementPayments = $collectionType === ReflectedReceipt::PROPERTY_TAX
            && $state['kind'] === ReflectedReceipt::BY_SETTLEMENT
            && $this->first('SELECT cierre FROM tesoabono WHERE cierre = ?', [$state['settlement']]) !== null;
        $bridgeAccount = '';
        if ($hasSettlementPayments && $state['settlement'] !== '') {
            $state['mode'] = '';
            $bridgeAccount = (string) ($this->first('SELECT cuentapuente FROM tesoparametros')['cuentapuente'] ?? '');
        }

        $bank = ['number' => '', 'type' => '', 'name' => null, 'listed' => false];
        if ($state['mode'] === 'banco' && $bridgeAccount === '') {
            $bank = $this->bank($state['bank']);
        }

        $feeCode = (string) ($fee['valor_inicial'] ?? '');
        $lines = [];
        $lastIncome = null;
        if ($state['found']) {
            if (($fee['tipo'] ?? '') === 'S') {
                $lines[] = new ReflectedReceiptLine($feeCode, $this->incomeName($feeCode).' '.$userFiscalYear, (float) $fee['valor_final']);
            }
            [$details, $lastIncome] = match ($collectionType) {
                ReflectedReceipt::PROPERTY_TAX => $this->propertyTaxLines($state['settlement'], $userFiscalYear),
                ReflectedReceipt::INDUSTRY_AND_COMMERCE => [$this->industryAndCommerceLines($state['settlement']), null],
                ReflectedReceipt::OTHER_COLLECTIONS => [$this->otherCollectionLines($state['settlement']), null],
                default => [[], null],
            };
            array_push($lines, ...$details);
        }

        return new ReflectedReceipt(
            number: $number,
            collectionType: $collectionType,
            propertyTaxKind: $state['kind'],
            settlement: $state['settlement'],
            date: $state['date'],
            fiscalYear: $state['fiscal_year'],
            statusLabel: $state['status_label'],
            isVoucherActive: $state['is_active'],
            mode: $state['mode'],
            bankAccount: $state['bank'],
            roundingAccount: (string) ($mode === 'caja' ? $receipt['cuentacaja'] : $receipt['cuentabanco']),
            hasSettlementPayments: $hasSettlementPayments,
            bridgeAccount: $bridgeAccount,
            concept: $state['concept'],
            thirdParty: $state['third_party'],
            thirdPartyName: $state['third_party_name'],
            collectedValue: $state['value'],
            isFound: $state['found'],
            lines: $lines,
            cashAccount: (string) ($parameters['cuentacaja'] ?? ''),
            chargesEnvironmentalSurcharge: (string) ($parameters['cobro_ambiental'] ?? ''),
            feeCode: $feeCode,
            bankNumber: $bank['number'],
            bankType: $bank['type'],
            bankName: $bank['name'],
            isBankListed: $bank['listed'],
            lastIncome: $lastIncome,
            note: (string) ($this->first("SELECT nota FROM teso_notasrevelaciones WHERE modulo = 'teso' AND tipo_documento = '5' AND numero_documento = ?", [$number])['nota'] ?? ''),
        );
    }

    /**
     * A property tax receipt: by payment agreement when an agreement lists
     * it among its receipts, by settlement otherwise.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function propertyTax(int $number, array $state): array
    {
        $agreement = null;
        foreach (Query::select($this->connection, 'SELECT FIND_IN_SET(?, recibo) AS position, idacuerdo FROM tesoacuerdopredial', [$number]) as $row) {
            if ((int) $row['position'] !== 0) {
                $agreement = (string) $row['idacuerdo'];
                break;
            }
        }

        if ($agreement !== null) {
            $state['kind'] = ReflectedReceipt::BY_AGREEMENT;
            $state['settlement'] = $agreement;
            $years = array_map(fn (array $row): string => (string) $row['vigencia'], Query::select($this->connection, 'SELECT vigencia FROM tesoacuerdopredial_det WHERE idacuerdo = ?', [$agreement]));
            $row = $this->last("SELECT codcatastral, valor_pago, tercero FROM tesoacuerdopredial WHERE idacuerdo = ? AND (estado = 'S' OR estado = 'P')", [$agreement]);
            if ($row !== null) {
                $state['cadastral_code'] = (string) $row['codcatastral'];
                $state['concept'] = 'Años liquidados: '.implode('-', $years).' Cod Catastral No '.$row['codcatastral'];
                $state['value'] = (string) $row['valor_pago'];
                $state['third_party'] = (string) $row['tercero'];
                $state['found'] = true;
            }
            $state['third_party_name'] = $this->ownerName($state['cadastral_code'], '');
        } else {
            $state['kind'] = ReflectedReceipt::BY_SETTLEMENT;
            $row = $this->last(
                "SELECT L.codigocatastral, L.vigencia, L.concepto, L.totaliquida, L.tercero, R.id_recaudo
                   FROM tesoliquidapredial AS L, tesoreciboscaja AS R
                  WHERE L.idpredial = R.id_recaudo AND R.estado != '' AND R.id_recibos = ?",
                [$number],
            );
            if ($row !== null) {
                $state['cadastral_code'] = (string) $row['codigocatastral'];
                $state['settlement'] = (string) $row['id_recaudo'];
                $state['fiscal_year'] = (string) $row['vigencia'];
                $state['concept'] = $row['concepto'].' Cod Catastral No '.$row['codigocatastral'];
                $state['value'] = (string) $row['totaliquida'];
                $state['third_party'] = (string) $row['tercero'];
                $state['third_party_name'] = $this->ownerName($state['cadastral_code'], $state['cadastral_code']);
                $state['found'] = true;
            }
        }

        $receipt = $state['settlement'] === '' ? null : $this->first("SELECT fecha, recaudado, cuentabanco, estado FROM tesoreciboscaja WHERE tipo = '1' AND id_recaudo = ? AND id_recibos = ?", [$state['settlement'], $number]);
        $status = (string) ($receipt['estado'] ?? '');
        $state['status_label'] = match ($status) {
            'N' => 'ANULADO',
            'R' => 'REVERSADO',
            default => 'ACTIVO',
        };
        $state['is_active'] = $status !== 'N';
        $state['mode'] = (string) ($receipt['recaudado'] ?? '');
        $state['bank'] = (string) ($receipt['cuentabanco'] ?? '');
        $state['date'] = (string) ($receipt['fecha'] ?? '');

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function industryAndCommerce(int $number, array $state): array
    {
        $row = $this->last('SELECT ageliquidado, valortotal, tercero FROM tesoindustria WHERE id_industria = ?', [$state['settlement']]);
        if ($row !== null) {
            $state['concept'] = 'Liquidacion Industria y Comercio avisos y tableros - '.$row['ageliquidado'];
            $state['value'] = (string) $row['valortotal'];
            $state['third_party'] = (string) $row['tercero'];
            $state['third_party_name'] = $this->thirdPartyName((string) $row['tercero']);
            $state['found'] = true;
        }

        return $this->receiptStatus($number, $state);
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function otherCollection(int $number, array $state): array
    {
        $row = $this->last('SELECT concepto, valortotal, tercero FROM tesorecaudos WHERE id_recaudo = ?', [$state['settlement']]);
        if ($row !== null) {
            $state['concept'] = (string) $row['concepto'];
            $state['value'] = (string) $row['valortotal'];
            $state['third_party'] = (string) $row['tercero'];
            $state['third_party_name'] = $this->thirdPartyName((string) $row['tercero']);
            $state['found'] = true;
        }

        return $this->receiptStatus($number, $state);
    }

    /**
     * The date, status and collection of an industry and commerce or other
     * collections receipt: a reversed receipt annuls its voucher like an
     * annulled one.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function receiptStatus(int $number, array $state): array
    {
        $receipt = $this->first('SELECT fecha, recaudado, cuentabanco, estado FROM tesoreciboscaja WHERE id_recibos = ?', [$number]) ?? [];
        $status = (string) ($receipt['estado'] ?? '');
        $state['status_label'] = match ($status) {
            'N' => 'ANULADO',
            'R' => 'REVERSADO',
            default => 'ACTIVO',
        };
        $state['is_active'] = $status !== 'N' && $status !== 'R';
        $state['date'] = (string) ($receipt['fecha'] ?? '');
        $state['mode'] = (string) ($receipt['recaudado'] ?? '');
        $state['bank'] = (string) ($receipt['cuentabanco'] ?? '');

        return $state;
    }

    /**
     * The detail of a property tax settlement: per active year, the income
     * 01/02 (urban) or 03/04 (rural) of the user's year or the others, with
     * the year's total. Also the income listed for the last year.
     *
     * @return array{0: list<ReflectedReceiptLine>, 1: array{code: string, name: string}|null}
     */
    private function propertyTaxLines(string $settlement, string $userFiscalYear): array
    {
        $lines = [];
        $income = null;
        $years = Query::select(
            $this->connection,
            "SELECT D.vigliquidada, D.totaliquidavig, L.codigocatastral
               FROM tesoliquidapredial_det AS D, tesoliquidapredial AS L
              WHERE D.idpredial = ? AND D.idpredial = L.idpredial AND D.estado = 'S'",
            [$settlement],
        );
        foreach ($years as $year) {
            $isUserYear = (string) $year['vigliquidada'] == $userFiscalYear;
            $code = str_starts_with((string) $year['codigocatastral'], '00') ? ($isUserYear ? '03' : '04') : ($isUserYear ? '01' : '02');
            $row = $this->first('SELECT codigo, nombre FROM tesoingresos_predial WHERE codigo = ?', [$code]);
            $income = ['code' => (string) ($row['codigo'] ?? ''), 'name' => (string) ($row['nombre'] ?? '')];
            $lines[] = new ReflectedReceiptLine($income['code'], $income['name'].' '.$year['vigliquidada'], (float) $year['totaliquidavig']);
        }

        return [$lines, $income];
    }

    /**
     * The detail of an industry and commerce settlement: its income, with
     * one installment of the value.
     *
     * @return list<ReflectedReceiptLine>
     */
    private function industryAndCommerceLines(string $settlement): array
    {
        $lines = [];
        foreach (Query::select($this->connection, 'SELECT tipoingreso, valortotal, ncuotas FROM tesoindustria WHERE id_industria = ?', [$settlement]) as $row) {
            $income = $this->first('SELECT codigo, nombre FROM tesoingresos_ica WHERE codigo = ?', [$row['tipoingreso']]);
            $value = (float) $row['valortotal'];
            $installments = (float) $row['ncuotas'];
            $lines[] = new ReflectedReceiptLine((string) ($income['codigo'] ?? ''), (string) ($income['nombre'] ?? ''), $installments > 1 ? $value / $installments : $value);
        }

        return $lines;
    }

    /**
     * @return list<ReflectedReceiptLine>
     */
    private function otherCollectionLines(string $settlement): array
    {
        $lines = [];
        foreach (Query::select($this->connection, 'SELECT ingreso, valor FROM tesorecaudos_det WHERE id_recaudo = ?', [$settlement]) as $row) {
            $name = $this->first('SELECT nombre FROM tesoingresos WHERE codigo = ?', [$row['ingreso']]);
            $lines[] = new ReflectedReceiptLine((string) $row['ingreso'], (string) ($name['nombre'] ?? ''), (float) $row['valor']);
        }

        return $lines;
    }

    /**
     * The bank account among the active ones the screen listed: its number
     * and bank, when it is one of them.
     *
     * @return array{number: string, type: string, name: string|null, listed: bool}
     */
    private function bank(string $account): array
    {
        $bank = ['number' => '', 'type' => '', 'name' => '', 'listed' => false];
        $rows = Query::select(
            $this->connection,
            "SELECT TB1.cuenta, TB1.ncuentaban, TB1.tipo, TB2.razonsocial FROM tesobancosctas TB1, terceros TB2 WHERE TB1.tercero = TB2.cedulanit AND TB1.estado = 'S'",
        );
        foreach ($rows as $row) {
            if ((string) $row['cuenta'] == $account) {
                $bank = ['number' => (string) $row['ncuentaban'], 'type' => (string) $row['tipo'], 'name' => (string) $row['razonsocial'], 'listed' => true];
            }
        }

        return $bank;
    }

    /**
     * buscaingreso() (funciones.inc): the last active row's name.
     */
    private function incomeName(string $code): string
    {
        return (string) ($this->last("SELECT nombre FROM tesoingresos WHERE codigo = ? AND estado = 'S'", [$code])['nombre'] ?? '');
    }

    /**
     * buscatercero() (funciones.inc): the third party's names and company
     * name, the empty ones left out.
     */
    private function thirdPartyName(string $document): string
    {
        $row = $this->first('SELECT nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE cedulanit = ?', [$document]) ?? [];

        return implode(' ', array_filter([$row['nombre1'] ?? null, $row['nombre2'] ?? null, $row['apellido1'] ?? null, $row['apellido2'] ?? null, $row['razonsocial'] ?? null]));
    }

    /**
     * The active owner of the property; else the owner of the first
     * property with the fallback cadastral code.
     */
    private function ownerName(string $cadastralCode, string $fallbackCadastralCode): string
    {
        $owner = (string) ($this->first("SELECT nombrepropietario FROM tesopredios WHERE cedulacatastral = ? AND estado = 'S'", [$cadastralCode])['nombrepropietario'] ?? '');
        if ($owner !== '') {
            return $owner;
        }

        return (string) ($this->first('SELECT nombrepropietario FROM tesopredios WHERE cedulacatastral = ?', [$fallbackCadastralCode])['nombrepropietario'] ?? '');
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return array<string, mixed>|null
     */
    private function first(string $sql, array $parameters = []): ?array
    {
        return Query::select($this->connection, $sql, $parameters)[0] ?? null;
    }

    /**
     * The last row the database returns, as the legacy loops kept it.
     *
     * @param  list<scalar|null>  $parameters
     * @return array<string, mixed>|null
     */
    private function last(string $sql, array $parameters = []): ?array
    {
        $rows = Query::select($this->connection, $sql, $parameters);

        return $rows === [] ? null : $rows[array_key_last($rows)];
    }
}
