<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\Cdp\VigenciaFutura;

/**
 * The future years a CDP request commits: the agreement's number and
 * purpose and a line per year (`plan_solicitud_cdp_vigencias_futuras`).
 */
final readonly class VigenciasFuturasSolicitud
{
    public const string INCOMPLETE_LINE = 'Cada vigencia futura necesita vigencia, sector, proyecto, fuente y valor.';

    /**
     * @param  list<VigenciaFutura>  $lines
     */
    public function __construct(public string $agreementNumber = '', public string $agreementPurpose = '', public array $lines = [])
    {
    }

    /**
     * @param  mixed  $input  {agreement_number, agreement_purpose, lines: [{year, sector, project, source, value}]}, or its JSON
     *
     * @throws InvalidSolicitudCdp
     */
    public static function fromInput(mixed $input): self
    {
        $input = is_string($input) ? json_decode($input, true) : $input;
        if (! is_array($input)) {
            return new self();
        }
        $text = static fn (array $row, string $key): string => is_scalar($row[$key] ?? null) ? trim((string) $row[$key]) : '';
        $lines = [];
        foreach (is_array($input['lines'] ?? null) ? $input['lines'] : [] as $row) {
            $row = is_array($row) ? $row : [];
            $value = str_replace(',', '', $text($row, 'value'));
            foreach (['year', 'sector', 'project', 'source'] as $key) {
                if ($text($row, $key) === '') {
                    throw new InvalidSolicitudCdp(self::INCOMPLETE_LINE);
                }
            }
            if (! is_numeric($value) || (float) $value <= 0) {
                throw new InvalidSolicitudCdp(self::INCOMPLETE_LINE);
            }
            $lines[] = new VigenciaFutura($text($row, 'year'), $text($row, 'sector'), $text($row, 'source'), $text($row, 'project'), round((float) $value, 2));
        }

        return new self($text($input, 'agreement_number'), $text($input, 'agreement_purpose'), $lines);
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (VigenciaFutura $line): float => $line->value, $this->lines)), 2);
    }

    /**
     * @return array{agreementNumber: string, agreementPurpose: string, total: float, lines: list<array{year: string, sector: string, source: string, project: string, value: float}>}
     */
    public function toArray(): array
    {
        return [
            'agreementNumber' => $this->agreementNumber,
            'agreementPurpose' => $this->agreementPurpose,
            'total' => $this->total(),
            'lines' => array_map(static fn (VigenciaFutura $line): array => $line->toArray(), $this->lines),
        ];
    }
}
