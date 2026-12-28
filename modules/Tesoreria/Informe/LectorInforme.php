<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

/**
 * Lee un informe. La primera tabla es la principal: de ella salen la cantidad
 * de registros y el total que se muestran arriba.
 */
interface LectorInforme
{
    /**
     * @return non-empty-list<TablaInforme>
     *
     * @throws InvalidInforme
     */
    public function read(ConsultaInforme $request): array;
}
