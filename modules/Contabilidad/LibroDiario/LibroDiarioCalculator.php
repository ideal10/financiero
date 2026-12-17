<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Contabilidad\LegacyNames;

/**
 * Builds the Libro diario the way the legacy cont-librodiario.php did for
 * its date order, so both give the same lines:
 *
 * - the active vouchers (`estado = 1`) of the month, without the voucher
 *   types 7, 102 and 100 to 104; the header joins the lines by type and
 *   number only, so a voucher whose header is stored twice lists its lines
 *   twice;
 * - Resumido groups the lines by voucher number and type: each voucher
 *   shows its concept as the detail, the sum of its debits and credits,
 *   and the account, third party and cost center of the line the database
 *   picks;
 * - the voucher type's name is read with the code compared as text, as the
 *   legacy `buscacomprobante()` did.
 *
 * The voucher and account orders never ran on the legacy screen (their SQL
 * named `comprobante_DET`, unknown to a case-sensitive server); here they
 * take the same lines in their own order, and the account order summarized
 * gives one line per account.
 */
final class LibroDiarioCalculator
{
    /** @var array<string, array{name: string, category: string}> */
    private array $voucherTypes = [];

    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    /**
     * The orders the screen offers: the ORDENA_LIBROS domain, by code.
     *
     * @return list<array{code: string, name: string}>
     */
    public function orders(): array
    {
        return $this->db->table('dominios')
            ->select('valor_inicial', 'valor_final')
            ->where('nombre_dominio', 'ORDENA_LIBROS')
            ->orderBy('valor_inicial')
            ->get()
            ->map(fn (object $row): array => ['code' => (string) $row->valor_inicial, 'name' => trim((string) $row->valor_final)])
            ->all();
    }

    public function calculate(LibroDiarioCriteria $criteria): LibroDiarioResult
    {
        $entries = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        $previousGroup = null;
        foreach ($this->query($criteria)->get() as $line) {
            $row = (array) $line;
            $type = isset($row['tipo']) ? (string) $row['tipo'] : '';
            $voucherType = $type === '' ? ['name' => '', 'category' => ''] : $this->voucherType($type);
            $account = (string) $row['cuenta'];
            $accountName = $this->names->account($account);
            $thirdParty = isset($row['tercero']) ? (string) $row['tercero'] : '';
            $date = isset($row['fecha']) ? (string) $row['fecha'] : '';
            $group = match (true) {
                $criteria->order === OrdenLibroDiario::ByDate => $date,
                $criteria->order === OrdenLibroDiario::ByVoucher => $voucherType['name'] !== '' ? $voucherType['name'] : $type,
                $criteria->summarized => '',
                default => trim("{$account} {$accountName}"),
            };
            $debit = (float) $row['debito'];
            $credit = (float) $row['credito'];

            $entries[] = new LibroDiarioEntry(
                startsGroup: $group !== '' && $group !== $previousGroup,
                group: $group,
                date: $date,
                voucherType: $type,
                voucherTypeName: $voucherType['name'],
                voucherCategory: $voucherType['category'],
                voucherNumber: isset($row['numero']) ? (string) $row['numero'] : '',
                account: $account,
                accountName: $accountName,
                costCenter: isset($row['cc']) ? (string) $row['cc'] : '',
                thirdParty: $thirdParty,
                thirdPartyName: $thirdParty === '' ? '' : $this->names->thirdParty($thirdParty),
                detail: isset($row['detalle']) ? (string) $row['detalle'] : '',
                debit: $debit,
                credit: $credit,
                debitsBefore: $totalDebits,
                creditsBefore: $totalCredits,
                storedDebit: (string) $row['debito_texto'],
                storedCredit: (string) $row['credito_texto'],
            );
            $previousGroup = $group;
            $totalDebits += $debit;
            $totalCredits += $credit;
        }

        return new LibroDiarioResult($entries, $totalDebits, $totalCredits);
    }

    /**
     * The legacy query of the date order, with the column list it had (the
     * values Resumido picks depend on it), sorted as each order needs. The
     * amounts are also read as text, as the legacy CSV wrote them: a plain
     * CAST AS CHAR is cut to 22 characters when the result is sorted. The
     * voucher state is compared with the number 1, as the legacy query did
     * (compared with the text '1' the database picks another index and adds
     * the amounts up in another order).
     */
    private function query(LibroDiarioCriteria $criteria): Builder
    {
        $query = $this->db->table('comprobante_cab as cab')
            ->join('comprobante_det as det', fn (JoinClause $join) => $join->on('det.tipo_comp', '=', 'cab.tipo_comp')->on('det.numerotipo', '=', 'cab.numerotipo'))
            ->whereBetween('cab.fecha', [$criteria->dateFrom(), $criteria->dateTo()])
            ->whereRaw('cab.estado = 1')
            ->whereRaw('det.tipo_comp NOT IN (7, 102, 100, 101, 103, 104)');

        if ($criteria->summarized && $criteria->order === OrdenLibroDiario::ByAccount) {
            return $query
                ->select('det.cuenta as cuenta')
                ->selectRaw('SUM(det.valdebito) AS debito, SUM(det.valcredito) AS credito')
                ->selectRaw('CAST(SUM(det.valdebito) AS CHAR(64)) AS debito_texto, CAST(SUM(det.valcredito) AS CHAR(64)) AS credito_texto')
                ->groupBy('det.cuenta')
                ->orderBy('det.cuenta');
        }

        $order = match ($criteria->order) {
            OrdenLibroDiario::ByDate => ['cab.fecha', 'cab.tipo_comp', 'cab.numerotipo', 'det.id_det'],
            OrdenLibroDiario::ByVoucher => ['cab.tipo_comp', 'cab.numerotipo', 'cab.fecha', 'det.id_det'],
            OrdenLibroDiario::ByAccount => ['det.cuenta', 'cab.tipo_comp', 'cab.numerotipo', 'cab.fecha', 'det.id_det'],
        };
        $query->select('cab.id_comp', 'cab.numerotipo as numero', 'cab.tipo_comp as tipo', 'cab.fecha as fecha');

        if ($criteria->summarized) {
            $query->addSelect('cab.concepto as detalle', 'cab.estado', 'det.cuenta as cuenta', 'det.tercero as tercero', 'det.centrocosto as cc', 'det.detalle as detalle_linea', 'det.vigencia', 'det.numerotipo as numero_linea', 'det.tipo_comp as tipo_linea')
                ->selectRaw('SUM(det.valdebito) AS debito, SUM(det.valcredito) AS credito')
                ->selectRaw('CAST(SUM(det.valdebito) AS CHAR(64)) AS debito_texto, CAST(SUM(det.valcredito) AS CHAR(64)) AS credito_texto')
                ->groupBy('cab.numerotipo', 'cab.tipo_comp');
        } else {
            $query->addSelect('det.detalle as detalle', 'cab.estado', 'det.cuenta as cuenta', 'det.tercero as tercero', 'det.centrocosto as cc', 'det.detalle as detalle_linea', 'det.vigencia', 'det.numerotipo as numero_linea', 'det.tipo_comp as tipo_linea', 'det.valdebito as debito', 'det.valcredito as credito')
                ->selectRaw('CAST(det.valdebito AS CHAR(64)) AS debito_texto, CAST(det.valcredito AS CHAR(64)) AS credito_texto');
        }
        foreach ($order as $column) {
            $query->orderBy($column);
        }

        return $query;
    }

    /**
     * The voucher type's name and category, read with the code compared as
     * text as the legacy `buscacomprobante()` did; blank when there is no
     * such row.
     *
     * @return array{name: string, category: string}
     */
    private function voucherType(string $type): array
    {
        if (! isset($this->voucherTypes[$type])) {
            $row = (array) $this->db->table('tipo_comprobante')->select('nombre', 'id_cat')->where('codigo', $type)->get()->first();
            $this->voucherTypes[$type] = ['name' => (string) ($row['nombre'] ?? ''), 'category' => (string) ($row['id_cat'] ?? '')];
        }

        return $this->voucherTypes[$type];
    }
}
