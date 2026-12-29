<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use AMS\ApiException;
use AMS\PropertyTax;
use App\Database;
use App\Http\Controllers\Controller;
use App\Storage;
use Modules\Contabilidad\ExogenaTesoreria\ContribuyenteReader;
use Modules\Contabilidad\ExogenaTesoreria\Formato1476\Formato1476Report;
use Modules\Contabilidad\ExogenaTesoreria\Formato1481\Formato1481Report;
use Modules\Contabilidad\ExogenaTesoreria\PlantillaAlcaldia;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * The exogenous formats of the taxes, property tax (1476) and industry and
 * commerce (1481): the report of a year and its Excel. Replaces
 * teso-exogena1476*.php and teso-exogena1481*.php. The logic is in
 * Modules\Contabilidad\ExogenaTesoreria; see
 * docs/es/contabilidad/exogena-tesoreria.md.
 */
class ImpuestosExogenaController extends Controller
{
    use PantallaExogenaTesoreria;

    private const array FORMATS = [
        'formato-1476' => ['title' => 'Exógena predial 1476', 'number' => '1476', 'sheet' => 0],
        'formato-1481' => ['title' => 'Exógena industria y comercio 1481', 'number' => '1481', 'sheet' => 1],
    ];

    private const string AMS_DOWN = 'No se pudo generar el reporte: el servicio de predial no está disponible. Intente nuevamente en unos minutos.';

    public function index(string $impuesto): void
    {
        $this->requirePermission('r');

        $url = URL.self::BASE_URL.'/'.$impuesto;
        $this->render('formato', self::FORMATS[$impuesto]['title'], 'Reporte', 1, [
            'js' => 'Informes/Contabilidad/exogena_tesoreria_formato.js',
            'formato' => $impuesto,
            'vigencias' => $this->reader()->vigencias(),
            'botones' => [
                'nuevo' => ['mostrar' => true, 'url' => $url],
                'duplicar_ventana' => ['mostrar' => true, 'url' => $url],
                'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
                'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'/documento-origen'],
            ],
        ]);
    }

    /**
     * POST vigencia.
     */
    public function datos(string $impuesto): void
    {
        $this->requirePermission('r', json: true);

        $year = $this->year();
        if ($year === null) {
            $this->respond(['status' => false, 'msg' => 'Escoja la vigencia.']);
        }
        try {
            if ($impuesto === 'formato-1476') {
                $this->respond(['status' => true, 'columnas' => Formato1476Report::COLUMNS, 'filas' => $this->predial($year)]);
            }
            $this->respond(['status' => true, 'columnas' => Formato1481Report::COLUMNS, 'filas' => Formato1481Report::rows($this->industria($year))]);
        } catch (ApiException $e) {
            $this->logAms($e);
            $this->respond(['status' => false, 'msg' => self::AMS_DOWN]);
        }
    }

    /**
     * POST vigencia.
     */
    public function excel(string $impuesto): void
    {
        $this->requirePermission('r');

        $year = $this->year();
        if ($year === null) {
            $this->plain(422, 'Escoja la vigencia.');
        }
        try {
            $rows = $impuesto === 'formato-1476'
                ? Formato1476Report::spreadsheetRows($this->predial($year))
                : Formato1481Report::spreadsheetRows($this->industria($year));
        } catch (ApiException $e) {
            $this->logAms($e);
            $this->plain(503, self::AMS_DOWN);
        }

        $template = IOFactory::createReader('Xlsx')->load(
            Storage::assets()->firstLocalPath([PlantillaAlcaldia::FILE]) ?? Storage::repoPath(PlantillaAlcaldia::FILE),
        );
        $this->download(
            PlantillaAlcaldia::fill($template, self::FORMATS[$impuesto]['sheet'], $rows),
            'Formato Exogena '.self::FORMATS[$impuesto]['number'].'.xlsx',
        );
    }

    private function year(): ?int
    {
        $year = self::text('vigencia');

        return preg_match('/^(19|20)\d{2}$/', $year) === 1 ? (int) $year : null;
    }

    /**
     * @return list<list<string>>
     */
    private function predial(int $year): array
    {
        return (new Formato1476Report($this->reader()))->rows((new PropertyTax())->generateExogenaReport($year));
    }

    /**
     * @return list<array<string, string>>
     */
    private function industria(int $year): array
    {
        return (new Formato1481Report(Database::connection(), $this->reader()))->records($year);
    }

    private function reader(): ContribuyenteReader
    {
        return new ContribuyenteReader(Database::connection());
    }

    private function logAms(ApiException $e): void
    {
        error_log('AMS generateExogenaReport failed: '.$e->getMessage().' (status '.$e->statusCode.')');
    }

    private function plain(int $status, string $message): never
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        die();
    }
}
