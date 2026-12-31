<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository as AsientosRecibo;
use Modules\Tesoreria\Parametros\CajaRepository;

/**
 * Lee los recibos de caja (`tesoreciboscaja`): la búsqueda y Ver, que saca el
 * encabezado, las líneas y el presupuesto como teso-recibocajaver.php.
 */
final class ReciboCajaRepository
{
    private const int VOUCHER_TYPE = 5;

    /** El nombre completo de un tercero (`t`). */
    private const string FULL_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    /** La cuenta contable en que entró el dinero; la principal, si fueron varias. */
    private const string ACCOUNT = "IF(r.recaudado = 'banco', r.cuentabanco, r.cuentacaja)";

    /** Todas las del recibo, separadas por comas. */
    private const string ACCOUNTS = "COALESCE((SELECT GROUP_CONCAT(c.cuenta ORDER BY c.orden SEPARATOR ', ') FROM ".CuentaRecaudo::TABLE.' c WHERE c.id_recibo = r.id_recibos), '.self::ACCOUNT.')';

    /** @var array<string, string> */
    private array $nameCache = [];

    /**
     * @param  LegacyNames  $names  and $catalog and $cashBoxes stay on mysqli, as the voucher transactions use them
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
        private readonly ReciboCajaCatalog $catalog,
        private readonly CajaRepository $cashBoxes,
    ) {
    }

    /**
     * Una página de los encontrados, del más nuevo al más viejo, y cuántos son.
     *
     * @return array{rows: list<array{number: string, concept: string, date: string, third_party: string, third_party_name: string, address: string, value: float, settlement: string, type: string, type_label: string, account: string, status: string, status_label: string}>, total: int}
     */
    public function search(ReciboCajaSearch $search, bool $withAddress = false): array
    {
        $query = $this->filtered($search)
            ->select('r.id_recibos', 'r.descripcion', 'r.fecha')
            ->selectRaw('CAST(r.valor AS CHAR) AS valor')
            ->addSelect('r.id_recaudo', 'r.tipo', 'r.estado')
            ->selectRaw(self::ACCOUNTS.' AS cuenta')
            ->selectRaw(ContribuyenteRecibo::SQL.' AS tercero')
            ->orderByDesc('r.id_recibos');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return ['rows' => array_map(function (array $row) use ($withAddress): array {
            $thirdParty = (string) ($row['tercero'] ?? '');

            return [
                'number' => self::number($row['id_recibos']),
                'concept' => (string) $row['descripcion'],
                'date' => (string) $row['fecha'],
                'third_party' => $thirdParty,
                'third_party_name' => $this->cached('third_party', $thirdParty, $this->names->thirdParty(...)),
                'address' => $withAddress ? $this->address($thirdParty) : '',
                'value' => (float) $row['valor'],
                'settlement' => self::number($row['id_recaudo']),
                'type' => (string) $row['tipo'],
                'type_label' => TipoRecibo::labelOf((string) $row['tipo']),
                'account' => (string) $row['cuenta'],
                'status' => ReciboCajaDetail::statusOf((string) $row['estado']),
                'status_label' => ReciboCajaDetail::statusLabel((string) $row['estado']),
            ];
        }, $this->rows($query)), 'total' => $this->filtered($search)->count()];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(ReciboCajaSearch $search): array
    {
        $totals = array_fill_keys(array_keys(ReciboCajaDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->rows($this->matching($search)->selectRaw('r.estado, COUNT(*) AS total, SUM(r.valor) AS amount')->groupBy('r.estado')) as $row) {
            $status = ReciboCajaDetail::statusOf((string) $row['estado']);
            $totals[$status]['count'] += (int) $row['total'];
            $totals[$status]['amount'] += (float) $row['amount'];
        }

        return $totals;
    }

    /**
     * Las cuentas en que se ha recaudado, de caja y de banco, con su nombre en
     * el plan de cuentas, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        $accounts = $this->db->table('tesoreciboscaja as r')->selectRaw(self::ACCOUNT.' AS cuenta')
            ->union($this->db->table(CuentaRecaudo::TABLE)->select('cuenta'));

        return array_map(
            static fn (array $row): array => ['code' => (string) $row['cuenta'], 'name' => (string) $row['nombre']],
            $this->rows($this->db->query()->fromSub($accounts, 'a')
                ->select('a.cuenta')
                ->selectRaw('(SELECT n.nombre FROM cuentasnicsp n WHERE n.cuenta = a.cuenta LIMIT 1) AS nombre')
                ->where('a.cuenta', '!=', '')
                ->orderBy('a.cuenta')),
        );
    }

    private function filtered(ReciboCajaSearch $search): Builder
    {
        $query = $this->matching($search);

        return match ($search->number === null ? $search->status : '') {
            '' => $query,
            ReciboCajaDetail::ACTIVE => $query->whereNotIn('r.estado', array_keys(ReciboCajaDetail::VOID_STATUSES)),
            default => $query->where('r.estado', $search->status),
        };
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado. Los documentos de
     * reversión (movimiento 301) no salen.
     */
    private function matching(ReciboCajaSearch $search): Builder
    {
        $query = $this->db->table('tesoreciboscaja as r')->where('r.estado', '<>', '')->where('r.tipo_mov', '!=', '301');
        if ($search->number !== null) {
            return $query->where('r.id_recibos', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', fn (Builder $dates): Builder => $dates->where('r.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', fn (Builder $dates): Builder => $dates->where('r.fecha', '<=', $search->dateTo));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(fn (Builder $match): Builder => $match
                ->where('r.descripcion', 'like', $like)
                ->orWhereRaw("(r.contribuyente <> '' AND (r.contribuyente LIKE ? OR EXISTS (SELECT 1 FROM terceros t WHERE t.cedulanit = r.contribuyente AND ".self::FULL_NAME.' LIKE ?)))', [$like, $like])
                ->orWhereRaw(self::taxpayerMatches('1', 'tesoliquidapredial', 'idpredial', 's.codigocatastral LIKE ? OR '), [$like, $like, $like])
                ->orWhereRaw(self::taxpayerMatches('2', 'tesoindustria', 'id_industria'), [$like, $like])
                ->orWhereRaw(self::taxpayerMatches('3', 'tesorecaudos', 'id_recaudo'), [$like, $like]));
        }

        return $query->when($search->settlement !== null, fn (Builder $by): Builder => $by->where('r.id_recaudo', $search->settlement))
            ->when($search->type !== '', fn (Builder $by): Builder => $by->where('r.tipo', $search->type))
            ->when($search->value !== null, fn (Builder $by): Builder => $by->whereRaw('ROUND(r.valor, 2) = ROUND(?, 2)', [$search->value]))
            ->when($search->account !== '', fn (Builder $by): Builder => $by->whereRaw(
                '('.self::ACCOUNT.' = ? OR EXISTS (SELECT 1 FROM '.CuentaRecaudo::TABLE.' c WHERE c.id_recibo = r.id_recibos AND c.cuenta = ?))',
                [$search->account, $search->account],
            ));
    }

    /**
     * Si la liquidación del recibo, de este tipo, es de un contribuyente cuyo
     * documento o nombre contiene el texto.
     *
     * @param  string  $also  otra condición sobre la liquidación (`s`), terminada en OR
     */
    private static function taxpayerMatches(string $type, string $table, string $key, string $also = ''): string
    {
        return "(r.tipo = '{$type}' AND EXISTS (SELECT 1 FROM {$table} s LEFT JOIN terceros t ON t.cedulanit = s.tercero
            WHERE s.{$key} = r.id_recaudo AND ({$also}s.tercero LIKE ?
                OR ".self::FULL_NAME.' LIKE ?)))';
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
        $row = (array) $this->db->query()
            ->selectSub(fn (Builder $previous): Builder => $previous->from('tesoreciboscaja')->selectRaw('MAX(id_recibos)')->where('id_recibos', '<', $number), 'previous')
            ->selectSub(fn (Builder $next): Builder => $next->from('tesoreciboscaja')->selectRaw('MIN(id_recibos)')->where('id_recibos', '>', $number), 'next')
            ->get()
            ->first();

        return [
            'previous' => $row['previous'] === null ? null : self::number($row['previous']),
            'next' => $row['next'] === null ? null : self::number($row['next']),
        ];
    }

    /**
     * The receipt as the Ver screen showed it, or null when it does not
     * exist. $userYear is the user's year (`dominios` PERMISO_MODIFICA_DOC):
     * the screen chose the property tax income of each line and the year of
     * the charge per receipt by it, not by the receipt's. El contribuyente y el
     * concepto son los del recibo; la legacy mostraba siempre los de la liquidación.
     */
    public function find(string $number, string $userYear, CobroRecibo $fee): ?ReciboCajaDetail
    {
        $receipt = $this->first($this->db->table('tesoreciboscaja')
            ->select('id_recibos', 'fecha', 'vigencia')
            ->selectRaw('CAST(id_recaudo AS CHAR) AS id_recaudo')
            ->addSelect('recaudado', 'cuentacaja', 'cuentabanco')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->addSelect('estado', 'tipo', 'descripcion', 'usuario', 'contribuyente', 'ajuste_tipo', 'ajuste_ingreso', 'ajuste_cuenta')
            ->selectRaw('CAST(ajuste_valor AS CHAR) AS ajuste_valor')
            ->where('id_recibos', $number));
        if ($receipt === null) {
            return null;
        }

        $number = self::number($receipt['id_recibos']);
        $settlement = self::number($receipt['id_recaudo']);
        $header = match ((string) $receipt['tipo']) {
            '1' => $this->propertyTaxHeader($number, $receipt),
            '2' => $this->industryAndCommerceHeader($number, $receipt),
            '3' => $this->otherCollectionHeader($number, $receipt),
            default => self::emptyHeader(),
        };

        $taxpayer = (string) $receipt['contribuyente'];
        $voucherConcept = $this->first($this->db->table('comprobante_cab')->select('concepto')->where('tipo_comp', self::VOUCHER_TYPE)->where('numerotipo', $number)->where('estado', '1')->limit(1))['concepto'] ?? '';

        $lines = [];
        if ($header['found']) {
            if ($fee->applies) {
                $lines[] = new ReciboCajaLine($fee->incomeCode, $this->catalog->incomeName($fee->incomeCode).' '.$userYear, $fee->value);
            }
            $lines = [...$lines, ...match ((string) $receipt['tipo']) {
                '1' => $header['agreement'] ? $this->agreementLines($number, $settlement) : $this->propertyTaxLines($settlement, $userYear),
                '2' => $this->industryAndCommerceLines($number, (string) $receipt['ajuste_ingreso'] !== ''),
                default => $this->otherCollectionLines($settlement),
            }, ...$this->differenceLine($receipt)];
        }

        [$bankAccountNumber, $bankAccountLabel, $bankName] = $this->bank((string) $receipt['recaudado'], $header['bank_account'], $header['bank_account_number']);
        $note = $this->first($this->db->table('teso_notasrevelaciones')->select('nota')->where('modulo', 'teso')->where('tipo_documento', '5')->where('numero_documento', $number)->limit(1))['nota'] ?? '';

        return new ReciboCajaDetail(
            $number,
            (string) $receipt['tipo'],
            $header['agreement'],
            $settlement,
            (string) $receipt['fecha'],
            (string) $receipt['vigencia'],
            (string) $receipt['recaudado'],
            $header['bank_account'],
            $bankAccountNumber,
            $bankAccountLabel,
            $bankName,
            ConceptoRecibo::of((string) $receipt['descripcion'], (string) $voucherConcept, $header['concept']),
            $taxpayer !== '' ? $taxpayer : $header['third_party'],
            $taxpayer !== '' ? $this->names->thirdParty($taxpayer) : $header['third_party_name'],
            // Con mayor o menor valor, lo que entró y no lo liquidado.
            (string) $receipt['ajuste_tipo'] === '' ? $header['value'] : (string) $receipt['valor'],
            $header['installment'],
            $header['installments'],
            (string) $receipt['estado'],
            (string) $note,
            (string) $receipt['usuario'],
            $lines,
            $this->budget($number, substr((string) $receipt['fecha'], 0, 4)),
            (string) $receipt['recaudado'] === ReciboCaja::CASH ? $this->cashBoxes->nameByAccount((string) $receipt['cuentacaja']) : '',
            (new AsientosRecibo($this->db))->accountingEntries(self::VOUCHER_TYPE, (int) $number),
            $taxpayer !== '' && $taxpayer !== $header['third_party'] ? trim($header['third_party'].' - '.$header['third_party_name'], ' -') : '',
            (string) $receipt['ajuste_tipo'],
            $this->bankAccounts($number),
        );
    }

    /**
     * A property tax receipt: by its agreement when an agreement lists the
     * receipt among its receipts, otherwise by its settlement.
     *
     * @param  array<string, mixed>  $receipt
     * @return array<string, mixed>
     */
    private function propertyTaxHeader(string $number, array $receipt): array
    {
        $header = self::emptyHeader();
        $agreement = $this->first($this->db->table('tesoacuerdopredial')->select('idacuerdo')->whereRaw('FIND_IN_SET(?, recibo) != 0', [$number])->whereRaw(OrigenRecibo::IS_INFERRED, [$number])->limit(1))['idacuerdo'] ?? null;
        if ($agreement !== null) {
            $header['agreement'] = true;
            $years = array_column($this->rows($this->db->table('tesoacuerdopredial_det')->select('vigencia')->where('idacuerdo', (string) $agreement)), 'vigencia');
            $rows = $this->rows($this->db->table('tesoacuerdopredial')
                ->select('codcatastral', 'cuotas')
                ->selectRaw('CAST(valor_pago AS CHAR) AS valor_pago')
                ->addSelect('cuota_pagada', 'tercero')
                ->where('idacuerdo', (string) $agreement)
                ->where('estado', '<>', 'N'));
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
            $rows = $this->rows($this->db->table('tesoliquidapredial as l')
                ->select('l.codigocatastral', 'l.tercero')
                ->selectRaw('CAST(l.totaliquida AS CHAR) AS totaliquida')
                ->addSelect('l.concepto')
                ->join('tesoreciboscaja as r', 'l.idpredial', '=', 'r.id_recaudo')
                ->where('r.estado', '!=', '')
                ->where('r.id_recibos', $number));
            if ($rows !== []) {
                $row = $rows[array_key_last($rows)];
                $thirdParty = (string) $row['tercero'];
                $name = $this->names->thirdParty($thirdParty);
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

        return [...$header, 'bank_account' => (string) $receipt['cuentabanco']];
    }

    /**
     * @param  array<string, mixed>  $receipt
     * @return array<string, mixed>
     */
    private function industryAndCommerceHeader(string $number, array $receipt): array
    {
        $row = $this->rows($this->db->table('tesoindustria as i')
            ->select('i.ageliquidado', 'i.tercero', 'i.ncuotas')
            ->join('tesoreciboscaja as r', 'r.id_recaudo', '=', 'i.id_industria')
            ->where('r.id_recibos', $number));
        if ($row === []) {
            return self::emptyHeader();
        }
        $row = $row[array_key_last($row)];

        return [
            ...self::emptyHeader(),
            'found' => true,
            'concept' => 'Liquidacion Industria y Comercio avisos y tableros - '.$row['ageliquidado'],
            'value' => (string) $receipt['valor'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
            'bank_account' => (string) $receipt['cuentabanco'],
            'installments' => (string) $row['ncuotas'],
        ];
    }

    /**
     * @param  array<string, mixed>  $receipt
     * @return array<string, mixed>
     */
    private function otherCollectionHeader(string $number, array $receipt): array
    {
        $row = $this->rows($this->db->table('tesoreciboscaja as r')
            ->select('c.tercero')
            ->join('tesorecaudos as c', 'c.id_recaudo', '=', 'r.id_recaudo')
            ->where('r.id_recibos', $number));
        if ($row === []) {
            return self::emptyHeader();
        }
        $thirdParty = (string) $row[array_key_last($row)]['tercero'];

        return [
            ...self::emptyHeader(),
            'found' => true,
            'concept' => (string) $receipt['descripcion'],
            'value' => (string) $receipt['valor'],
            'third_party' => $thirdParty,
            'third_party_name' => $this->names->thirdParty($thirdParty),
            'bank_account' => (string) $receipt['cuentabanco'],
            'bank_account_number' => (string) $receipt['cuentacaja'],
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
            'concept' => '',
            'value' => '',
            'third_party' => '',
            'third_party_name' => '',
            'installment' => '',
            'installments' => '',
            'bank_account' => '',
            'bank_account_number' => '',
        ];
    }

    /**
     * A property tax receipt's lines: each active year of its settlement,
     * with the current or previous year income by the user's year.
     *
     * @return list<ReciboCajaLine>
     */
    private function propertyTaxLines(string $settlement, string $userYear): array
    {
        return array_map(function (array $year) use ($userYear): ReciboCajaLine {
            $income = $this->catalog->propertyTaxIncomeRow(ReciboCajaCatalog::propertyTaxIncome($year['cadastral_code'], ReciboCajaCatalog::isSameYear($year['year'], $userYear)));

            return new ReciboCajaLine($income['code'], $income['name'].' '.$year['year'], $year['value']);
        }, $this->catalog->propertyTaxYears($settlement));
    }

    /**
     * An agreement receipt's lines: each year of the agreement whose number
     * is the receipt's settlement, paired by position with the receipt's
     * saved lines.
     *
     * @return list<ReciboCajaLine>
     */
    private function agreementLines(string $number, string $settlement): array
    {
        $saved = $this->rows($this->db->table('tesoreciboscaja_det')->selectRaw('CAST(valor AS CHAR) AS valor')->addSelect('ingreso')->where('id_recibos', $number));
        $lines = [];
        foreach ($this->rows($this->db->table('tesoacuerdopredial_det')->select('vigencia')->where('idacuerdo', $settlement)) as $index => $year) {
            $income = $this->catalog->propertyTaxIncomeRow((string) ($saved[$index]['ingreso'] ?? ''));
            $lines[] = new ReciboCajaLine($income['code'], $income['name'].' '.$year['vigencia'], (string) ($saved[$index]['valor'] ?? ''));
        }

        return $lines;
    }

    /**
     * El mayor o el menor valor pagado, como una línea más: así el total del
     * recibo es lo que entró.
     *
     * @param  array<string, mixed>  $receipt
     * @return list<ReciboCajaLine>
     */
    private function differenceLine(array $receipt): array
    {
        $income = (string) $receipt['ajuste_ingreso'];
        $value = (string) $receipt['ajuste_valor'];

        return match ((string) $receipt['ajuste_tipo']) {
            PagoRecibo::EXCESS => [$income !== '' ? new ReciboCajaLine($income, 'Mayor valor pagado: '.$this->catalog->incomeName($income), $value) : new ReciboCajaLine('', 'Mayor valor pagado: saldo a favor del contribuyente', $value)],
            PagoRecibo::SHORT => [new ReciboCajaLine('', 'Menor valor pagado', '-'.$value)],
            default => [],
        };
    }

    /**
     * @return list<array{account: string, number: string, label: string, bank: string, value: float}>
     */
    private function bankAccounts(string $number): array
    {
        return array_map(function (array $row): array {
            [$accountNumber, $label, $bank] = $this->bank(ReciboCaja::BANK, (string) $row['cuenta'], (string) $row['numero']);

            return ['account' => (string) $row['cuenta'], 'number' => $accountNumber, 'label' => $label !== '' ? $label : $accountNumber, 'bank' => $bank, 'value' => (float) $row['valor']];
        }, $this->rows($this->db->table(CuentaRecaudo::TABLE)->where('id_recibo', $number)->orderBy('orden')->select('cuenta', 'numero', 'valor')));
    }

    /**
     * @param  bool  $hasExcess  si la última guardada es el mayor valor, que sale aparte
     * @return list<ReciboCajaLine>
     */
    private function industryAndCommerceLines(string $number, bool $hasExcess): array
    {
        $saved = $this->rows($this->db->table('tesoreciboscaja_det')->select('ingreso')->selectRaw('CAST(valor AS CHAR) AS valor')->where('id_recibos', $number)->orderBy('id_det'));

        return array_map(function (array $row): ReciboCajaLine {
            $income = $this->first($this->db->table('tesoingresos_ica')->select('codigo', 'nombre')->where('estado', 'S')->where('codigo', (string) $row['ingreso'])->limit(1)) ?? [];

            return new ReciboCajaLine((string) ($income['codigo'] ?? ''), (string) ($income['nombre'] ?? ''), (string) $row['valor']);
        }, $hasExcess ? array_slice($saved, 0, -1) : $saved);
    }

    /**
     * @return list<ReciboCajaLine>
     */
    private function otherCollectionLines(string $settlement): array
    {
        return array_map(function (array $row): ReciboCajaLine {
            $name = $this->first($this->db->table('tesoingresos')->select('nombre')->where('codigo', (string) $row['ingreso'])->limit(1))['nombre'] ?? '';

            return new ReciboCajaLine((string) $row['ingreso'], (string) $name, (string) $row['valor']);
        }, $this->rows($this->db->table('tesorecaudos_det')->select('ingreso')->selectRaw('CAST(valor AS CHAR) AS valor')->where('id_recaudo', $settlement)));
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
        if ($mode !== ReciboCaja::BANK) {
            return [$defaultNumber, '', ''];
        }
        $rows = $this->rows($this->db->table('tesobancosctas as TB1')
            ->select('TB1.ncuentaban', 'TB1.tipo', 'TB2.razonsocial')
            ->join('terceros as TB2', 'TB1.tercero', '=', 'TB2.cedulanit')
            ->where('TB1.estado', 'S')
            ->where('TB1.cuenta', $bankAccount));
        if ($rows === []) {
            return [$defaultNumber, '', ''];
        }
        $row = $rows[array_key_last($rows)];

        return [(string) $row['ncuentaban'], $row['ncuentaban'].' - Cuenta '.$row['tipo'], (string) $row['razonsocial']];
    }

    /**
     * The budget execution of the Afectación Presupuestal tab: the receipt's
     * budget lines of the year of its date, with an account. `rubro` es el
     * código completo, con las partes que la entidad muestra en la ejecución
     * de ingresos (CatalogoRubros).
     *
     * @return list<array{rubro: string, account: string, name: string, source: string, source_name: string, section: string, section_name: string, value: float}>
     */
    private function budget(string $number, string $year): array
    {
        $rubros = new CatalogoRubros($this->db);

        return array_map(fn (array $row): array => [
            'rubro' => $rubros->codigoCuenta(new LineaModificacion('', LineaModificacion::INGRESO, '', (string) $row['seccion_presupuestal'], (string) $row['vigencia_gasto'], (string) $row['medio_pago'], (string) $row['cuenta'], (string) $row['fuente'], '', '', '', 0.0)),
            'account' => (string) $row['cuenta'],
            'name' => $this->cached('account', (string) $row['cuenta'], fn (string $code): string => $this->lastName(
                $this->db->table('cuentasingresosccpet')
                    ->select('nombre')
                    ->where('codigo', $code)
                    ->where('version', '=', fn (Builder $latest): Builder => $latest->from('cuentasingresosccpet')->selectRaw('MAX(version)')),
            )),
            'source' => (string) $row['fuente'],
            'source_name' => $this->cached('source', (string) $row['fuente'], function (string $code): string {
                $name = $this->lastName($this->db->table('ccpet_fuentes')->select('fuente_financiacion as nombre')->where('id_fuente', $code));

                return $name !== '' ? $name : $this->lastName($this->db->table('ccpet_fuentes_cuipo')->select('nombre')->where('codigo_fuente', $code));
            }),
            'section' => (string) $row['seccion_presupuestal'],
            'section_name' => $this->cached('section', (string) $row['seccion_presupuestal'], fn (string $code): string => $this->lastName(
                $this->db->table('pptoseccion_presupuestal')->select('nombre')->where('id_seccion_presupuestal', $code),
            )),
            'value' => (float) $row['valor'],
        ], $this->rows($this->db->table('pptorecibocajappto')
            ->select('cuenta')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->addSelect('fuente', 'seccion_presupuestal', 'medio_pago', 'vigencia_gasto')
            ->where('vigencia', $year)
            ->where('cuenta', '!=', '')
            ->where('idrecibo', $number)));
    }

    /**
     * The name of the last row a lookup returns, as the legacy helpers kept
     * the last row they read.
     */
    private function lastName(Builder $lookup): string
    {
        $rows = $this->rows($lookup);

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
        return $this->cached('address', $thirdParty, fn (string $document): string => (string) ($this->first($this->db->table('terceros')->select('direccion')->where('cedulanit', $document)->limit(1))['direccion'] ?? ''));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function first(Builder $query): ?array
    {
        $row = $query->get()->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * A number kept in a float or double column, as text without decimals.
     */
    private static function number(mixed $value): string
    {
        return is_numeric($value) ? (string) (int) $value : (string) $value;
    }
}
