<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del certificado de una modificación, con los datos del Excel
 * legacy (modificaciones-excel.php): el acto, sus rubros con sus totales y
 * el control de fuentes (con el motivo, si se guardó con fuentes
 * descuadradas), con la paleta de la interfaz (ver
 * ListingSpreadsheet).
 *
 * Diferencia deliberada: la legacy cruzaba los totales (el de ingresos bajo
 * gastos y al revés) y las columnas del control de fuentes; aquí cada total
 * va bajo su columna.
 */
final readonly class ModificacionPresupuestalSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ModificacionPresupuestal $certificado,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function fileName(): string
    {
        return 'certificado_'.strtr(mb_strtolower($this->certificado->kind), ['ó' => 'o']).'_presupuestal_'.$this->certificado->number.'.xlsx';
    }

    public function build(): Spreadsheet
    {
        $certificado = $this->certificado;
        $credito = $certificado->isTransfer() ? 'Crédito' : 'Ingreso';
        $contracredito = $certificado->isTransfer() ? 'Contracrédito' : 'Gasto';

        $rows = [];
        foreach ($certificado->lines as $line) {
            $rows[] = ListingSpreadsheet::row([$line->item, $line->itemName, $line->income, $line->expense]);
        }
        $rows[] = ListingSpreadsheet::row(['Totales', '', $certificado->totalIncome(), $certificado->totalExpense()], ListingSpreadsheet::SUBTOTAL);
        $rows[] = ListingSpreadsheet::row(['Control de fuentes'], ListingSpreadsheet::GROUP);
        foreach ($certificado->fundingSources() as $source) {
            $rows[] = ListingSpreadsheet::row([$source['code'], $source['name'], $source['income'], $source['expense']]);
        }
        if ($certificado->sourcesJustification !== '' && $certificado->hasUnbalancedSources()) {
            $rows[] = ListingSpreadsheet::row(['Guardada con fuentes descuadradas'], ListingSpreadsheet::GROUP);
            $rows[] = ListingSpreadsheet::row(['Motivo', $certificado->sourcesJustification, null, null]);
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            $certificado->title,
            implode(' · ', [
                'Acto '.$certificado->number.' - '.$certificado->administrativeAct,
                'Fecha '.$certificado->date,
                $certificado->kind.' $'.number_format($certificado->amount, 2),
            ]),
            [
                ['title' => 'Rubro', 'width' => 34, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Descripción', 'width' => 80, 'type' => ListingSpreadsheet::TEXT],
                ['title' => $credito, 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => $contracredito, 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ],
            $rows,
            $this->generatedAt,
            logoPath: $this->logoPath,
            sheetName: $certificado->kind,
            subject: 'Presupuesto',
        ))->build();
    }
}
