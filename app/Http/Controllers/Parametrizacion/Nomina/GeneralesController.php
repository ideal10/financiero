<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use Modules\Contabilidad\TerceroSearch;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRecorder;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

/**
 * Parametrización > Nómina > Variables generales: buscar, crear y ver. La
 * lógica está en Modules\GestionHumana\VariablesGenerales (ver
 * docs/es/gestion-humana/variables-generales.md).
 * Permisos: r para buscar y ver, w para crear, u para editar.
 */
class GeneralesController extends PantallaNominaController
{
    protected const string RUTA = 'parametrizacion/nomina/generales';

    protected const string TITULO = 'Variables generales';

    protected const string SCRIPT = 'VariablesGenerales';

    protected const string PERMISO_ESTADO = '';

    /** Las normas que se consultan en el formulario y el máximo de horas. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => self::opciones()]);
    }

    /** POST texto (el comienzo de la vigencia), por_pagina (0 para todas) y pagina. */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $porPagina = $this->texto('por_pagina');
        $this->respond(['status' => true, 'data' => $this->repository()->buscar(
            $this->texto('texto'),
            $porPagina === '' ? VariablesGeneralesRepository::POR_PAGINA : max(0, (int) $porPagina),
            (int) $this->texto('pagina'),
        )]);
    }

    /** POST id: las variables, las demás vigencias y las normas. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $id = $this->id();
        $repository = $this->repository();
        $variables = $repository->encontrar($id);
        if ($variables === null) {
            $this->respond(['status' => false, 'msg' => 'Las variables generales no existen.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => ['vigencia' => $variables->vigencia, ...$variables->valores, 'horas_mensuales' => $variables->horasMensuales, ...$repository->terceros($variables)],
            'vigencias' => $repository->vigencias(),
            'opciones' => self::opciones(),
        ]]);
    }

    /** POST keyword, person: los terceros (selector_tercero.js). */
    public function terceros(): void
    {
        if (! $this->can('w')) {
            $this->requireAction('u');
        }

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($this->texto('keyword'), $this->texto('person'))]);
    }

    /** POST id (0 para crear) y los campos de VariablesGenerales::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $variables = VariablesGenerales::fromInput($_POST);
            $recorder = new VariablesGeneralesRecorder(Database::connection());
            if ($id === 0) {
                return ['msg' => "Creadas las variables de {$variables->vigencia}.", 'id' => $recorder->crear($variables, $this->audit())];
            }

            return ['msg' => $recorder->editar($id, $variables, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    protected function existe(int $id): bool
    {
        return $this->repository()->encontrar($id) !== null;
    }

    protected function vecinos(int $id): array
    {
        return $this->repository()->vecinos($id);
    }

    /**
     * @return array{normas: array<string, array<string, mixed>>, maximo_horas: int}
     */
    private static function opciones(): array
    {
        CopiaNormas::fromEnv(Database::connection())->actualizar($_SESSION, time());

        return ['maximo_horas' => VariablesGenerales::MAXIMO_HORAS, 'normas' => (new NormaRepository(Database::connection()))->catalogo(
            ConceptoNorma::Uvt,
            ConceptoNorma::SalarioMinimo,
            ConceptoNorma::Transporte,
            ConceptoNorma::TopeTransporte,
            ConceptoNorma::Alimentacion,
            ConceptoNorma::TopeAlimentacion,
            ConceptoNorma::FondoSolidaridad,
            ConceptoNorma::Arl,
            ConceptoNorma::Parafiscales,
            ConceptoNorma::HorasMensuales,
            ConceptoNorma::BonificacionServicios,
            ConceptoNorma::BonificacionRecreacion,
        )];
    }

    private function repository(): VariablesGeneralesRepository
    {
        return new VariablesGeneralesRepository(Database::connection());
    }
}
