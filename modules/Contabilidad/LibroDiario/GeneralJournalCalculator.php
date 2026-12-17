<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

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
final class GeneralJournalCalculator
{
    /** @var array<string, array{name: string, category: string}> */
    private array $voucherTypes = [];

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $entity)
    {
        $this->names = new LegacyNames($entity);
    }

    /**
     * The orders the screen offers: the ORDENA_LIBROS domain, by code.
     *
     * @return list<array{code: string, name: string}>
     */
    public function orders(): array
    {
        return array_map(
            fn (array $row): array => ['code' => (string) $row['valor_inicial'], 'name' => trim((string) $row['valor_final'])],
            Query::select($this->entity, "SELECT valor_inicial, valor_final FROM dominios WHERE nombre_dominio = 'ORDENA_LIBROS' ORDER BY valor_inicial"),
        );
    }

    public function calculate(GeneralJournalCriteria $criteria): GeneralJournalResult
    {
        $entries = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        $previousGroup = null;
        foreach (Query::select($this->entity, $this->sql($criteria), [$criteria->dateFrom(), $criteria->dateTo()]) as $row) {
            $type = isset($row['tipo']) ? (string) $row['tipo'] : '';
            $voucherType = $type === '' ? ['name' => '', 'category' => ''] : $this->voucherType($type);
            $account = (string) $row['cuenta'];
            $accountName = $this->names->account($account);
            $thirdParty = isset($row['tercero']) ? (string) $row['tercero'] : '';
            $date = isset($row['fecha']) ? (string) $row['fecha'] : '';
            $group = match (true) {
                $criteria->order === GeneralJournalOrder::ByDate => $date,
                $criteria->order === GeneralJournalOrder::ByVoucher => $voucherType['name'] !== '' ? $voucherType['name'] : $type,
                $criteria->summarized => '',
                default => trim("{$account} {$accountName}"),
            };
            $debit = (float) $row['debito'];
            $credit = (float) $row['credito'];

            $entries[] = new GeneralJournalEntry(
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

        return new GeneralJournalResult($entries, $totalDebits, $totalCredits);
    }

    /**
     * The legacy query of the date order, with the column list it had (the
     * values Resumido picks depend on it), sorted as each order needs. The
     * amounts are also read as text, as the legacy CSV wrote them: a plain
     * CAST AS CHAR is cut to 22 characters when the result is sorted.
     */
    private function sql(GeneralJournalCriteria $criteria): string
    {
        $from = 'FROM comprobante_cab, comprobante_det
                WHERE comprobante_cab.fecha BETWEEN ? AND ?
                  AND comprobante_cab.estado = 1
                  AND comprobante_det.tipo_comp NOT IN (7, 102, 100, 101, 103, 104)
                  AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp
                  AND comprobante_det.numerotipo = comprobante_cab.numerotipo';

        if ($criteria->summarized && $criteria->order === GeneralJournalOrder::ByAccount) {
            return "SELECT comprobante_det.cuenta AS cuenta,
                           SUM(comprobante_det.valdebito) AS debito, SUM(comprobante_det.valcredito) AS credito,
                           CAST(SUM(comprobante_det.valdebito) AS CHAR(64)) AS debito_texto, CAST(SUM(comprobante_det.valcredito) AS CHAR(64)) AS credito_texto
                    {$from}
                    GROUP BY comprobante_det.cuenta ORDER BY comprobante_det.cuenta";
        }

        $order = match ($criteria->order) {
            GeneralJournalOrder::ByDate => 'comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det',
            GeneralJournalOrder::ByVoucher => 'comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_det.id_det',
            GeneralJournalOrder::ByAccount => 'comprobante_det.cuenta, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_det.id_det',
        };

        if ($criteria->summarized) {
            return "SELECT comprobante_cab.id_comp, comprobante_cab.numerotipo AS numero, comprobante_cab.tipo_comp AS tipo, comprobante_cab.fecha AS fecha,
                           comprobante_cab.concepto AS detalle, comprobante_cab.estado, comprobante_det.cuenta AS cuenta, comprobante_det.tercero AS tercero,
                           comprobante_det.centrocosto AS cc, comprobante_det.detalle AS detalle_linea, comprobante_det.vigencia, comprobante_det.numerotipo AS numero_linea,
                           comprobante_det.tipo_comp AS tipo_linea, SUM(comprobante_det.valdebito) AS debito, SUM(comprobante_det.valcredito) AS credito,
                           CAST(SUM(comprobante_det.valdebito) AS CHAR(64)) AS debito_texto, CAST(SUM(comprobante_det.valcredito) AS CHAR(64)) AS credito_texto
                    {$from}
                    GROUP BY comprobante_cab.numerotipo, comprobante_cab.tipo_comp ORDER BY {$order}";
        }

        return "SELECT comprobante_cab.id_comp, comprobante_cab.numerotipo AS numero, comprobante_cab.tipo_comp AS tipo, comprobante_cab.fecha AS fecha,
                       comprobante_det.detalle AS detalle, comprobante_cab.estado, comprobante_det.cuenta AS cuenta, comprobante_det.tercero AS tercero,
                       comprobante_det.centrocosto AS cc, comprobante_det.detalle AS detalle_linea, comprobante_det.vigencia, comprobante_det.numerotipo AS numero_linea,
                       comprobante_det.tipo_comp AS tipo_linea, comprobante_det.valdebito AS debito, comprobante_det.valcredito AS credito,
                       CAST(comprobante_det.valdebito AS CHAR(64)) AS debito_texto, CAST(comprobante_det.valcredito AS CHAR(64)) AS credito_texto
                {$from}
                ORDER BY {$order}";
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
            $row = Query::select($this->entity, 'SELECT nombre, id_cat FROM tipo_comprobante WHERE codigo = ?', [$type])[0] ?? null;
            $this->voucherTypes[$type] = ['name' => (string) ($row['nombre'] ?? ''), 'category' => (string) ($row['id_cat'] ?? '')];
        }

        return $this->voucherTypes[$type];
    }
}
