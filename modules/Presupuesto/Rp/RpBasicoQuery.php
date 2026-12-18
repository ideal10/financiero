<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\LineaCdp;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;

/**
 * What the RP básico screen reads, as vue/presupuesto_ccp/ccp-rppbasico.php
 * did (seleccionarOrigenRp, seleccionarConsecutivo, cargarCdps, filtrarCdps,
 * buscarCdp, buscaInformacionCdp, buscarSiEsDeNomina, cargarRegContratos,
 * cargarRps, validarRpRev, buscaInformacionRp, buscarTercero,
 * buscaBancoTercero).
 *
 * Kept quirks, each with a test:
 * - a CDP's balances are taken on the RP's date, an RP's on December 31;
 * - the CDPs offered are the year's 201 CDPs not in state C with a balance
 *   above zero, in the table's order;
 * - the lines of a CDP or an RP come newest account first
 *   (ORDER BY cuenta DESC), zero balances included;
 * - the contract registrations offered are the year's not annulled ones,
 *   those already used (state A) included, whose CDP is not in state C (or
 *   does not exist) and has a balance on the RP's date;
 * - the RPs offered for a reversal are the year's 201 RPs with a balance,
 *   whatever their state;
 * - the RP comes from a contract registration when
 *   `configbasica.version` is 2, straight from a CDP otherwise.
 *
 * Unlike the legacy page, a contract registration whose CDP has several
 * `ccpetcdp` rows (a CDP with a reversal) is listed once.
 */
final readonly class RpBasicoQuery
{
    public const string FROM_CDP = 'cdp';

    public const string FROM_CONTRACT = 'contract';

    public function __construct(
        private Connection $db,
        private SaldoCdpQuery $cdpBalances,
        private SaldoRpQuery $rpBalances,
        private CdpBasicoCatalog $catalog,
    ) {
    }

    /**
     * Where the RP's CDP comes from: self::FROM_CONTRACT or self::FROM_CDP.
     */
    public function origin(): string
    {
        return (string) $this->db->table('configbasica')->value('version') === '2' ? self::FROM_CONTRACT : self::FROM_CDP;
    }

    /**
     * The number the next RP of the year would take, shown on the screen;
     * the recorder takes the real one when it saves.
     */
    public function nextNumber(string $fiscalYear): int
    {
        return 1 + (int) $this->db->table('ccpetrp')->where('vigencia', $fiscalYear)->where('tipo_mov', '201')->max('consvigencia');
    }

    /**
     * @param  string  $date  Y-m-d, the RP's
     * @return list<array{number: int, purpose: string, balance: float}>
     */
    public function cdps(string $fiscalYear, string $date, string $keyword = ''): array
    {
        $query = $this->db->table('ccpetcdp')
            ->select('consvigencia', 'objeto')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('estado', '!=', 'C');
        if ($keyword !== '') {
            $query->whereRaw("CONCAT_WS(' ', consvigencia, objeto) LIKE ?", ['%'.$keyword.'%']);
        }

        $cdps = [];
        foreach ($query->get() as $row) {
            $balance = $this->cdpBalances->balance((int) $row->consvigencia, $fiscalYear, $date);
            if ($balance > 0) {
                $cdps[] = ['number' => (int) $row->consvigencia, 'purpose' => (string) $row->objeto, 'balance' => $balance];
            }
        }

        return $cdps;
    }

    /**
     * A CDP the RP may register, with its lines and each line's balance on
     * the RP's date, or null when the year has no such CDP not in state C
     * with a balance.
     *
     * @param  string  $date  Y-m-d, the RP's
     * @return array{number: int, date: string, requestedBy: string, purpose: string, payroll: bool, lines: list<array<string, mixed>>}|null
     */
    public function cdp(string $fiscalYear, int $number, string $date): ?array
    {
        $header = $this->db->table('ccpetcdp')
            ->select('consvigencia', 'fecha', 'solicita', 'objeto')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $number)
            ->where('estado', '!=', 'C')
            ->first();
        if ($header === null || $this->cdpBalances->balance($number, $fiscalYear, $date) <= 0) {
            return null;
        }

        $sections = array_column($this->catalog->budgetSections(), 'name', 'code');
        $validities = array_column($this->catalog->expenseValidities(), 'name', 'id');
        $lines = [];
        foreach ($this->cdpLines($fiscalYear, $number) as $line) {
            $lines[] = [
                ...$line->toArray(),
                'balance' => $this->cdpBalances->balance($number, $fiscalYear, $date, $line),
                'cpcClassifier' => $line->productOrService === '' ? $this->catalog->cpcClassifier($line->account) : '',
                'names' => [
                    'budgetSection' => $sections[$line->budgetSection] ?? '',
                    'expenseValidity' => $validities[$line->expenseValidity] ?? '',
                    'account' => $this->catalog->findAccount($line->account)['name'] ?? '',
                    'project' => $line->project === '' ? '' : ($this->catalog->projectName($line->project) ?? ''),
                    'source' => $line->source === '' ? '' : ($this->catalog->sourceName($line->source) ?? ''),
                    'cpc' => $line->productOrService === '' ? '' : ($this->catalog->cpcName($line->productOrService) ?? ''),
                ],
            ];
        }

        return [
            'number' => (int) $header->consvigencia,
            'date' => (string) $header->fecha,
            'requestedBy' => (string) $header->solicita,
            'purpose' => (string) $header->objeto,
            'payroll' => $this->isPayrollCdp($fiscalYear, $number),
            'lines' => $lines,
        ];
    }

    /**
     * The 201 lines of a CDP, newest account first.
     *
     * @return list<LineaCdp>
     */
    public function cdpLines(string $fiscalYear, int $number): array
    {
        return $this->db->table('ccpetcdp_detalle')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $number)
            ->orderByDesc('cuenta')
            ->get()
            ->map(fn ($row): LineaCdp => LineaCdp::fromRow((array) $row))
            ->values()
            ->all();
    }

    /**
     * Whether payroll was approved on the CDP (`hum_nom_cdp_rp`), so the
     * RP made from it is linked to that payroll.
     */
    public function isPayrollCdp(string $fiscalYear, int $number): bool
    {
        return $this->db->table('hum_nom_cdp_rp')->where('vigencia', $fiscalYear)->where('cdp', $number)->exists();
    }

    /**
     * @param  string  $date  Y-m-d, the RP's
     * @return list<array{code: int, contract: string, cdp: int, thirdParty: string, thirdPartyName: string, date: string, purpose: string, value: float, bankAccount: string}>
     */
    public function contractRegistrations(string $fiscalYear, string $date): array
    {
        $rows = $this->db->table('ccp_registro_contrato')
            ->where('estado', '!=', 'N')
            ->where('vigencia', $fiscalYear)
            ->orderBy('id')
            ->get();

        $registrations = [];
        foreach ($rows as $row) {
            $states = $this->db->table('ccpetcdp')->where('consvigencia', $row->cdp)->where('vigencia', $fiscalYear)->pluck('estado')->all();
            if ($states !== [] && array_diff($states, ['C']) === []) {
                continue;
            }
            if ($this->cdpBalances->balance((int) $row->cdp, $fiscalYear, $date) <= 0) {
                continue;
            }
            $registrations[] = [
                'code' => (int) $row->codigo,
                'contract' => (string) $row->contrato,
                'cdp' => (int) $row->cdp,
                'thirdParty' => (string) $row->tercero,
                'thirdPartyName' => $this->thirdPartyName((string) $row->tercero) ?? '',
                'date' => (string) $row->fecha,
                'purpose' => (string) $row->objeto,
                'value' => (float) $row->valor,
                'bankAccount' => (string) $row->cuenta_banco,
            ];
        }

        return $registrations;
    }

    /**
     * @return list<array{number: int, purpose: string, date: string, balance: float}>
     */
    public function reversibleRps(string $fiscalYear): array
    {
        $rps = [];
        $rows = $this->db->table('ccpetrp')->select('consvigencia', 'detalle', 'fecha')->where('vigencia', $fiscalYear)->where('tipo_mov', '201')->get();
        foreach ($rows as $row) {
            $balance = $this->rpBalances->balance((int) $row->consvigencia, $fiscalYear);
            if ($balance > 0) {
                $rps[] = ['number' => (int) $row->consvigencia, 'purpose' => (string) $row->detalle, 'date' => (string) $row->fecha, 'balance' => $balance];
            }
        }

        return $rps;
    }

    /**
     * An RP (201) with a balance, as its reversal shows it, or null.
     *
     * @return array{number: int, date: string, thirdParty: string, thirdPartyName: string, purpose: string, cdp: int, lines: list<array<string, mixed>>}|null
     */
    public function rp(string $fiscalYear, int $number): ?array
    {
        $header = $this->db->table('ccpetrp')
            ->select('consvigencia', 'fecha', 'tercero', 'detalle', 'idcdp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $number)
            ->first();
        if ($header === null || $this->rpBalances->balance($number, $fiscalYear) <= 0) {
            return null;
        }

        $lines = [];
        foreach ($this->rpLines($fiscalYear, $number) as $line) {
            $lines[] = [...$line->toArray(), 'balance' => $this->rpBalances->lineBalance($number, $fiscalYear, $line)];
        }

        return [
            'number' => (int) $header->consvigencia,
            'date' => (string) $header->fecha,
            'thirdParty' => (string) $header->tercero,
            'thirdPartyName' => $this->thirdPartyName((string) $header->tercero) ?? '',
            'purpose' => (string) $header->detalle,
            'cdp' => (int) $header->idcdp,
            'lines' => $lines,
        ];
    }

    /**
     * The 201 lines of an RP, newest account first.
     *
     * @return list<LineaRp>
     */
    public function rpLines(string $fiscalYear, int $number): array
    {
        return $this->db->table('ccpetrp_detalle')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $number)
            ->orderByDesc('cuenta')
            ->get()
            ->map(fn ($row): LineaRp => LineaRp::fromRow((array) $row))
            ->values()
            ->all();
    }

    /**
     * The third party's name as buscatercero() built it, or null when no
     * third party has the document.
     */
    public function thirdPartyName(string $document): ?string
    {
        $row = $this->db->table('terceros')
            ->select('nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial')
            ->where('cedulanit', $document)
            ->first();
        if ($row === null) {
            return null;
        }

        return implode(' ', array_filter([$row->nombre1, $row->nombre2, $row->apellido1, $row->apellido2, $row->razonsocial]));
    }

    /**
     * The third party's bank accounts.
     *
     * @return list<array{type: string, bankCode: string, bankName: string, number: string}>
     */
    public function bankAccounts(string $document): array
    {
        return $this->db->table('teso_cuentas_terceros as c')
            ->join('terceros as t', 't.id_tercero', '=', 'c.id_tercero')
            ->leftJoin('hum_bancosfun as b', 'b.codigo', '=', 'c.codigo_banco')
            ->select('c.tipo_cuenta', 'c.codigo_banco', 'b.nombre', 'c.numero_cuenta')
            ->where('t.cedulanit', $document)
            ->orderBy('c.id')
            ->get()
            ->map(fn ($row): array => [
                'type' => (string) $row->tipo_cuenta,
                'bankCode' => (string) $row->codigo_banco,
                'bankName' => (string) ($row->nombre ?? ''),
                'number' => (string) $row->numero_cuenta,
            ])
            ->values()
            ->all();
    }
}
