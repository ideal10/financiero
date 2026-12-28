<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoRepository;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoForm;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoRecorder;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoRepository;
use Modules\Contabilidad\Exogena\Concepto\CuentaConcepto;
use Modules\Contabilidad\Exogena\TipoValor;

/**
 * Información Exógena > Configurar conceptos: the accounts each concept is
 * reported from. Replaces cont-conceptosExogena{Buscar,Crear,Editar}.php.
 */
class ConceptosExogenaController extends Controller
{
    use PantallaExogena;

    private const string PATH = 'configurar-conceptos';

    /**
     * GET idcta (optional): the record marked when coming back.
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
     * The concept's accounts; who may update edits them in place.
     */
    public function ver(string $id): void
    {
        $this->requirePermission('r');

        $this->page('ver', 'Ver', 2, ['consecutivo' => (int) $id, 'editable' => $this->can('u')], (string) (int) $id);
    }

    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->search(), 'puede_escribir' => $this->can('u')]);
    }

    /**
     * POST id (none in Crear): the lists of the form and what is saved.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $lists = [
            'formatos' => (new CatalogoRepository(Database::connection()))->activeFormats(),
            'conceptos' => $repository->concepts(),
            'cuentas' => $repository->accounts(),
            'tipos' => TipoValor::options(),
        ];
        $id = (int) self::text('id');
        if ($id === 0) {
            $this->respond(['status' => true] + $lists);
        }

        $saved = $repository->find($id);
        if ($saved === null) {
            $this->respond(['status' => false, 'msg' => ConfiguracionConceptoRecorder::NOT_FOUND]);
        }
        $this->respond(['status' => true, 'registro' => [
            'id' => $saved->id,
            'format' => $saved->format,
            'concept' => $saved->code,
            'name' => $saved->name,
            'date' => $saved->date,
            'active' => $saved->isActive,
            'accounts' => array_map(static fn (CuentaConcepto $account): array => $account->toArray(), $saved->accounts),
        ], 'vecinos' => $repository->neighbors($id)] + $lists);
    }

    /**
     * POST formato, codigo, cuentas (see ConfiguracionConceptoForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(fn (): array => [
            'id' => $this->recorder()->create(ConfiguracionConceptoForm::fromInput($_POST), (string) ($_SESSION['usuario'] ?? ''), $this->audit()),
            'msg' => 'Guardado. Asigne ahora sus cuentas a las columnas en Configurar formatos.',
        ]);
    }

    /**
     * POST id and the form.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        $id = (int) self::text('id');
        $this->save(function () use ($id): array {
            $this->recorder()->update($id, ConfiguracionConceptoForm::fromInput($_POST), $this->audit());

            return ['id' => $id, 'msg' => 'Cambios guardados. Si cambió cuentas, revise y guarde también el formato.'];
        });
    }

    /**
     * POST id, estado (S or N).
     */
    public function cambiarEstado(): void
    {
        $this->requirePermission('u', json: true);
        $input = $this->validate($_POST, ['id' => 'required|integer', 'estado' => 'required|in:S,N']);

        $this->save(function () use ($input): array {
            $this->recorder()->setActive((int) $input['id'], $input['estado'] === 'S', $this->audit());

            return ['msg' => 'Estado actualizado.'];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $page, string $pageName, int $pageType, array $data = [], string $id = ''): void
    {
        $this->render('Conceptos/'.$page, 'Configurar conceptos de exógena', $pageName, $pageType, $data + [
            'js' => 'Informes/Contabilidad/exogena_conceptos.js',
            'botones' => $this->buttons(self::PATH, $page, $id),
        ]);
    }

    private function recorder(): ConfiguracionConceptoRecorder
    {
        return new ConfiguracionConceptoRecorder(Database::connection(), $this->repository());
    }

    private function repository(): ConfiguracionConceptoRepository
    {
        return new ConfiguracionConceptoRepository(Database::connection());
    }
}
