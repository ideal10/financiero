<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionNomina;

use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;
use RuntimeException;

/**
 * Builds the Comparar liquidación de nómina (hasta 2025 and 2026) and egreso
 * de nómina 2026 - contabilidad reports with the queries of the legacy
 * screens (`cont-comparacion-liquidacionNomina.php`,
 * `cont-comparacion-liquidacionNomina2026.php` and
 * `cont-comparacion-egresoNomina2026.php`): each approved payroll settlement
 * or payroll disbursement of the period next to the bank value of its
 * accounting voucher. One query per document reads the detail total, another
 * the voucher concept and another the voucher sums.
 *
 * The bank value is the debit minus the credit of the voucher's lines with a
 * debit; the difference is the document's value minus the bank value; the
 * status is Diferencias for a difference of cents or more, or Sin causación
 * contable when the voucher concept says so. The rest depends on the source
 * (see ComparacionNominaSource): which documents, how the voucher is found and
 * how the value is added up.
 *
 * The legacy quirks are kept (see docs/es/comparar-nomina-contabilidad.md);
 * each has its own test.
 */
final class ComparacionNominaCalculator
{
    /** The value of a payroll settlement with every contribution, deduction and employer charge. */
    private const string ALL_CONCEPTS = 'SUM(CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + cajacf + sena + icbf + instecnicos + esap + arp + salud + saludemp + pension + pensionemp + fondosolid + retefte + otrasdeduc)';

    /** The value of a payroll settlement of type 1: the employee's side. */
    private const string EMPLOYEE_SIDE = 'SUM(CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + salud + pension + fondosolid + retefte + otrasdeduc)';

    /** The value of any other payroll settlement: the employer's side. */
    private const string EMPLOYER_SIDE = 'SUM(CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + cajacf + sena + icbf + instecnicos + esap + arp + saludemp + pensionemp)';

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $entity)
    {
        $this->names = new LegacyNames($entity);
    }

    /**
     * @param  bool  $onlyDifferences  the Estado filter "Con diferencias" of the 2026 screens: the documents whose difference, not rounded, is not zero
     * @return list<ComparacionNominaEntry>
     */
    public function calculate(ComparacionNominaSource $source, ComparacionBancoEgresoCriteria $criteria, bool $onlyDifferences = false): array
    {
        $voucherCategory = $this->voucherCategory($source);
        $entries = [];

        foreach ($this->documents($source, $criteria) as $document) {
            $entry = $this->entry($source, $voucherCategory, $document, $onlyDifferences && $source->hasStateFilter());
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * The documents of the period. A query that fails (an entity without a
     * table or a column) made the legacy pages list nothing, and so it does
     * here.
     *
     * @return list<array<string, mixed>>
     */
    private function documents(ComparacionNominaSource $source, ComparacionBancoEgresoCriteria $criteria): array
    {
        $period = [$criteria->dateFrom, $criteria->dateTo];

        try {
            return match ($source) {
                ComparacionNominaSource::PayrollSettlement => Query::select($this->entity, "SELECT nom.id_nom, nom.tipo, nom.cc, apr.fecha, apr.id_aprob, apr.id_solicitud FROM humnomina AS nom INNER JOIN humnomina_aprobado as apr ON nom.id_nom = apr.id_nom WHERE apr.estado = 'S' AND apr.fecha BETWEEN ? AND ? ORDER BY nom.id_nom ASC", $period),
                ComparacionNominaSource::PayrollSettlement2026 => Query::select($this->entity, "SELECT apr.fecha, apr.id_aprob, apr.id_solicitud, apr.tercero, apr.id_nom, hum.tipo, hum.cc FROM humnomina_aprobado AS apr INNER JOIN humnomina AS hum ON hum.id_nom = apr.id_nom WHERE apr.estado = 'S' AND apr.fecha BETWEEN ? AND ? ORDER BY apr.id_aprob DESC", $period),
                ComparacionNominaSource::PayrollDisbursement2026 => Query::select($this->entity, "SELECT fecha, id_egreso, tercero, id_orden FROM tesoegresosnomina WHERE estado = 'S' AND fecha BETWEEN ? AND ? ORDER BY id_egreso DESC", $period),
            };
        } catch (RuntimeException) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function entry(ComparacionNominaSource $source, string $voucherCategory, array $document, bool $onlyDifferences): ?ComparacionNominaEntry
    {
        [$label, $voucherNumber, $openNumber] = $this->numbers($source, $document);

        $voucherConcept = $this->voucherConcept($source, $voucherNumber);
        $payroll = $this->payrollAmount($source, $document);
        [$debit, $credit] = $this->voucherSums($source, $voucherNumber);

        $voucherAmount = $debit - $credit;
        $difference = $payroll - $voucherAmount;

        if ($onlyDifferences && $difference == 0) {
            return null;
        }

        $concept = $source->showsThirdParty() ? $voucherConcept.' - '.$this->names->thirdParty((string) ($document['tercero'] ?? '')) : $voucherConcept;

        return new ComparacionNominaEntry(
            documentLabel: $label,
            date: (string) $document['fecha'],
            concept: $concept,
            payrollAmount: round($payroll, 2),
            voucherAmount: $voucherAmount,
            difference: round($difference, 2),
            status: ComparacionNominaStatus::resolve($difference, $voucherConcept),
            voucherType: $source->voucherType(),
            voucherCategory: $voucherCategory,
            voucherNumber: $openNumber,
        );
    }

    /**
     * What the screen prints as the document's number, the number the voucher
     * is read by and the number the double click opens. The 2026 settlements
     * read the voucher by the payroll number when the payroll's cost center is
     * -2 and by the approval number otherwise, but open the approval's.
     *
     * @param  array<string, mixed>  $document
     * @return array{0: string, 1: string, 2: string}
     */
    private function numbers(ComparacionNominaSource $source, array $document): array
    {
        return match ($source) {
            ComparacionNominaSource::PayrollSettlement => [
                "{$document['id_nom']} ({$document['id_aprob']})",
                (string) $document['id_nom'],
                (string) $document['id_nom'],
            ],
            ComparacionNominaSource::PayrollSettlement2026 => [
                "{$document['id_aprob']} ({$document['id_nom']})",
                (string) ($document['cc'] == '-2' ? $document['id_nom'] : $document['id_aprob']),
                (string) $document['id_aprob'],
            ],
            ComparacionNominaSource::PayrollDisbursement2026 => [
                "{$document['id_egreso']} ({$document['id_orden']})",
                (string) $document['id_egreso'],
                (string) $document['id_egreso'],
            ],
        };
    }

    /**
     * The category the voucher screen opens the vouchers of the type by; blank
     * when the type is not catalogued, as the legacy double click then did
     * nothing.
     */
    private function voucherCategory(ComparacionNominaSource $source): string
    {
        $type = Query::select($this->entity, 'SELECT id_cat FROM tipo_comprobante WHERE codigo = ?', [$source->voucherType()])[0] ?? null;

        return (string) ($type['id_cat'] ?? '');
    }

    /**
     * The concept of the first header of the voucher, blank when it has none.
     */
    private function voucherConcept(ComparacionNominaSource $source, string $voucherNumber): string
    {
        $header = Query::select($this->entity, 'SELECT concepto FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ?', [$source->voucherType(), $voucherNumber])[0] ?? null;

        return (string) ($header['concepto'] ?? '');
    }

    /**
     * The document's value: the sum of its active detail lines, zero when it
     * has none or when the entity's detail table lacks a column.
     *
     * @param  array<string, mixed>  $document
     */
    private function payrollAmount(ComparacionNominaSource $source, array $document): float
    {
        try {
            $total = match ($source) {
                ComparacionNominaSource::PayrollDisbursement2026 => Query::select($this->entity, "SELECT SUM(valor) AS total FROM tesoegresosnomina_det WHERE id_egreso = ? AND estado != 'N'", [$document['id_egreso']])[0]['total'] ?? null,
                default => $this->settlementDetail($source, $document),
            };
        } catch (RuntimeException) {
            return 0.0;
        }

        return (float) $total;
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function settlementDetail(ComparacionNominaSource $source, array $document): mixed
    {
        $settlement = $document['id_nom'];

        if ($source === ComparacionNominaSource::PayrollSettlement) {
            if ($document['id_solicitud'] == 0 || ($document['tipo'] == 1 && $document['cc'] == '-1')) {
                $formula = self::ALL_CONCEPTS;
            } elseif ($document['tipo'] == 1) {
                $formula = self::EMPLOYEE_SIDE;
            } else {
                $formula = self::EMPLOYER_SIDE;
            }

            return Query::select($this->entity, "SELECT {$formula} AS total FROM humnomina_det WHERE id_nom = ? AND estado != 'N'", [$settlement])[0]['total'] ?? null;
        }

        if ($document['tipo'] == 1) {
            if ($document['cc'] == '-1' || $document['cc'] == '-2') {
                return Query::select($this->entity, 'SELECT '.self::EMPLOYEE_SIDE." AS total FROM humnomina_det WHERE id_nom = ? AND estado != 'N'", [$settlement])[0]['total'] ?? null;
            }

            return Query::select($this->entity, 'SELECT '.self::EMPLOYEE_SIDE." AS total FROM humnomina_det WHERE id_nom = ? AND cedulanit = ? AND estado != 'N'", [$settlement, (string) $document['tercero']])[0]['total'] ?? null;
        }

        return Query::select($this->entity, 'SELECT '.self::EMPLOYER_SIDE." AS total FROM humnomina_det WHERE id_nom = ? AND estado != 'N'", [$settlement])[0]['total'] ?? null;
    }

    /**
     * The debit and the credit of the voucher's lines with a debit; a blank
     * sum is zero.
     *
     * @return array{0: float, 1: float}
     */
    private function voucherSums(ComparacionNominaSource $source, string $voucherNumber): array
    {
        $sums = Query::select(
            $this->entity,
            'SELECT SUM(valdebito) AS debit, SUM(valcredito) AS credit FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? AND valdebito > 0',
            [$source->voucherType(), $voucherNumber],
        )[0] ?? [];

        return [(float) ($sums['debit'] ?? 0), (float) ($sums['credit'] ?? 0)];
    }
}
