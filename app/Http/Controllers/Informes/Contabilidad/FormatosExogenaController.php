<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoRepository;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoRepository;
use Modules\Contabilidad\Exogena\Formato\ColumnaFormato;
use Modules\Contabilidad\Exogena\Formato\ConfiguracionFormatoForm;
use Modules\Contabilidad\Exogena\Formato\ConfiguracionFormatoRecorder;
use Modules\Contabilidad\Exogena\Formato\ConfiguracionFormatoRepository;

/**
 * Información Exógena > Configurar formatos: the columns each format shows and
 * the accounts that add to them. Replaces
 * cont-parametrosExogena{Buscar,Crear,Editar}.php.
 */
class FormatosExogenaController extends Controller
{
    use PantallaExogena;

    private const string PATH = 'configurar-formatos';

    /**
     * GET idcta (optional): the format marked when coming back.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->page('buscar', 'Buscar', 3, self::listState());
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $this->page('crear', 'Crear', 1);
    }

    /**
     * The format's settings; who may update edits them in place.
     */
    public function ver(string $formato): void
    {
        $this->requirePermission('r');

        // The header prints `consecutivo` as it comes.
        $this->page('ver', 'Ver', 2, ['consecutivo' => htmlspecialchars($formato, ENT_QUOTES, 'UTF-8'), 'editable' => $this->can('u')], $formato);
    }

    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->search(), 'puede_escribir' => $this->can('u')]);
    }

    /**
     * POST formato (none in Crear): the formats to choose from, or the saved one.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $format = self::text('formato');
        $formats = (new CatalogoRepository(Database::connection()))->activeFormats();
        $configuration = $format === '' ? null : $repository->find($format);
        if ($format !== '' && $configuration === null) {
            $this->respond(['status' => false, 'msg' => "El formato {$format} no está configurado."]);
        }

        $configured = $repository->formats();
        $saved = [];
        foreach ($configuration->accounts ?? [] as $line) {
            $saved[ConfiguracionFormatoForm::lineKey($line->concept, $line->account)] = $line->column;
        }
        $this->respond([
            'status' => true,
            'formatos' => array_values(array_filter($formats, static fn (array $row): bool => ! in_array($row['code'], $configured, true))),
            'columnas' => array_map(static fn (ColumnaFormato $column): array => $column->toArray(), $repository->columns($configuration)),
            'cuentas' => $configuration === null ? [] : $this->lines($format, $saved),
            'anomalias' => $configuration === null ? [] : $repository->anomalies($configuration, in_array($format, array_column($repository->reportable(), 'code'), true)),
            'nombre' => array_column($repository->reportable(), 'name', 'code')[$format] ?? '',
            'vecinos' => $configuration === null ? ['previous' => null, 'next' => null] : $repository->neighbors($format),
        ]);
    }

    /**
     * POST formato: the accounts of its concepts, without a column yet.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'cuentas' => $this->lines(self::text('formato'), [])]);
    }

    /**
     * POST formato, columnas, cuentas (see ConfiguracionFormatoForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function (): array {
            $form = ConfiguracionFormatoForm::fromInput($_POST);
            $this->recorder()->create($form, $this->audit());

            return ['id' => $form->format, 'msg' => "Parámetros configurados para el formato {$form->format}."];
        });
    }

    /**
     * POST the form.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        $this->save(function (): array {
            $form = ConfiguracionFormatoForm::fromInput($_POST);
            $this->recorder()->update($form, $this->audit());

            return ['id' => $form->format, 'msg' => "Parámetros actualizados para el formato {$form->format}."];
        });
    }

    /**
     * @param  array<string, int>  $saved  ConfiguracionFormatoForm::lineKey() => column
     * @return list<array<string, mixed>>
     */
    private function lines(string $format, array $saved): array
    {
        return array_map(
            static fn (array $line): array => $line + ['column' => $saved[ConfiguracionFormatoForm::lineKey($line['concept'], $line['account'])] ?? 0],
            (new ConfiguracionConceptoRepository(Database::connection()))->linesOf($format),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $page, string $pageName, int $pageType, array $data = [], string $id = ''): void
    {
        $this->render('Formatos/'.$page, 'Configurar formatos de exógena', $pageName, $pageType, $data + [
            'js' => 'Informes/Contabilidad/exogena_formatos.js',
            'botones' => $this->buttons(self::PATH, $page, $id),
        ]);
    }

    private function recorder(): ConfiguracionFormatoRecorder
    {
        return new ConfiguracionFormatoRecorder(Database::connection(), $this->repository(), new ConfiguracionConceptoRepository(Database::connection()));
    }

    private function repository(): ConfiguracionFormatoRepository
    {
        return new ConfiguracionFormatoRepository(Database::connection(), new ConfiguracionConceptoRepository(Database::connection()));
    }
}
