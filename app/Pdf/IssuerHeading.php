<?php

declare(strict_types=1);

namespace App\Pdf;

use TCPDF;

/**
 * Prints the entity's name centered in a box of a document header, with the
 * font already set: on one line when it fits, and otherwise on two smaller
 * ones inside the same box, instead of squeezing the letters.
 */
final class IssuerHeading
{
    private const float TWO_LINES_SCALE = 0.8;

    public static function print(TCPDF $pdf, Issuer $issuer, float $x, float $y, float $width, float $height): void
    {
        $name = mb_strtoupper($issuer->name);
        $padding = $pdf->getCellPaddings();
        $fits = $pdf->GetStringWidth($name) <= $width - $padding['L'] - $padding['R'];
        $lines = $fits ? [$name] : array_map(mb_strtoupper(...), $issuer->nameInTwoLines());

        $size = $pdf->getFontSizePt();
        if (count($lines) > 1) {
            $pdf->SetFontSize($size * self::TWO_LINES_SCALE);
        }
        $lineHeight = $height / count($lines);
        foreach ($lines as $index => $line) {
            $pdf->SetXY($x, $y + $index * $lineHeight);
            $pdf->Cell($width, $lineHeight, $line, 0, 0, 'C', false, '', 1);
        }
        $pdf->SetFontSize($size);
    }
}
