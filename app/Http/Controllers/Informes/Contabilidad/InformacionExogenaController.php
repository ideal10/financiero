<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Exogena\Carga\CargaBaseRecorder;
use Modules\Contabilidad\Exogena\Carga\PlantillaCargaBase;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoRepository;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoRepository;
use Modules\Contabilidad\Exogena\Formato\ConfiguracionFormatoRepository;
use Modules\Contabilidad\Exogena\InvalidExogena;
use Modules\Contabilidad\Exogena\Reporte\ExogenaCalculator;
use Modules\Contabilidad\Exogena\Reporte\ExogenaReader;
use Modules\Contabilidad\Exogena\Reporte\ExogenaReport;
use Modules\Contabilidad\Exogena\Reporte\ExogenaSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Informes > Contabilidad > Información Exógena: the index of its screens, the
 * base load and the report. Replaces cont-parametrosexogena.php,
 * cont-conceptosExogenaCarga*.php and cont-generarExogena*.php. The logic is in
 * Modules\Contabilidad\Exogena; see docs/es/contabilidad/informacion-exogena.md.
 */
class InformacionExogenaController extends Controller
{
    use PantallaExogena;

    private const string TITLE = 'Información exógena';

    public function menu(): void
    {
        $this->requirePermission('r');

        $this->render('menu', self::TITLE, 'Menú', 1, ['js' => 'menu.js', 'vue' => false, 'cargando' => false, 'puede_cargar' => $this->can('w'), 'botones' => [
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
        ]]);
    }

    public function carga(): void
    {
        $this->requirePermission('w');

        $this->render('carga', 'Carga de información base', 'Cargar', 1, ['js' => 'Informes/Contabilidad/exogena_carga.js', 'botones' => [
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'/carga'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
        ]]);
    }

    /**
     * The three catalogs in the Excel the load reads back.
     */
    public function plantilla(): void
    {
        $this->requirePermission('w');

        $this->download(PlantillaCargaBase::write($this->loader()->current()), PlantillaCargaBase::FILE_NAME);
    }

    /**
     * POST archivo (.xls or .xlsx): the catalogs are left as the file has them.
     */
    public function cargar(): void
    {
        $this->requirePermission('w', json: true);

        $file = $_FILES['archivo'] ?? null;
        if (! is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || ! in_array(strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)), ['xls', 'xlsx'], true)) {
            $this->respond(['status' => false, 'msg' => 'Suba la plantilla en un archivo de Excel (.xls o .xlsx).']);
        }
        try {
            $spreadsheet = IOFactory::load((string) $file['tmp_name'], 0, [IOFactory::READER_XLS, IOFactory::READER_XLSX]);
        } catch (Throwable) {
            $this->respond(['status' => false, 'msg' => 'No fue posible leer el archivo. Verifique que sea un libro de Excel y que no tenga contraseña.']);
        }

        $this->save(function () use ($spreadsheet): array {
            $changes = $this->loader()->replace(PlantillaCargaBase::read($spreadsheet), self::now()->format('Y'), $this->audit());

            return ['msg' => 'Archivo cargado.', 'cambios' => $changes];
        });
    }

    public function generar(): void
    {
        $this->requirePermission('r');

        $this->render('generar', 'Generar exógena', 'Reporte', 1, ['js' => 'Informes/Contabilidad/exogena_generar.js', 'anio' => (int) self::now()->format('Y'), 'botones' => [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'/generar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'/generar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
        ]]);
    }

    /**
     * The formats the report can be asked for.
     */
    public function getFormatos(): void
    {
        $this->requirePermission('r', json: true);

        $db = Database::connection();
        $this->respond(['status' => true, 'formatos' => (new ConfiguracionFormatoRepository($db, new ConfiguracionConceptoRepository($db)))->reportable()]);
    }

    /**
     * POST formato, anio.
     */
    public function getReporte(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $report = $this->report();

            return ['columnas' => $report->columns, 'filas' => $report->rows, 'totales' => $report->totals()];
        });
    }

    /**
     * POST formato, anio.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        try {
            $spreadsheet = new ExogenaSpreadsheet($this->report());
        } catch (InvalidExogena $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $this->download($spreadsheet->build(), $spreadsheet->fileName());
    }

    /**
     * @throws InvalidExogena
     */
    private function report(): ExogenaReport
    {
        if (self::text('formato') === '') {
            throw new InvalidExogena('Escoja el formato.');
        }
        if (preg_match('/^(19|20)\d{2}$/', self::text('anio')) !== 1) {
            throw new InvalidExogena('Escriba un año válido.');
        }

        return (new ExogenaCalculator(new ExogenaReader(Database::connection())))->calculate(self::text('formato'), (int) self::text('anio'));
    }

    private function loader(): CargaBaseRecorder
    {
        return new CargaBaseRecorder(Database::connection(), new CatalogoRepository(Database::connection()));
    }
}
