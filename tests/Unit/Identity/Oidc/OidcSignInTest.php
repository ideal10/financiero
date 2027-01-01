<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use App\Identity\Oidc\Base64Url;
use App\Identity\Oidc\IdTokenVerifier;
use App\Identity\Oidc\IssuerClient;
use App\Identity\Oidc\OidcSignIn;
use App\Identity\Oidc\SignInFailed;
use App\Identity\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Tests\Unit\Identity\InMemoryUserDirectory;

final class OidcSignInTest extends TestCase
{
    private const int NOW = 1_800_000_000;

    private const string NOT_VERIFIED = 'Su cuenta de IDEAL.10 no está verificada para esta entidad. Ábrala en «Sus entidades» y verifíquela.';

    private const string INACTIVE = 'El usuario no está activo en Financiero. Comuníquese con el administrador de la entidad.';

    private InMemoryUserDirectory $directory;

    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    /** @var array<string, mixed> */
    private array $session = [];

    protected function setUp(): void
    {
        $this->directory = new InMemoryUserDirectory(
            InMemoryUserDirectory::user(7, 'ana@acme.test'),
            InMemoryUserDirectory::user(8, active: false),
            InMemoryUserDirectory::user(9, roleName: null),
            InMemoryUserDirectory::user(1),
        );
    }

    public function test_begin_sends_the_browser_to_the_issuer_with_pkce_and_remembers_the_request(): void
    {
        $url = $this->signIn([self::json(TestIssuer::metadata())])->begin($this->session);

        $this->assertStringStartsWith(TestIssuer::ISSUER.'/oauth/authorize?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('code', $query['response_type']);
        $this->assertSame(TestIssuer::CLIENT_ID, $query['client_id']);
        $this->assertSame('https://acme.financiero.test/identity/callback', $query['redirect_uri']);
        $this->assertSame('openid profile email entity', $query['scope']);
        $this->assertSame('S256', $query['code_challenge_method']);

        $pending = $this->session[OidcSignIn::SESSION_KEY][$query['state']];
        $this->assertSame($query['nonce'], $pending['nonce']);
        $this->assertSame(Base64Url::encode(hash('sha256', $pending['verifier'], true)), $query['code_challenge']);
    }

    public function test_begin_asks_for_the_account_only_when_told_to(): void
    {
        parse_str((string) parse_url($this->signIn([self::json(TestIssuer::metadata())])->begin($this->session), PHP_URL_QUERY), $direct);
        parse_str((string) parse_url($this->signIn([self::json(TestIssuer::metadata())])->begin($this->session, askForAccount: true), PHP_URL_QUERY), $asking);

        $this->assertArrayNotHasKey('prompt', $direct);
        $this->assertSame('login', $asking['prompt']);
    }

    public function test_the_token_names_the_user(): void
    {
        [$state, $nonce, $verifier] = $this->begin();
        $idToken = TestIssuer::sign(TestIssuer::claims($nonce, self::NOW));

        $signedIn = $this->signIn($this->callbackResponses($idToken))->complete(['code' => 'the-code', 'state' => $state, 'iss' => TestIssuer::ISSUER], $this->session);

        $this->assertSame(7, $signedIn->user->localId);
        $this->assertSame($idToken, $signedIn->idToken);
        $this->assertArrayNotHasKey($state, $this->session[OidcSignIn::SESSION_KEY]);

        $tokenRequest = $this->history[1]['request'];
        $this->assertSame('POST', $tokenRequest->getMethod());
        $this->assertSame('Basic '.base64_encode(TestIssuer::CLIENT_ID.':secret'), $tokenRequest->getHeaderLine('Authorization'));
        parse_str((string) $tokenRequest->getBody(), $form);
        $this->assertSame(['grant_type' => 'authorization_code', 'code' => 'the-code', 'redirect_uri' => 'https://acme.financiero.test/identity/callback', 'code_verifier' => $verifier], $form);
    }

    public function test_a_user_renamed_since_they_were_linked_enters(): void
    {
        $this->directory = new InMemoryUserDirectory(InMemoryUserDirectory::user(7, 'another@acme.test', username: 'RENAMED', document: ' 1007 '));

        $this->assertSame('RENAMED', $this->signInWith([])->username);
    }

    public function test_support_enters_as_the_support_account(): void
    {
        $this->assertSame(1, $this->signInWith(['support' => true, 'financiero_user' => null])->localId);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusedClaims(): iterable
    {
        yield 'no user, though the email is that of one' => [['financiero_user' => null], self::NOT_VERIFIED];
        yield 'the document changed' => [['financiero_user' => TestIssuer::financieroUser(7, '52123456')], self::NOT_VERIFIED];
        yield 'the user was deleted' => [['financiero_user' => TestIssuer::financieroUser(70, '1070')], self::NOT_VERIFIED];
        yield 'the support account without support' => [['financiero_user' => TestIssuer::financieroUser(1, '1001')], self::NOT_VERIFIED];
        yield 'an id as text' => [['financiero_user' => [...TestIssuer::financieroUser(7, '1007'), 'id' => '7']], self::NOT_VERIFIED];
        yield 'no hash' => [['financiero_user' => ['id' => 7]], self::NOT_VERIFIED];
        yield 'not an object' => [['financiero_user' => 7], self::NOT_VERIFIED];
        yield 'support and a user' => [['support' => true], self::NOT_VERIFIED];
        yield 'support as text' => [['support' => 'true', 'financiero_user' => null], self::NOT_VERIFIED];
        yield 'support as text and a user' => [['support' => 'true'], self::NOT_VERIFIED];
        yield 'an inactive user' => [['financiero_user' => TestIssuer::financieroUser(8, '1008')], self::INACTIVE];
        yield 'a user whose role was deleted' => [['financiero_user' => TestIssuer::financieroUser(9, '1009')], self::INACTIVE];
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    #[DataProvider('refusedClaims')]
    public function test_any_other_token_is_refused(array $claims, string $message): void
    {
        $this->expectExceptionObject(new SignInFailed($message));

        $this->signInWith($claims);
    }

    public function test_an_inactive_support_account_is_refused(): void
    {
        $this->directory = new InMemoryUserDirectory(InMemoryUserDirectory::user(1, active: false));

        $this->expectExceptionObject(new SignInFailed(self::INACTIVE));

        $this->signInWith(['support' => true, 'financiero_user' => null]);
    }

    /**
     * The example of the contract with AMS.
     */
    public function test_the_hash_keeps_the_document_as_it_is_written(): void
    {
        $this->assertSame(
            hash('sha256', '01JGH8Z3M5Q7R9T1V3X5Z7B9D1:52.123.456'),
            OidcSignIn::documentHash('01JGH8Z3M5Q7R9T1V3X5Z7B9D1', ' 52.123.456 '),
        );
    }

    public function test_an_unknown_or_reused_state_is_refused(): void
    {
        $this->expectException(SignInFailed::class);

        $this->signIn([])->complete(['code' => 'c', 'state' => 'never-started'], $this->session);
    }

    public function test_an_expired_sign_in_is_refused(): void
    {
        [$state] = $this->begin();

        $this->expectException(SignInFailed::class);

        $this->signIn([], self::NOW + 601)->complete(['code' => 'c', 'state' => $state], $this->session);
    }

    public function test_a_response_from_another_issuer_is_refused(): void
    {
        [$state] = $this->begin();

        $this->expectException(SignInFailed::class);

        $this->signIn([])->complete(['code' => 'c', 'state' => $state, 'iss' => 'https://evil.test'], $this->session);
    }

    public function test_an_access_denied_error_explains_the_entity(): void
    {
        [$state] = $this->begin();

        $this->expectExceptionObject(new SignInFailed('Su cuenta de IDEAL.10 no tiene acceso a esta entidad. Comuníquese con el administrador.'));

        $this->signIn([])->complete(['error' => 'access_denied', 'state' => $state], $this->session);
    }

    public function test_a_refused_token_request_fails_the_sign_in(): void
    {
        [$state] = $this->begin();

        // It must not send anyone to a password form this mode does not have.
        $this->expectExceptionObject(new SignInFailed('No fue posible comunicarse con IDEAL.10. Intente en unos minutos o llame a soporte.'));

        $this->signIn([self::json(TestIssuer::metadata()), self::json(['error' => 'invalid_grant'], 400)])
            ->complete(['code' => 'c', 'state' => $state], $this->session);
    }

    public function test_the_logout_url_returns_to_the_login_page(): void
    {
        $url = $this->signIn([self::json(TestIssuer::metadata())])->logoutUrl('the-id-token', 'https://acme.financiero.test/auth/login');

        $this->assertSame(
            TestIssuer::ISSUER.'/oauth/logout?client_id='.TestIssuer::CLIENT_ID.'&id_token_hint=the-id-token&post_logout_redirect_uri=https%3A%2F%2Facme.financiero.test%2Fauth%2Flogin',
            $url,
        );
    }

    public function test_the_logout_url_names_the_client_alone_without_an_id_token(): void
    {
        $url = $this->signIn([self::json(TestIssuer::metadata())])->logoutUrl(null, 'https://acme.financiero.test/auth/login');
        parse_str((string) parse_url((string) $url, PHP_URL_QUERY), $query);

        $this->assertSame(['client_id' => TestIssuer::CLIENT_ID, 'post_logout_redirect_uri' => 'https://acme.financiero.test/auth/login'], $query);
    }

    /**
     * Starts a sign-in and returns its state, nonce and verifier.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function begin(): array
    {
        $url = $this->signIn([self::json(TestIssuer::metadata())])->begin($this->session);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $pending = $this->session[OidcSignIn::SESSION_KEY][$query['state']];
        $this->history = [];

        return [$query['state'], $pending['nonce'], $pending['verifier']];
    }

    /**
     * A whole sign-in whose ID token carries these claims.
     *
     * @param  array<string, mixed>  $claims
     */
    private function signInWith(array $claims): User
    {
        [$state, $nonce] = $this->begin();
        $idToken = TestIssuer::sign(TestIssuer::claims($nonce, self::NOW, $claims));

        return $this->signIn($this->callbackResponses($idToken))->complete(['code' => 'c', 'state' => $state], $this->session)->user;
    }

    /**
     * @return list<Response> discovery, token, JWKS
     */
    private function callbackResponses(string $idToken): array
    {
        return [
            self::json(TestIssuer::metadata()),
            self::json(['access_token' => 'at', 'token_type' => 'Bearer', 'expires_in' => 3600, 'id_token' => $idToken]),
            self::json(['keys' => TestIssuer::jwks()]),
        ];
    }

    /**
     * @param  list<Response>  $responses
     */
    private function signIn(array $responses, int $now = self::NOW): OidcSignIn
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));
        $config = TestIssuer::config();

        return new OidcSignIn(
            $config,
            new IssuerClient(new Client(['handler' => $stack]), $config),
            new IdTokenVerifier($config),
            $this->directory,
            static fn (): int => $now,
        );
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private static function json(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], (string) json_encode($body));
    }
}
