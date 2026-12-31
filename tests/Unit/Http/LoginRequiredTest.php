<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\LoginRequired;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class LoginRequiredTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../..';

    /** Folders with no page a browser opens, or whose pages check the caller in their own way (api/ and ams/, a token). */
    private const array OTHER_FOLDERS = [
        'vendor', 'node_modules', 'tests', 'app', 'modules', 'routes', 'Vistas', 'Database', 'database', 'bootstrap', 'config', 'docker', 'docs', 'stubs',
        'tcpdf', 'tcpdf2', 'jpgraph-4.3.5', 'PHPExcel', 'tinymce', 'lang', 'css', 'storage', 'logs', 'archivos', 'informacion', 'api', 'ams', 'tools',
        'Librerias', 'Modelos', 'Models', 'Interfaces', 'Helpers', 'Controllers',
    ];

    /** What anyone may open, and the files that show nothing when opened alone. */
    private const array OPEN = [
        'index.php', // the front controller, with the login; the menu middleware protects its screens
        'up.php', // the health check of the container
        'file.php', // checks the session itself: the logo is public
        'ams-administration.php', 'ams-mipg.php', 'ams-treasury.php', // AMS\Embed checks the session
        'zxy.inc.php', // the local database settings, ignored by git: it only sets variables
        'artisan.php', 'rector.php', 'dirs.php', 'head.php', 'botones.php', 'conversor.php', 'funcionesSP.inc.php', 'funcionesnomima.inc.php',
        'tesoreria/predial_abonos/crear/ContabilidadTrait.php', 'tesoreria/predial_abonos/crear/LiquidacionTrait.php',
        'tesoreria/predial_abonos/crear/ReciboTrait.php',
    ];

    /** One page without the check shows, or saves, the data of the entity to whoever knows its address. */
    public function test_every_legacy_page_asks_for_a_login_before_anything_else(): void
    {
        $open = [];
        $pages = 0;
        $folders = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator(self::ROOT, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $file, string $path): bool => ! $file->isDir()
                || ! (str_starts_with($file->getFilename(), '.') || in_array(substr($path, strlen(self::ROOT) + 1), self::OTHER_FOLDERS, true)),
        );
        foreach (new RecursiveIteratorIterator($folders) as $path => $file) {
            $page = substr((string) $path, strlen(self::ROOT) + 1);
            if ($file->getExtension() !== 'php' || in_array($page, self::OPEN, true)) {
                continue;
            }
            $pages++;
            if (preg_match('~^<\?php\s+require_once __DIR__\.\'/(\.\./)*vendor/autoload\.php\';\s+App\\\\Http\\\\LoginRequired::check\(\);~', (string) file_get_contents((string) $path, length: 300)) !== 1) {
                $open[] = $page;
            }
        }

        $this->assertGreaterThan(1000, $pages);
        $this->assertSame([], $open);
    }

    public function test_a_script_asking_for_data_is_told_apart_from_a_page(): void
    {
        $this->assertTrue(LoginRequired::opensPage(['REQUEST_METHOD' => 'POST', 'HTTP_SEC_FETCH_DEST' => 'iframe']));
        $this->assertFalse(LoginRequired::opensPage(['REQUEST_METHOD' => 'GET', 'HTTP_SEC_FETCH_DEST' => 'empty']));
        $this->assertTrue(LoginRequired::opensPage(['REQUEST_METHOD' => 'GET']));
        $this->assertFalse(LoginRequired::opensPage(['REQUEST_METHOD' => 'POST']));
    }

    public function test_only_a_logged_in_user_reaches_the_page(): void
    {
        $folder = sys_get_temp_dir().'/login-required-'.bin2hex(random_bytes(6));
        mkdir($folder);
        $autoload = var_export((string) realpath(self::ROOT.'/vendor/autoload.php'), true);
        file_put_contents($folder.'/page.php', "<?php require {$autoload}; App\\Http\\LoginRequired::check(); echo 'data';");
        file_put_contents($folder.'/enter.php', "<?php session_start(); \$_SESSION['login'] = true; echo session_id();");
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        $server = proc_open(
            [PHP_BINARY, '-d', 'auto_prepend_file=', '-d', 'session.save_path='.$folder, '-S', $address, '-t', $folder],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            null,
            [...getenv(), 'TENANCY_ENABLED' => 'false', 'XDEBUG_MODE' => 'off'],
        );

        try {
            for ($tries = 0; $tries < 100 && ! @stream_socket_client("tcp://{$address}"); $tries++) {
                usleep(20000);
            }
            [$status, $body, $headers] = $this->ask("http://{$address}/page.php");
            $this->assertStringContainsString('302', $status);
            $this->assertStringNotContainsString('data', $body);
            $this->assertContains("Location: http://{$address}/", $headers);

            [$status, $body] = $this->ask("http://{$address}/page.php", ['Sec-Fetch-Dest: empty']);
            $this->assertStringContainsString('401', $status);
            $this->assertFalse(json_decode($body, true)['status']);

            [, $session] = $this->ask("http://{$address}/enter.php");
            [$status, $body] = $this->ask("http://{$address}/page.php", ["Cookie: PHPSESSID={$session}"]);
            $this->assertStringContainsString('200', $status);
            $this->assertSame('data', $body);
        } finally {
            proc_terminate($server);
            proc_close($server);
            array_map(unlink(...), (array) glob($folder.'/*'));
            rmdir($folder);
        }
    }

    /**
     * @param  list<string>  $headers
     * @return array{string, string, list<string>}
     */
    private function ask(string $url, array $headers = []): array
    {
        $body = (string) file_get_contents($url, false, stream_context_create(['http' => ['header' => $headers, 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 5]]));
        $answer = http_get_last_response_headers() ?? [];

        return [$answer[0] ?? '', $body, $answer];
    }
}
