<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use App\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MakeCommandsTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/financiero-artisan-'.bin2hex(random_bytes(6));
        mkdir($this->root);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->root);
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array{int, string}
     */
    private function artisan(string $command, array $parameters = []): array
    {
        $application = (new Kernel($this->root))->application();
        $code = $application->call($command, $parameters);

        return [$code, $application->output()];
    }

    private function path(string $relative): string
    {
        return $this->root.'/'.$relative;
    }

    public function test_make_feature_creates_the_starting_classes_and_their_tests(): void
    {
        [$code] = $this->artisan('make:feature', ['module' => 'Tesoreria', 'feature' => 'Recaudo', 'name' => 'Recaudo']);

        $this->assertSame(0, $code);
        foreach (['Recaudo', 'RecaudoFilters', 'RecaudoRepository', 'InvalidRecaudo'] as $class) {
            $this->assertFileExists($this->path("modules/Tesoreria/Recaudo/{$class}.php"));
            $this->assertFileExists($this->path("tests/Unit/Modules/Tesoreria/Recaudo/{$class}Test.php"));
        }
        $this->assertFileDoesNotExist($this->path('modules/Tesoreria/Recaudo/RecaudoRecorder.php'));
        $this->assertFileDoesNotExist($this->path('modules/Tesoreria/Recaudo/RecaudoReport.php'));

        $entity = (string) file_get_contents($this->path('modules/Tesoreria/Recaudo/Recaudo.php'));
        $this->assertStringContainsString('namespace Modules\Tesoreria\Recaudo;', $entity);
        $this->assertStringContainsString('declare(strict_types=1);', $entity);
        $this->assertStringContainsString('final readonly class Recaudo', $entity);

        $repository = (string) file_get_contents($this->path('modules/Tesoreria/Recaudo/RecaudoRepository.php'));
        $this->assertStringContainsString('array_map(Recaudo::fromRow(...)', $repository);
    }

    public function test_make_feature_can_add_the_recorder_and_the_report(): void
    {
        $this->artisan('make:feature', [
            'module' => 'Tesoreria', 'feature' => 'Recaudo', 'name' => 'Recaudo',
            '--recorder' => true, '--report' => true, '--no-test' => true,
        ]);

        $this->assertFileExists($this->path('modules/Tesoreria/Recaudo/RecaudoRecorder.php'));
        $this->assertFileExists($this->path('modules/Tesoreria/Recaudo/RecaudoReport.php'));
        $this->assertDirectoryDoesNotExist($this->path('tests'));
    }

    public function test_every_generated_file_is_valid_php(): void
    {
        $this->artisan('make:feature', [
            'module' => 'Almacen', 'feature' => 'Bodega', 'name' => 'Bodega',
            '--recorder' => true, '--report' => true,
        ]);
        $this->artisan('make:controller', ['module' => 'Almacen', 'name' => 'Bodega']);

        $files = (new Filesystem())->allFiles($this->root);
        $this->assertCount(13, $files);
        foreach ($files as $file) {
            token_get_all((string) file_get_contents($file->getPathname()), TOKEN_PARSE);
        }
    }

    public function test_the_exception_takes_the_invalid_prefix_once(): void
    {
        $this->artisan('make:exception', ['module' => 'Tesoreria', 'feature' => 'Recaudo', 'name' => 'Recaudo']);
        $this->artisan('make:exception', ['module' => 'Tesoreria', 'feature' => 'Banco', 'name' => 'InvalidBanco']);

        $this->assertFileExists($this->path('modules/Tesoreria/Recaudo/InvalidRecaudo.php'));
        $this->assertFileExists($this->path('modules/Tesoreria/Banco/InvalidBanco.php'));
        $this->assertStringContainsString(
            'A Banco that cannot be saved',
            (string) file_get_contents($this->path('modules/Tesoreria/Banco/InvalidBanco.php')),
        );
    }

    public function test_roles_do_not_repeat_their_suffix(): void
    {
        $this->artisan('make:repository', ['module' => 'Tesoreria', 'feature' => 'Recaudo', 'name' => 'RecaudoRepository']);

        $this->assertFileExists($this->path('modules/Tesoreria/Recaudo/RecaudoRepository.php'));
        $this->assertFileDoesNotExist($this->path('modules/Tesoreria/Recaudo/RecaudoRepositoryRepository.php'));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidNames(): array
    {
        return [
            'accent' => ['Tesorería', 'Recaudo', 'Recaudo'],
            'lowercase module' => ['tesoreria', 'Recaudo', 'Recaudo'],
            'separator in feature' => ['Tesoreria', 'Recaudo-Por', 'Recaudo'],
            'path traversal' => ['Tesoreria', '../x', 'Recaudo'],
            'empty name' => ['Tesoreria', 'Recaudo', ''],
        ];
    }

    #[DataProvider('invalidNames')]
    public function test_it_refuses_names_that_are_not_pascal_case_without_accents(string $module, string $feature, string $name): void
    {
        [$code, $output] = $this->artisan('make:entity', ['module' => $module, 'feature' => $feature, 'name' => $name]);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('is not a valid name', $output);
        $this->assertSame([], (new Filesystem())->allFiles($this->root));
    }

    public function test_it_never_overwrites_without_force(): void
    {
        $arguments = ['module' => 'Tesoreria', 'feature' => 'Recaudo', 'name' => 'Recaudo', '--no-test' => true];
        $this->artisan('make:entity', $arguments);
        $path = $this->path('modules/Tesoreria/Recaudo/Recaudo.php');
        file_put_contents($path, 'edited');

        [, $output] = $this->artisan('make:entity', $arguments);
        $this->assertSame('edited', file_get_contents($path));
        $this->assertStringContainsString('it exists', $output);

        $this->artisan('make:entity', [...$arguments, '--force' => true]);
        $this->assertStringContainsString('final readonly class Recaudo', (string) file_get_contents($path));
    }

    public function test_a_skipped_class_does_not_replace_its_test(): void
    {
        $arguments = ['module' => 'Tesoreria', 'feature' => 'Recaudo', 'name' => 'Recaudo'];
        $this->artisan('make:entity', [...$arguments, '--no-test' => true]);

        $this->artisan('make:entity', $arguments);

        $this->assertFileDoesNotExist($this->path('tests/Unit/Modules/Tesoreria/Recaudo/RecaudoTest.php'));
    }

    public function test_make_controller_goes_to_the_namespaced_controllers_folder(): void
    {
        $this->artisan('make:controller', [
            'module' => 'Tesoreria',
            'name' => 'ReporteRecaudos',
            '--option' => "teso-reporte'recaudos",
        ]);

        $path = $this->path('app/Http/Controllers/Tesoreria/ReporteRecaudosController.php');
        $this->assertFileExists($path);
        $this->assertFileDoesNotExist($this->path('Controladores/Tesoreria/ReporteRecaudosController.php'));
        $controller = (string) file_get_contents($path);
        $this->assertStringContainsString('namespace App\Http\Controllers\Tesoreria;', $controller);
        $this->assertStringContainsString('final class ReporteRecaudosController', $controller);
        $this->assertStringContainsString("'teso-reporte\\'recaudos'", $controller);
        $this->assertStringContainsString('final class ReporteRecaudosController extends Controller', $controller);
        $this->assertStringContainsString('use App\Http\Controllers\Controller;', $controller);
        $this->assertFileDoesNotExist($this->path('routes/tesoreria.php'));
    }

    public function test_make_controller_registers_its_route_in_the_module_route_file(): void
    {
        $this->artisan('make:controller', [
            'module' => 'GestionHumana',
            'name' => 'ReporteNomina',
            '--route' => '/GestionHumana/Reportes/Nomina/',
        ]);

        $routes = (string) file_get_contents($this->path('routes/gestion_humana.php'));
        $this->assertStringStartsWith("<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n", $routes);
        $this->assertStringContainsString(
            "Route::any('gestionhumana/reportes/nomina/{params?}', [\\App\\Http\\Controllers\\GestionHumana\\ReporteNominaController::class, 'index'])->where('params', '.*');",
            $routes,
        );
        $this->assertStringContainsString('routes/gestion_humana.php', (string) file_get_contents($this->path('app/Http/Controllers/GestionHumana/ReporteNominaController.php')));
    }

    public function test_make_controller_appends_to_an_existing_lower_case_route_file(): void
    {
        mkdir($this->path('routes'), 0777, true);
        file_put_contents($this->path('routes/serviciospublicos.php'), "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n");

        $this->artisan('make:controller', ['module' => 'ServiciosPublicos', 'name' => 'Lecturas', '--route' => 'serviciospublicos/lecturas']);

        $this->assertStringContainsString('serviciospublicos/lecturas/{params?}', (string) file_get_contents($this->path('routes/serviciospublicos.php')));
        $this->assertFileDoesNotExist($this->path('routes/servicios_publicos.php'));
    }
}
