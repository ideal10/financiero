<?php

declare(strict_types=1);

namespace App\Help;

use App\Ideal10\Ideal10Api;
use App\Ideal10\Ideal10ApiUnavailable;

/**
 * Reads the help articles financiero's users see in Ayuda
 * (/principal/ayuda) from ideal-10.com's API, where they are written and
 * published (Financiero › Ayuda in that site's panel).
 *
 * Every call passes the financiero modules the user can open, so the API
 * only answers with the help of those modules plus the general help.
 * Every read throws Ideal10ApiUnavailable when the API can't be read.
 */
final class HelpCenter
{
    public function __construct(private readonly Ideal10Api $api)
    {
    }

    /** @throws Ideal10ApiUnavailable when the API is not configured */
    public static function fromEnv(): self
    {
        return new self(Ideal10Api::fromEnv());
    }

    /**
     * The modules with their published articles, in the site's order.
     *
     * @param  list<int>  $moduleIds  financiero modules the user can open
     * `financieroModuleId` is the financiero module (`modulos.id_modulo`) the
     * help module documents, null for the general help.
     *
     * @return list<array{id: int, name: string, financieroModuleId: int|null, articles: list<array{title: string, slug: string}>}>
     */
    public function modules(array $moduleIds): array
    {
        return array_map(
            fn (array $module): array => [
                'id' => (int) $module['id'],
                'name' => (string) $module['name'],
                'financieroModuleId' => isset($module['financieroModuleId']) ? (int) $module['financieroModuleId'] : null,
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
     * @return array<string, mixed>
     */
    private function get(string $path, array $moduleIds, array $query = [], bool $allowNotFound = false): array
    {
        $query['financiero_modules'] = implode(',', array_map('intval', $moduleIds));

        return $this->api->get('help/' . $path, $query, $allowNotFound);
    }
}
