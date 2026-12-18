<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\Parametros\CajaRepository;

/**
 * Reads cash receipts (`tesoreciboscaja`) as teso-buscarecibocaja.php and
 * teso-recibocajaver.php did, and edits a receipt's note as
 * notaspararevelacioneditar.php did.
 */
final class ReciboCajaRepository
{
    /** The taxpayer of a receipt, from its settlement's table by type. */
    private const string THIRD_PARTY = "(CASE r.tipo
            WHEN '1' THEN (SELECT l.tercero FROM tesoliquidapredial AS l WHERE l.idpredial = r.id_recaudo LIMIT 1)
            WHEN '2' THEN (SELECT i.tercero FROM tesoindustria AS i WHERE i.id_industria = r.id_recaudo LIMIT 1)
            WHEN '3' THEN (SELECT c.tercero FROM tesorecaudos AS c WHERE c.id_recaudo = r.id_recaudo LIMIT 1)
        END)";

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
     * The receipts the filters match, newest first. Nothing when the
     * filters ask to use the filter.
     *
     * @return array{rows: list<array{number: string, concept: string, date: string, third_party: string, third_party_name: string, address: string, value: float, settlement: string, type: string, type_label: string, status: string}>, pagination: Pagination}
     */
    public function search(ReciboCajaFilters $search, bool $withAddress = false): array
    {
        if (! $search->isFiltered()) {
            return ['rows' => [], 'pagination' => new Pagination(0, 1, $search->perPage())];
        }

        ['sql' => $conditions, 'parameters' => $parameters] = $search->conditions();
        // The filters hand their conditions over as SQL on `r`, each starting with AND.
        $filtered = fn (): Builder => $this->db->table('tesoreciboscaja as r')
            ->where('r.estado', '<>', '')
            ->when($conditions !== '', fn (Builder $query): Builder => $query->whereRaw(substr($conditions, strlen(' AND ')), $parameters));

        $total = $filtered()->count();
        $pagination = new Pagination($total, $search->page(), $search->perPage());
        $query = $filtered()
            ->select('r.id_recibos', 'r.descripcion', 'r.fecha')
            ->selectRaw('CAST(r.valor AS CHAR) AS valor')
            ->addSelect('r.id_recaudo', 'r.tipo', 'r.estado')
            ->selectRaw(self::THIRD_PARTY.' AS tercero')
            ->orderByDesc('r.id_recibos');
        if ($search->perPage() !== null) {
            $query->offset($pagination->offset())->limit($search->perPage());
        }
        $rows = $this->rows($query);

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
                    'type_label' => TipoRecibo::labelOf((string) $row['tipo']),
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
     * the charge per receipt by it, not by the receipt's.
     */
    public function find(string $number, string $userYear, CobroRecibo $fee): ?ReciboCajaDetail
    {
        $receipt = $this->first($this->db->table('tesoreciboscaja')
            ->select('id_recibos', 'fecha', 'vigencia')
            ->selectRaw('CAST(id_recaudo AS CHAR) AS id_recaudo')
            ->addSelect('recaudado', 'cuentacaja', 'cuentabanco')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->addSelect('estado', 'tipo', 'descripcion', 'usuario')
            ->where('id_recibos', $number));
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
                $lines[] = new ReciboCajaLine($fee->incomeCode, $this->catalog->incomeName($fee->incomeCode).' '.$userYear, $fee->value);
            }
            $lines = [...$lines, ...match ((string) $receipt['tipo']) {
                '1' => $header['agreement'] ? $this->agreementLines($number, $settlement) : $this->propertyTaxLines($settlement, $userYear),
                '2' => $this->industryAndCommerceLines($number),
                default => $this->otherCollectionLines($settlement),
            }];
        }

        [$bankAccountNumber, $bankAccountLabel, $bankName] = $this->bank((string) $receipt['recaudado'], $header['bank_account'], $header['bank_account_number']);
        $note = $this->first($this->db->table('teso_notasrevelaciones')->select('nota')->where('modulo', 'teso')->where('tipo_documento', '5')->where('numero_documento', $number)->limit(1))['nota'] ?? '';

        return new ReciboCajaDetail(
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
            (string) $receipt['recaudado'] === ReciboCaja::CASH ? $this->cashBoxes->nameByAccount((string) $receipt['cuentacaja']) : '',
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
        $this->db->table('teso_notasrevelaciones')->where('modulo', 'teso')->where('numero_documento', $number)->where('tipo_documento', '5')->delete();
        $this->db->table('teso_notasrevelaciones')->insert([
            'hora' => $hour,
            'fecha' => '0000-00-00',
            'usuario' => $userName,
            'modulo' => 'teso',
            'tipo_documento' => '5',
            'numero_documento' => $number,
            'valor_total_transaccion' => $value,
            'nota' => $note,
        ]);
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
        $agreement = $this->first($this->db->table('tesoacuerdopredial')->select('idacuerdo')->whereRaw('FIND_IN_SET(?, recibo) != 0', [$number])->limit(1))['idacuerdo'] ?? null;
        $statusSettlement = '';
        if ($agreement !== null) {
            $header['agreement'] = true;
            $statusSettlement = (string) $agreement;
            $years = array_column($this->rows($this->db->table('tesoacuerdopredial_det')->select('vigencia')->where('idacuerdo', $statusSettlement)), 'vigencia');
            $rows = $this->rows($this->db->table('tesoacuerdopredial')
                ->select('codcatastral', 'cuotas')
                ->selectRaw('CAST(valor_pago AS CHAR) AS valor_pago')
                ->addSelect('cuota_pagada', 'tercero')
                ->where('idacuerdo', $statusSettlement)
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

        $status = $this->first($this->db->table('tesoreciboscaja')->select('estado', 'fecha', 'cuentabanco')->where('tipo', '1')->where('id_recaudo', $statusSettlement)->where('id_recibos', $number));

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
     * @return list<ReciboCajaLine>
     */
    private function industryAndCommerceLines(string $number): array
    {
        return array_map(function (array $row): ReciboCajaLine {
            $income = $this->first($this->db->table('tesoingresos_ica')->select('codigo', 'nombre')->where('estado', 'S')->where('codigo', (string) $row['ingreso'])->limit(1)) ?? [];

            return new ReciboCajaLine((string) ($income['codigo'] ?? ''), (string) ($income['nombre'] ?? ''), (string) $row['valor']);
        }, $this->rows($this->db->table('tesoreciboscaja_det')->select('ingreso')->selectRaw('CAST(valor AS CHAR) AS valor')->where('id_recibos', $number)));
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
     * budget lines of the year of its date, with an account.
     *
     * @return list<array{account: string, name: string, source: string, source_name: string, section: string, section_name: string, value: float}>
     */
    private function budget(string $number, string $year): array
    {
        return array_map(fn (array $row): array => [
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
            ->addSelect('fuente', 'seccion_presupuestal')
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
