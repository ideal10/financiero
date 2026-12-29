<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\Reciprocas;

use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\RangoChip;

/**
 * The CGN file of the reciprocal operations, byte for byte as the legacy
 * screens built it in the browser ("Exportar CGN"): tab separated, LF line
 * ends, the accounts of six digits or more, the numbers as JavaScript writes them.
 */
final readonly class ArchivoReciprocas
{
    public const string FILE_NAME = 'CGN2015_002_OPERACIONES_RECIPROCAS_CONVERGENCIA.txt';

    private const string FORM = 'CGN2015_002_OPERACIONES_RECIPROCAS_CONVERGENCIA';

    /**
     * @param  list<array{comprobante: string, tercero: string, saldo_chip: int|float, tipo: int}>  $rows  see ReciprocasCalculator
     */
    public function __construct(private RangoChip $range, private EntidadChip $entity, private array $rows)
    {
    }

    public function txt(): string
    {
        $content = implode("\t", ['S', $this->entity->code, $this->range->period->code, $this->range->year, self::FORM])."\n";
        foreach ($this->rows as $row) {
            $account = $row['comprobante'];
            if (strlen($account) < 6) {
                continue;
            }
            $dotted = substr($account, 0, 1).'.'.substr($account, 1, 1).'.'.substr($account, 2, 2).'.'.substr($account, 4, 2);
            $value = self::number($row['saldo_chip']);
            $content .= implode("\t", ['D', $dotted, $row['tercero'], $row['tipo'] === 0 ? $value : '0', $row['tipo'] === 1 ? $value : '0'])."\n";
        }

        return $content;
    }

    /** Whether there is any account to report. */
    public function hasDetail(): bool
    {
        foreach ($this->rows as $row) {
            if (strlen($row['comprobante']) >= 6) {
                return true;
            }
        }

        return false;
    }

    /** JavaScript's text of a number: the shortest one, no ".0" nor "-0". */
    private static function number(int|float $value): string
    {
        return $value == 0 ? '0' : (string) json_encode($value);
    }
}
