<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\VariacionesTrimestrales;

use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\RangoChip;

/**
 * The CSV and TXT of CGN2016_01, byte for byte as cont-var_trimestral.php left
 * them: one line per note of the period, with the variation saved with it. The
 * note goes as written, line breaks and separators included.
 */
final readonly class ArchivoVariaciones
{
    public const string TXT_NAME = 'VARIACIONES_TRIMESTRALES.txt';

    private const string FORM = 'CGN2016C01_VARIACIONES_TRIMESTRALES_SIGNIFICATIVAS';

    /**
     * @param  list<array{account: string, text: string, balance: string}>  $notes  see Notas::ofPeriod()
     */
    public function __construct(private RangoChip $range, private EntidadChip $entity, private array $notes)
    {
    }

    public function csvName(string $user): string
    {
        return $user."VARIACIONES-TRIMESTRALES-{$this->range->period->code}.csv";
    }

    public function csv(): string
    {
        return $this->text(';');
    }

    public function txt(): string
    {
        return $this->text("\t");
    }

    private function text(string $separator): string
    {
        $content = implode($separator, ['S', $this->entity->code, $this->range->period->code, $this->range->year, self::FORM])."\r\n";
        foreach ($this->notes as $note) {
            $account = $note['account'];
            $dotted = substr($account, 0, 1).'.'.substr($account, 1, 1).'.'.substr($account, 2, 2).'.'.substr($account, 4, 2);
            $content .= implode($separator, ['D', $dotted, $note['text'], round((float) $note['balance'], 2)])."\r\n";
        }

        return $content;
    }
}
