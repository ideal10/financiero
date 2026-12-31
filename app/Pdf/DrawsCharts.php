<?php

declare(strict_types=1);

namespace App\Pdf;

use Closure;

/**
 * The charts of a DocumentPdf, drawn on the server with the same data as the
 * screen's: horizontal bars and lines, over the page's whole width. Colors are
 * '#rrggbb', as the screens write them.
 */
trait DrawsCharts
{
    private const float BAR_ROW = 5.6;

    /** The width of the names and, at the right, of the values of a bar chart. */
    private const float BAR_NAMES = 88.0;

    private const float BAR_VALUES = 52.0;

    private const int BAR_NAME_LENGTH = 50;

    private const float LINE_HEIGHT = 48.0;

    /**
     * Horizontal bars, each split into one or more parts; the ones that do not
     * fit go on on the next page.
     *
     * @param  list<array{string, list<array{0: float, 1: string, 2?: string}>, string}>  $rows  name, parts (share of the width from 0 to 1, color and the number written on it) and value
     * @param  array<string, string>  $legend  name => color
     */
    protected function barChart(string $title, array $rows, array $legend = []): void
    {
        if ($rows === []) {
            return;
        }
        // Short charts are not split between two pages.
        $this->sectionTitle($title, min(10, count($rows)) * self::BAR_ROW + 6.0);
        $this->chartLegend($legend);
        $width = $this->contentWidth() - self::BAR_NAMES - self::BAR_VALUES;
        foreach ($rows as [$name, $parts, $value]) {
            $this->keepSpace(self::BAR_ROW);
            [$x, $y] = [self::MARGIN, $this->GetY()];
            $this->SetFont('helvetica', '', 7);
            $this->SetTextColor(...Palette::TEXT);
            $this->Cell(self::BAR_NAMES, self::BAR_ROW, self::shortened($name), 0, 0, 'L');
            $this->SetFillColor(...Palette::BORDER);
            $this->Rect($x + self::BAR_NAMES, $y + self::BAR_ROW - 0.9, $width, 0.1, 'F');
            $from = $x + self::BAR_NAMES;
            foreach ($parts as $part) {
                $length = min(1.0, max(0.0, $part[0])) * $width;
                if ($length <= 0.0) {
                    continue;
                }
                $this->SetFillColor(...self::rgb($part[1]));
                $this->Rect($from, $y + 0.9, max(0.3, $length - 0.3), self::BAR_ROW - 1.8, 'F');
                $this->SetFont('helvetica', 'B', 6.5);
                if (isset($part[2]) && $length > max(4.0, $this->GetStringWidth($part[2]))) {
                    $this->SetTextColor(...self::readableOn($part[1]));
                    $this->SetXY($from, $y);
                    $this->Cell($length, self::BAR_ROW, $part[2], 0, 0, 'C');
                }
                $from += $length;
            }
            $this->SetFont('helvetica', '', 7);
            $this->SetTextColor(...Palette::TEXT);
            $this->SetXY($x + self::BAR_NAMES + $width, $y);
            $this->Cell(self::BAR_VALUES, self::BAR_ROW, $value, 0, 1, 'R', false, '', 1);
        }
        $this->Ln(3);
    }

    /**
     * One line per series, from zero to $top. Labels that would run into each
     * other are left out at even steps.
     *
     * @param  list<string>  $labels  one per point
     * @param  list<array{name: string, color: string, values: list<float>, dash?: string}>  $series
     * @param  Closure(float): string  $format  how a value of the axis is written
     * @param  bool  $withValues  writes each point's value over it, for a single series
     */
    protected function lineChart(string $title, array $labels, array $series, float $top, Closure $format, bool $withValues = false): void
    {
        $height = self::LINE_HEIGHT;
        $this->sectionTitle($title, $height + 14.0);
        $this->chartLegend(count($series) > 1 ? array_column($series, 'color', 'name') : []);
        [$x, $y] = [self::MARGIN + 18.0, $this->GetY() + 2.0];
        $width = $this->contentWidth() - 24.0;
        $step = $width / max(1, count($labels));
        $this->SetFont('helvetica', '', 6.5);
        $this->SetTextColor(...Palette::MUTED);
        foreach ([0.0, 0.25, 0.5, 0.75, 1.0] as $share) {
            $this->SetFillColor(...Palette::BORDER);
            $this->Rect($x, $y + $height * (1 - $share), $width, 0.1, 'F');
            $this->SetXY(self::MARGIN, $y + $height * (1 - $share) - 2.0);
            $this->Cell(17.0, 4.0, $format($top * $share), 0, 0, 'R');
        }
        $widest = max([0.0, ...array_map(fn (string $label): float => (float) $this->GetStringWidth($label), $labels)]);
        $every = max(1, (int) ceil(($widest + 1.0) / $step));
        foreach ($labels as $position => $label) {
            if ($position % $every === 0) {
                $this->SetXY($x + ($position + 0.5 - $every / 2) * $step, $y + $height + 0.5);
                $this->Cell($every * $step, 4.0, $label, 0, 0, 'C');
            }
        }
        foreach ($series as $line) {
            $color = self::rgb($line['color']);
            $style = ['width' => 0.5, 'color' => $color, 'dash' => ($line['dash'] ?? '') ?: 0];
            $points = array_map(static fn (int $position, float $value): array => [$x + ($position + 0.5) * $step, $y + $height * (1 - max(0.0, $value) / $top)], array_keys($line['values']), $line['values']);
            foreach ($points as $position => $point) {
                if ($position > 0) {
                    $this->Line(...$points[$position - 1], ...$point, style: $style);
                }
                $this->Circle($point[0], $point[1], 0.6, 0, 360, 'F', [], $color);
            }
            if ($withValues) {
                $this->SetTextColor(...Palette::TEXT);
                foreach ($points as $position => $point) {
                    $this->SetXY($point[0] - 8.0, $point[1] - 4.4);
                    $this->Cell(16.0, 4.0, $format($line['values'][$position]), 0, 0, 'C');
                }
            }
        }
        $this->SetLineStyle(['width' => 0.2, 'dash' => 0, 'color' => Palette::BORDER]);
        $this->SetXY(self::MARGIN, $y + $height + 7.0);
    }

    /** @param  array<string, string>  $names  name => color */
    protected function chartLegend(array $names): void
    {
        if ($names === []) {
            return;
        }
        $this->SetFont('helvetica', '', 7);
        $this->SetTextColor(...Palette::TEXT);
        foreach ($names as $name => $color) {
            // PHP turns a numeric key into an integer.
            $name = (string) $name;
            $this->SetFillColor(...self::rgb($color));
            $this->Rect($this->GetX() + 1.0, $this->GetY() + 1.0, 2.6, 2.6, 'F');
            $this->SetX($this->GetX() + 4.0);
            $this->Cell($this->GetStringWidth($name) + 6.0, 4.6, $name);
        }
        $this->Ln(5.5);
    }

    /** @return array{int, int, int} */
    protected static function rgb(string $hexadecimal): array
    {
        return sscanf($hexadecimal, '#%02x%02x%02x');
    }

    /**
     * The text color that can be read over another: white is lost on the light ones.
     *
     * @return array{int, int, int}
     */
    private static function readableOn(string $hexadecimal): array
    {
        [$red, $green, $blue] = self::rgb($hexadecimal);

        return 0.299 * $red + 0.587 * $green + 0.114 * $blue > 145 ? Palette::TEXT : Palette::WHITE;
    }

    private static function shortened(string $name): string
    {
        return mb_strlen($name) > self::BAR_NAME_LENGTH ? mb_substr($name, 0, self::BAR_NAME_LENGTH - 1).'…' : $name;
    }
}
