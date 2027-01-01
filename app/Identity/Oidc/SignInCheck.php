<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use Closure;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * Whether people could sign in through AMS with a client, asked to the issuer
 * from here, before turning it on (`identity-configure --mode=idp`). It stops
 * at the first failure and says it in the words of whoever fixes it.
 *
 * It cannot tell whether the entity id is the right one, as only a real token
 * carries it, nor whether anyone has verified their user in AMS yet.
 */
final readonly class SignInCheck
{
    private const string CALLBACK = '/identity/callback';

    /** Seconds the clocks may differ; IdTokenVerifier tolerates 60. */
    private const int MAX_CLOCK_DIFFERENCE = 30;

    private IssuerClient $issuer;

    /**
     * @param  string|null  $domain  the tenant's domain, null without tenancy
     * @param  Closure(): int|null  $clock  current Unix time, for tests
     */
    public function __construct(
        private GuzzleClient $http,
        private OidcClientConfig $config,
        private ?string $domain,
        private ?Closure $clock = null,
    ) {
        $this->issuer = new IssuerClient($http, $config);
    }

    public static function forConfig(OidcClientConfig $config, ?string $domain): self
    {
        return new self(IssuerClient::httpClient(), $config, $domain);
    }

    /**
     * @return list<string> what works but should be looked at
     *
     * @throws RuntimeException with the first thing that would stop a sign-in
     */
    public function run(): array
    {
        $this->checkRedirectUri();

        try {
            $this->checkIssuer();
            $this->checkAuthorization();
            $this->checkSecret();
        } catch (SignInFailed $e) {
            throw new RuntimeException($e->getPrevious()?->getMessage() ?? $e->getMessage(), 0, $e);
        }

        return str_starts_with($this->config->redirectUri, 'https://') ? [] : ["the redirect URI {$this->config->redirectUri} is not https"];
    }

    /**
     * The client of another tenant has valid values too: only its address
     * tells them apart.
     */
    private function checkRedirectUri(): void
    {
        $uri = $this->config->redirectUri;

        if (! str_ends_with($uri, self::CALLBACK)) {
            throw new RuntimeException("The redirect URI {$uri} does not end in ".self::CALLBACK.'.');
        }

        $label = explode('.', (string) parse_url($uri, PHP_URL_HOST))[0];
        if ($this->domain !== null && strcasecmp($label, $this->domain) !== 0) {
            throw new RuntimeException("The redirect URI {$uri} is not of {$this->domain}: this looks like the client of another tenant.");
        }
    }

    /**
     * @throws SignInFailed
     */
    private function checkIssuer(): void
    {
        $claims = $this->issuer->metadata()['claims_supported'] ?? null;

        if (! is_array($claims) || ! in_array('financiero_user', $claims, true)) {
            throw new RuntimeException('AMS does not say which Financiero user a person is (no financiero_user in claims_supported): deploy the version that does first.');
        }

        if ($this->issuer->keys() === []) {
            throw new RuntimeException('The issuer publishes no signing keys.');
        }
    }

    /**
     * Without a session and with `prompt=none`, an issuer that knows the
     * client and the address sends the browser back with `login_required`.
     *
     * @throws SignInFailed
     */
    private function checkAuthorization(): void
    {
        $state = Base64Url::encode(random_bytes(24));
        $url = $this->issuer->authorizationUrl('openid', $state, Base64Url::encode(random_bytes(24)), Base64Url::encode(random_bytes(48)), 'none');

        try {
            $response = $this->http->request('GET', $url, ['allow_redirects' => false, 'http_errors' => false]);
        } catch (GuzzleException $e) {
            throw new RuntimeException('The authorization endpoint does not answer: '.$e->getMessage(), 0, $e);
        }
        $this->checkClock($response);

        $location = $response->getHeaderLine('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        if (! str_starts_with($location, $this->config->redirectUri.'?') || ($query['state'] ?? null) !== $state) {
            throw new RuntimeException("AMS does not accept the client {$this->config->clientId} with the redirect URI {$this->config->redirectUri} (HTTP {$response->getStatusCode()}): it is not registered, or was revoked.");
        }
        if (($query['error'] ?? null) !== 'login_required') {
            throw new RuntimeException('AMS answered the sign-in with '.(is_string($query['error'] ?? null) ? $query['error'] : 'no error').' instead of login_required.');
        }
    }

    private function checkClock(ResponseInterface $response): void
    {
        $theirs = strtotime($response->getHeaderLine('Date'));
        $ours = $this->clock === null ? time() : ($this->clock)();

        if ($theirs !== false && abs($theirs - $ours) >= self::MAX_CLOCK_DIFFERENCE) {
            throw new RuntimeException('The clocks of AMS and Financiero differ by '.abs($theirs - $ours).' seconds: synchronise them.');
        }
    }

    /**
     * With an invented code, `invalid_grant` means the client and its secret
     * were accepted.
     *
     * @throws SignInFailed
     */
    private function checkSecret(): void
    {
        $error = IssuerClient::errorOf($this->issuer->requestToken('identity-configure-check', Base64Url::encode(random_bytes(48))));

        if ($error !== 'invalid_grant') {
            throw new RuntimeException($error === 'invalid_client'
                ? 'AMS refuses the client secret: it was replaced, or the client was revoked.'
                : "AMS answered the token request with {$error} instead of invalid_grant.");
        }
    }
}
