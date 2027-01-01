<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use PHPUnit\Framework\Attributes\After;

/**
 * TestIssuer behind an HTTP address, for what runs in another process: each
 * path answers with a file of a temporary folder. The authorization endpoint
 * knows nobody (`login_required`), and the token endpoint refuses every code
 * until issuerGives() puts a token there.
 */
trait ServesIssuer
{
    private const string ISSUER_ROUTER = <<<'PHP'
        <?php
        $name = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
        if ($name === 'authorize') {
            header('Location: '.$_GET['redirect_uri'].'?error=login_required&state='.$_GET['state'], true, 302);
        } elseif (is_file(__DIR__."/{$name}.json")) {
            readfile(__DIR__."/{$name}.json");
        } else {
            http_response_code(400);
            echo '{"error":"invalid_grant"}';
        }
        PHP;

    /** @var resource|null */
    private $issuer = null;

    private string $issuerUrl = '';

    private string $issuerFolder = '';

    #[After]
    protected function stopIssuer(): void
    {
        if ($this->issuer === null) {
            return;
        }
        proc_terminate($this->issuer);
        proc_close($this->issuer);
        $this->issuer = null;
        foreach (['router.php', 'openid-configuration.json', 'jwks.json', 'token.json'] as $file) {
            if (is_file("{$this->issuerFolder}/{$file}")) {
                unlink("{$this->issuerFolder}/{$file}");
            }
        }
        rmdir($this->issuerFolder);
    }

    private function serveIssuer(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($socket);
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $this->issuerUrl = "http://{$address}";
        $this->issuerFolder = sys_get_temp_dir().'/sign-in-issuer-'.bin2hex(random_bytes(6));
        mkdir($this->issuerFolder);
        $metadata = (string) json_encode(TestIssuer::metadata(), JSON_UNESCAPED_SLASHES);
        file_put_contents("{$this->issuerFolder}/openid-configuration.json", str_replace(TestIssuer::ISSUER, $this->issuerUrl, $metadata));
        file_put_contents("{$this->issuerFolder}/jwks.json", json_encode(['keys' => TestIssuer::jwks()]));
        file_put_contents("{$this->issuerFolder}/router.php", self::ISSUER_ROUTER);

        $discard = ['file', '/dev/null', 'w'];
        $issuer = proc_open([PHP_BINARY, '-S', $address, "{$this->issuerFolder}/router.php"], [['file', '/dev/null', 'r'], $discard, $discard], $pipes);
        $this->assertNotFalse($issuer);
        $this->issuer = $issuer;
        for ($attempt = 0; $attempt < 100 && @file_get_contents("{$this->issuerUrl}/jwks") === false; $attempt++) {
            usleep(50_000);
        }
    }

    /**
     * What the next code is traded for: an ID token of TestIssuer::claims()
     * with these over them.
     *
     * @param  array<string, mixed>  $claims
     */
    private function issuerGives(string $nonce, array $claims): void
    {
        $token = TestIssuer::sign(TestIssuer::claims($nonce, time(), ['iss' => $this->issuerUrl, ...$claims]));
        file_put_contents("{$this->issuerFolder}/token.json", json_encode(['access_token' => 'at', 'id_token' => $token]));
    }
}
