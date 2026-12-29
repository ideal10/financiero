<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;

/**
 * Parametrización > Nómina > Normas de nómina: buscar y ver las normas del botón
 * Norma. Solo se consultan: las administra Ideal 10 en ideal-10.com. La lógica
 * está en Modules\GestionHumana\Norma (ver docs/es/gestion-humana/normas.md).
 */
class NormasController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string RUTA = 'parametrizacion/nomina/normas';

    protected const string TITULO = 'Normas de nómina';

    protected const string VISTAS = 'Normas/normas';

    protected const string SCRIPT = 'normas.js';

    protected const string PERMISO_ESTADO = '';

    /** Los conceptos, para los filtros, y si la copia está al día. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->opciones()]);
    }

    /** POST texto, concepto, vigencia, por_pagina (0 para todas) y pagina. */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->actualizar();
        $porPagina = self::texto('por_pagina');
        $this->respond(['status' => true, 'data' => $this->repository()->buscar(
            self::texto('texto'),
            self::texto('concepto'),
            self::texto('vigencia'),
            $porPagina === '' ? NormaRepository::POR_PAGINA : max(0, (int) $porPagina),
            (int) self::texto('pagina'),
        )]);
    }

    /** POST id: la norma, sus vecinas y los conceptos. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $id = $this->id();
        $opciones = $this->opciones();
        $repository = $this->repository();
        $cita = $repository->encontrar($id);
        if ($cita === null) {
            $this->respond(['status' => false, 'msg' => 'La norma no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $cita->toRow(),
            'vecinos' => $repository->vecinos($id),
            'opciones' => $opciones,
            'fijo' => '',
            'usos' => null,
        ]]);
    }

    /** Aquí solo se lee, tenga el perfil los permisos que tenga. */
    protected function can(string $permission): bool
    {
        return $permission === 'r' && parent::can($permission);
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
     * @return array{al_dia: bool, conceptos: list<array{clave: string, titulo: string, porque: string}>}
     */
    private function opciones(): array
    {
        return [
            'al_dia' => $this->actualizar(),
            'conceptos' => array_map(static fn (ConceptoNorma $concepto): array => [
                'clave' => $concepto->value,
                'titulo' => $concepto->titulo(),
                'porque' => $concepto->porque(),
            ], ConceptoNorma::cases()),
        ];
    }

    private function actualizar(): bool
    {
        return CopiaNormas::fromEnv(Database::connection())->actualizar($_SESSION, time());
    }

    private static function texto(string $campo): string
    {
        return is_scalar($_POST[$campo] ?? null) ? trim((string) $_POST[$campo]) : '';
    }

    private function repository(): NormaRepository
    {
        return new NormaRepository(Database::connection());
    }
}
