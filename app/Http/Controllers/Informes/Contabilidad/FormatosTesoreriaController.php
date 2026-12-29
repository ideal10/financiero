<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Storage;
use App\Storage\Branding;
use DomainException;
use Modules\Contabilidad\ExogenaTesoreria\Formato\DocumentoForm;
use Modules\Contabilidad\ExogenaTesoreria\Formato\DocumentoRecorder;
use Modules\Contabilidad\ExogenaTesoreria\Formato\DocumentoRepository;
use Modules\Contabilidad\ExogenaTesoreria\Formato\ExcelDian;
use Modules\Contabilidad\ExogenaTesoreria\Formato\FilaExogena;
use Modules\Contabilidad\ExogenaTesoreria\Formato\FormatoExogena;
use Modules\Contabilidad\ExogenaTesoreria\Formato\GeneradorExogena;
use Modules\Contabilidad\ExogenaTesoreria\Formato\ListadoEgresos;

/**
 * Exógena Tesorería > formats 1001, 1001 (parafiscal), 1009 and 2276: list,
 * generate and save, see and change the concept codes, and their exports.
 * Replaces teso-{exogena,buscaexogena,verexogena}*.php, their Excel pages and
 * pdfreporegresos.php. `$formato` is a value of FormatoExogena; the routes
 * accept no other. See docs/es/contabilidad/exogena-tesoreria-formatos.md.
 */
class FormatosTesoreriaController extends Controller
{
    use PantallaExogenaTesoreria;

    private const string SOURCES_URL = '/informes/contabilidad/exogena-tesoreria/documento-origen';

    /**
     * GET idcta, filtro (optional): the document marked when coming back.
     */
    public function buscar(string $formato): void
    {
        $this->requirePermission('r');

        $botones = $this->buttons($formato, 'buscar');
        $botones['atras']['url'] = URL.self::SOURCES_URL;
        $botones['csv'] = ['mostrar' => true, 'funcion' => 'exportarListado()'];
        $this->page($formato, 'buscar', 'Buscar', 3, self::listState() + ['botones' => $botones]);
    }

    public function crear(string $formato): void
    {
        $this->requirePermission('w');

        $botones = $this->buttons($formato, 'crear');
        $botones['pdf'] = ['mostrar' => true, 'funcion' => 'pdf()'];
        $botones['csv'] = ['mostrar' => true, 'funcion' => 'csv()'];
        $this->page($formato, 'crear', 'Crear', 1, ['hoy' => self::now()->format('Y-m-d'), 'botones' => $botones]);
    }

    public function ver(string $formato, string $id): void
    {
        $this->requirePermission('r');

        $botones = $this->buttons($formato, 'ver', (string) (int) $id);
        $botones['pdf'] = ['mostrar' => true, 'funcion' => 'pdf()'];
        $botones['excel'] = ['mostrar' => true, 'funcion' => 'excel()'];
        $this->page($formato, 'ver', 'Ver', 2, ['consecutivo' => (int) $id, 'editable' => $this->can('u'), 'botones' => $botones]);
    }

    public function getBusqueda(string $formato): void
    {
        $this->requirePermission('r', json: true);

        $documents = $this->repository()->all(FormatoExogena::from($formato));
        $this->respond(['status' => true, 'data' => array_map(static fn ($document): array => $document->toArray() + ['code' => (string) $document->id, 'name' => $document->descripcion, 'anomalies' => [], 'active' => true], $documents)]);
    }

    /**
     * POST id: the document with its lines. Without id: what Crear offers.
     */
    public function getDatos(string $formato): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $format = FormatoExogena::from($formato);
        $id = (int) self::text('id');
        if ($id === 0) {
            $this->respond(['status' => true, 'vigencias' => $repository->openYears(), 'codigos' => $repository->conceptCodes()]);
        }

        $document = $repository->find($format, $id);
        if ($document === null) {
            $this->respond(['status' => false, 'msg' => "El documento {$id} no existe."]);
        }
        $this->respond([
            'status' => true,
            'documento' => $document->toArray(),
            'vecinos' => $repository->neighbors($format, $id),
            'codigos' => $repository->conceptCodes(),
        ] + $this->lines($repository->rows($format, $id)));
    }

    /**
     * POST vigencia: the lines a new document would take. Saves nothing.
     */
    public function generar(string $formato): void
    {
        $this->requirePermission('w', json: true);

        $this->save(fn (): array => $this->lines($this->generated(FormatoExogena::from($formato))));
    }

    /**
     * POST fecha, vigencia, descripcion, huella, conceptos (JSON list).
     */
    public function guardar(string $formato): void
    {
        $this->requirePermission('w', json: true);

        $format = FormatoExogena::from($formato);
        $this->save(function () use ($format): array {
            $result = $this->recorder()->create($format, DocumentoForm::fromInput($_POST), self::text('huella'), self::concepts(), $this->audit());
            $skipped = $result['skipped'] === 0 ? '' : " {$result['skipped']} líneas no se guardaron porque repiten el egreso de otra.";

            return ['id' => $result['id'], 'msg' => "Se guardó el documento {$result['id']} con {$result['saved']} líneas.{$skipped}"];
        });
    }

    /**
     * POST id, huella, conceptos (JSON list).
     */
    public function actualizar(string $formato): void
    {
        $this->requirePermission('u', json: true);

        $format = FormatoExogena::from($formato);
        $id = (int) self::text('id');
        $this->save(function () use ($format, $id): array {
            $count = $this->recorder()->updateConcepts($format, $id, self::text('huella'), self::concepts(), $this->audit());

            return ['id' => $id, 'msg' => $count === 0 ? 'No había cambios.' : "Cambios guardados en {$count} líneas."];
        });
    }

    /**
     * POST id.
     */
    public function excel(string $formato): void
    {
        $this->requirePermission('r');

        $format = FormatoExogena::from($formato);
        $document = $this->repository()->find($format, (int) self::text('id')) ?? $this->fail('El documento no existe.');
        // The parafiscal 1001 fills the 1001's template.
        $template = 'formatos/Formato '.($format === FormatoExogena::F1001Y2276 ? '1001' : $format->number()).'.xlsx';
        $path = Storage::assets()->firstLocalPath([$template]) ?? Storage::repoPath($template);

        ini_set('max_execution_time', '3600');
        $this->download((new ExcelDian(Database::connection()))->build($format, $document, $path), ExcelDian::fileName($format, $document->vigencia));
    }

    /**
     * POST id (a saved document) or vigencia (what Crear is showing), and
     * fecha for the header.
     */
    public function pdf(string $formato): void
    {
        $this->requirePermission('r');

        $format = FormatoExogena::from($formato);
        $repository = $this->repository();
        $id = (int) self::text('id');
        if ($id > 0) {
            $document = $repository->find($format, $id) ?? $this->fail('El documento no existe.');
            $fecha = $document->fecha;
            $rows = $repository->rows($format, $id);
        } else {
            $this->requirePermission('w');
            $fecha = self::text('fecha');
            $rows = $this->generatedOrFail($format);
        }

        $connection = Database::mysqli();
        $pdf = new ListingPdf(
            Issuer::current($connection),
            'Tesorería - Reporte egresos',
            ['Formato' => $format->title(), 'Fecha' => $fecha],
            ListadoEgresos::PDF_COLUMNS,
            ListadoEgresos::pdfRows($rows, $repository->names($rows)),
            logoPath: Branding::logoPath(),
            printedBy: (string) ($_SESSION['nickusu'] ?? ''),
        );
        $pdf->render()->Output('reporte_egresos.pdf', 'I');
    }

    /**
     * POST vigencia: the lines Crear is showing, as the legacy CSV.
     */
    public function csv(string $formato): void
    {
        $this->requirePermission('w');

        $rows = $this->generatedOrFail(FormatoExogena::from($formato));
        self::sendCsv(ListadoEgresos::csv($rows, $this->repository()->names($rows)), 'reporteegresosexogena.csv');
    }

    /**
     * POST texto: the documents Buscar is showing.
     */
    public function listadoCsv(string $formato): void
    {
        $this->requirePermission('r');

        $text = mb_strtolower(self::text('texto'));
        $documents = array_values(array_filter(
            $this->repository()->all(FormatoExogena::from($formato)),
            static fn ($document): bool => $text === '' || str_contains(mb_strtolower($document->id.' '.$document->descripcion), $text),
        ));
        self::sendCsv(ListadoEgresos::documentsCsv($documents), 'reporterecaudos.csv');
    }

    /**
     * @return list<FilaExogena>
     */
    private function generated(FormatoExogena $format): array
    {
        $year = self::text('vigencia');
        if (! in_array($year, $this->repository()->openYears(), true)) {
            throw new DomainException('Escoja la vigencia.');
        }
        ini_set('max_execution_time', '3600');

        return (new GeneradorExogena(Database::connection()))->rows($format, $year);
    }

    /**
     * @return list<FilaExogena>
     */
    private function generatedOrFail(FormatoExogena $format): array
    {
        try {
            return $this->generated($format);
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    /**
     * @param  list<FilaExogena>  $rows
     * @return array{filas: list<array<string, mixed>>, huella: string}
     */
    private function lines(array $rows): array
    {
        $names = $this->repository()->names($rows);

        return [
            'filas' => array_map(static fn (FilaExogena $row): array => $row->toArray($names[$row->tercero] ?? ''), $rows),
            'huella' => FilaExogena::fingerprint($rows),
        ];
    }

    /**
     * @return list<string>
     */
    private static function concepts(): array
    {
        $concepts = json_decode(self::text('conceptos'), true);

        return is_array($concepts) ? array_values(array_map(static fn (mixed $code): string => is_scalar($code) ? trim((string) $code) : '', $concepts)) : [];
    }

    private function fail(string $message): never
    {
        http_response_code(422);
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        die();
    }

    private static function sendCsv(string $content, string $name): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.($_SESSION['usuario'] ?? 'usuario').'-'.$name.'"');
        echo $content;
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $formato, string $page, string $pageName, int $pageType, array $data): void
    {
        $this->render('Formato/'.$page, FormatoExogena::from($formato)->title(), $pageName, $pageType, $data + [
            'formato' => $formato,
            'js' => 'Informes/Contabilidad/exogena_tesoreria_formatos.js',
        ]);
    }

    private function recorder(): DocumentoRecorder
    {
        $db = Database::connection();

        return new DocumentoRecorder($db, $this->repository(), new GeneradorExogena($db));
    }

    private function repository(): DocumentoRepository
    {
        return new DocumentoRepository(Database::connection());
    }
}
