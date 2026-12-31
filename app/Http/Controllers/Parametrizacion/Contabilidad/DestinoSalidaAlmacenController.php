<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use Modules\Contabilidad\ParametroDestino\ListaDestinos;

/**
 * La otra lista de Parametrización > Contabilidad > Destino de compra: los
 * destinos de lo que sale del almacén. Los permisos son los de esa opción.
 */
final class DestinoSalidaAlmacenController extends DestinoCompraController
{
    protected const string RUTA = 'parametrizacion/contabilidad/destino-salida-almacen';

    protected const string TITULO = 'Destinos de salida de almacén';

    protected const string UNO = 'destino de salida de almacén';

    protected const ListaDestinos LISTA = ListaDestinos::SalidaAlmacen;
}
