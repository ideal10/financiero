<?php

declare(strict_types=1);

namespace App\Pdf;

use TCPDF;

/**
 * Prints the panel at the right of a document header with the data that
 * identify it (number, date, fiscal year…), one per row. It is an outline
 * with a rule between rows and no fill: the pastel fill it used to have
 * vanished when printed in black and white.
 */
final class HeaderPanel
{
    private const float TOP = 12.0;

    private const float HEIGHT = 23.0;

    /** What a label takes; a longer one takes what it needs from its value. */
    private const float LABEL_WIDTH = 18.0;

    private const float PADDING = 2.0;

    private const float OUTLINE = 0.35;

    private const float RULE = 0.2;

    /**
     * @param  array<string, string>  $fields  label => value; the rows share the panel's height
     */
    public static function print(TCPDF $pdf, array $fields, float $x, float $width): void
    {
        $lineWidth = $pdf->GetLineWidth();
        $pdf->SetDrawColor(...Palette::HEADER_TEXT);
        $pdf->SetLineWidth(self::OUTLINE);
        $pdf->RoundedRect($x, self::TOP, $width, self::HEIGHT, 1.5, '1111', 'D');

        $pdf->SetLineWidth(self::RULE);
        $rowHeight = self::HEIGHT / max(1, count($fields));
        $y = self::TOP;
        foreach ($fields as $label => $value) {
            if ($y > self::TOP) {
                $pdf->Line($x, $y, $x + $width, $y);
            }
            $pdf->SetXY($x + self::PADDING, $y);
            $pdf->SetTextColor(...Palette::HEADER_TEXT);
            $pdf->SetFont('helvetica', 'B', 7.5);
            $label = mb_strtoupper($label);
            $labelWidth = max(self::LABEL_WIDTH, $pdf->GetStringWidth($label) + self::PADDING);
            $pdf->Cell($labelWidth, $rowHeight, $label, 0, 0, 'L');
            $pdf->SetTextColor(...Palette::TEXT);
            $pdf->SetFont('helvetica', 'B', 9.5);
            $pdf->Cell($width - $labelWidth - 2 * self::PADDING, $rowHeight, $value, 0, 0, 'R', false, '', 1);
            $y += $rowHeight;
        }
        $pdf->SetLineWidth($lineWidth);
    }
}
