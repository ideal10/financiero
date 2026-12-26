<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OrdenPago;

use DateTimeImmutable;
use Illuminate\Database\Connection;

/**
 * What OrdenPagoPdf prints of a saved payment order, with the values
 * teso-egresoverccpet.php reads from the database and posts to
 * obligacionPdf.php.
 */
final readonly class OrdenPagoGuardada
{
    /** The movement that creates it. */
    private const string CREATION = '201';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return string|null Y-m-d; null when it does not exist
     */
    public function date(int $number): ?string
    {
        $date = $this->db->table('tesoordenpago')->where('id_orden', $number)->where('tipo_mov', self::CREATION)->value('fecha');

        return $date === null ? null : (string) $date;
    }

    /**
     * @param  string|null  $mayorSignature  Branding::signaturePath('firma_alcalde.png')
     */
    public function find(int $number, ?string $mayorSignature): ?OrdenPago
    {
        $row = $this->db->table('tesoordenpago')->where('id_orden', $number)->where('tipo_mov', self::CREATION)->first();
        if ($row === null) {
            return null;
        }
        $data = new OrdenPagoRepository($this->db);
        $fiscalYear = (string) $row->vigencia;
        $registration = (string) $row->id_rp;
        $procurement = $data->procurement($registration, $fiscalYear);
        $budget = $data->budget((string) $number, $fiscalYear, $this->segments($number));

        return new OrdenPago(
            number: (string) $number,
            date: DateTimeImmutable::createFromFormat('!Y-m-d', (string) $row->fecha)?->format('d/m/Y') ?: (string) $row->fecha,
            fiscalYear: $fiscalYear,
            budgetRegistration: $registration,
            amount: (float) $row->valorpagar,
            amountToPay: (float) $row->valorpagar - (float) $row->valorretenciones,
            withholdingsAmount: (float) $row->valorretenciones,
            withholdingBase: (float) $row->base,
            vat: (float) $row->iva,
            procurementPlan: $procurement['procurementPlan'],
            procurementMethod: $procurement['procurementMethod'],
            budgetType: $procurement['budgetType'],
            expenseType: $procurement['expenseType'],
            sectorCode: $procurement['sectorCode'],
            sectorName: $procurement['sectorName'],
            isContract: $procurement['isContract'],
            contractNumber: (string) $this->db->table('ccpetrp')->where('vigencia', $fiscalYear)->where('consvigencia', $registration)->value('contrato'),
            contractType: $procurement['contractType'],
            actNumber: $procurement['actNumber'],
            actDate: $procurement['actDate'],
            beneficiaryName: $this->personName((string) $row->tercero),
            beneficiaryDocument: (string) $row->tercero,
            detail: (string) $row->conceptorden,
            withholdings: $this->withholdings($number),
            operatingLines: $budget['operatingLines'],
            investmentLines: $budget['investmentLines'],
            items: $budget['items'],
            accountingEntries: $data->accountingEntries((string) $number),
            signatories: $data->signatories($fiscalYear, (string) $row->tercero, $mayorSignature),
            madeBy: $data->userName((string) $row->user),
            status: (string) $row->estado,
        );
    }

    /**
     * @return list<array{name: string, base: float, percentage: string, value: float}>
     */
    private function withholdings(int $number): array
    {
        $withholdings = $this->db->table('tesoretenciones')->get(['id', 'codigo', 'nombre'])->keyBy('id');

        return $this->db->table('tesoordenpago_retenciones')->where('id_orden', $number)->get()
            ->map(fn (object $row): array => [
                'name' => ($withholdings[(string) $row->id_retencion]->codigo ?? $row->id_retencion).' - '.($withholdings[(string) $row->id_retencion]->nombre ?? ''),
                'base' => (float) $row->base,
                'percentage' => (string) $row->porcentaje,
                'value' => (float) $row->valor,
            ])->all();
    }

    /**
     * @return list<array{section: string, validity: string, paymentMethod: string}>
     */
    private function segments(int $number): array
    {
        $sections = $this->db->table('pptoseccion_presupuestal')->pluck('nombre', 'id_seccion_presupuestal');
        $validities = $this->db->table('ccpet_vigenciadelgasto')->pluck('nombre', 'codigo');

        return $this->db->table('tesoordenpago_det')->where('id_orden', $number)->where('tipo_mov', self::CREATION)->get()
            ->map(fn (object $row): array => [
                'section' => $row->seccion_presupuestal.' - '.($sections[(string) $row->seccion_presupuestal] ?? ''),
                'validity' => $row->codigo_vigenciag.' - '.($validities[(string) $row->codigo_vigenciag] ?? ''),
                'paymentMethod' => (string) $row->medio_pago,
            ])->all();
    }

    private function personName(string $document): string
    {
        $row = $this->db->table('terceros')->where('cedulanit', $document)->first(['nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial']);

        return $row === null ? '' : implode(' ', array_filter((array) $row));
    }
}
