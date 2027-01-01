<?php

declare(strict_types=1);

namespace Tests\Unit\Help;

use App\Help\HelpCenter;
use AMS\Client;
use AMS\Content;
use AMS\ContentUnavailable;
use App\Help\HelpPage;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Tests\Unit\ConfiguresAmsBridge;

require_once __DIR__ . '/../../../vendor/autoload.php';

/**
 * Ayuda shows the user's help modules beside the start page, an article or
 * a search.
 */
final class HelpPageTest extends TestCase
{
    use ConfiguresAmsBridge;

    private const string APP_URL = 'https://castillo.ideal-10.com/financiero';

    /** @var list<array{request: RequestInterface}> */
    private array $sent = [];

    /** @param  list<Response|\Throwable>  $responses */
    private function page(array $responses): HelpPage
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        return new HelpPage(new HelpCenter(new Content(new Client(new GuzzleClient(['handler' => $stack])))), self::APP_URL . '/');
    }

    private static function json(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
    }

    private static function modules(): Response
    {
        $many = array_map(static fn (int $n): array => ['title' => "Paso $n", 'slug' => "paso-$n"], range(1, 7));

        return self::json(['data' => [
            ['id' => 3, 'name' => 'Almacén', 'articles' => [
                ['title' => 'Bodegas', 'slug' => 'bodegas'],
                ['title' => 'Entradas (compras)', 'slug' => 'entradas (compras)'],
            ]],
            ['id' => 7, 'name' => 'Presupuesto CCPET', 'articles' => $many],
        ]]);
    }

    private function path(int $index): string
    {
        return $this->sent[$index]['request']->getUri()->getPath();
    }

    public function test_the_start_page_opens_no_module_and_previews_five_articles(): void
    {
        $page = $this->page([self::modules()])->build([5, 11], '', null);

        $this->assertNull($page['article']);
        $this->assertNull($page['module']);
        $this->assertNull($page['search']);
        $this->assertNull($page['notice']);
        $this->assertSame([false, false], array_column($page['modules'], 'open'));
        $this->assertSame([
            'title' => 'Entradas (compras)',
            'url' => self::APP_URL . '/principal/ayuda/entradas%20%28compras%29',
            'current' => false,
        ], $page['modules'][0]['articles'][1]);
        $this->assertSame(self::APP_URL . '/principal/ayuda?modulo=7', $page['modules'][1]['url']);
        $this->assertCount(7, $page['modules'][1]['articles']);
        $this->assertSame(['Paso 1', 'Paso 2', 'Paso 3', 'Paso 4', 'Paso 5'], array_column($page['modules'][1]['preview'], 'title'));
        $this->assertCount(2, $page['modules'][0]['preview']);
        $this->assertSame(self::APP_URL . '/principal/ayuda', $page['selfUrl']);
        $this->assertCount(1, $this->sent);
    }

    public function test_an_article_is_marked_and_only_its_module_opens(): void
    {
        $page = $this->page([
            self::json(['data' => ['title' => 'Bodegas', 'slug' => 'bodegas', 'module' => ['id' => 3, 'name' => 'Almacén'], 'html' => '<p>Vea <a href="/inve-buscabodegas">bodegas</a>.</p>']]),
            self::modules(),
        ])->build([5, 11], 'bodegas', null, 7);

        $this->assertSame('/office/api/financiero/content/help/articles/bodegas', $this->path(0));
        $this->assertSame([
            'title' => 'Bodegas',
            'module' => 'Almacén',
            'moduleUrl' => self::APP_URL . '/principal/ayuda?modulo=3',
            'html' => '<p>Vea <a href="' . self::APP_URL . '/inve-buscabodegas">bodegas</a>.</p>',
        ], $page['article']);
        $this->assertNull($page['module'], 'the article wins over ?modulo');
        $this->assertSame([true, false], array_column($page['modules'], 'open'));
        $this->assertSame([false, false], array_column($page['modules'], 'current'));
        $this->assertSame([true, false], array_column($page['modules'][0]['articles'], 'current'));
        $this->assertSame(self::APP_URL . '/principal/ayuda/bodegas', $page['selfUrl']);
    }

    public function test_a_missing_article_says_so_with_every_module_closed(): void
    {
        $page = $this->page([self::json(['code' => 'data.document_missing', 'message' => 'El registro no existe en AMS.'], 404), self::modules()])->build([5], 'otro', null);

        $this->assertNull($page['article']);
        $this->assertSame(HelpPage::NOT_FOUND, $page['notice']);
        $this->assertSame([false, false], array_column($page['modules'], 'open'));
    }

    public function test_a_module_lists_all_its_articles_and_opens_alone(): void
    {
        $page = $this->page([self::modules()])->build([11], '', null, 7);

        $this->assertSame('Presupuesto CCPET', $page['module']['name']);
        $this->assertCount(7, $page['module']['articles']);
        $this->assertNull($page['notice']);
        $this->assertSame([false, true], array_column($page['modules'], 'open'));
        $this->assertSame([false, true], array_column($page['modules'], 'current'));
        $this->assertSame(self::APP_URL . '/principal/ayuda?modulo=7', $page['selfUrl']);
    }

    public function test_a_module_the_user_cannot_see_says_so(): void
    {
        $page = $this->page([self::modules()])->build([11], '', null, 99);

        $this->assertNull($page['module']);
        $this->assertSame(HelpPage::MODULE_NOT_FOUND, $page['notice']);
        $this->assertSame([false, false], array_column($page['modules'], 'open'));
    }

    public function test_a_search_lists_its_results_and_wins_over_the_slug_and_module(): void
    {
        $page = $this->page([
            self::json(['data' => [['title' => 'Traslados', 'slug' => 'traslados', 'module' => ['name' => 'Presupuesto CCPET']]]]),
            self::modules(),
        ])->build([11], 'bodegas', '  traslado ', 7);

        $this->assertSame('/office/api/financiero/content/help/search', $this->path(0));
        $this->assertNull($page['article']);
        $this->assertNull($page['module']);
        $this->assertSame(['term' => 'traslado', 'results' => [[
            'title' => 'Traslados',
            'module' => 'Presupuesto CCPET',
            'url' => self::APP_URL . '/principal/ayuda/traslados',
        ]]], $page['search']);
        $this->assertNull($page['notice']);
        $this->assertSame([false, false], array_column($page['modules'], 'open'));
        $this->assertSame(self::APP_URL . '/principal/ayuda?buscar=traslado', $page['selfUrl']);
    }

    public function test_a_short_search_asks_for_more_without_calling_the_api(): void
    {
        $page = $this->page([self::modules()])->build([5], '', 'a');

        $this->assertSame(['term' => 'a', 'results' => []], $page['search']);
        $this->assertSame(HelpPage::TERM_TOO_SHORT, $page['notice']);
        $this->assertSame('/office/api/financiero/content/help/modules', $this->path(0));
        $this->assertCount(1, $this->sent);
    }

    public function test_an_unreachable_ams_makes_the_page_unavailable(): void
    {
        $this->expectException(ContentUnavailable::class);

        $this->page([new ConnectException('timeout', new Request('GET', '/'))])->build([5], '', null);
    }

    private static function quickModules(): Response
    {
        $many = array_map(static fn (int $n): array => ['title' => "Paso $n", 'slug' => "paso-$n"], range(1, 8));

        return self::json(['data' => [
            ['id' => 1, 'name' => 'Primeros pasos', 'financieroModuleId' => null, 'articles' => [['title' => 'Ingresar', 'slug' => 'ingresar']]],
            ['id' => 9, 'name' => 'Atajos', 'financieroModuleId' => null, 'articles' => [['title' => 'Favoritos', 'slug' => 'favoritos']]],
            ['id' => 4, 'name' => 'Tesorería', 'financieroModuleId' => 14, 'articles' => $many],
            ['id' => 6, 'name' => 'Almacén', 'financieroModuleId' => 5, 'articles' => []],
        ]]);
    }

    public function test_the_quick_help_lists_the_articles_of_the_pages_module(): void
    {
        $help = $this->page([self::quickModules()])->quickHelp([5, 14], 14);

        $this->assertSame('Ayuda de Tesorería', $help['title']);
        $this->assertCount(HelpPage::QUICK_HELP_SIZE, $help['articles']);
        $this->assertSame(['title' => 'Paso 1', 'url' => self::APP_URL . '/principal/ayuda/paso-1'], $help['articles'][0]);
        $this->assertSame(self::APP_URL . '/principal/ayuda?modulo=4', $help['url']);
        parse_str($this->sent[0]['request']->getUri()->getQuery(), $query);
        $this->assertSame('5,14', $query['financiero_modules']);
    }

    public function test_a_module_without_help_gets_the_general_help(): void
    {
        $help = $this->page([self::quickModules()])->quickHelp([5, 14], 5);

        $this->assertSame('Ayuda general', $help['title']);
        $this->assertSame(['Ingresar', 'Favoritos'], array_column($help['articles'], 'title'));
        $this->assertSame(self::APP_URL . '/principal/ayuda', $help['url']);
    }

    public function test_a_page_outside_a_module_gets_the_general_help(): void
    {
        $help = $this->page([self::quickModules()])->quickHelp([14], null);

        $this->assertSame('Ayuda general', $help['title']);
        $this->assertCount(2, $help['articles']);
    }

    public function test_without_any_help_the_panel_is_empty_but_links_to_ayuda(): void
    {
        $help = $this->page([self::json(['data' => []])])->quickHelp([14], 14);

        $this->assertSame(['title' => 'Ayuda general', 'articles' => [], 'url' => self::APP_URL . '/principal/ayuda'], $help);
    }
}
