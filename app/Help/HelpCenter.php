<?php

declare(strict_types=1);

namespace App\Help;

use App\Env;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\ResponseException;

/**
 * Reads the help articles financiero's users see in Ayuda
 * (/principal/ayuda) from ideal-10.com's help API, where they are written
 * and published (Financiero › Ayuda in that site's panel).
 *
 * Every call passes the financiero modules the user can open, so the API
 * only answers with the help of those modules plus the general help.
 */
final class HelpCenter
{
    public function __construct(
        private readonly GuzzleClient $http,
        private readonly string $baseUrl,
        private readonly string $token,
    ) {
    }

    /**
     * From HELP_API_URL (the site, e.g. https://ideal-10.com) and
     * HELP_API_TOKEN (a token generated in its panel, Ayuda ›
     * Parametrización).
     *
     * @throws HelpCenterUnavailable when either is not configured
     */
    public static function fromEnv(): self
    {
        $baseUrl = Env::get('HELP_API_URL');
        $token = Env::get('HELP_API_TOKEN');

        if ($baseUrl === null || $token === null) {
            throw new HelpCenterUnavailable('HELP_API_URL and HELP_API_TOKEN are not configured.');
        }

        return new self(new GuzzleClient(['connect_timeout' => 3, 'timeout' => 10]), $baseUrl, $token);
    }

    /**
     * The modules with their published articles, in the site's order.
     *
     * @param  list<int>  $moduleIds  financiero modules the user can open
     * @return list<array{id: int, name: string, articles: list<array{title: string, slug: string}>}>
     */
    public function modules(array $moduleIds): array
    {
        return array_map(
            fn (array $module): array => [
                'id' => (int) $module['id'],
                'name' => (string) $module['name'],
                'articles' => array_map(
                    fn (array $article): array => ['title' => (string) $article['title'], 'slug' => (string) $article['slug']],
                    $module['articles'] ?? []
                ),
            ],
            $this->get('modules', $moduleIds)['data'] ?? []
        );
    }

    /**
     * A published article of the user's modules, or null when there is none
     * with that slug for them.
     *
     * @param  list<int>  $moduleIds
     * @return array{title: string, slug: string, moduleId: int, module: string, html: string}|null
     */
    public function article(string $slug, array $moduleIds): ?array
    {
        $article = $this->get('articles/' . rawurlencode($slug), $moduleIds, allowNotFound: true)['data'] ?? null;

        if (! is_array($article)) {
            return null;
        }

        return [
            'title' => (string) $article['title'],
            'slug' => (string) $article['slug'],
            'moduleId' => (int) ($article['module']['id'] ?? 0),
            'module' => (string) ($article['module']['name'] ?? ''),
            'html' => (string) $article['html'],
        ];
    }

    /**
     * Published articles of the user's modules whose title or text contains
     * $term (at least two characters), title matches first.
     *
     * @param  list<int>  $moduleIds
     * @return list<array{title: string, slug: string, module: string}>
     */
    public function search(string $term, array $moduleIds): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        return array_map(
            fn (array $article): array => [
                'title' => (string) $article['title'],
                'slug' => (string) $article['slug'],
                'module' => (string) ($article['module']['name'] ?? ''),
            ],
            $this->get('search', $moduleIds, ['q' => $term])['data'] ?? []
        );
    }

    /**
     * @param  list<int>  $moduleIds
     * @param  array<string, string>  $query
     * @return array<string, mixed> the decoded body; [] for a 404 when $allowNotFound
     *
     * @throws HelpCenterUnavailable
     */
    private function get(string $path, array $moduleIds, array $query = [], bool $allowNotFound = false): array
    {
        $url = rtrim($this->baseUrl, '/') . '/api/help/' . $path;
        $query['financiero_modules'] = implode(',', array_map('intval', $moduleIds));

        try {
            $response = $this->http->request('GET', $url, [
                'query' => $query,
                'headers' => ['Authorization' => 'Bearer ' . $this->token, 'Accept' => 'application/json'],
            ]);
        } catch (GuzzleException $e) {
            if ($allowNotFound && $e instanceof ResponseException && $e->getResponse()->getStatusCode() === 404) {
                return [];
            }

            throw new HelpCenterUnavailable('Help API request failed: GET ' . $path . ': ' . $e->getMessage(), 0, $e);
        }

        $decoded = json_decode((string) $response->getBody(), true);

        if (! is_array($decoded)) {
            throw new HelpCenterUnavailable('Help API returned invalid JSON: GET ' . $path);
        }

        return $decoded;
    }
}
