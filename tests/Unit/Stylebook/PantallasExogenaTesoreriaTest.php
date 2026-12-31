<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use Modules\Contabilidad\ExogenaTesoreria\Certificado\OrigenCertificado;
use Modules\Contabilidad\ExogenaTesoreria\Formato\FormatoExogena;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Las pantallas de Exógena Tesorería no tienen vistas propias: sin su archivo
 * en assets/js/Informes/Contabilidad/ExogenaTesoreria/ saldrían en blanco, y
 * sus scripts solo pueden llamar rutas que existen.
 */
final class PantallasExogenaTesoreriaTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    private const string SCRIPTS = self::RAIZ.'assets/js/Informes/Contabilidad/ExogenaTesoreria/';

    private const string BASE = 'informes/contabilidad/exogena-tesoreria/';

    /** La ruta de cada pantalla, como está registrada, su script y lo que le pide al servidor. */
    private const array PANTALLAS = [
        '{impuesto}' => ['impuesto.js', ['getReporte', 'excel']],
        '{certificado}' => ['certificado.js', ['terceros', 'datos', 'pdf']],
        'columnas-2276/buscar' => ['Columnas/buscar.js', ['busqueda', 'estado']],
        'columnas-2276/crear' => ['Columnas/crear.js', ['datos', 'guardar']],
        'columnas-2276/ver/{id}' => ['Columnas/ver.js', ['datos', 'actualizar', 'estado', 'eliminar']],
        '{formato}/buscar' => ['Formatos/buscar.js', ['busqueda', 'listado-csv']],
        '{formato}/crear' => ['Formatos/crear.js', ['datos', 'generar', 'guardar', 'pdf', 'csv']],
        '{formato}/ver/{id}' => ['Formatos/ver.js', ['datos', 'actualizar', 'pdf', 'excel']],
    ];

    /**
     * @param  list<string>  $metodos
     */
    #[DataProvider('pantallas')]
    public function test_cada_pantalla_tiene_su_script_y_sus_rutas(string $ruta, string $script, array $metodos): void
    {
        $rutas = self::rutas();
        $parte = explode('/', $ruta)[0];

        $this->assertFileExists(self::SCRIPTS.$script);
        $this->assertContains('get '.$ruta, $rutas);
        foreach ($metodos as $metodo) {
            $this->assertContains("post {$parte}/{$metodo}", $rutas);
        }
    }

    /**
     * Las de routes/informes.php bajo la BASE, también las de un grupo con prefijo: "get {formato}/crear".
     *
     * @return list<string>
     */
    private static function rutas(): array
    {
        $rutas = [];
        $prefijo = '';
        foreach (file(self::RAIZ.'routes/informes.php') ?: [] as $linea) {
            if (preg_match("/->prefix\('([^']+)'\)/", $linea, $grupo) === 1) {
                $prefijo = $grupo[1].'/';
            } elseif (trim($linea) === '});') {
                $prefijo = '';
            } elseif (preg_match("/Route::(get|post)\('([^']+)'/", $linea, $ruta) === 1 && str_starts_with($prefijo.$ruta[2], self::BASE)) {
                $rutas[] = $ruta[1].' '.substr($prefijo.$ruta[2], strlen(self::BASE));
            }
        }

        return $rutas;
    }

    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function pantallas(): iterable
    {
        foreach (self::PANTALLAS as $ruta => [$script, $metodos]) {
            yield $ruta => [$ruta, $script, $metodos];
        }
    }

    public function test_el_menu_abre_documento_origen_y_este_todas_las_demas(): void
    {
        $this->assertStringContainsString('/documento-origen`', (string) file_get_contents(self::SCRIPTS.'menu.js'));

        preg_match_all('/\b(?:opcion|formato)\("([^"]+)"/', (string) file_get_contents(self::SCRIPTS.'documento_origen.js'), $opciones);
        $pantallas = ['columnas-2276/buscar', 'formato-1476', 'formato-1481', ...FormatoExogena::slugs(), ...array_column(OrigenCertificado::cases(), 'value')];

        $this->assertEqualsCanonicalizing($pantallas, $opciones[1]);
    }
}
