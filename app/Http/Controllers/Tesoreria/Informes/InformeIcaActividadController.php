<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use App\Database;
use App\Pdf\Issuer;
use App\Search\SearchInput;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\DeclaracionIca\ActividadesIca;
use Modules\Tesoreria\DeclaracionIca\DeclaracionIcaRepository;
use Modules\Tesoreria\DeclaracionIca\DeclaracionIcaSearch;
use Modules\Tesoreria\DeclaracionIca\DeclaracionIcaSpreadsheet;
use Modules\Tesoreria\Informe\InformeTesoreria;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Informes > Reporte de actividad ICA: el reporte de lo recaudado y,
 * de solo consulta, Buscar y Ver las declaraciones. Guía:
 * docs/es/tesoreria/informe-actividad-ica.md.
 */
class InformeIcaActividadController extends InformesController
{
    protected const string OPTION = 'tesoreria/informes/informe-ica-actividad/reporte';

    protected const string BASE_URL = '/tesoreria/informes/informe-ica-actividad';

    protected const string TITLE = 'Reporte de actividad ICA';

    private const string DECLARATIONS_URL = self::BASE_URL.'/declaraciones/';

    public function informeIcaActividad(): void
    {
        $this->show(InformeTesoreria::ActividadIca);
    }

    public function buscar(): void
    {
        $catalog = new ActividadesIca(Database::connection());
        $this->render('buscar', 'Buscar', 3, [
            'actividades' => $catalog->used(),
            'anios' => $this->repository()->taxYears(),
            'botones' => [
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::DECLARATIONS_URL.'buscar'],
                'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
                'atras' => ['mostrar' => true, 'nombre' => 'Reporte', 'url' => URL.self::BASE_URL.'/reporte'],
            ],
        ]);
    }

    public function ver(string $consecutivo = ''): void
    {
        $number = (int) $consecutivo;
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'botones' => [
            'buscar' => ['mostrar' => true, 'url' => URL.self::DECLARATIONS_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::DECLARATIONS_URL.'ver/'.$number],
            'atras' => ['mostrar' => true, 'url' => URL.self::DECLARATIONS_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST los filtros (ver DeclaracionIcaSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission(json: true);

        $search = DeclaracionIcaSearch::fromInput($_POST);
        $repository = $this->repository();
        $found = $repository->search($search);
        $this->respond([
            'status' => true,
            'data' => $found['rows'],
            'total' => $found['total'],
            'estados' => $repository->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($found['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todas las encontradas, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission();

        $search = DeclaracionIcaSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = DeclaracionIcaSpreadsheet::build(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            (string) Branding::logoPath(),
        );
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.DeclaracionIcaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST declaracion: la declaración y sus vecinas, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $number = (new SearchInput($_POST))->number('declaracion') ?? 0;
        $repository = $this->repository();
        $declaration = $repository->find($number);
        $this->respond($declaration === null
            ? ['status' => false, 'msg' => "La declaración {$number} no existe."]
            : ['status' => true, 'documento' => $declaration, 'letras' => '', 'vecinos' => $repository->neighbors($number)]);
    }

    protected function reports(): array
    {
        return InformeTesoreria::ica();
    }

    protected function buttons(): array
    {
        return ['buscar' => ['mostrar' => true, 'nombre' => 'Declaraciones', 'url' => URL.self::DECLARATIONS_URL.'buscar']];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $this->requirePermission();

        $this->view->getView($this, 'Tesoreria/Informes/InformeIcaActividad/'.$view, [
            'titulo_pagina' => 'Declaraciones de ICA',
            'nombre_tipo_pagina' => $pageName,
            'tipo_pagina' => $pageType,
            'vue' => true,
            'cargando' => true,
            'menu_option' => self::OPTION,
            'js' => 'Tesoreria/Informes/declaraciones_ica.js',
        ] + $data, true);
    }

    private function repository(): DeclaracionIcaRepository
    {
        return new DeclaracionIcaRepository(Database::connection());
    }
}
