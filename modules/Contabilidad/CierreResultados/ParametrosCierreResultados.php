<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreResultados;

/**
 * The accounts a results closing posts to and the third party it uses for
 * them: the closing account (`dominios` CUENTA_CIERRE_EJERCICIO), the
 * surplus and deficit accounts (CUENTA_EXCEDENTE and CUENTA_DEFICIT) and the
 * entity's NIT (`configbasica`). Each is blank when it is not configured.
 */
final readonly class ParametrosCierreResultados
{
    public function __construct(
        public string $closingAccount,
        public string $surplusAccount,
        public string $deficitAccount,
        public string $entityNit,
    ) {
    }
}
