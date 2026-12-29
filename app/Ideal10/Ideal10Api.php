<?php

declare(strict_types=1);

namespace App\Ideal10;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\ResponseException;

/**
 * The read-only API ideal-10.com offers financiero (/api/financiero/…): the
 * help (App\Help\HelpCenter), the general publications for the home page
 * (App\Home\Publications\GeneralPublications) and the payroll norms
 * (Modules\GestionHumana\Norma\NormasIdeal10), written in that site's panel.
 * It authenticates with a token generated there, in Financiero › Conexión.
 */
final readonly class Ideal10Api
{
    public function __construct(
        private GuzzleClient $http,
        private string $baseUrl,
        private string $token,
    ) {
    }

    /**
     * From IDEAL10_API_URL (the site, e.g. https://ideal-10.com) and
     * IDEAL10_API_TOKEN.
     *
     * @throws Ideal10ApiUnavailable when either is not configured
     */
    public static function fromEnv(): self
    {
        $baseUrl = env('IDEAL10_API_URL');
        $token = env('IDEAL10_API_TOKEN');

        if (! is_string($baseUrl) || $baseUrl === '' || ! is_string($token) || $token === '') {
            throw new Ideal10ApiUnavailable('IDEAL10_API_URL and IDEAL10_API_TOKEN are not configured.');
        }

        return new self(new GuzzleClient(['connect_timeout' => 3, 'timeout' => 10]), $baseUrl, $token);
    }

    /**
     * GETs a path under /api/financiero/ and decodes its JSON.
     *
     * @param  array<string, string>  $query
     * @return array<string, mixed> the decoded body; [] for a 404 when $allowNotFound
     *
     * @throws Ideal10ApiUnavailable
     */
    public function get(string $path, array $query = [], bool $allowNotFound = false): array
    {
        $url = rtrim($this->baseUrl, '/') . '/api/financiero/' . ltrim($path, '/');

        try {
            $response = $this->http->request('GET', $url, [
                'query' => $query,
                'headers' => ['Authorization' => 'Bearer ' . $this->token, 'Accept' => 'application/json'],
            ]);
        } catch (GuzzleException $e) {
            if ($allowNotFound && $e instanceof ResponseException && $e->getResponse()->getStatusCode() === 404) {
                return [];
            }

            throw new Ideal10ApiUnavailable('ideal-10.com API request failed: GET ' . $path . ': ' . $e->getMessage(), 0, $e);
        }

        $decoded = json_decode((string) $response->getBody(), true);

        if (! is_array($decoded)) {
            throw new Ideal10ApiUnavailable('ideal-10.com API returned invalid JSON: GET ' . $path);
        }

        return $decoded;
    }
}
