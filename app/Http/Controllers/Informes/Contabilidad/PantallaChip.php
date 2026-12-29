<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Informes\PantallaInforme;

/**
 * The menu option of the balances and movements for the CGN (CHIP).
 */
trait PantallaChip
{
    use PantallaInforme;

    private const string OPTION = 'informes/contabilidad/saldos-movimientos-chip';

    private const string LEGACY_OPTION = 'cont-gestioninformecgr';

    private const string BASE_URL = '/informes/contabilidad/saldos-movimientos-chip';

    private const string VIEWS = 'Informes/Contabilidad/Chip/';
}
