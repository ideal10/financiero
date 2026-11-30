<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * appBaseUrl() reads $_SERVER and the files of a throwaway app root, which
 * each case sets up and removes.
 */
final class RequestTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $server;

    private string $appRoot;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']);
        $_SERVER['HTTP_HOST'] = 'demo.test';

        $this->appRoot = sys_get_temp_dir().'/request-test-'.bin2hex(random_bytes(6));
        foreach (['index.php', 'teso-principal.php', 'presupuesto_ccpet/registroContrato/controllers/registro_controller.php'] as $script) {
            $path = $this->appRoot.'/'.$script;
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }
            touch($path);
        }
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->appRoot, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->appRoot);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function scripts(): array
    {
        return [
            'front controller at the web root' => ['/index.php', 'index.php', 'http://demo.test'],
            'legacy page at the web root' => ['/teso-principal.php', 'teso-principal.php', 'http://demo.test'],
            'controller in a subfolder' => [
                '/presupuesto_ccpet/registroContrato/controllers/registro_controller.php',
                'presupuesto_ccpet/registroContrato/controllers/registro_controller.php',
                'http://demo.test',
            ],
            'app served under a folder' => [
                '/financiero/presupuesto_ccpet/registroContrato/controllers/registro_controller.php',
                'presupuesto_ccpet/registroContrato/controllers/registro_controller.php',
                'http://demo.test/financiero',
            ],
        ];
    }

    #[DataProvider('scripts')]
    public function test_app_base_url_is_the_app_root_whatever_folder_the_script_is_in(string $scriptName, string $scriptFile, string $expected): void
    {
        $_SERVER['SCRIPT_NAME'] = $scriptName;
        $_SERVER['SCRIPT_FILENAME'] = $this->appRoot.'/'.$scriptFile;

        $this->assertSame($expected, Request::appBaseUrl($this->appRoot));
    }

    public function test_app_base_url_keeps_the_scheme(): void
    {
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['SCRIPT_NAME'] = '/presupuesto_ccpet/registroContrato/controllers/registro_controller.php';
        $_SERVER['SCRIPT_FILENAME'] = $this->appRoot.'/presupuesto_ccpet/registroContrato/controllers/registro_controller.php';

        $this->assertSame('https://demo.test', Request::appBaseUrl($this->appRoot));
    }

    public function test_app_base_url_falls_back_to_the_script_folder_outside_the_app_root(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/tools/run.php';
        $_SERVER['SCRIPT_FILENAME'] = sys_get_temp_dir().'/not-in-the-app/run.php';

        $this->assertSame('http://demo.test/tools', Request::appBaseUrl($this->appRoot));
    }

    public function test_base_url_stays_the_script_folder(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/presupuesto_ccpet/registroContrato/controllers/registro_controller.php';

        $this->assertSame('http://demo.test/presupuesto_ccpet/registroContrato/controllers', Request::baseUrl());
    }
}
