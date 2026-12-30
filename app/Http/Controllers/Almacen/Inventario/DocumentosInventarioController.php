<?php

namespace App\Http\Controllers\Almacen\Inventario;

use App\Database;
use Modules\Almacen\Inventario\Catalogo;
use Modules\Almacen\Inventario\DocumentoBorrador;
use Modules\Almacen\Inventario\DocumentoGuardado;
use Modules\Almacen\Inventario\DocumentoRepository;
use Modules\Almacen\Inventario\DocumentoSearch;
use Modules\Almacen\Inventario\EntradasPorRp;
use Modules\Almacen\Inventario\ExportacionInventario;
use Modules\Almacen\Inventario\InventarioRecorder;
use Modules\Almacen\Inventario\Lado;
use Modules\Almacen\Inventario\TipoMovimiento;
use Modules\Contabilidad\Comprobante\ComprobantePickerSearch;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;

/**
 * Las entradas, las salidas y los traslados del inventario: la misma pantalla,
 * con los tipos de documento de cada lado.
 */
abstract class DocumentosInventarioController extends PantallaInventarioController
{
    protected const Lado LADO = Lado::Entrada;

    /** "Entrada de Almacén", y en plural para Buscar. */
    protected const string NOMBRE = '';

    protected const string PLURAL = '';

    /**
     * GET documento (opcional): el que se marca al volver de Ver.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->page('Buscar '.static::PLURAL, 'documentos_buscar.js', $this->toolbar()->link('new', 'crear', $this->can('w'))->windows(URL.self::MODULO)->action('excel'), [
            'titulo' => 'Buscar '.static::PLURAL,
            'tipos' => DocumentoSearch::tipos(static::LADO),
            'bodegas' => $this->catalog()->buscar(Catalogo::Bodegas, '')['filas'],
        ]);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $this->page('Crear '.static::NOMBRE, 'documento_crear.js', $this->toolbar()->link('new', 'crear')->action('save')->link('search', 'buscar', $this->can('r'))->windows(URL.self::MODULO)->link('back', 'buscar'), [
            'titulo' => 'Crear '.static::NOMBRE,
            'lado' => static::LADO->value,
            'tipos' => array_map(fn (TipoMovimiento $tipo): array => [
                'value' => $tipo->value, 'label' => $tipo->label(), 'tercero' => $tipo->pideTercero(), 'dependencia' => $tipo->pideDependencia(), 'soporte' => $tipo->pideSoporte(), 'rp' => $tipo === TipoMovimiento::Compra,
                'comprobante' => $tipo->comprobante() !== null, 'contrapartidas' => $this->catalog()->contrapartidas($tipo),
            ], static::LADO->tiposManuales()),
        ] + $this->catalog()->opciones());
    }

    public function ver(string $id): void
    {
        $this->requirePermission('r');

        $this->page('Ver '.static::NOMBRE, 'documento_ver.js', $this->toolbar()->link('new', 'crear', $this->can('w'))->link('search', 'buscar')
            ->custom('reverse', 'Reversar', 'undo', $this->can('d'))->action('pdf')->windows(URL.self::MODULO)->action('back'), ['titulo' => 'Ver '.static::NOMBRE, 'id' => (int) $id]);
    }

    /**
     * POST los filtros de DocumentoSearch.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = DocumentoSearch::fromInput(static::LADO, $_POST);
        ['filas' => $rows, 'paginacion' => $pagination] = $this->documents()->search($search);
        $this->respond(['status' => true, 'data' => $rows, 'total' => $pagination->total, 'paginas' => $pagination->totalPages(), 'estados' => $this->documents()->statusTotals($search)]);
    }

    /**
     * POST id.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $document = $this->documents()->find(static::LADO, (int) self::text('id'));
        $this->respond($document === null ? ['status' => false, 'msg' => 'El documento no existe.'] : ['status' => true, 'documento' => $document]);
    }

    /**
     * POST tipo y numero: el id del documento al que van las flechas.
     */
    public function getNumero(): void
    {
        $this->requirePermission('r', json: true);

        $type = TipoMovimiento::tryFrom(self::text('tipo'));
        $id = $type === null ? null : $this->documents()->idDe($type, (int) self::text('numero'));
        $this->respond($id === null ? ['status' => false, 'msg' => 'No hay un documento con ese número.'] : ['status' => true, 'id' => $id]);
    }

    /**
     * POST bodega, control, search, limite_pagina y pagina_actual.
     */
    public function getArticulos(): void
    {
        $this->requirePermission('w', json: true);

        [$text, $perPage, $page] = self::picker();
        ['filas' => $rows, 'paginacion' => $pagination] = $this->catalog()->articulosPara(static::LADO, (int) self::text('bodega'), self::control(), $text, $perPage, $page);
        $this->respondPicker($rows, $pagination);
    }

    /**
     * POST articulo, bodega y control: las series y lotes que pueden salir.
     */
    public function getCapas(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->capas((int) self::text('articulo'), (int) self::text('bodega'), self::control())]);
    }

    /**
     * POST search, limite_pagina y pagina_actual: los RP de compras para el almacén.
     */
    public function getRegistros(): void
    {
        $this->requirePermission('w', json: true);

        ['filas' => $rows, 'paginacion' => $pagination] = (new EntradasPorRp(Database::connection()))->buscarRp(...self::picker());
        $this->respondPicker($rows, $pagination);
    }

    /**
     * POST search, limite_pagina y pagina_actual.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        ['rows' => $rows, 'pagination' => $pagination] = (new ComprobantePickerSearch(Database::connection()))->thirdParties(...self::picker());
        $this->respondPicker($rows, $pagination);
    }

    /**
     * POST search, limite_pagina y pagina_actual.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('w', json: true);

        ['rows' => $rows, 'pagination' => $pagination] = (new ComprobantePickerSearch(Database::connection()))->accounts(...self::picker());
        $this->respondPicker($rows, $pagination);
    }

    /**
     * POST el documento (DocumentoBorrador::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(fn (): array => self::saved($this->recorder()->registrar(DocumentoBorrador::fromInput($_POST, static::LADO)), 'Se guardó'));
    }

    /**
     * POST id, fecha y motivo.
     */
    public function reversar(): void
    {
        $this->requirePermission('d', json: true);
        $input = $this->validate($_POST, ['id' => 'required|integer', 'fecha' => 'required|date_format:Y-m-d', 'motivo' => 'required|string']);
        if ($this->documents()->find(static::LADO, (int) $input['id']) === null) {
            $this->respond(['status' => false, 'msg' => 'El documento no existe.']);
        }

        $this->save(fn (): array => self::saved($this->recorder()->reversar((int) $input['id'], (string) $input['fecha'], trim((string) $input['motivo'])), 'Se reversó con'));
    }

    /**
     * POST los filtros de DocumentoSearch: todas las páginas.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = DocumentoSearch::fromInput(static::LADO, ['pagina' => '1', 'por_pagina' => ''] + $_POST);
        $warehouses = array_column($this->catalog()->buscar(Catalogo::Bodegas, '')['filas'], 'nombre', 'id');
        $this->export(ExportacionInventario::documentos(static::PLURAL, $search->label($warehouses[$search->bodega] ?? ''), $this->documents()->search($search)['filas']), 'excel');
    }

    /**
     * POST id.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $document = $this->documents()->find(static::LADO, (int) self::text('id'));
        if ($document === null) {
            header('location: '.URL.'/'.static::option());
            die();
        }
        $this->export(ExportacionInventario::documento($document), 'pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private static function saved(DocumentoGuardado $document, string $done): array
    {
        $voucher = $document->comprobante === null ? '' : " Comprobante {$document->comprobante->type} - {$document->comprobante->number}.";

        return ['id' => $document->id, 'numero' => $document->numero, 'msg' => "{$done}: {$document->tipo->label()} {$document->numero}.{$voucher}"];
    }

    private function recorder(): InventarioRecorder
    {
        $connection = Database::mysqli();

        return new InventarioRecorder($connection, WriteGuard::forUser(new PeriodoCerrado($connection), (string) ($_SESSION['cedulausu'] ?? '')), $this->audit(), self::today());
    }

    private function documents(): DocumentoRepository
    {
        return new DocumentoRepository(Database::connection());
    }
}
