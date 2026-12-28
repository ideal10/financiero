<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use App\Identity\Oidc\Base64Url;
use App\Identity\Oidc\IdTokenVerifier;
use App\Identity\Oidc\IssuerClient;
use App\Identity\Oidc\OidcSignIn;
use App\Identity\Oidc\SignInFailed;
use App\Identity\SubjectLinkedUserDirectory;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Tests\Unit\Identity\InMemorySubjectLinks;
use Tests\Unit\Identity\InMemoryUserDirectory;

final class OidcSignInTest extends TestCase
{
    private const int NOW = 1_800_000_000;

    private InMemoryUserDirectory $directory;

    private InMemorySubjectLinks $links;

    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    /** @var array<string, mixed> */
    private array $session = [];

    protected function setUp(): void
    {
        $this->directory = new InMemoryUserDirectory(
            InMemoryUserDirectory::user(7, 'ana@acme.test'),
            InMemoryUserDirectory::user(8, 'inactive@acme.test', active: false),
        );
        $this->links = new InMemorySubjectLinks();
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

    public function test_the_first_sign_in_links_the_subject_to_the_user_with_the_email(): void
    {
        [$state, $nonce, $verifier] = $this->begin();
        $idToken = TestIssuer::sign(TestIssuer::claims($nonce, self::NOW));

        $signedIn = $this->signIn($this->callbackResponses($idToken))->complete(['code' => 'the-code', 'state' => $state, 'iss' => TestIssuer::ISSUER], $this->session);

        $this->assertSame(7, $signedIn->user->localId);
        $this->assertSame($idToken, $signedIn->idToken);
        $this->assertSame(['01JACCOUNT0000000000000000' => 7], $this->links->links);
        $this->assertArrayNotHasKey($state, $this->session[OidcSignIn::SESSION_KEY]);

        $tokenRequest = $this->history[1]['request'];
        $this->assertSame('POST', $tokenRequest->getMethod());
        $this->assertSame('Basic '.base64_encode(TestIssuer::CLIENT_ID.':secret'), $tokenRequest->getHeaderLine('Authorization'));
        parse_str((string) $tokenRequest->getBody(), $form);
        $this->assertSame(['grant_type' => 'authorization_code', 'code' => 'the-code', 'redirect_uri' => 'https://acme.financiero.test/identity/callback', 'code_verifier' => $verifier], $form);
    }

    public function test_later_sign_ins_use_the_link_even_when_the_email_changed(): void
    {
        $this->links->link('01JACCOUNT0000000000000000', 7);
        [$state, $nonce] = $this->begin();
        $idToken = TestIssuer::sign(TestIssuer::claims($nonce, self::NOW, ['email' => 'new-address@acme.test']));

        $signedIn = $this->signIn($this->callbackResponses($idToken))->complete(['code' => 'c', 'state' => $state], $this->session);

        $this->assertSame(7, $signedIn->user->localId);
        $this->assertSame('01JACCOUNT0000000000000000', $signedIn->user->sub);
    }

    public function test_an_unknown_email_is_refused(): void
    {
        [$state, $nonce] = $this->begin();
        $idToken = TestIssuer::sign(TestIssuer::claims($nonce, self::NOW, ['email' => 'nobody@acme.test']));

        $this->expectExceptionObject(new SignInFailed('No hay un único usuario activo de Financiero con el correo nobody@acme.test. Comuníquese con el administrador.'));

        $this->signIn($this->callbackResponses($idToken))->complete(['code' => 'c', 'state' => $state], $this->session);
    }

    public function test_an_inactive_linked_user_is_refused(): void
    {
        $this->links->link('01JACCOUNT0000000000000000', 8);
        [$state, $nonce] = $this->begin();
        $idToken = TestIssuer::sign(TestIssuer::claims($nonce, self::NOW));

        $this->expectExceptionObject(new SignInFailed('El usuario no está activo.'));

        $this->signIn($this->callbackResponses($idToken))->complete(['code' => 'c', 'state' => $state], $this->session);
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

        $this->expectException(SignInFailed::class);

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
            new SubjectLinkedUserDirectory($this->directory, $this->links),
            $this->links,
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
