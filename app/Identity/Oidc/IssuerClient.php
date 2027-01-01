<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

/**
 * The HTTP side of signing in through AMS: discovery, the JWKS and the
 * token request (client_secret_basic). Discovery and the keys are read once
 * per request.
 */
final class IssuerClient
{
    /** @var array<string, mixed>|null */
    private ?array $metadata = null;

    public function __construct(
        private readonly GuzzleClient $http,
        private readonly OidcClientConfig $config,
    ) {
    }

    public static function forConfig(OidcClientConfig $config): self
    {
        return new self(self::httpClient(), $config);
    }

    public static function httpClient(): GuzzleClient
    {
        // An AMS that is off must not hold the server's threads for long.
        return new GuzzleClient(['connect_timeout' => 2, 'timeout' => 10]);
    }

    /**
     * `/.well-known/openid-configuration` of the issuer, whose `issuer` must
     * be the configured one.
     *
     * @return array<string, mixed>
     *
     * @throws SignInFailed
     */
    public function metadata(): array
    {
        if ($this->metadata !== null) {
            return $this->metadata;
        }

        $metadata = $this->getJson($this->config->issuer.'/.well-known/openid-configuration');

        if (($metadata['issuer'] ?? null) !== $this->config->issuer) {
            throw self::unavailable('the discovery document names another issuer');
        }

        foreach (['authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $endpoint) {
            if (! is_string($metadata[$endpoint] ?? null)) {
                throw self::unavailable("the discovery document has no {$endpoint}");
            }
        }

        return $this->metadata = $metadata;
    }

    public function endpoint(string $name): ?string
    {
        $value = $this->metadata()[$name] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws SignInFailed
     */
    public function keys(): array
    {
        $keys = $this->getJson((string) $this->endpoint('jwks_uri'))['keys'] ?? null;

        if (! is_array($keys)) {
            throw self::unavailable('the JWKS has no keys');
        }

        return array_values(array_filter($keys, is_array(...)));
    }

    /**
     * Where to send the browser for an authorization code: the authorization
     * code flow with PKCE, for this client.
     *
     * @param  string|null  $prompt  `login` to ask who signs in, `none` to ask nothing
     *
     * @throws SignInFailed
     */
    public function authorizationUrl(string $scopes, string $state, string $nonce, string $codeVerifier, ?string $prompt = null): string
    {
        $endpoint = (string) $this->endpoint('authorization_endpoint');

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').http_build_query([
            'response_type' => 'code',
            'client_id' => $this->config->clientId,
            'redirect_uri' => $this->config->redirectUri,
            'scope' => $scopes,
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => Base64Url::encode(hash('sha256', $codeVerifier, true)),
            'code_challenge_method' => 'S256',
            ...($prompt === null ? [] : ['prompt' => $prompt]),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Trades the authorization code for tokens.
     *
     * @return array{id_token: string, access_token: string}
     *
     * @throws SignInFailed
     */
    public function exchangeCode(string $code, string $codeVerifier): array
    {
        $response = $this->requestToken($code, $codeVerifier);
        $body = json_decode((string) $response->getBody(), true);

        if ($response->getStatusCode() !== 200 || ! is_array($body) || ! is_string($body['id_token'] ?? null) || ! is_string($body['access_token'] ?? null)) {
            throw self::unavailable('the token request was refused: '.self::errorOf($response));
        }

        return ['id_token' => $body['id_token'], 'access_token' => $body['access_token']];
    }

    /**
     * The issuer's answer to the token request, whatever it is.
     *
     * @throws SignInFailed when there is none
     */
    public function requestToken(string $code, string $codeVerifier): ResponseInterface
    {
        try {
            return $this->http->request('POST', (string) $this->endpoint('token_endpoint'), [
                'auth' => [rawurlencode($this->config->clientId), rawurlencode($this->config->clientSecret)],
                'form_params' => [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $this->config->redirectUri,
                    'code_verifier' => $codeVerifier,
                ],
                'headers' => ['Accept' => 'application/json'],
                'http_errors' => false,
            ]);
        } catch (GuzzleException $e) {
            throw self::unavailable('the token request failed: '.$e->getMessage(), $e);
        }
    }

    /**
     * The OAuth error of an answer, or its HTTP status when it names none.
     */
    public static function errorOf(ResponseInterface $response): string
    {
        $body = json_decode((string) $response->getBody(), true);

        return is_array($body) && is_string($body['error'] ?? null) ? $body['error'] : 'HTTP '.$response->getStatusCode();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws SignInFailed
     */
    private function getJson(string $url): array
    {
        try {
            $response = $this->http->request('GET', $url, ['headers' => ['Accept' => 'application/json']]);
        } catch (GuzzleException $e) {
            throw self::unavailable('GET '.$url.' failed: '.$e->getMessage(), $e);
        }

        $decoded = json_decode((string) $response->getBody(), true);

        if (! is_array($decoded)) {
            throw self::unavailable('GET '.$url.' did not return JSON');
        }

        return $decoded;
    }

    private static function unavailable(string $reason, ?\Throwable $previous = null): SignInFailed
    {
        return new SignInFailed(
            'No fue posible comunicarse con IDEAL.10. Intente en unos minutos o llame a soporte.',
            0,
            new \RuntimeException('AMS issuer: '.$reason.'.', 0, $previous),
        );
    }
}
