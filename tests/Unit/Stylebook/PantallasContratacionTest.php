<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use PHPUnit\Framework\TestCase;

/** El módulo Contratación: sus opciones abren rutas que existen, sus pantallas tienen su script y lo retirado no vuelve. */
final class PantallasContratacionTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    public function test_el_menu_abre_rutas_que_existen(): void
    {
        preg_match_all('#"ruta"=>"(contratacion/[^"]+)"#', self::leer('Librerias/services/Navegacion/Utiles/Variables.php'), $opciones);
        preg_match_all("#Route::get\('([^']+)'#", self::leer('routes/contratacion.php'), $rutas);

        $this->assertSame(['contratacion/tablero', 'contratacion/contratos/buscar', 'contratacion/reportes', 'contratacion/reportes/contratos/buscar'], $opciones[1]);
        $this->assertSame([], array_values(array_diff($opciones[1], $rutas[1])));
    }

    public function test_cada_controlador_usa_su_opcion_y_un_script_que_existe(): void
    {
        foreach (['Tablero' => 'contratacion/tablero', 'Contratos' => 'contratacion/contratos/buscar', 'Reportes' => 'contratacion/reportes', 'ReporteContratos' => 'contratacion/reportes/contratos/buscar'] as $controlador => $opcion) {
            $codigo = self::leer("app/Http/Controllers/Contratacion/{$controlador}Controller.php");
            $this->assertStringContainsString("OPCION = '{$opcion}'", $codigo);
            preg_match_all("#pagina\((?:'[^']+'|[\w:]+), '([^']+)'#", $codigo, $scripts);
            $this->assertNotSame([], $scripts[1]);
            foreach ($scripts[1] as $script) {
                $this->assertFileExists(self::RAIZ.'assets/js/Contratacion/'.$script);
            }
        }
    }

    public function test_se_retiraron_las_opciones_viejas_y_queda_el_codigo_unspsc(): void
    {
        $menu = self::leer('Librerias/services/Navegacion/Utiles/Variables.php');

        $this->assertDoesNotMatchRegularExpression('#"ruta"=>"contra-(modalidad|clasecontratos|gestion|buscagestion|informegestion|plancompras)#', $menu);
        $this->assertStringContainsString('"ruta"=>"contra-productosbuscar"', $menu);
        $this->assertFileExists(self::RAIZ.'contra-productosbuscar.php');
    }

    private static function leer(string $archivo): string
    {
        return (string) file_get_contents(self::RAIZ.$archivo);
    }
}
