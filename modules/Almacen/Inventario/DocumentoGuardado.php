<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use Modules\Contabilidad\Comprobante\ComprobanteKey;

/**
 * El documento que quedó, y su comprobante si hizo uno.
 */
final readonly class DocumentoGuardado
{
    public function __construct(public int $id, public TipoMovimiento $tipo, public int $numero, public ?ComprobanteKey $comprobante)
    {
    }
}
