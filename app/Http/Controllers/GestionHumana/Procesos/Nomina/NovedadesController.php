<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina;

use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\GestionHumana\Contrato\ContratoNomina;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Novedad\CalculoNovedad;
use Modules\GestionHumana\Novedad\ClaseNovedad;
use Modules\GestionHumana\Novedad\NovedadesSpreadsheet;
use Modules\GestionHumana\Novedad\NovedadEncontrada;
use Modules\GestionHumana\Novedad\NovedadFinder;
use Modules\GestionHumana\Novedad\NovedadForm;
use Modules\GestionHumana\Novedad\NovedadReader;
use Modules\GestionHumana\Novedad\NovedadRecorder;
use Modules\GestionHumana\Novedad\NovedadSearch;

/** Vacaciones e Incapacidades, que se registran igual (docs/es/gestion-humana/{vacaciones,incapacidades}.md). */
abstract class NovedadesController extends NominaController
{
    abstract protected function clase(): ClaseNovedad;

    public function buscar(): void
    {
        $this->pagina('r', 'Novedades/buscar', 'Buscar '.$this->clase()->value, $this->barra()
            ->link('new', $this->ruta('crear'), checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), $this->pantalla() + [
                'estados' => NovedadEncontrada::ESTADOS,
                'cambiaEstado' => (bool) checkPermiso("d", self::OPCION),
            ]);
    }

    public function crear(): void
    {
        $this->pagina('w', 'Novedades/crear', 'Crear '.$this->uno(), $this->barra()
            ->action('save')
            ->link('search', $this->ruta('buscar'))
            ->windows(self::MODULO)
            ->link('back', $this->ruta('buscar')), $this->pantalla());
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        if (!(new NovedadReader(Database::connection(), $this->clase()))->existe((int) $id)) {
            header("location: ".URL."/gestion-humana/procesos/nomina/".$this->ruta('buscar'));
            die();
        }
        $editable = (bool) checkPermiso("u", self::OPCION);
        $cambiaEstado = (bool) checkPermiso("d", self::OPCION);
        $this->pagina('r', 'Novedades/ver', ($editable ? 'Editar ' : 'Ver ').$this->uno(), $this->barra()
            ->link('new', $this->ruta('crear'), checkPermiso("w", self::OPCION))
            ->action('save', $editable)
            ->custom('inactivar', 'Inactivar', 'power', $cambiaEstado)
            ->custom('activar', 'Activar', 'power', $cambiaEstado)
            ->link('search', $this->ruta('buscar'))
            ->windows(self::MODULO)
            ->link('back', $this->ruta('buscar').'?documento='.(int) $id), $this->pantalla() + ['id' => (int) $id]);
    }

    /** POST los filtros: la página de las que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new NovedadFinder(Database::connection()))->buscar(NovedadSearch::fromInput($this->clase(), $_POST));
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (NovedadEncontrada $novedad): array => $novedad->fila(), $busqueda['novedades']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
            "revisar" => $busqueda['revisar'],
        ]);
    }

    /** POST los filtros: el Excel de todas las que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = NovedadSearch::fromInput($this->clase(), [...$_POST, 'por_pagina' => '']);
        $excel = new NovedadesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            (new NovedadFinder(Database::connection()))->buscar($search)['novedades'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $this->descargar($excel->build(), $excel->fileName());
    }

    /** POST: los contratos que se pueden escoger y las normas. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $db = Database::connection();
        $this->responder(["status" => true,"contratos" => (new ContratoNomina($db))->elegibles($this->ahora()),"normas" => (new NormaRepository($db))->catalogo(...$this->clase()->normas())]);
    }

    /** POST id: la guardada, con sus vecinas. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $novedades = new NovedadReader(Database::connection(), $this->clase());
        $novedad = $novedades->leer($this->entero('id'));
        if ($novedad === null) {
            $this->responder(["status" => false,"msg" => "No existe."]);
        }
        $this->responder(["status" => true,"novedad" => $novedad,"vecinos" => $novedades->vecinos($novedad['id'])]);
    }

    /** POST id (0, una nueva) y datos (JSON, lo de NovedadForm): el salario y los días de cada mes. */
    public function calcular(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $db = Database::connection();
            $guardada = (new NovedadReader($db, $this->clase()))->guardada($this->entero('id'));

            return ["calculo" => (new CalculoNovedad($db))->de($this->form(), $guardada)->fila()];
        });
    }

    /** POST id (0, una nueva) y datos (JSON, lo de NovedadForm). */
    public function guardar(): never
    {
        $id = $this->entero('id');
        $this->exigirPermiso($id === 0 ? "w" : "u");
        $this->intentar(function () use ($id): array {
            $recorder = new NovedadRecorder(Database::connection(), $this->clase());
            $id = $id === 0 ? $recorder->crear($this->form(), $this->auditoria()) : ($recorder->editar($id, $this->form(), $this->auditoria()) ? $id : 0);

            return ["msg" => $id === 0 ? "No había cambios para guardar." : "Se guardó. Número $id.","id" => $id];
        });
    }

    /** POST id y activo (1 o 0). */
    public function estado(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            $activar = $this->texto('activo') === '1';
            (new NovedadRecorder(Database::connection(), $this->clase()))->cambiarEstado($this->entero('id'), $activar, $this->auditoria());

            return ["msg" => $activar ? 'Se activó.' : 'Se inactivó.'];
        });
    }

    private function form(): NovedadForm
    {
        return NovedadForm::fromInput($this->clase(), (array) json_decode($this->texto('datos'), true));
    }

    private function ruta(string $pagina): string
    {
        return $this->clase()->value.'/'.$pagina;
    }

    private function uno(): string
    {
        return $this->clase() === ClaseNovedad::Vacacion ? 'vacaciones' : 'incapacidad o licencia';
    }

    /** @return array{clase: string, tipos: array<string, string>, textos: array<string, string>}  en qué se diferencian las pantallas */
    private function pantalla(): array
    {
        return ['clase' => $this->clase()->value, 'tipos' => $this->clase()->tipos(), 'textos' => $this->clase()->textos()];
    }
}
