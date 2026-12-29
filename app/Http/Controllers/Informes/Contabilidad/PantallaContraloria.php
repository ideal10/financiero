<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Informes\PantallaInforme;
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
    use PantallaInforme;

    private const string OPTION = 'informes/contabilidad/informes-contraloria';

    private const string LEGACY_OPTION = 'cont-contraloriadpto';

    private const string BASE_URL = '/informes/contabilidad/informes-contraloria';

    private const string VIEWS = 'Informes/Contabilidad/Contraloria/';

    /**
     * The buttons every screen under the index has.
     *
     * @return array<string, array<string, mixed>>
     */
    private function reportButtons(string $slug): array
    {
        $url = URL.self::BASE_URL.'/'.$slug;

        return [
            'nuevo' => ['mostrar' => true, 'url' => $url],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $url],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
        ];
    }

    /**
     * The balance for the table, with each amount also as the legacy page
     * showed it (number_format), so the half cents round as PHP rounds them.
     *
     * @return array{filas: list<array<string, mixed>>, totales: array<string, string>}
     */
    private static function balanceJson(BalancePruebaResult $balance): array
    {
        $format = static fn (float $value): string => number_format($value, 2);
        $data = $balance->toArray();

        return [
            'filas' => array_map(static fn (array $line): array => [
                'codigo' => $line['code'],
                'nombre' => $line['name'],
                'detalle' => $line['detail'],
                'saldo_anterior' => $format($line['opening_balance']),
                'debitos' => $format($line['debits']),
                'creditos' => $format($line['credits']),
                'saldo_final' => $format($line['closing_balance']),
            ], $data['lines']),
            'totales' => [
                'saldo_anterior' => $format($data['totals']['opening_balance']),
                'debitos' => $format($data['totals']['debits']),
                'creditos' => $format($data['totals']['credits']),
                'saldo_final' => $format($data['totals']['closing_balance']),
            ],
        ];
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
