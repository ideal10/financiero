<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A change of a CDP's budget lines from its screen: the lines it keeps,
 * each with its value (a line left out is removed), and the new lines.
 */
final readonly class EdicionRubrosCdp
{
    /**
     * @param  array<int, float>  $kept  the value of each line kept, by `ccpetcdp_detalle.id_cdpdetalle`
     * @param  list<CdpBasicoLine>  $added
     */
    public function __construct(
        public string $fiscalYear,
        public int $number,
        public array $kept,
        public array $added,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fiscal_year, cdp, lines (JSON list of {id, value}, the lines kept),
     *                                       new_lines (JSON list, see CdpBasicoLine::fromInput())
     *
     * @throws InvalidCdpBasico
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $list = static function (string $key) use ($text): array {
            $value = json_decode($text($key) !== '' ? $text($key) : '[]', true);
            if (! is_array($value) || ! array_is_list($value)) {
                throw new InvalidCdpBasico('Los rubros enviados no son válidos.');
            }

            return $value;
        };
        if (preg_match('/^\d{4}$/', $text('fiscal_year')) !== 1 || preg_match('/^\d+$/', $text('cdp')) !== 1) {
            throw new InvalidCdpBasico(EdicionCdp::MISSING_DATA);
        }

        $kept = [];
        foreach ($list('lines') as $line) {
            $id = is_array($line) && is_scalar($line['id'] ?? null) ? (string) $line['id'] : '';
            $value = is_array($line) && is_scalar($line['value'] ?? null) ? str_replace(',', '', (string) $line['value']) : '';
            if (preg_match('/^\d+$/', $id) !== 1 || ! is_numeric($value)) {
                throw new InvalidCdpBasico('Los rubros enviados no son válidos.');
            }
            $kept[(int) $id] = (float) $value;
        }
        $edit = new self(
            $text('fiscal_year'),
            (int) $text('cdp'),
            $kept,
            array_map(static fn (mixed $line): CdpBasicoLine => CdpBasicoLine::fromInput(is_array($line) ? $line : []), $list('new_lines')),
        );
        if ($edit->kept === [] && $edit->added === []) {
            throw new InvalidCdpBasico('El CDP debe quedar con al menos un rubro.');
        }
        foreach ([...array_values($edit->kept), ...array_map(static fn (CdpBasicoLine $line): float => $line->value, $edit->added)] as $value) {
            if (round($value, 2) <= 0) {
                throw new InvalidCdpBasico('El valor de cada rubro debe ser mayor a cero.');
            }
        }

        return $edit;
    }
}
