<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\ReciboCaja\ConceptoRecibo;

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
 *
 * The taxpayer and the concept are the receipt's, which its Ver screen can
 * change (Modules\Tesoreria\ReciboCaja\ReciboCajaDatos); the legacy page took
 * the settlement's and reflecting would have undone the change.
 */
final class ReciboReflejadoRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The highest receipt number, the one the screen opened by default.
     */
    public function latestNumber(): ?int
    {
        $row = $this->first($this->db->table('tesoreciboscaja')->select('id_recibos')->orderByDesc('id_recibos'));

        return $row === null ? null : (int) $row['id_recibos'];
    }

    /**
     * The receipt before $number that exists. The legacy arrows stepped one
     * number at a time and showed an empty form on the gaps in the numbering;
     * the screen jumps over them instead.
     */
    public function previousNumber(int $number): ?int
    {
        $previous = $this->db->table('tesoreciboscaja')->where('id_recibos', '<', $number)->max('id_recibos');

        return $previous === null ? null : (int) $previous;
    }

    /**
     * The receipt after $number that exists (see previousNumber()).
     */
    public function nextNumber(int $number): ?int
    {
        $next = $this->db->table('tesoreciboscaja')->where('id_recibos', '>', $number)->min('id_recibos');

        return $next === null ? null : (int) $next;
    }

    /**
     * @param  string  $userFiscalYear  the year the administrator gave the user (UserFiscalYear)
     */
    public function find(int $number, string $userFiscalYear): ?ReciboReflejado
    {
        $receipt = $this->first($this->db->table('tesoreciboscaja')->where('id_recibos', $number));
        if ($receipt === null) {
            return null;
        }

        $parameters = $this->last($this->db->table('tesoparametros')->select('cuentacaja', 'cobro_ambiental')) ?? [];
        $fee = $this->last(
            $this->db->table('dominios')
                ->select('valor_inicial', 'valor_final', 'tipo')
                ->where('nombre_dominio', 'COBRO_RECIBOS')
                ->where('descripcion_valor', $userFiscalYear)
                ->where('tipo', 'S'),
        ) ?? [];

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
            ReciboReflejado::PROPERTY_TAX => $this->propertyTax($number, $state),
            ReciboReflejado::INDUSTRY_AND_COMMERCE => $this->industryAndCommerce($number, $state),
            ReciboReflejado::OTHER_COLLECTIONS => $this->otherCollection($number, $state),
            default => $state,
        };
        if ($state['found']) {
            $state['concept'] = ConceptoRecibo::of((string) ($receipt['descripcion'] ?? ''), '', $state['concept']);
            $taxpayer = (string) ($receipt['contribuyente'] ?? '');
            if ($taxpayer !== '') {
                $state['third_party'] = $taxpayer;
                $state['third_party_name'] = $this->thirdPartyName($taxpayer);
            }
        }

        $hasSettlementPayments = $collectionType === ReciboReflejado::PROPERTY_TAX
            && $state['kind'] === ReciboReflejado::BY_SETTLEMENT
            && $this->first($this->db->table('tesoabono')->select('cierre')->where('cierre', $state['settlement'])) !== null;
        $bridgeAccount = '';
        if ($hasSettlementPayments && $state['settlement'] !== '') {
            $state['mode'] = '';
            $bridgeAccount = (string) ($this->first($this->db->table('tesoparametros')->select('cuentapuente'))['cuentapuente'] ?? '');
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
                $lines[] = new ReciboReflejadoLine($feeCode, $this->incomeName($feeCode).' '.$userFiscalYear, (float) $fee['valor_final']);
            }
            [$details, $lastIncome] = match ($collectionType) {
                ReciboReflejado::PROPERTY_TAX => $this->propertyTaxLines($state['settlement'], $userFiscalYear),
                ReciboReflejado::INDUSTRY_AND_COMMERCE => [$this->industryAndCommerceLines($state['settlement']), null],
                ReciboReflejado::OTHER_COLLECTIONS => [$this->otherCollectionLines($state['settlement']), null],
                default => [[], null],
            };
            array_push($lines, ...$details);
        }

        return new ReciboReflejado(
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
            note: (string) ($this->first($this->db->table('teso_notasrevelaciones')->select('nota')->where('modulo', 'teso')->where('tipo_documento', '5')->where('numero_documento', $number))['nota'] ?? ''),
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
        foreach ($this->rows($this->db->table('tesoacuerdopredial')->selectRaw('FIND_IN_SET(?, recibo) AS position', [$number])->addSelect('idacuerdo')) as $row) {
            if ((int) $row['position'] !== 0) {
                $agreement = (string) $row['idacuerdo'];
                break;
            }
        }

        if ($agreement !== null) {
            $state['kind'] = ReciboReflejado::BY_AGREEMENT;
            $state['settlement'] = $agreement;
            $years = array_map(fn (array $row): string => (string) $row['vigencia'], $this->rows($this->db->table('tesoacuerdopredial_det')->select('vigencia')->where('idacuerdo', $agreement)));
            $row = $this->last(
                $this->db->table('tesoacuerdopredial')
                    ->select('codcatastral', 'valor_pago', 'tercero')
                    ->where('idacuerdo', $agreement)
                    ->where(fn (Builder $status): Builder => $status->where('estado', 'S')->orWhere('estado', 'P')),
            );
            if ($row !== null) {
                $state['cadastral_code'] = (string) $row['codcatastral'];
                $state['concept'] = 'Años liquidados: '.implode('-', $years).' Cod Catastral No '.$row['codcatastral'];
                $state['value'] = (string) $row['valor_pago'];
                $state['third_party'] = (string) $row['tercero'];
                $state['found'] = true;
            }
            $state['third_party_name'] = $this->ownerName($state['cadastral_code'], '');
        } else {
            $state['kind'] = ReciboReflejado::BY_SETTLEMENT;
            $row = $this->last(
                $this->db->table('tesoliquidapredial as L')
                    ->select('L.codigocatastral', 'L.vigencia', 'L.concepto', 'L.totaliquida', 'L.tercero', 'R.id_recaudo')
                    ->join('tesoreciboscaja as R', 'L.idpredial', '=', 'R.id_recaudo')
                    ->where('R.estado', '!=', '')
                    ->where('R.id_recibos', $number),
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

        $receipt = $state['settlement'] === '' ? null : $this->first(
            $this->db->table('tesoreciboscaja')
                ->select('fecha', 'recaudado', 'cuentabanco', 'estado')
                ->where('tipo', '1')
                ->where('id_recaudo', $state['settlement'])
                ->where('id_recibos', $number),
        );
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
        $row = $this->last($this->db->table('tesoindustria')->select('ageliquidado', 'valortotal', 'tercero')->where('id_industria', $state['settlement']));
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
        $row = $this->last($this->db->table('tesorecaudos')->select('concepto', 'valortotal', 'tercero')->where('id_recaudo', $state['settlement']));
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
        $receipt = $this->first($this->db->table('tesoreciboscaja')->select('fecha', 'recaudado', 'cuentabanco', 'estado')->where('id_recibos', $number)) ?? [];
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
     * @return array{0: list<ReciboReflejadoLine>, 1: array{code: string, name: string}|null}
     */
    private function propertyTaxLines(string $settlement, string $userFiscalYear): array
    {
        $lines = [];
        $income = null;
        $years = $this->rows(
            $this->db->table('tesoliquidapredial_det as D')
                ->select('D.vigliquidada', 'D.totaliquidavig', 'L.codigocatastral')
                ->join('tesoliquidapredial as L', 'D.idpredial', '=', 'L.idpredial')
                ->where('D.idpredial', $settlement)
                ->where('D.estado', 'S'),
        );
        foreach ($years as $year) {
            $isUserYear = (string) $year['vigliquidada'] == $userFiscalYear;
            $code = str_starts_with((string) $year['codigocatastral'], '00') ? ($isUserYear ? '03' : '04') : ($isUserYear ? '01' : '02');
            $row = $this->first($this->db->table('tesoingresos_predial')->select('codigo', 'nombre')->where('codigo', $code));
            $income = ['code' => (string) ($row['codigo'] ?? ''), 'name' => (string) ($row['nombre'] ?? '')];
            $lines[] = new ReciboReflejadoLine($income['code'], $income['name'].' '.$year['vigliquidada'], (float) $year['totaliquidavig']);
        }

        return [$lines, $income];
    }

    /**
     * The detail of an industry and commerce settlement: its income, with
     * one installment of the value.
     *
     * @return list<ReciboReflejadoLine>
     */
    private function industryAndCommerceLines(string $settlement): array
    {
        $lines = [];
        foreach ($this->rows($this->db->table('tesoindustria')->select('tipoingreso', 'valortotal', 'ncuotas')->where('id_industria', $settlement)) as $row) {
            $income = $this->first($this->db->table('tesoingresos_ica')->select('codigo', 'nombre')->where('codigo', $row['tipoingreso']));
            $value = (float) $row['valortotal'];
            $installments = (float) $row['ncuotas'];
            $lines[] = new ReciboReflejadoLine((string) ($income['codigo'] ?? ''), (string) ($income['nombre'] ?? ''), $installments > 1 ? $value / $installments : $value);
        }

        return $lines;
    }

    /**
     * @return list<ReciboReflejadoLine>
     */
    private function otherCollectionLines(string $settlement): array
    {
        $lines = [];
        foreach ($this->rows($this->db->table('tesorecaudos_det')->select('ingreso', 'valor')->where('id_recaudo', $settlement)) as $row) {
            $name = $this->first($this->db->table('tesoingresos')->select('nombre')->where('codigo', $row['ingreso']));
            $lines[] = new ReciboReflejadoLine((string) $row['ingreso'], (string) ($name['nombre'] ?? ''), (float) $row['valor']);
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
        $rows = $this->rows(
            $this->db->table('tesobancosctas as TB1')
                ->select('TB1.cuenta', 'TB1.ncuentaban', 'TB1.tipo', 'TB2.razonsocial')
                ->join('terceros as TB2', 'TB1.tercero', '=', 'TB2.cedulanit')
                ->where('TB1.estado', 'S'),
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
        return (string) ($this->last($this->db->table('tesoingresos')->select('nombre')->where('codigo', $code)->where('estado', 'S'))['nombre'] ?? '');
    }

    /**
     * buscatercero() (funciones.inc): the third party's names and company
     * name, the empty ones left out.
     */
    private function thirdPartyName(string $document): string
    {
        $row = $this->first($this->db->table('terceros')->select('nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial')->where('cedulanit', $document)) ?? [];

        return implode(' ', array_filter([$row['nombre1'] ?? null, $row['nombre2'] ?? null, $row['apellido1'] ?? null, $row['apellido2'] ?? null, $row['razonsocial'] ?? null]));
    }

    /**
     * The active owner of the property; else the owner of the first
     * property with the fallback cadastral code.
     */
    private function ownerName(string $cadastralCode, string $fallbackCadastralCode): string
    {
        $owner = (string) ($this->first($this->db->table('tesopredios')->select('nombrepropietario')->where('cedulacatastral', $cadastralCode)->where('estado', 'S'))['nombrepropietario'] ?? '');
        if ($owner !== '') {
            return $owner;
        }

        return (string) ($this->first($this->db->table('tesopredios')->select('nombrepropietario')->where('cedulacatastral', $fallbackCadastralCode))['nombrepropietario'] ?? '');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function first(Builder $query): ?array
    {
        return $this->rows($query)[0] ?? null;
    }

    /**
     * The last row the database returns, as the legacy loops kept it.
     *
     * @return array<string, mixed>|null
     */
    private function last(Builder $query): ?array
    {
        $rows = $this->rows($query);

        return $rows === [] ? null : $rows[array_key_last($rows)];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }
}
