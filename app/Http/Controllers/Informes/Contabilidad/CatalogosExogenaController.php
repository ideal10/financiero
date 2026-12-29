<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Exogena\Catalogo\Catalogo;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoForm;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoRecorder;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoRepository;

/**
 * Información Exógena > the formats, the concepts and the calculated columns:
 * list, create, see and edit, activate. Replaces
 * cont-{formatosExogena,conceptosExogenaC,columnasExogena}{Buscar,Crear,Editar}.php.
 * `$catalogo` is a value of Catalogo; the routes accept no other.
 */
class CatalogosExogenaController extends Controller
{
    use PantallaExogena;

    /**
     * GET idcta (optional): the record marked when coming back.
     */
    public function buscar(string $catalogo): void
    {
        $this->requirePermission('r');

        $this->page($catalogo, 'buscar', 'Buscar', 3, self::listState());
    }

    public function crear(string $catalogo): void
    {
        $this->requirePermission('w');

        $this->page($catalogo, 'crear', 'Crear', 1);
    }

    /**
     * The record; who may update edits it in place.
     */
    public function ver(string $catalogo, string $id): void
    {
        $this->requirePermission('r');

        $this->page($catalogo, 'ver', 'Ver', 2, ['consecutivo' => (int) $id, 'editable' => $this->can('u')], (string) (int) $id);
    }

    public function getBusqueda(string $catalogo): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->search(Catalogo::from($catalogo)), 'puede_escribir' => $this->can('u')]);
    }

    /**
     * POST id (none in Crear): the record, its neighbors and the formats a
     * concept can belong to.
     */
    public function getDatos(string $catalogo): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $catalog = Catalogo::from($catalogo);
        $formats = $catalog === Catalogo::Conceptos ? $repository->activeFormats() : [];
        $id = (int) self::text('id');
        if ($id === 0) {
            $this->respond(['status' => true, 'formatos' => $formats]);
        }

        $record = $repository->find($catalog, $id);
        if ($record === null) {
            $this->respond(['status' => false, 'msg' => "{$catalog->singular()} no existe."]);
        }
        $this->respond([
            'status' => true,
            'formatos' => $formats,
            'registro' => [
                'id' => $record->id,
                'code' => $record->label(),
                'format' => $record->format,
                'concept' => $record->code,
                'name' => $record->name,
                'active' => $record->isActive,
                'used' => $repository->isUsed($record),
            ],
            'vecinos' => $repository->neighbors($catalog, $id),
        ]);
    }

    /**
     * POST formato, codigo, nombre (see CatalogoForm::fromInput()).
     */
    public function guardar(string $catalogo): void
    {
        $this->requirePermission('w', json: true);

        $catalog = Catalogo::from($catalogo);
        $this->save(fn (): array => [
            'id' => $this->recorder()->create($catalog, CatalogoForm::fromInput($catalog, $_POST), self::now()->format('Y'), $this->audit()),
            'msg' => "Guardado. {$catalog->singular()} ya se puede usar.",
        ]);
    }

    /**
     * POST id and the form.
     */
    public function actualizar(string $catalogo): void
    {
        $this->requirePermission('u', json: true);

        $catalog = Catalogo::from($catalogo);
        $id = (int) self::text('id');
        $this->save(function () use ($catalog, $id): array {
            $this->recorder()->update($catalog, $id, CatalogoForm::fromInput($catalog, $_POST), $this->audit());

            return ['id' => $id, 'msg' => 'Cambios guardados.'];
        });
    }

    /**
     * POST id, estado (S or N).
     */
    public function cambiarEstado(string $catalogo): void
    {
        $this->requirePermission('u', json: true);
        $input = $this->validate($_POST, ['id' => 'required|integer', 'estado' => 'required|in:S,N']);

        $this->save(function () use ($catalogo, $input): array {
            $this->recorder()->setActive(Catalogo::from($catalogo), (int) $input['id'], $input['estado'] === 'S', $this->audit());

            return ['msg' => 'Estado actualizado.'];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $catalogo, string $page, string $pageName, int $pageType, array $data = [], string $id = ''): void
    {
        $this->render('Catalogos/'.$page, Catalogo::from($catalogo)->title(), $pageName, $pageType, $data + [
            'catalogo' => $catalogo,
            'js' => 'Informes/Contabilidad/exogena_catalogos.js',
            'botones' => $this->buttons($catalogo, $page, $id),
        ]);
    }

    private function recorder(): CatalogoRecorder
    {
        return new CatalogoRecorder(Database::connection(), $this->repository());
    }

    private function repository(): CatalogoRepository
    {
        return new CatalogoRepository(Database::connection());
    }
}
