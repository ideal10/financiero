<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Database;
use App\Search\SearchInput;
use Modules\Almacen\Kardex\Catalogo;
use Modules\Almacen\Kardex\Cifras;
use Modules\Almacen\Kardex\CorreccionRecorder;
use Modules\Almacen\Kardex\DatosDocumento;
use Modules\Almacen\Kardex\DocumentoRecorder;
use Modules\Almacen\Kardex\DocumentoRepository;
use Modules\Almacen\Kardex\DocumentoSearch;
use Modules\Almacen\Kardex\EstadoDocumento;
use Modules\Almacen\Kardex\Input;
use Modules\Contabilidad\Comprobante\ComprobantePickerSearch;

/**
 * Kardex > Documentos: las entradas, salidas y traslados, con su reversión y
 * su anulación.
 */
class KardexDocumentosController extends PantallaKardexController
{
    private const string HERE = 'documentos/';

    public function buscar(): void
    {
        $this->authorizePage('r');

        $this->page('Buscar Documentos del kardex', 'buscar.js', 'documentos', $this->closing($this->toolbar(self::HERE)->link('new', 'crear', $this->can('w'))), [
            'tipos' => $this->allTypes(), 'bodegas' => $this->catalogos()->options(Catalogo::Bodegas, false), 'estados' => EstadoDocumento::options(),
        ]);
    }

    public function crear(): void
    {
        $this->authorizePage('w');

        $this->page('Crear Documento del kardex', 'documento.js', 'documentos', $this->toolbar(self::HERE)
            ->link('new', 'crear')->action('save')->custom('confirm', 'Confirmar', 'check')->link('search', 'buscar')->windows(self::module())->link('back', 'buscar'), ['documento' => null, 'editable' => true] + $this->formOptions());
    }

    public function ver(string $id): void
    {
        $this->authorizePage('r');

        $documento = $this->documentos()->find((int) $id) ?? $this->notFound();
        $isDraft = $documento['estado'] === EstadoDocumento::Borrador->value;
        $isEditable = $isDraft && $this->can('u');
        $canCorrect = $documento['estado'] === EstadoDocumento::Confirmado->value && $documento['accion'] === 'normal' && $this->can('d');
        $this->page(($isEditable ? 'Editar' : 'Ver').' Documento del kardex', 'documento.js', 'documentos', $this->toolbar(self::HERE)
            ->link('new', 'crear', $this->can('w'))
            ->action('save', $isEditable)->custom('confirm', 'Confirmar', 'check', $isEditable)
            ->link('search', 'buscar')
            ->custom('reverse', 'Revertir', 'refresh', $canCorrect && $documento['naturaleza'] !== 'traslado')
            ->action('void', $canCorrect || ($isDraft && $this->can('d')))
            ->windows(self::module())
            ->link('back', "buscar?documento={$documento['id']}"), [
                'documento' => $documento, 'editable' => $isEditable, 'vecinos' => $this->documentos()->neighbours($documento['tipo_id'], $documento['numero']),
            ] + $this->formOptions());
    }

    /**
     * POST los filtros de DocumentoSearch.
     */
    public function getBusqueda(): void
    {
        $this->authorizeJson('r');

        $found = $this->documentos()->search(DocumentoSearch::fromInput($_POST));
        $this->respond(['status' => true, 'data' => $found['filas'], 'total' => $found['total'], 'paginas' => $found['paginas'], 'estados' => $found['estados']]);
    }

    /**
     * POST tipo y numero: el id de ese documento.
     */
    public function getNumero(): void
    {
        $this->authorizeJson('r');

        $read = new SearchInput($_POST);
        $id = $this->documentos()->idOf($read->number('tipo') ?? 0, $read->number('numero') ?? 0);
        $this->respond($id === null ? ['status' => false, 'msg' => 'No hay un documento con ese número.'] : ['status' => true, 'id' => $id]);
    }

    /**
     * POST search, limite_pagina y pagina_actual.
     */
    public function getArticulos(): void
    {
        $this->authorizeJson('r');

        $found = $this->catalogos()->articulos(...self::picker());
        $this->respondPicker($found['filas'], $found['paginacion']);
    }

    /**
     * POST search, limite_pagina y pagina_actual.
     */
    public function getTerceros(): void
    {
        $this->authorizeJson('r');

        $found = (new ComprobantePickerSearch(Database::connection()))->thirdParties(...self::picker());
        $this->respondPicker($found['rows'], $found['pagination']);
    }

    /**
     * POST naturaleza y flujo de la devolución, search, limite_pagina y pagina_actual.
     */
    public function getDevolvibles(): void
    {
        $this->authorizeJson('r');

        $read = new SearchInput($_POST);
        $flujo = $this->registro()->parametros()->separaFlujos ? ($read->choice('flujo', DatosDocumento::FLUJOS) ?: 'contable') : 'contable';
        $found = $this->documentos()->returnables($read->text('naturaleza'), $flujo, ...self::picker());
        $this->respondPicker($found['filas'], $found['paginacion']);
    }

    /**
     * POST articulo, bodega y flujo.
     */
    public function getExistencia(): void
    {
        $this->authorizeJson('r');

        $read = new SearchInput($_POST);
        $flujo = $this->registro()->parametros()->separaFlujos ? ($read->choice('flujo', DatosDocumento::FLUJOS) ?: 'contable') : 'contable';
        $this->respond(['status' => true] + $this->documentos()->existencia($read->number('articulo') ?? 0, $read->number('bodega') ?? 0, $flujo));
    }

    /**
     * POST id (vacío para crear), confirmar, aceptados (los avisos, con comas) y
     * los campos de DatosDocumento::fromInput().
     */
    public function guardar(): void
    {
        $read = new Input($_POST);
        $this->authorizeJson($read->id('id') === null ? 'w' : 'u');

        $this->attempt(function () use ($read): array {
            $id = (new DocumentoRecorder($this->registro()))->save($read->id('id'), DatosDocumento::fromInput($_POST), $read->flag('confirmar'), $read->words('aceptados'));
            $nombre = $this->documentos()->find($id)['nombre'];

            return ['id' => $id, 'msg' => $read->flag('confirmar') ? "Se confirmó {$nombre}: ya movió el kardex." : "Se guardó {$nombre} como borrador: todavía no mueve el kardex."];
        });
    }

    /**
     * POST id y motivo: anula un borrador.
     */
    public function descartar(): void
    {
        $this->authorizeJson('d');

        $this->attempt(function (): array {
            $read = new Input($_POST);
            (new DocumentoRecorder($this->registro()))->discard($read->id('id') ?? 0, $read->required('motivo', 'el motivo', 500));

            return ['msg' => 'Borrador anulado.'];
        });
    }

    /**
     * POST id, fecha, motivo, llave, autorizado y cantidades: [{movimiento, cantidad}] en JSON.
     */
    public function revertir(): void
    {
        $this->authorizeJson('d');

        $this->attempt(function (): array {
            $read = new Input($_POST);
            $cantidades = [];
            foreach ($read->rows('cantidades') as $fila) {
                $cantidad = $fila->number('cantidad', 'la cantidad', Cifras::CANTIDAD, 2);
                if ($cantidad > 0) {
                    $cantidades[$fila->id('movimiento') ?? 0] = $cantidad;
                }
            }
            $id = $this->correcciones()->reverse($read->id('id') ?? 0, $cantidades, $read->date('fecha'), $read->required('motivo', 'el motivo', 500), DatosDocumento::llave($read), $read->flag('autorizado'));

            return ['id' => $id, 'msg' => $this->documentos()->find($id)['nombre'].' guardada.'];
        });
    }

    /**
     * POST id, fecha, motivo, llave y autorizado.
     */
    public function anular(): void
    {
        $this->authorizeJson('d');

        $this->attempt(function (): array {
            $read = new Input($_POST);
            $id = $this->correcciones()->annul($read->id('id') ?? 0, $read->date('fecha'), $read->required('motivo', 'el motivo', 500), DatosDocumento::llave($read), $read->flag('autorizado'));

            return ['id' => $read->id('id'), 'msg' => 'Documento anulado con '.$this->documentos()->find($id)['nombre'].'.'];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'tipos' => $this->catalogos()->options(Catalogo::Tipos), 'bodegas' => $this->catalogos()->options(Catalogo::Bodegas), 'parametros' => $this->registro()->parametros()->toRow(),
            'llave' => bin2hex(random_bytes(16)),
        ];
    }

    /**
     * Los tipos para buscar, también los de las correcciones.
     *
     * @return list<array{id: int, nombre: string}>
     */
    private function allTypes(): array
    {
        return Database::connection()->table(Catalogo::Tipos->table())->orderBy('nombre')->get(['id', 'nombre'])->map(static fn (object $row): array => ['id' => (int) $row->id, 'nombre' => (string) $row->nombre])->all();
    }

    private function documentos(): DocumentoRepository
    {
        return new DocumentoRepository(Database::connection());
    }

    private function correcciones(): CorreccionRecorder
    {
        return new CorreccionRecorder($this->registro());
    }
}
