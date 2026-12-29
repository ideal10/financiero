<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\GestionHumana\Norma\Cita;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRecorder;
use Modules\GestionHumana\Norma\NormaRepository;

/**
 * Parametrización > Nómina > Normas de nómina: buscar, cargar y ver las normas
 * del botón Norma. La lógica está en Modules\GestionHumana\Norma (ver
 * docs/es/gestion-humana/normas.md).
 * Permisos: r para buscar y ver, w para cargar, u para editar, d para inactivar y reactivar.
 */
class NormasController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string RUTA = 'parametrizacion/nomina/normas';

    protected const string TITULO = 'Normas de nómina';

    protected const string VISTAS = 'Normas/normas';

    protected const string SCRIPT = 'normas.js';

    /** Los conceptos, para el formulario y los filtros. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => self::opciones()]);
    }

    /** POST texto, concepto, vigencia, estado, por_pagina (0 para todas) y pagina. */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $porPagina = self::texto('por_pagina');
        $this->respond(['status' => true, 'data' => $this->repository()->buscar(
            self::texto('texto'),
            self::texto('concepto'),
            self::texto('vigencia'),
            self::texto('estado'),
            $porPagina === '' ? NormaRepository::POR_PAGINA : max(0, (int) $porPagina),
            (int) self::texto('pagina'),
        )]);
    }

    /** POST id: la norma, sus vecinas y los conceptos. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $id = $this->id();
        $repository = $this->repository();
        $cita = $repository->encontrar($id);
        if ($cita === null) {
            $this->respond(['status' => false, 'msg' => 'La norma no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $cita->toRow(),
            'vecinos' => $repository->vecinos($id),
            'opciones' => self::opciones(),
            'fijo' => '',
            'usos' => null,
        ]]);
    }

    /** POST id (0 para crear) y los campos de Cita::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $cita = Cita::fromInput($_POST);
            if ($id === 0) {
                return ['msg' => 'Norma cargada. Ya se ve en el botón Norma de su concepto.', 'id' => $this->recorder()->crear($cita, $this->audit())];
            }

            return ['msg' => $this->recorder()->editar($id, $cita, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = ($_POST['activo'] ?? '') === '1';
            $this->recorder()->cambiarEstado($this->id(), $activar, $this->audit());

            return ['msg' => $activar ? 'Norma reactivada.' : 'Norma inactivada. Ya no se ve en el botón Norma.'];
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
     * @return array{conceptos: list<array{clave: string, titulo: string, porque: string, cambia_cada_anio: bool}>}
     */
    private static function opciones(): array
    {
        return ['conceptos' => array_map(static fn (ConceptoNorma $concepto): array => [
            'clave' => $concepto->value,
            'titulo' => $concepto->titulo(),
            'porque' => $concepto->porque(),
            'cambia_cada_anio' => $concepto->cambiaCadaAnio(),
        ], ConceptoNorma::cases())];
    }

    private static function texto(string $campo): string
    {
        return is_scalar($_POST[$campo] ?? null) ? trim((string) $_POST[$campo]) : '';
    }

    private function repository(): NormaRepository
    {
        return new NormaRepository(Database::connection());
    }

    private function recorder(): NormaRecorder
    {
        return new NormaRecorder(Database::connection());
    }
}
