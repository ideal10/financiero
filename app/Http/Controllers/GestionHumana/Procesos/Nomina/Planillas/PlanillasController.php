<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Planillas;

use AMS\Payroll;
use App\Database;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaController;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Pago\EstadoPago;
use Modules\GestionHumana\PlanillaAportes\ComparacionOperador;
use Modules\GestionHumana\PlanillaAportes\PlanillaEncontrada;
use Modules\GestionHumana\PlanillaAportes\PlanillaFinder;
use Modules\GestionHumana\PlanillaAportes\PlanillaReader;
use Modules\GestionHumana\PlanillaAportes\PlanillaRecorder;
use Modules\GestionHumana\PlanillaAportes\PlanillaSearch;
use Modules\GestionHumana\PlanillaAportes\PlanillasSpreadsheet;
use Modules\GestionHumana\PlanillaAportes\PropuestaPlanilla;
use RuntimeException;

/** La planilla de aportes y su comparación con el archivo del operador (docs/es/gestion-humana/planilla.md). */
class PlanillasController extends NominaController
{
    /** Lo que la pantalla muestra de cada fila. */
    private const array CAMPOS = [
        'renglon', 'type', 'contrato_id', 'documento', 'nombre_tercero', 'tipo_pago', 'nombre', 'salario', 'dias', 'total', 'valor_ibc', 'valor_ibc_para', 'valor_arl', 'valor_salud_empleado', 'valor_salud_empresa',
        'valor_pension_empleado', 'valor_pension_empresa', 'valor_fondo', 'valor_aporte_ccf', 'valor_aporte_sena', 'valor_aporte_icbf', 'valor_aporte_inst', 'valor_aporte_esap', 'valor_neto', 'valor_empleado', 'resultado',
    ];

    public function buscar(): void
    {
        $this->pagina('r', 'Planillas/buscar', 'Buscar planilla', $this->barra()
            ->link('new', 'planilla/crear', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), ['estados' => EstadoPago::labels()]);
    }

    public function crear(): void
    {
        $this->pagina('w', 'Planillas/crear', 'Crear planilla', $this->barra()
            ->action('save')
            ->link('search', 'planilla/buscar')
            ->windows(self::MODULO)
            ->link('back', 'planilla/buscar'));
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        if (!(new PlanillaReader(Database::connection()))->existe((int) $id)) {
            header("location: ".URL."/gestion-humana/procesos/nomina/planilla/buscar");
            die();
        }
        $editable = (bool) checkPermiso("u", self::OPCION);
        $this->pagina('r', 'Planillas/ver', ($editable ? 'Editar' : 'Ver').' planilla', $this->barra()
            ->link('new', 'planilla/crear', checkPermiso("w", self::OPCION))
            ->action('save', $editable)
            ->custom('anular', 'Anular', 'power', (bool) checkPermiso("d", self::OPCION))
            ->link('search', 'planilla/buscar')
            ->action('pdf')
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'planilla/buscar?documento='.(int) $id), ['id' => (int) $id, 'cargue' => URL.'/hum-ams-raw_planillas']);
    }

    /** POST los filtros: la página de las que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new PlanillaFinder(Database::connection()))->buscar(PlanillaSearch::fromInput($_POST));
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (PlanillaEncontrada $una): array => $una->fila(), $busqueda['planillas']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
        ]);
    }

    /** POST los filtros: el Excel de todas las que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = PlanillaSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $excel = new PlanillasSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            (new PlanillaFinder(Database::connection()))->buscar($search)['planillas'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $this->descargar($excel->build(), PlanillasSpreadsheet::ARCHIVO);
    }

    /** POST: los pagos que no están en una planilla y las normas. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(static fn (): array => [
            "pagos" => (new PlanillaReader(Database::connection()))->disponibles(),
            "normas" => (new NormaRepository(Database::connection()))->catalogo(
                ConceptoNorma::BaseCotizacion,
                ConceptoNorma::Salud,
                ConceptoNorma::Pension,
                ConceptoNorma::FondoSolidaridad,
                ConceptoNorma::RedondeoAportes,
                ConceptoNorma::Arl,
                ConceptoNorma::Parafiscales,
            ),
        ]);
    }

    /** POST id: la guardada, con sus vecinas. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $planillas = new PlanillaReader(Database::connection());
            $planilla = $planillas->leer($this->entero('id'));

            return ["planilla" => $planilla === null ? null : ['filas' => $this->filas($planilla['filas'])] + $planilla,"vecinos" => $planillas->vecinos($this->entero('id'))];
        });
    }

    /** POST pagos (JSON): los aportes de cada persona. */
    public function calcular(): never
    {
        $this->exigirPermiso("w");
        $this->intentar(function (): array {
            $propuesta = (new PropuestaPlanilla(Database::connection()))->de($this->pagos());

            return ["filas" => $this->filas($propuesta['filas']),"avisos" => $propuesta['avisos']];
        });
    }

    /** POST id (0, una nueva), pagos (JSON), fecha y filas (JSON). En una guardada solo cambian los aportes escritos. */
    public function guardar(): never
    {
        $id = $this->entero('id');
        $this->exigirPermiso($id === 0 ? "w" : "u");
        $this->intentar(function () use ($id): array {
            $planillas = new PlanillaRecorder(Database::connection());
            $filas = array_values(array_filter((array) json_decode($this->texto('filas'), true), is_array(...)));
            if ($id === 0) {
                $id = $planillas->crear($this->pagos(), $this->texto('fecha'), $filas, $this->auditoria());

                return ["msg" => "Se guardó la planilla $id.","id" => $id];
            }

            return ["msg" => $planillas->editar($id, $filas, $this->auditoria()) ? 'Se guardaron los cambios.' : 'No hay cambios para guardar.',"id" => $id];
        });
    }

    /** POST id: la anula. */
    public function anular(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            (new PlanillaRecorder(Database::connection()))->anular($this->entero('id'), $this->auditoria());

            return ["msg" => 'Se anuló.'];
        });
    }

    /** POST id y mes (AAAA-MM): la planilla frente al archivo que se cargó de ese mes en AMS. */
    public function comparar(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $this->texto('mes'), $mes) !== 1) {
                throw new InvalidLiquidacion('Escoja el mes del archivo.', 'mes');
            }
            try {
                $archivo = (new Payroll())->getRawPayrollSheet((int) $mes[1], (int) $mes[2]);
            } catch (RuntimeException $e) {
                error_log('Planilla del operador: '.$e->getMessage());
                throw new InvalidLiquidacion('No se pudo consultar el archivo del operador en AMS. Inténtelo de nuevo en unos minutos.');
            }

            return [
                "hay_archivo" => $archivo !== [],
                "campos" => array_map(static fn (array $campo): string => $campo[0], ComparacionOperador::CAMPOS),
                "personas" => $archivo === [] ? [] : ComparacionOperador::de((new PlanillaReader(Database::connection()))->filas($this->entero('id')), array_values($archivo)),
            ];
        });
    }

    /** POST id: el PDF de una guardada. */
    public function pdf(): never
    {
        $this->documento()->pdf((string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        die();
    }

    /** POST id: el Excel de una guardada. */
    public function detalle(): never
    {
        $documento = $this->documento();
        $this->descargar($documento->excel($this->ahora()->format('d/m/Y H:i')), "planilla_{$this->entero('id')}.xlsx");
    }

    private function documento(): DocumentoPlanilla
    {
        $this->exigirPermiso("r");

        return DocumentoPlanilla::de($this->entero('id')) ?? $this->responder(["status" => false,"msg" => "La planilla no existe."]);
    }

    /** @return list<int> */
    private function pagos(): array
    {
        return array_values(array_map(intval(...), array_filter((array) json_decode($this->texto('pagos'), true), is_numeric(...))));
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return list<array<string, mixed>>
     */
    private function filas(array $filas): array
    {
        $campos = array_flip(self::CAMPOS);

        return array_map(static fn (array $fila): array => array_intersect_key($fila, $campos), $filas);
    }
}
