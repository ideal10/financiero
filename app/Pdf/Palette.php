<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * The interface palette (css/style.css: --color-primary, --color-secondary
 * and the pastel greens of the legacy skin) as RGB triples for TCPDF's
 * SetFillColor() / SetTextColor() / SetDrawColor():
 *
 *     $pdf->SetFillColor(...Palette::HEADER_FILL);
 */
final class Palette
{
    /** Pastel green of table headers and title bars (#d0fae5). */
    public const array HEADER_FILL = [208, 250, 229];

    /** Dark green text on the pastel headers (#006045). */
    public const array HEADER_TEXT = [0, 96, 69];

    /** Alternate (striped) table rows (#f0fdf4). */
    public const array STRIPE = [240, 253, 244];

    /** Yellow title of the requests, so nobody takes one for the certificate it asks for (#ffff73). */
    public const array REQUEST_BAND = [255, 255, 115];

    public const array REQUEST_TEXT = [113, 63, 18];

    /** Primary green, for accents and rules (#00bc7d). */
    public const array PRIMARY = [0, 188, 125];

    /** Cell and box borders (#e2e8f0). */
    public const array BORDER = [226, 232, 240];

    /** Body text (#1e293b). */
    public const array TEXT = [30, 41, 59];

    /** Labels and secondary text (#64748b). */
    public const array MUTED = [100, 116, 139];

    public const array WHITE = [255, 255, 255];

    /**
     * '#rrggbb', as the screens write their colors.
     *
     * @return array{int, int, int}
     */
    public static function rgb(string $hexadecimal): array
    {
        return sscanf($hexadecimal, '#%02x%02x%02x');
    }

    /**
     * The text color that can be read over another: white is lost on the light ones.
     *
     * @return array{int, int, int}
     */
    public static function readableOn(string $hexadecimal): array
    {
        [$red, $green, $blue] = self::rgb($hexadecimal);

        return 0.299 * $red + 0.587 * $green + 0.114 * $blue > 145 ? self::TEXT : self::WHITE;
    }
}
