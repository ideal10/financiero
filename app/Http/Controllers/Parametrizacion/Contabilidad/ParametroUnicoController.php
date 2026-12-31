<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

/**
 * Las de Parametrización > Contabilidad que son una sola pantalla, porque hay un
 * solo registro: se ve y se edita, no se crea ni se busca.
 */
abstract class ParametroUnicoController extends ParametroContableController
{
    protected const string PERMISO_ESTADO = '';

    protected const bool UNICA = true;

    /** El permiso que guarda. */
    protected const string PERMISO_GUARDAR = 'u';

    public function ver(string $consecutivo = ''): void
    {
        $this->requirePage('r');

        $this->page('Ver', 2, 'ver', [], ['editable' => $this->can(static::PERMISO_GUARDAR)]);
    }

    public function getDatos(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'data' => [
            'registro' => $this->registro(),
            'vecinos' => $this->vecinos(0),
            'opciones' => $this->opciones(),
            'fijo' => '',
            'usos' => null,
        ]]);
    }

    public function guardar(): void
    {
        $this->requireAction(static::PERMISO_GUARDAR);

        $this->store(fn (): array => ['msg' => $this->guardarCambios() ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => 1]);
    }

    /**
     * Lo guardado, como lo lee el formulario.
     *
     * @return array<string, mixed>
     */
    abstract protected function registro(): array;

    /**
     * Lo que se puede escoger.
     *
     * @return array<string, mixed>
     */
    protected function opciones(): array
    {
        return [];
    }

    /**
     * @return bool false si no había cambios
     */
    abstract protected function guardarCambios(): bool;

    protected function opcion(): string
    {
        return static::RUTA;
    }

    protected function existe(int $id): bool
    {
        return true;
    }

    protected function vecinos(int $id): array
    {
        return ['anterior' => 0, 'siguiente' => 0];
    }
}
