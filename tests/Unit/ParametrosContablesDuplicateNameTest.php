<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The accounting parameter controllers must save nothing when the model
 * answers "existe" (the name is taken). Each one is a script that ends in
 * die() and loads its model relative to the working directory, so it runs in
 * its own process from a folder with a stand-in model.
 */
final class ParametrosContablesDuplicateNameTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/parametros-contables-'.bin2hex(random_bytes(6));
        mkdir($this->root.'/Librerias/core', 0o777, true);
        mkdir($this->root.'/x/y/controllers', 0o777, true);
        mkdir($this->root.'/x/y/models');
        file_put_contents(
            $this->root.'/Librerias/core/Helpers.php',
            '<?php function strClean($v) { return $v; } function replaceChar($v) { return $v; }',
        );
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), [
            $this->root.'/Librerias/core/Helpers.php',
            $this->root.'/run.php',
            ...glob($this->root.'/x/y/models/*.php'),
        ]);
        foreach (['x/y/controllers', 'x/y/models', 'x/y', 'x', 'Librerias/core', 'Librerias', ''] as $folder) {
            rmdir($this->root.'/'.$folder);
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function controllers(): array
    {
        return [
            'tesoreria' => ['tesoreria', 'TesoreriaModel'],
            'almacen' => ['almacen', 'AlmacenModel'],
            'humana' => ['humana', 'HumanaModel'],
            'transito' => ['transito', 'TransitoModel'],
            'activos' => ['activos', 'ActivosModel'],
            'depreciacion' => ['activos_depreciacion', 'ActivosDepreciacionModel'],
            'deterioro' => ['activos_deterioro', 'ActivosDeterioroModel'],
        ];
    }

    #[DataProvider('controllers')]
    public function test_a_taken_name_is_rejected_without_saving_the_accounts(string $name, string $model): void
    {
        foreach (['', '23'] as $id) {
            $response = $this->save($name, $model, $id, '"existe"', '"existe"');

            $this->assertFalse($response['status']);
            $this->assertStringContainsString('ya existe', $response['msg']);
            $this->assertNull($response['detail']);
        }
    }

    #[DataProvider('controllers')]
    public function test_a_free_name_saves_the_accounts_under_its_code(string $name, string $model): void
    {
        $created = $this->save($name, $model, '', '24', 'true');
        $this->assertTrue($created['status']);
        $this->assertSame('24', (string) $created['detail']);

        $edited = $this->save($name, $model, '23', '24', 'true');
        $this->assertTrue($edited['status']);
        $this->assertSame('23', (string) $edited['detail']);
    }

    /**
     * @return array{status: bool, msg: string, detail: int|string|null} the answer and the code the accounts were saved under
     */
    private function save(string $name, string $model, string $id, string $inserted, string $updated): array
    {
        file_put_contents($this->root."/x/y/models/{$name}_model.php", <<<PHP
            <?php
            class {$model} {
                public function insertData() { return {$inserted}; }
                public function updateData() { return {$updated}; }
                public function insertDataDetalle(\$id) { \$GLOBALS['detail'] = \$id; return 1; }
            }
            PHP);
        $post = var_export([
            'action' => 'set', 'consecutivo' => $id, 'nombre' => 'RETENCION', 'data' => '[{"cuenta":"1"}]',
            'modulo' => '4', 'tipo' => 'RI', 'porcentaje' => '0', 'clase' => '1', 'grupo' => '1',
        ], true);
        $controller = var_export(dirname(__DIR__, 2)."/contabilidad_vue/parametros_contables/controllers/{$name}_controller.php", true);
        file_put_contents($this->root.'/run.php', <<<PHP
            <?php
            session_start(['save_path' => sys_get_temp_dir(), 'use_cookies' => false]);
            \$_SESSION = ['id' => '1'];
            \$_POST = {$post};
            \$detail = null;
            ob_start();
            register_shutdown_function(function () {
                \$answer = json_decode((string) ob_get_clean(), true);
                session_destroy();
                echo json_encode(\$answer + ['detail' => \$GLOBALS['detail']]);
            });
            chdir(__DIR__.'/x/y/controllers');
            require {$controller};
            PHP);
        exec(escapeshellarg(PHP_BINARY).' -d display_errors=stderr '.escapeshellarg($this->root.'/run.php').' 2>&1', $output);

        return json_decode(implode("\n", $output), true, flags: JSON_THROW_ON_ERROR);
    }
}
