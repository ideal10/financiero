<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Auditoria;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El reporte de auditoría muestra `nombre_funcion` tal cual: debe ser el
 * nombre de la pantalla, no el del método de PHP.
 */
final class NombreFuncionTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function controladores(): iterable
    {
        foreach (glob(dirname(__DIR__, 5).'/app/Http/Controllers/Planeacion/Procesos/*.php') ?: [] as $archivo) {
            yield basename($archivo) => [$archivo];
        }
    }

    #[DataProvider('controladores')]
    public function test_no_audita_con_el_nombre_del_metodo(string $archivo): void
    {
        $this->assertDoesNotMatchRegularExpression('/__(METHOD|FUNCTION|CLASS)__/', (string) file_get_contents($archivo));
    }
}
