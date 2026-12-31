<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Informes\PantallaInformeStylebook;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Contabilidad\BalancePrueba\BalancePruebaPdf;
use Modules\Contabilidad\BalancePrueba\BalancePruebaReport;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\Contraloria\Fecha;

/**
 * The menu option of the reports for the Contraloria, and what its two
 * balances share: how they answer and their PDF.
 */
trait PantallaContraloria
{
    use PantallaInformeStylebook;

    private const string OPTION = 'informes/contabilidad/informes-contraloria';

    private const string LEGACY_OPTION = 'cont-contraloriadpto';

    private const string BASE_URL = '/informes/contabilidad/informes-contraloria';

    private const string SCRIPTS = 'Informes/Contabilidad/Contraloria/';

    /**
     * @param  string  $path  the report's route under the index
     * @param  list<string|array{key: string, label: string, icon: string}>  $exports  its files, as Toolbar::menu() takes them
     * @param  array<string, mixed>  $screen  what only this report needs
     */
    private function reportScreen(string $title, string $path, string $script, array $exports, array $screen = []): void
    {
        $toolbar = self::exports($this->toolbar()->link('new', '/'.$path)->windows(self::MODULE_URL), $exports)->link('back', '');

        $this->screen($title, $script, $toolbar, ['ruta' => $path] + $screen);
    }

    /**
     * The balance for the table.
     *
     * @return array{filas: list<array<string, mixed>>, totales: array<string, mixed>}
     */
    private static function balanceJson(BalancePruebaResult $balance): array
    {
        $data = $balance->toArray();

        return [
            'filas' => array_map(static fn (array $line): array => [
                'codigo' => $line['code'],
                'nombre' => $line['name'],
                'detalle' => $line['detail'],
            ] + self::amounts($line), $data['lines']),
            'totales' => self::amounts($data['totals']),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function amounts(array $row): array
    {
        return array_map(self::cents(...), [
            'saldo_anterior' => $row['opening_balance'],
            'debitos' => $row['debits'],
            'creditos' => $row['credits'],
            'saldo_final' => $row['closing_balance'],
        ]);
    }

    /**
     * The PDF the legacy pages asked pdfbalance.php for.
     *
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  d/m/Y
     */
    private function balancePdf(BalancePruebaResult $balance, string $accountFrom, string $accountTo, string $dateFrom, string $dateTo): never
    {
        $report = BalancePruebaReport::fromResult($balance, $accountFrom, $accountTo, Fecha::dmy($dateFrom), $dateTo);
        $pdf = (new BalancePruebaPdf(
            Issuer::current(Database::mysqli()),
            $report,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) getRealIP(),
            self::now()->format('d/m/Y H:i'),
        ))->build();
        $pdf->render()->Output(BalancePruebaPdf::FILE_NAME, 'I');
        die();
    }

    /** A file the screen asked for that cannot be made: the reason, as text. */
    private function refuse(string $message): never
    {
        http_response_code(422);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        die();
    }

    private function send(string $content, string $contentType, string $fileName): never
    {
        header("Content-Type: {$contentType}");
        header('Content-Disposition: attachment;filename="'.$fileName.'"');
        header('Cache-Control: max-age=0, must-revalidate');
        echo $content;
        die();
    }
}
