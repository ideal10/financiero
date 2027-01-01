<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use Modules\Almacen\Kardex\Metodo;
use Modules\Almacen\Kardex\Parametros;
use Modules\Almacen\Kardex\ParametrosRecorder;

/**
 * Kardex > Parámetros: cómo trabaja en la entidad.
 */
class KardexParametrosController extends PantallaKardexController
{
    public function ver(): void
    {
        $this->authorizePage('r');

        $this->page('Parámetros del kardex', 'parametros.js', 'parametros', $this->closing($this->toolbar('parametros/')->action('save', $this->can('u'))), [
            'parametros' => $this->registro()->parametros()->toRow(),
            'editable' => $this->can('u'),
            'metodos' => Metodo::options(),
            'opciones' => [
                'entidad' => Parametros::ENTIDADES, 'impuesto' => Parametros::IMPUESTOS, 'stock_negativo' => Parametros::AVISOS, 'soporte_duplicado' => Parametros::AVISOS,
                'entrada_usada' => Parametros::ENTRADA_USADA, 'metodos_distintos' => Parametros::METODOS_DISTINTOS,
            ],
        ]);
    }

    /**
     * POST los campos de Parametros::toRow().
     */
    public function guardar(): void
    {
        $this->authorizeJson('u');

        $this->attempt(function (): array {
            (new ParametrosRecorder($this->registro()))->save($_POST);

            return ['msg' => 'Parámetros guardados.'];
        });
    }
}
