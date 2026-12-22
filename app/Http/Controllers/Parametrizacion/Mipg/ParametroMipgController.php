<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use Modules\Mipg\InvalidParametroMipg;

/**
 * What the simple settings of Parametrización › MIPG share (Archivo Anexo,
 * Áreas, Dependencias Entidad, Cargos Administrativos, Asignación de
 * Cargos): buscar with the switch of the status, crear, and ver, which also
 * edits. Each screen gives its texts and its Modules\Mipg classes; the views are
 * Vistas/Parametrizacion/Mipg/Parametros and the script of each screen
 * builds on assets/js/Parametrizacion/Mipg/parametro.js.
 *
 * The permissions are those the legacy pages asked for: r to search and
 * open, w to create, u to edit and to switch the status.
 */
abstract class ParametroMipgController extends PantallaMipgController
{
    protected const string TITLE = '';

    /** The screen's script and form fields: `<name>.js` and `_<name>.php`. */
    protected const string NAME = '';

    /** The columns of buscar between the code and the status, title => key of the row. */
    protected const array COLUMNS = [];

    /**
     * Every record, in the order of the legacy listing.
     *
     * @return list<array<string, mixed>>  with code and active
     */
    abstract protected function all(): array;

    /**
     * @return array<string, mixed>|null
     */
    abstract protected function find(string $code): ?array;

    /**
     * Creates the record the request brings, or edits $code.
     *
     * @return string its code
     *
     * @throws InvalidParametroMipg
     */
    abstract protected function save(?string $code): string;

    /**
     * @throws InvalidParametroMipg
     */
    abstract protected function changeStatus(string $code, bool $active): void;

    /**
     * What the form chooses from.
     *
     * @return array<string, mixed>
     */
    protected function options(): array
    {
        return [];
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => $this->url('crear')],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'atras' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
        ];
        $data['columnas'] = static::COLUMNS;
        $data['editable'] = $this->can('u');
        $this->render('buscar', 'Buscar', 3, $data);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => $this->url('crear')],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('crear')],
            'atras' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ];
        $data['editable'] = true;
        $this->render('formulario', 'Crear', 1, $data);
    }

    /**
     * The record, editable with the permission to.
     */
    public function ver(string $codigo): void
    {
        $this->requirePermission('r');

        $exists = $this->find($codigo) !== null;
        $data['editable'] = $exists && $this->can('u');
        $data['consecutivo'] = htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8');
        $search = $this->url('buscar').($exists ? '?codigo='.rawurlencode($codigo) : '');
        $data['botones'] = [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => $this->url('crear')],
            'guardar' => ['mostrar' => $data['editable'], 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('ver/'.rawurlencode($codigo))],
            'atras' => ['mostrar' => true, 'url' => $search],
        ];
        $this->render('formulario', 'Ver', 2, $data);
    }

    public function getListado(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->all()]);
    }

    /**
     * What the form of a new record needs.
     */
    public function getOpciones(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'opciones' => $this->options()]);
    }

    /**
     * POST codigo: the record, its neighbors in the listing and what its
     * form chooses from.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $code = $this->text('codigo');
        $record = $this->find($code);
        if ($record === null) {
            $this->respond(['status' => false, 'msg' => "No existe un registro con el código {$code}."]);
        }

        $codes = array_column($this->all(), 'code');
        $index = (int) array_search($code, $codes, true);
        $this->respond([
            'status' => true,
            'registro' => $record,
            'vecinos' => ['previous' => $codes[$index - 1] ?? null, 'next' => $codes[$index + 1] ?? null],
            'opciones' => $this->options(),
        ]);
    }

    /**
     * POST the form; with codigo it edits that record.
     */
    public function guardar(): void
    {
        $code = $this->text('codigo');
        $isNew = $code === '';
        $this->requirePermission($isNew ? 'w' : 'u', json: true);

        try {
            $code = $this->save($isNew ? null : $code);
        } catch (InvalidParametroMipg $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $isNew ? "Guardado con el código {$code}." : "Modificado el código {$code}.", 'codigo' => $code]);
    }

    /**
     * POST codigo and activo (1 or 0).
     */
    public function estado(): void
    {
        $this->requirePermission('u', json: true);
        $input = $this->validate($_POST, ['codigo' => 'required|string', 'activo' => 'required|in:0,1']);

        try {
            $this->changeStatus($input['codigo'], $input['activo'] === '1');
        } catch (InvalidParametroMipg $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Estado actualizado.']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = static::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['formulario'] = '_'.static::NAME.'.php';
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = 'Parametrizacion/Mipg/'.static::NAME.'.js';
        $this->view->getView($this, 'Parametrizacion/Mipg/Parametros/'.$view, $data, true);
    }

    private function url(string $page): string
    {
        return URL.'/'.dirname(static::OPTION).'/'.$page;
    }
}
