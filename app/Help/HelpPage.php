<?php

declare(strict_types=1);

namespace App\Help;

/**
 * What Ayuda (/principal/ayuda) shows: the user's help modules with their
 * articles, and one of the start page, a module with all its articles
 * (?modulo=), an article (/principal/ayuda/{slug}) or the results of a
 * search (?buscar=). The texts are the ones financiero's staff read, in
 * Spanish.
 *
 * @phpstan-type Link array{title: string, url: string, current: bool}
 * @phpstan-type Module array{id: int, name: string, url: string, open: bool, current: bool, articles: list<Link>, preview: list<Link>}
 * @phpstan-type Result array{title: string, module: string, url: string}
 * @phpstan-type Page array{
 *     modules: list<Module>,
 *     module: Module|null,
 *     article: array{title: string, module: string, moduleUrl: string, html: string}|null,
 *     search: array{term: string, results: list<Result>}|null,
 *     notice: string|null,
 *     selfUrl: string,
 * }
 */
final readonly class HelpPage
{
    public const string NOT_FOUND = 'El artículo no existe o no está disponible para sus módulos.';

    public const string MODULE_NOT_FOUND = 'El módulo de ayuda no existe o no está disponible para sus módulos.';

    public const string TERM_TOO_SHORT = 'Escriba al menos dos caracteres para buscar.';

    public const string UNAVAILABLE = 'La ayuda no está disponible en este momento. Intente de nuevo más tarde.';

    /** Articles a module's card lists on the start page; the rest are a link away. */
    public const int PREVIEW_SIZE = 5;

    /** Articles the top bar's help panel lists; the rest are in Ayuda. */
    public const int QUICK_HELP_SIZE = 6;

    /** Shortest term the help API searches for. */
    private const int MIN_TERM_LENGTH = 2;

    /**
     * @param  string  $appUrl  financiero's base address (the URL constant)
     */
    public function __construct(private HelpCenter $help, private string $appUrl)
    {
    }

    /**
     * What is asked for goes first in this order: a search, an article, a
     * module, else the start page.
     *
     * @param  list<int>  $moduleIds  financiero modules the user can open
     * @param  string  $slug  the article asked for, '' for none
     * @param  string|null  $term  the search, null when not searching
     * @param  int|null  $helpModuleId  the help module asked for, null for none
     * @return Page
     *
     * @throws \App\Ideal10\Ideal10ApiUnavailable when ideal-10.com's API can't be read
     */
    public function build(array $moduleIds, string $slug, ?string $term, ?int $helpModuleId = null): array
    {
        $term = $term === null ? null : trim($term);
        $slug = $term === null ? $slug : '';
        $helpModuleId = $term === null && $slug === '' ? $helpModuleId : null;

        $article = null;
        $search = null;
        $notice = null;

        if ($term !== null) {
            $search = ['term' => $term, 'results' => $this->results($term, $moduleIds)];
            $notice = mb_strlen($term) < self::MIN_TERM_LENGTH ? self::TERM_TOO_SHORT : null;
        } elseif ($slug !== '') {
            $article = $this->help->article($slug, $moduleIds);
            $notice = $article === null ? self::NOT_FOUND : null;
        }

        $openModuleId = $article['moduleId'] ?? $helpModuleId;
        $modules = $this->modules($moduleIds, $openModuleId, $article['slug'] ?? '');

        $module = null;
        if ($helpModuleId !== null) {
            $module = array_find($modules, static fn (array $candidate): bool => $candidate['id'] === $helpModuleId);
            $notice = $module === null ? self::MODULE_NOT_FOUND : null;
        }

        return [
            'modules' => $modules,
            'module' => $module,
            'article' => $article === null ? null : [
                'title' => $article['title'],
                'module' => $article['module'],
                'moduleUrl' => $this->moduleUrl($article['moduleId']),
                'html' => ArticleLinks::absolute($article['html'], $this->appUrl),
            ],
            'search' => $search,
            'notice' => $notice,
            'selfUrl' => match (true) {
                $term !== null => $this->homeUrl() . '?' . http_build_query(['buscar' => $term]),
                $slug !== '' => $this->articleUrl($slug),
                $helpModuleId !== null => $this->moduleUrl($helpModuleId),
                default => $this->homeUrl(),
            },
        ];
    }

    /**
     * The help the top bar's "?" opens on a page of a financiero module: the
     * articles of the help module that documents it, with a link to that
     * module in Ayuda. A page outside a module, or of a module without help,
     * gets the general help (the modules of no financiero module) and a link
     * to Ayuda's start page.
     *
     * @param  list<int>  $moduleIds  financiero modules the user can open
     * @param  int|null  $financieroModuleId  the module of the page, null outside one
     * @return array{title: string, articles: list<array{title: string, url: string}>, url: string}
     *
     * @throws \App\Ideal10\Ideal10ApiUnavailable when ideal-10.com's API can't be read
     */
    public function quickHelp(array $moduleIds, ?int $financieroModuleId): array
    {
        $modules = $this->help->modules($moduleIds);
        $module = $financieroModuleId === null ? null : array_find(
            $modules,
            static fn (array $candidate): bool => $candidate['financieroModuleId'] === $financieroModuleId && $candidate['articles'] !== []
        );

        $articles = $module !== null
            ? $module['articles']
            : array_merge(...array_map(
                static fn (array $general): array => $general['articles'],
                array_values(array_filter($modules, static fn (array $candidate): bool => $candidate['financieroModuleId'] === null))
            ));

        return [
            'title' => $module !== null ? 'Ayuda de ' . $module['name'] : 'Ayuda general',
            'articles' => array_map(
                fn (array $article): array => ['title' => $article['title'], 'url' => $this->articleUrl($article['slug'])],
                array_slice($articles, 0, self::QUICK_HELP_SIZE)
            ),
            'url' => $module !== null ? $this->moduleUrl($module['id']) : $this->homeUrl(),
        ];
    }

    /** Ayuda's start page. */
    public function homeUrl(): string
    {
        return rtrim($this->appUrl, '/') . '/principal/ayuda';
    }

    public function articleUrl(string $slug): string
    {
        return $this->homeUrl() . '/' . rawurlencode($slug);
    }

    public function moduleUrl(int $helpModuleId): string
    {
        return $this->homeUrl() . '?' . http_build_query(['modulo' => $helpModuleId]);
    }

    /**
     * The modules for the sidebar, which opens one at a time: the one of the
     * article or module shown, none on the start page and in searches. The
     * current article is marked.
     *
     * @param  list<int>  $moduleIds
     * @return list<Module>
     */
    private function modules(array $moduleIds, ?int $openModuleId, string $currentSlug): array
    {
        $modules = [];
        foreach ($this->help->modules($moduleIds) as $module) {
            $articles = array_map(fn (array $article): array => [
                'title' => $article['title'],
                'url' => $this->articleUrl($article['slug']),
                'current' => $currentSlug !== '' && $article['slug'] === $currentSlug,
            ], $module['articles']);

            $modules[] = [
                'id' => $module['id'],
                'name' => $module['name'],
                'url' => $this->moduleUrl($module['id']),
                'open' => $module['id'] === $openModuleId,
                'current' => $currentSlug === '' && $module['id'] === $openModuleId,
                'articles' => $articles,
                'preview' => array_slice($articles, 0, self::PREVIEW_SIZE),
            ];
        }

        return $modules;
    }

    /**
     * @param  list<int>  $moduleIds
     * @return list<Result>
     */
    private function results(string $term, array $moduleIds): array
    {
        if (mb_strlen($term) < self::MIN_TERM_LENGTH) {
            return [];
        }

        return array_map(fn (array $article): array => [
            'title' => $article['title'],
            'module' => $article['module'],
            'url' => $this->articleUrl($article['slug']),
        ], $this->help->search($term, $moduleIds));
    }
}
