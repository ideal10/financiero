<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Pagos;

use App\Database;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaController;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Pago\EstadoPago;
use Modules\GestionHumana\Pago\PagoEncontrado;
use Modules\GestionHumana\Pago\PagoFinder;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\Pago\PagoRecorder;
use Modules\GestionHumana\Pago\PagoSearch;
use Modules\GestionHumana\Pago\PagosSpreadsheet;
use Modules\GestionHumana\Pago\PropuestaPago;

/** El pago de una preliquidación y su retroactivo (docs/es/gestion-humana/liquidacion.md). */
class PagosController extends NominaController
{
    /** Lo que la pantalla muestra de cada fila. */
    private const array CAMPOS = [
        'renglon', 'type', 'contrato_id', 'documento', 'nombre_tercero', 'tipo_pago', 'nombre', 'salario', 'salario_anterior', 'dias', 'total', 'valor_ibc',
        'valor_salud_empleado', 'valor_pension_empleado', 'valor_fondo', 'valor_retencion', 'valor_descuento', 'valor_total_descuentos', 'valor_neto',
    ];

    public function buscar(): void
    {
        $this->pagina('r', 'Pagos/buscar', 'Buscar pago de empleados', $this->barra()
            ->link('new', 'pagos/crear', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), ['estados' => EstadoPago::labels(), 'tipos' => PagoEncontrado::TIPOS]);
    }

    /** ?tipo=retroactivo lo deja escogido: así llegan los enlaces de la opción que había aparte. */
    public function crear(): void
    {
        $tipo = ($_GET['tipo'] ?? '') === PagoEncontrado::RETROACTIVO ? PagoEncontrado::RETROACTIVO : PagoEncontrado::NOMINA;
        $this->pagina('w', 'Pagos/crear', 'Crear pago de empleados', $this->barra()
            ->action('save')
            ->link('search', 'pagos/buscar')
            ->windows(self::MODULO)
            ->link('back', 'pagos/buscar'), ['tipo' => $tipo]);
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        if (!(new PagoReader(Database::connection()))->existe((int) $id)) {
            header("location: ".URL."/gestion-humana/procesos/nomina/pagos/buscar");
            die();
        }
        $editable = (bool) checkPermiso("u", self::OPCION);
        $this->pagina('r', 'Pagos/ver', ($editable ? 'Editar' : 'Ver').' pago de empleados', $this->barra()
            ->link('new', 'pagos/crear', checkPermiso("w", self::OPCION))
            ->action('save', $editable)
            ->custom('anular', 'Anular', 'power', (bool) checkPermiso("d", self::OPCION))
            ->link('search', 'pagos/buscar')
            ->action('pdf')
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'pagos/buscar?documento='.(int) $id), ['id' => (int) $id]);
    }

    /** POST los filtros: la página de los que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new PagoFinder(Database::connection()))->buscar(PagoSearch::fromInput($_POST));
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (PagoEncontrado $uno): array => $uno->fila(), $busqueda['pagos']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
        ]);
    }

    /** POST los filtros: el Excel de todos los que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = PagoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $excel = new PagosSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            (new PagoFinder(Database::connection()))->buscar($search)['pagos'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $this->descargar($excel->build(), PagosSpreadsheet::ARCHIVO);
    }

    /** POST: las preliquidaciones que se pueden pagar, de cada tipo, y las normas. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(static function (): array {
            $pagos = new PagoReader(Database::connection());

            return [
                "preliquidaciones" => [PagoEncontrado::NOMINA => $pagos->disponibles(false), PagoEncontrado::RETROACTIVO => $pagos->disponibles(true)],
                "normas" => (new NormaRepository(Database::connection()))->catalogo(
                    ConceptoNorma::Retroactivos,
                    ConceptoNorma::BaseCotizacion,
                    ConceptoNorma::Salud,
                    ConceptoNorma::Pension,
                    ConceptoNorma::FondoSolidaridad,
                    ConceptoNorma::RedondeoAportes,
                ),
            ];
        });
    }

    /** POST id: el guardado, con sus vecinos. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $pagos = new PagoReader(Database::connection());
            $pago = $pagos->leer($this->entero('id'));

            return ["pago" => $pago === null ? null : ['filas' => $this->filas($pago['filas'])] + $pago,"vecinos" => $pagos->vecinos($this->entero('id'))];
        });
    }

    /** POST preliquidacion y tipo: lo que se le pagaría a cada persona. */
    public function calcular(): never
    {
        $this->exigirPermiso("w");
        $this->intentar(function (): array {
            $propuesta = (new PropuestaPago(Database::connection()))->de($this->entero('preliquidacion'), $this->esRetroactivo());

            return ['filas' => $this->filas($propuesta['filas'])] + $propuesta;
        });
    }

    /** POST id (0, uno nuevo), preliquidacion, tipo, fecha y filas (JSON). En uno guardado solo cambian los aportes escritos. */
    public function guardar(): never
    {
        $id = $this->entero('id');
        $this->exigirPermiso($id === 0 ? "w" : "u");
        $this->intentar(function () use ($id): array {
            $pagos = new PagoRecorder(Database::connection());
            $filas = array_values(array_filter((array) json_decode($this->texto('filas'), true), is_array(...)));
            if ($id === 0) {
                $id = $pagos->crear($this->entero('preliquidacion'), $this->esRetroactivo(), $this->texto('fecha'), $filas, $this->auditoria());

                return ["msg" => "Se guardó la liquidación $id.","id" => $id];
            }

            return ["msg" => $pagos->editar($id, $filas, $this->auditoria()) ? 'Se guardaron los cambios.' : 'No hay cambios para guardar.',"id" => $id];
        });
    }

    /** POST id: lo anula. */
    public function anular(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            (new PagoRecorder(Database::connection()))->anular($this->entero('id'), $this->auditoria());

            return ["msg" => 'Se anuló.'];
        });
    }

    /** POST id: el PDF de uno guardado. */
    public function pdf(): never
    {
        $this->documento()->pdf((string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        die();
    }

    /** POST id: el Excel de uno guardado. */
    public function detalle(): never
    {
        $documento = $this->documento();
        $this->descargar($documento->excel($this->ahora()->format('d/m/Y H:i')), "liquidacion_{$this->entero('id')}.xlsx");
    }

    private function documento(): DocumentoPago
    {
        $this->exigirPermiso("r");

        return DocumentoPago::de($this->entero('id')) ?? $this->responder(["status" => false,"msg" => "La liquidación no existe."]);
    }

    private function esRetroactivo(): bool
    {
        return $this->texto('tipo') === PagoEncontrado::RETROACTIVO;
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return list<array<string, mixed>>  con `suma` en false si ya se había pagado
     */
    private function filas(array $filas): array
    {
        $campos = array_flip(self::CAMPOS);

        return array_map(static fn (array $fila): array => array_intersect_key($fila, $campos) + ['suma' => !PagoReader::yaSePago($fila)], $filas);
    }
}
