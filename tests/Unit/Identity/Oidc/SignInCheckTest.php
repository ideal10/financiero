<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use App\Identity\Oidc\OidcClientConfig;
use App\Identity\Oidc\SignInCheck;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

final class SignInCheckTest extends TestCase
{
    private const int NOW = 1_800_000_000;

    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    public function test_a_client_people_can_sign_in_with_passes(): void
    {
        $this->assertSame([], $this->check()->run());

        parse_str($this->history[2]['request']->getUri()->getQuery(), $query);
        $this->assertSame(['none', 'openid', 'S256'], [$query['prompt'], $query['scope'], $query['code_challenge_method']]);
        $this->assertSame('Basic '.base64_encode(TestIssuer::CLIENT_ID.':secret'), $this->history[3]['request']->getHeaderLine('Authorization'));
    }

    public function test_an_address_without_https_is_a_warning(): void
    {
        $config = new OidcClientConfig(TestIssuer::ISSUER, TestIssuer::CLIENT_ID, 'secret', 'http://acme.localhost:8085/identity/callback', TestIssuer::ENTITY_ID);

        $this->assertSame(['the redirect URI http://acme.localhost:8085/identity/callback is not https'], $this->check(config: $config)->run());
    }

    public function test_the_client_of_another_tenant_is_refused_before_asking_ams(): void
    {
        try {
            $this->check(domain: 'other')->run();
            $this->fail('The client of acme was accepted for other.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('not of other', $e->getMessage());
        }
        $this->assertSame([], $this->history);
    }

    public function test_without_tenancy_any_host_is_accepted(): void
    {
        $this->assertSame([], $this->check(domain: null)->run());
    }

    public function test_another_address_of_this_installation_is_refused(): void
    {
        $config = new OidcClientConfig(TestIssuer::ISSUER, TestIssuer::CLIENT_ID, 'secret', 'https://acme.financiero.test/auth/login', TestIssuer::ENTITY_ID);

        $this->expectExceptionMessage('does not end in /identity/callback');

        $this->check(config: $config)->run();
    }

    /**
     * @return iterable<string, array{array<int, mixed>, string}>
     */
    public static function failures(): iterable
    {
        yield 'AMS does not answer' => [[0 => new ConnectException('Connection refused', new Request('GET', '/'))], 'Connection refused'];
        yield 'another issuer' => [[0 => self::json(['issuer' => 'https://evil.test'] + TestIssuer::metadata())], 'names another issuer'];
        yield 'an AMS that names no user' => [[0 => self::json(['claims_supported' => ['sub']] + TestIssuer::metadata())], 'no financiero_user'];
        yield 'an AMS that says no claims' => [[0 => self::json(array_diff_key(TestIssuer::metadata(), ['claims_supported' => 1]))], 'no financiero_user'];
        yield 'no keys' => [[1 => self::json(['keys' => []])], 'no signing keys'];
        yield 'the clocks differ' => [[2 => new Response(302, ['Date' => gmdate('D, d M Y H:i:s', self::NOW - 45).' GMT'])], 'differ by 45 seconds'];
        yield 'an unknown client or address' => [[2 => new Response(400, [], 'page')], 'not registered, or was revoked'];
        yield 'sent somewhere else' => [[2 => new Response(302, ['Location' => TestIssuer::ISSUER.'/login'])], 'not registered, or was revoked'];
        yield 'another answer to the sign-in' => [[2 => 'invalid_scope'], 'invalid_scope instead of login_required'];
        yield 'a wrong secret' => [[3 => self::json(['error' => 'invalid_client'], 401)], 'refuses the client secret'];
        yield 'too many requests' => [[3 => new Response(429)], 'HTTP 429 instead of invalid_grant'];
    }

    /**
     * @param  array<int, mixed>  $answers  the ones that change, by position
     */
    #[DataProvider('failures')]
    public function test_it_says_what_would_stop_the_sign_in(array $answers, string $message): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        $this->check($answers)->run();
    }

    /**
     * @param  array<int, mixed>  $answers
     */
    private function check(array $answers = [], ?string $domain = 'acme', ?OidcClientConfig $config = null): SignInCheck
    {
        $config ??= TestIssuer::config();
        $authorize = is_string($answers[2] ?? null) ? $answers[2] : 'login_required';
        $queue = [
            self::json(TestIssuer::metadata()),
            self::json(['keys' => TestIssuer::jwks()]),
            static function (RequestInterface $request) use ($config, $authorize): Response {
                parse_str($request->getUri()->getQuery(), $query);

                return new Response(302, [
                    'Date' => gmdate('D, d M Y H:i:s', self::NOW - 5).' GMT',
                    'Location' => $config->redirectUri.'?'.http_build_query(['error' => $authorize, 'state' => $query['state']]),
                ]);
            },
            self::json(['error' => 'invalid_grant'], 400),
        ];
        $queue = array_replace($queue, array_filter($answers, static fn (mixed $answer): bool => ! is_string($answer)));
        $stack = HandlerStack::create(new MockHandler($queue));
        $stack->push(Middleware::history($this->history));

        return new SignInCheck(new Client(['handler' => $stack]), $config, $domain, static fn (): int => self::NOW);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private static function json(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], (string) json_encode($body));
    }
}
