<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use App\Stylebook\Toolbar;
use Modules\Contabilidad\InvalidParametro;
use Modules\Contabilidad\ParametroEstadoFinanciero\Clasificacion;
use Modules\Contabilidad\ParametroEstadoFinanciero\EstadoFinanciero;

/**
 * Parametrización > Contabilidad > Parametros estados financieros: el menú y las
 * cuentas de cada estado, que son la misma pantalla. La lógica está en
 * Modules\Contabilidad\ParametroEstadoFinanciero
 * (docs/es/contabilidad/parametros-estados-financieros.md).
 * Permisos: r para ver, w para guardar.
 */
final class EstadosFinancierosController extends ParametroUnicoController
{
    protected const string RUTA = 'parametrizacion/contabilidad/estados-financieros';

    protected const string TITULO = 'Parámetros de estados financieros';

    protected const string SCRIPT = 'EstadosFinancieros';

    /** El de siempre: quien ya guardaba lo tiene. */
    protected const string PERMISO_GUARDAR = 'w';

    protected const string ATRAS = 'menu';

    private EstadoFinanciero $estado = EstadoFinanciero::SituacionFinanciera;

    public function menu(): void
    {
        $this->requirePage('r');

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => self::TITULO,
            'js' => 'Parametrizacion/Contabilidad/EstadosFinancieros/menu.js',
            'acciones' => (new Toolbar($this->base().'/'))->windows(self::MODULO)->toArray(),
            'menu_option' => $this->opcion(),
        ], true);
    }

    /** @param  string  $estado  EstadoFinanciero::ruta(); la ruta solo deja pasar los que existen */
    public function ver(string $estado = ''): void
    {
        $this->escoger($estado);
        parent::ver();
    }

    public function getDatos(string $estado = ''): void
    {
        $this->escoger($estado);
        parent::getDatos();
    }

    public function guardar(string $estado = ''): void
    {
        $this->escoger($estado);
        parent::guardar();
    }

    protected function registro(): array
    {
        return ['clases' => (object) $this->clasificacion()->clases()];
    }

    protected function opciones(): array
    {
        return ['cuentas' => $this->clasificacion()->cuentas()];
    }

    /** POST clases: un JSON con las que cambian, Clasificacion::guardar(). */
    protected function guardarCambios(): bool
    {
        $cambios = json_decode($this->texto('clases'), true);
        if (! is_array($cambios)) {
            throw new InvalidParametro('No llegaron las cuentas. Vuelva a intentarlo.', 'clases');
        }

        return $this->clasificacion()->guardar($cambios, $this->audit());
    }

    protected function opcion(): string
    {
        return self::RUTA.'/menu';
    }

    protected function titulo(): string
    {
        return $this->estado->titulo();
    }

    protected function pantalla(): array
    {
        $clases = $this->estado->clases();

        return ['ruta' => self::RUTA.'/'.$this->estado->ruta(), 'clases' => array_map(static fn (string $clase, string $nombre): array => ['value' => $clase, 'label' => $nombre], array_keys($clases), $clases)];
    }

    private function escoger(string $ruta): void
    {
        $this->estado = EstadoFinanciero::fromRuta($ruta) ?? $this->estado;
    }

    private function clasificacion(): Clasificacion
    {
        return new Clasificacion(Database::connection(), $this->estado);
    }
}
