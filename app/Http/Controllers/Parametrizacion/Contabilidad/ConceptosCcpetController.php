<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\ProgramacionContable\ConceptosCcpet;
use Modules\Contabilidad\ProgramacionContable\MenuProgramacion;

/**
 * Programación contable > Conceptos de cada cuenta CCPET: una sola lista. La
 * lógica está en Modules\Contabilidad\ProgramacionContable\ConceptosCcpet
 * (docs/es/contabilidad/programacion-contable.md).
 * Permisos, los del menú: r para ver, u para guardar.
 */
final class ConceptosCcpetController extends ParametroUnicoController
{
    protected const string RUTA = MenuProgramacion::RUTA.'/ccpet';

    protected const string TITULO = 'Conceptos de cada cuenta CCPET';

    protected const string SCRIPT = 'ConceptosCcpet';

    protected const string ATRAS = '../menu';

    protected function opcion(): string
    {
        return MenuProgramacion::RUTA.'/menu';
    }

    protected function registro(): array
    {
        return ['cuentas' => $this->ccpet()->cuentas()];
    }

    protected function opciones(): array
    {
        return ['conceptos' => $this->ccpet()->conceptos()];
    }

    /** POST filas: ConceptosCcpet::guardar(). */
    protected function guardarCambios(): bool
    {
        return $this->ccpet()->guardar($_POST, $this->audit());
    }

    private function ccpet(): ConceptosCcpet
    {
        return new ConceptosCcpet(Database::connection());
    }
}
