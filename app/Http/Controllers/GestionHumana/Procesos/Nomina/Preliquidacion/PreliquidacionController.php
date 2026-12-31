<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Preliquidacion;

use App\Database;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaController;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\GestionHumana\Contrato\MesContrato;
use Modules\GestionHumana\Contrato\NominaDelMes;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Preliquidacion\Aportes;
use Modules\GestionHumana\Preliquidacion\CalculoPreliquidacion;
use Modules\GestionHumana\Preliquidacion\HorasPreliquidacion;
use Modules\GestionHumana\Preliquidacion\PreliquidacionEncontrada;
use Modules\GestionHumana\Preliquidacion\PreliquidacionesSpreadsheet;
use Modules\GestionHumana\Preliquidacion\PreliquidacionFinder;
use Modules\GestionHumana\Preliquidacion\PreliquidacionForm;
use Modules\GestionHumana\Preliquidacion\PreliquidacionReader;
use Modules\GestionHumana\Preliquidacion\PreliquidacionRecorder;
use Modules\GestionHumana\Preliquidacion\PreliquidacionSearch;
use Modules\GestionHumana\Preliquidacion\TipoHora;
use Modules\GestionHumana\Preliquidacion\VariablesPreliquidacion;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\Prestacion\Prestacion;
use Modules\GestionHumana\Prestacion\PrestacionesPreliquidacion;

/** Lo que gana cada persona en un mes, antes de liquidarlo (docs/es/gestion-humana/preliquidacion.md). */
class PreliquidacionController extends NominaController
{
    public function buscar(): void
    {
        $this->pagina('r', 'Preliquidacion/buscar', 'Buscar preliquidación', $this->barra()
            ->link('new', 'preliquidacion/crear', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), [
                'estados' => PreliquidacionEncontrada::ESTADOS,
                'variables' => VariablesPreliquidacion::leer(Database::connection())->opciones(),
            ]);
    }

    public function crear(): void
    {
        $this->pagina('w', 'Preliquidacion/crear', 'Crear preliquidación', $this->barra()
            ->action('save')
            ->link('search', 'preliquidacion/buscar')
            ->windows(self::MODULO)
            ->link('back', 'preliquidacion/buscar'), $this->pantalla());
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        if (!(new PreliquidacionReader(Database::connection()))->existe((int) $id)) {
            header("location: ".URL."/gestion-humana/procesos/nomina/preliquidacion/buscar");
            die();
        }
        $editable = (bool) checkPermiso("u", self::OPCION);
        $cambiaEstado = (bool) checkPermiso("d", self::OPCION);
        $this->pagina('r', 'Preliquidacion/ver', ($editable ? 'Editar' : 'Ver').' preliquidación', $this->barra()
            ->link('new', 'preliquidacion/crear', checkPermiso("w", self::OPCION))
            ->action('save', $editable)
            ->custom('anular', 'Anular', 'power', $cambiaEstado)
            ->custom('activar', 'Activar', 'power', $cambiaEstado)
            ->action('delete', $cambiaEstado)
            ->link('search', 'preliquidacion/buscar')
            ->windows(self::MODULO)
            ->link('back', 'preliquidacion/buscar?documento='.(int) $id), $this->pantalla() + ['id' => (int) $id]);
    }

    /** POST los filtros: la página de las que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new PreliquidacionFinder(Database::connection()))->buscar(PreliquidacionSearch::fromInput($_POST));
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (PreliquidacionEncontrada $una): array => $una->fila(), $busqueda['preliquidaciones']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
        ]);
    }

    /** POST los filtros: el Excel de todas las que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = PreliquidacionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $excel = new PreliquidacionesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            (new PreliquidacionFinder(Database::connection()))->buscar($search)['preliquidaciones'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $this->descargar($excel->build(), PreliquidacionesSpreadsheet::ARCHIVO);
    }

    /** POST: las variables que se pueden pagar y las normas, por variable. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $db = Database::connection();
        $this->exigirActualizada();
        $normas = new NormaRepository($db);
        $prestaciones = [];
        foreach (Prestacion::cases() as $prestacion) {
            $prestaciones[$prestacion->value] = $normas->catalogo($prestacion->norma())[$prestacion->norma()->value];
        }
        $this->responder([
            "status" => true,
            "variables" => VariablesPreliquidacion::leer($db)->opciones(),
            "normas" => [
                "sueldo" => $normas->catalogo(ConceptoNorma::Transporte, ConceptoNorma::Alimentacion, ConceptoNorma::Encargo),
                "horas" => $normas->catalogo(ConceptoNorma::HorasExtras, ConceptoNorma::HorasMensuales),
                "prestaciones" => $prestaciones,
            ],
        ]);
    }

    /** POST mes (AAAA-MM) e id (0, una nueva): los contratos de ese mes, para agregarles pagos, y las horas mensuales. */
    public function contratos(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $db = Database::connection();
            $mes = PreliquidacionForm::fromInput($_POST, false)->mes;

            return [
                "contratos" => array_map(static fn (MesContrato $contrato): array => [
                    'code' => $contrato->id, 'name' => $contrato->nombre, 'documento' => $contrato->documento, 'cargo' => $contrato->nombreCargo, 'salario' => $contrato->salario, 'retiro' => $contrato->retiro, 'dias' => $contrato->dias(),
                ], array_values((new NominaDelMes($db))->contratos($mes))),
                "horasMensuales" => (new HorasPreliquidacion($db))->de($mes->anio, $this->entero('id')),
            ];
        });
    }

    /** POST id: la guardada, con sus vecinas. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $preliquidaciones = new PreliquidacionReader(Database::connection());

            return ["preliquidacion" => $preliquidaciones->leer($this->entero('id')),"vecinos" => $preliquidaciones->vecinos($this->entero('id'))];
        });
    }

    /** POST id (0, una nueva) y datos (JSON, lo de PreliquidacionForm): los renglones con sus valores. */
    public function calcular(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(fn (): array => ["calculo" => (new CalculoPreliquidacion(Database::connection()))->de(PreliquidacionForm::fromInput($this->datosEscritos(), false), $this->entero('id'))->filas()]);
    }

    /** POST id (0, una nueva) y datos (JSON, lo de PreliquidacionForm). */
    public function guardar(): never
    {
        $id = $this->entero('id');
        $this->exigirPermiso($id === 0 ? "w" : "u");
        $this->exigirActualizada();
        $this->intentar(function () use ($id): array {
            $recorder = new PreliquidacionRecorder(Database::connection());
            $form = PreliquidacionForm::fromInput($this->datosEscritos());
            $id = $id === 0 ? $recorder->crear($form, $this->auditoria()) : ($recorder->editar($id, $form, $this->auditoria()) ? $id : 0);

            return ["msg" => $id === 0 ? "No había cambios para guardar." : "Se guardó la preliquidación $id.","id" => $id];
        });
    }

    /** POST id y activo (1 o 0). */
    public function estado(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            $activar = $this->texto('activo') === '1';
            (new PreliquidacionRecorder(Database::connection()))->cambiarEstado($this->entero('id'), $activar, $this->auditoria());

            return ["msg" => $activar ? 'Se activó.' : 'Se anuló.'];
        });
    }

    /** POST id. */
    public function eliminar(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            (new PreliquidacionRecorder(Database::connection()))->eliminar($this->entero('id'), $this->auditoria());

            return ["msg" => 'Se eliminó la preliquidación '.$this->entero('id').'.'];
        });
    }

    /** @return array<array-key, mixed> */
    private function datosEscritos(): array
    {
        return (array) json_decode($this->texto('datos'), true);
    }

    /** Las columnas las agrega una migración que corre al abrir la página de ingreso: a quien ya había entrado le faltan. */
    private function exigirActualizada(): void
    {
        if (!(new PrestacionesPreliquidacion(Database::connection()))->actualizada()) {
            $this->responder(["status" => false,"msg" => "Hay una actualización pendiente. Cierre la sesión y vuelva a entrar para aplicarla."]);
        }
    }

    /** @return array{aportes: list<array{value: string, label: string}>, horas: list<array{value: string, label: string, factor: float}>} */
    private function pantalla(): array
    {
        return [
            'aportes' => Aportes::opciones(),
            'horas' => array_map(static fn (TipoHora $tipo): array => ['value' => $tipo->value, 'label' => $tipo->nombre(), 'factor' => $tipo->factor()], TipoHora::cases()),
        ];
    }
}
