<?php

namespace App\Http\Controllers\Administracion\Recursos;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Administracion\Firma\FirmaForm;
use Modules\Administracion\Firma\FirmaRecorder;
use Modules\Administracion\Firma\FirmaRepository;
use Modules\Administracion\Usuario\UsuarioRecorder;

/**
 * Administración > Recursos > Firmas pdf: los documentos que se imprimen
 * firmados y quién los firma. La lógica está en Modules\Administracion\Firma;
 * ver docs/es/administracion/firmas.md.
 */
class FirmasController extends Controller
{
    use PantallaRecursos;

    private const string OPTION = 'administracion/recursos/firmas/buscar';

    private const string BASE_URL = '/administracion/recursos/firmas/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:administracion/recursos/firmas/buscar');
        $this->requireLogin();
    }

    public function buscar(): void
    {
        $this->requirePermission('r', json: false);

        $this->page('Buscar firmas pdf', 'Firmas/buscar.js', $this->toolbar()->link('new', 'crear', $this->canCreate())->action('duplicate')->link('back', '../../../inicio'), [
            'modulos' => $this->catalog()->searchableModules(),
            'modifica' => $this->can('u'),
        ]);
    }

    public function crear(): void
    {
        if (! $this->canCreate()) {
            header('location: '.URL);
            die();
        }

        $this->page('Crear firma pdf', 'Firmas/formulario.js', $this->toolbar()->action('save')->link('search', 'buscar', $this->can('r'))->action('duplicate')->link('back', 'buscar'), ['id' => 0]);
    }

    public function ver(string $id = ''): void
    {
        $this->requirePermission('r', json: false);
        $last = $this->catalog()->lastId();
        if ($this->catalog()->find((int) $id) === null) {
            header('location: '.URL.self::BASE_URL.($last === 0 ? 'buscar' : "ver/{$last}"));
            die();
        }

        $this->page('Ver firma pdf', 'Firmas/formulario.js', $this->toolbar()
            ->link('new', 'crear', $this->canCreate())
            ->action('save', $this->can('u'))
            ->link('search', 'buscar')
            ->action('duplicate')
            ->link('back', 'buscar?documento='.(int) $id), ['id' => (int) $id]);
    }

    /**
     * POST codigo, texto, modulo, pagina y por_pagina.
     */
    public function busqueda(): void
    {
        $this->requirePermission('r');

        $this->respond(['status' => true, ...$this->catalog()->search($_POST)]);
    }

    /**
     * POST id (0 para uno nuevo): sus datos, sus firmantes y los módulos.
     */
    public function datos(): void
    {
        $id = (int) self::input('id');
        $this->requirePermission($id === 0 ? 'w' : 'r');
        $firma = $id === 0
            ? ['nombre' => '', 'modulo' => '', 'fecha' => self::now()->format('Y-m-d'), 'estado' => '1', 'firmantes' => []]
            : $this->catalog()->find($id);
        if ($firma === null) {
            $this->respond(['status' => false, 'msg' => FirmaRecorder::NOT_FOUND]);
        }

        $this->respond([
            'status' => true,
            'firma' => $firma,
            'modulos' => $this->catalog()->modules($id === 0 ? null : (int) $firma['modulo']),
            ...($id === 0 ? [] : $this->catalog()->neighbors($id)),
        ]);
    }

    /**
     * POST search, limite_pagina y pagina_actual: los usuarios que pueden firmar.
     */
    public function usuarios(): void
    {
        $this->requirePermission('r');

        $this->respond(['status' => true, ...$this->catalog()->candidates($_POST, (int) $_SESSION['id'])]);
    }

    /**
     * POST id (0 para uno nuevo) y los campos de FirmaForm::fromInput().
     */
    public function guardar(): void
    {
        $id = (int) self::input('id');
        if ($id === 0 && ! $this->canCreate()) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        if ($id !== 0) {
            $this->requirePermission('u');
        }
        $audit = $this->auditContext();
        $recorder = new FirmaRecorder(Database::connection(), $this->catalog());

        $response = $this->attempt(static function () use ($id, $audit, $recorder): array {
            $form = FirmaForm::fromInput($_POST);
            if ($id === 0) {
                return ['id' => $recorder->create($form, $audit), 'msg' => 'Datos guardados.'];
            }

            return ['id' => $id, 'msg' => $recorder->update($id, $form, $audit) ? 'Datos actualizados.' : 'No había cambios por guardar.'];
        });
        $this->respond(['status' => true, ...$response]);
    }

    /**
     * Los documentos los imprime el código de cada módulo: solo los agrega el
     * administrador principal, como en la pantalla anterior.
     */
    private function canCreate(): bool
    {
        return $this->can('w') && (int) $_SESSION['id'] === UsuarioRecorder::MAIN_ADMIN;
    }

    private function catalog(): FirmaRepository
    {
        return new FirmaRepository(Database::connection(), $this->accounts());
    }
}
