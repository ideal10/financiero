<?php

declare(strict_types=1);

namespace Tests\Unit\Helpers;

use HelperVarios;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * The legacy audit writer reads the module and the menu option from the
 * session. Separate processes: it needs stand-ins for global legacy functions.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class HelperVariosTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__.'/legacy_audit_functions.php';
        require_once __DIR__.'/../../../Helpers/HelperVarios.php';

        $GLOBALS['auditInserts'] = [];
    }

    public function test_audit_without_a_menu_option_stores_option_zero(): void
    {
        // What InicioController::modulo() leaves when a module's cover is opened.
        $_SESSION = ['id' => '1', 'permisos' => ['modulo' => '13', 'nombre' => '']];

        HelperVarios::auditoria('23', 'Editar');

        $this->assertCount(1, $GLOBALS['auditInserts']);
        $this->assertSame(['13', 0, '1', 'editar'], array_slice($GLOBALS['auditInserts'][0], 0, 4));
        $this->assertSame('23', $GLOBALS['auditInserts'][0][7]);
    }

    public function test_audit_keeps_the_menu_option_of_the_session(): void
    {
        $_SESSION = ['id' => '1', 'permisos' => ['modulo' => '4', 'id_opcion' => '92', 'nombre' => 'Egresos']];

        HelperVarios::auditoria('23', 'Crear');

        $this->assertSame(['4', '92', '1', 'crear'], array_slice($GLOBALS['auditInserts'][0], 0, 4));
    }

    public function test_audit_without_a_module_writes_nothing(): void
    {
        $_SESSION = ['id' => '1', 'permisos' => ['modulo' => '', 'nombre' => '']];

        HelperVarios::auditoria('23', 'Crear');

        $this->assertSame([], $GLOBALS['auditInserts']);
    }
}
