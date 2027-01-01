<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use App\Identity\Identity;
use App\Identity\User;
use App\Identity\UserDirectory;
use Closure;

/**
 * Signing in through the central AMS issuer (IDENTITY_MODE=idp): the
 * authorization code flow with PKCE, then the local user the ID token names.
 *
 * Which user a person is, they prove once in AMS, which keeps the link.
 * Financiero stores nothing of it: on every sign-in the token carries the id
 * of the user and a hash of their document, and both must still be true here.
 * The email plays no part. See docs/identity.md.
 */
final readonly class OidcSignIn
{
    /** `$_SESSION` key holding the pending sign-ins, by state. */
    public const string SESSION_KEY = 'identity_oidc';

    /** Seconds a started sign-in may take to come back. */
    private const int PENDING_TTL = 600;

    /** Pending sign-ins kept per session (several tabs). */
    private const int MAX_PENDING = 5;

    public const string SCOPES = 'openid profile email entity';

    /**
     * @param  Closure(): int|null  $clock  current Unix time, for tests
     */
    public function __construct(
        private OidcClientConfig $config,
        private IssuerClient $issuer,
        private IdTokenVerifier $verifier,
        private UserDirectory $users,
        private ?Closure $clock = null,
    ) {
    }

    public static function forRequest(): self
    {
        $config = OidcClientConfig::fromEnv();

        return new self(
            $config,
            IssuerClient::forConfig($config),
            new IdTokenVerifier($config),
            Identity::users(),
        );
    }

    /**
     * Starts a sign-in: remembers its state, nonce and PKCE verifier in the
     * session and returns the issuer URL to send the browser to.
     *
     * @param  array<string, mixed>  $session  `$_SESSION`
     * @param  bool  $askForAccount  have the issuer ask who signs in, also with an open session there
     *
     * @throws SignInFailed when the issuer cannot be reached
     */
    public function begin(array &$session, bool $askForAccount = false): string
    {
        $state = Base64Url::encode(random_bytes(24));
        $nonce = Base64Url::encode(random_bytes(24));
        $verifier = Base64Url::encode(random_bytes(48));
        $now = $this->now();

        $pending = array_filter(
            is_array($session[self::SESSION_KEY] ?? null) ? $session[self::SESSION_KEY] : [],
            static fn (mixed $entry): bool => is_array($entry) && ($entry['created'] ?? 0) > $now - self::PENDING_TTL,
        );
        $pending[$state] = ['nonce' => $nonce, 'verifier' => $verifier, 'created' => $now];
        $session[self::SESSION_KEY] = array_slice($pending, -self::MAX_PENDING, null, true);

        $endpoint = (string) $this->issuer->endpoint('authorization_endpoint');

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').http_build_query([
            'response_type' => 'code',
            'client_id' => $this->config->clientId,
            'redirect_uri' => $this->config->redirectUri,
            'scope' => self::SCOPES,
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => Base64Url::encode(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
            ...($askForAccount ? ['prompt' => 'login'] : []),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Finishes the sign-in the issuer redirected back with.
     *
     * @param  array<string, mixed>  $query  the callback's query parameters
     * @param  array<string, mixed>  $session  `$_SESSION`
     *
     * @throws SignInFailed with the message to show
     */
    public function complete(array $query, array &$session): SignedIn
    {
        $state = is_string($query['state'] ?? null) ? $query['state'] : '';
        $pending = $session[self::SESSION_KEY][$state] ?? null;
        unset($session[self::SESSION_KEY][$state]);

        if (! is_array($pending) || ($pending['created'] ?? 0) <= $this->now() - self::PENDING_TTL) {
            throw new SignInFailed('La solicitud de inicio de sesión venció o no es válida. Intente de nuevo.');
        }

        if (isset($query['iss']) && $query['iss'] !== $this->config->issuer) {
            throw new SignInFailed('La respuesta de inicio de sesión no viene de IDEAL.10.');
        }

        if (is_string($query['error'] ?? null)) {
            throw new SignInFailed(match ($query['error']) {
                'access_denied' => 'Su cuenta de IDEAL.10 no tiene acceso a esta entidad. Comuníquese con el administrador.',
                default => 'IDEAL.10 no completó el inicio de sesión. Intente de nuevo.',
            });
        }

        $code = is_string($query['code'] ?? null) ? $query['code'] : '';
        if ($code === '') {
            throw new SignInFailed('IDEAL.10 no completó el inicio de sesión. Intente de nuevo.');
        }

        $tokens = $this->issuer->exchangeCode($code, (string) $pending['verifier']);
        $claims = $this->verifier->verify($tokens['id_token'], $this->issuer->keys(), (string) $pending['nonce'], $this->now());

        return new SignedIn($this->localUser($claims), $tokens['id_token']);
    }

    /**
     * The issuer's logout URL that comes back to $postLogoutRedirectUri, or
     * null when the issuer has none. Without an ID token the client id alone
     * names this application to the issuer.
     */
    public function logoutUrl(?string $idToken, string $postLogoutRedirectUri): ?string
    {
        $endpoint = $this->issuer->endpoint('end_session_endpoint');

        if ($endpoint === null) {
            return null;
        }

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').http_build_query([
            'client_id' => $this->config->clientId,
            ...($idToken === null || $idToken === '' ? [] : ['id_token_hint' => $idToken]),
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * The user the token names with `financiero_user`, or the Ideal 10 support
     * account with `support`, which is exactly `true` or absent.
     *
     * @param  array<string, mixed>  $claims  verified ID token claims
     *
     * @throws SignInFailed
     */
    private function localUser(array $claims): User
    {
        $link = $claims['financiero_user'] ?? null;

        if (array_key_exists('support', $claims)) {
            $user = $claims['support'] === true && $link === null ? $this->users->byLocalId(User::SUPPORT_ID) : null;
        } else {
            $user = is_array($link) ? $this->linkedUser((string) $claims['sub'], $link) : null;
        }

        if ($user === null) {
            throw new SignInFailed('Su cuenta de IDEAL.10 no está verificada para esta entidad. Ábrala en «Sus entidades» y verifíquela.');
        }

        if (! $user->canSignIn()) {
            throw new SignInFailed('El usuario no está activo en Financiero. Comuníquese con el administrador de la entidad.');
        }

        return $user;
    }

    /**
     * @param  array<mixed>  $link  the `financiero_user` claim
     */
    private function linkedUser(string $sub, array $link): ?User
    {
        $id = $link['id'] ?? null;
        $hash = $link['document_hash'] ?? null;

        if (! is_int($id) || $id <= User::SUPPORT_ID || ! is_string($hash)) {
            return null;
        }

        $user = $this->users->byLocalId($id);

        return $user !== null && hash_equals(self::documentHash($sub, $user->document), $hash) ? $user : null;
    }

    /**
     * How AMS says which document the user had when they were linked, without
     * writing it in the token. AMS computes the same.
     */
    public static function documentHash(string $sub, string $document): string
    {
        return hash('sha256', $sub.':'.trim($document));
    }

    private function now(): int
    {
        return $this->clock === null ? time() : ($this->clock)();
    }
}
