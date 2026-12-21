<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;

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
        return new self(new GuzzleClient(['connect_timeout' => 3, 'timeout' => 10]), $config);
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
     * Trades the authorization code for tokens.
     *
     * @return array{id_token: string, access_token: string}
     *
     * @throws SignInFailed
     */
    public function exchangeCode(string $code, string $codeVerifier): array
    {
        try {
            $response = $this->http->request('POST', (string) $this->endpoint('token_endpoint'), [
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

        $body = json_decode((string) $response->getBody(), true);

        if ($response->getStatusCode() !== 200 || ! is_array($body) || ! is_string($body['id_token'] ?? null) || ! is_string($body['access_token'] ?? null)) {
            $error = is_array($body) && is_string($body['error'] ?? null) ? $body['error'] : 'HTTP '.$response->getStatusCode();

            throw self::unavailable('the token request was refused: '.$error);
        }

        return ['id_token' => $body['id_token'], 'access_token' => $body['access_token']];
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
            'El servicio de inicio de sesión de IDEAL.10 no está disponible. Intente de nuevo o ingrese con su usuario y contraseña.',
            0,
            new \RuntimeException('AMS issuer: '.$reason.'.', 0, $previous),
        );
    }
}
