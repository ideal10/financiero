<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\ModuleImages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ModuleImagesTest extends TestCase
{
    /**
     * @return array<string, array{0: mixed, 1: bool}>
     */
    public static function navigations(): array
    {
        return [
            'shipped icons' => [[['img' => 'modulo_contabilidad.webp'], ['img' => 'modulo_gestion_humana.webp']], false],
            'one retired icon' => [[['img' => 'modulo_contabilidad.webp'], ['img' => 'modulo_transporte.png']], true],
            'retired icon, any case' => [[['img' => 'Modulo_Tesoreria.PNG']], true],
            'uploaded image' => [[['img' => 'modulo_0123456789ab.png']], false],
            'uploaded image with letter digits only' => [[['img' => 'modulo_abcdefabcdef.png']], false],
            'other png' => [[['img' => 'usuario_defecto.png']], false],
            'no image' => [[['nombre' => 'Contabilidad']], false],
            'empty navigation' => [[], false],
            'no navigation' => [null, false],
            'not a list of modules' => [['modulo_transporte.png'], false],
        ];
    }

    #[DataProvider('navigations')]
    public function test_retired_png_icons_are_detected(mixed $modules, bool $expected): void
    {
        $this->assertSame($expected, ModuleImages::hasRetired($modules));
    }
}
