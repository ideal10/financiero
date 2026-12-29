<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\Anexo6;

use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;

/**
 * The annex file, byte for byte what cont-formatof01_balanceprueba_excel.php
 * sent: an HTML table with an .xls name (which always says 202006), unclosed,
 * with its stray quotes. Only "<" in a text is escaped, so a name cannot open
 * a tag.
 */
final class ExcelAnexo6
{
    public const string FILE_NAME = 'formato_202006_f01_agr_balancedeprueba.xls';

    public const string CONTENT_TYPE = 'application/vnd.ms-excel';

    private const string CELL = "<td style='color:#000000; font-weight:bold;background-color:#0066FF''>";

    /**
     * @param  string  $dateFrom  dd/mm/yyyy
     * @param  string  $dateTo  dd/mm/yyyy
     * @param  list<BalancePruebaLine>  $lines
     */
    public static function build(string $entity, string $nit, string $dateFrom, string $dateTo, array $lines): string
    {
        $safe = static fn (string $text): string => str_replace('<', '&lt;', $text);
        $title = static fn (string $background): string => "<td colspan='6' style='color:#000000; font-weight:bold;background-color:{$background}' align='center'";

        $file = "<table bordercolor=#333333 border=1 >\n"
            ."\t\t\t\t<tr>\t\n\t\t\t\t\t".$title('#cccccc').">{$safe($entity)} - {$safe($nit)}</td>\n\t\t\t\t</tr>\n"
            ."\t\t\t\t<tr>\t\n\t\t\t\t\t".$title('#81F7F3').">BALANCE DE PRUEBA ANEXO INFORME CONTRALORIA DEPARTAMENTAL</td>\n\t\t\t\t</tr>\n"
            ."\t\t\t\t<tr>\n\t\t\t\t\t".$title('#ccddee')." >BALANCE DE PRUEBA Periodo: {$dateFrom} - {$dateTo}</td>\n\t\t\t\t</tr><tr>\n"
            ."\t\t\t\t\t\t<td style='color:#000000; font-weight:bold;background-color:#0066FF'>CUENTA</td>\n";
        foreach (['NOMBRE CUENTA', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO FINAL'] as $heading) {
            $file .= "\t\t\t\t\t\t".self::CELL."{$heading}</td>\n";
        }
        $file .= "\t\t\t\t\t</tr>";

        foreach ($lines as $line) {
            $file .= '<tr><td > '.$line->accountCode.' </td><td>'.$safe($line->accountName).'</td>';
            foreach ([$line->openingBalance, $line->debits, $line->credits] as $amount) {
                $file .= '<td >'.round($amount, 2).'</td>';
            }
            $file .= '<td>'.round($line->closingBalance, 2).'</td></tr>';
        }

        return $file."\n\n\t";
    }
}
