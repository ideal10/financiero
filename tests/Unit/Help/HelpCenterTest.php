<?php

declare(strict_types=1);

namespace Tests\Unit\Help;

use App\Help\HelpCenter;
use App\Help\HelpCenterUnavailable;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

require_once __DIR__ . '/../../../vendor/autoload.php';

/**
 * The help articles come from ideal-10.com's help API, limited to the
 * user's modules and authenticated with the shared token.
 */
final class HelpCenterTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $sent = [];

    /** @param  list<Response|\Throwable>  $responses */
    private function helpCenter(array $responses): HelpCenter
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        return new HelpCenter(new GuzzleClient(['handler' => $stack]), 'https://ideal-10.com/', 'secreto');
    }

    private static function json(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
    }

    /** @return array<string, string> */
    private function query(int $index): array
    {
        parse_str($this->sent[$index]['request']->getUri()->getQuery(), $query);

        return $query;
    }

    public function test_modules_are_read_for_the_users_modules_with_the_token(): void
    {
        $help = $this->helpCenter([self::json(['data' => [
            ['id' => 3, 'name' => 'Almacén', 'financieroModuleId' => 5, 'articles' => [['title' => 'Bodegas', 'slug' => 'bodegas']]],
        ]])]);

        $modules = $help->modules([5, 13]);

        $this->assertSame([['id' => 3, 'name' => 'Almacén', 'articles' => [['title' => 'Bodegas', 'slug' => 'bodegas']]]], $modules);
        $request = $this->sent[0]['request'];
        $this->assertSame('https://ideal-10.com/api/help/modules', (string) $request->getUri()->withQuery(''));
        $this->assertSame('Bearer secreto', $request->getHeaderLine('Authorization'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
        $this->assertSame(['financiero_modules' => '5,13'], $this->query(0));
    }

    public function test_a_user_without_modules_sends_an_empty_list(): void
    {
        $help = $this->helpCenter([self::json(['data' => []])]);

        $this->assertSame([], $help->modules([]));
        $this->assertSame(['financiero_modules' => ''], $this->query(0));
    }

    public function test_an_article_is_read_by_its_slug(): void
    {
        $help = $this->helpCenter([self::json(['data' => [
            'title' => 'Actos administrativos',
            'slug' => 'modificaciones-al-presupuesto-(actos-administrativos)',
            'module' => ['id' => 2, 'name' => 'Presupuesto CCPET', 'financieroModuleId' => 11],
            'html' => '<p>Paso 1</p>',
            'updatedAt' => '2026-12-14T10:00:00-05:00',
        ]])]);

        $article = $help->article('modificaciones-al-presupuesto-(actos-administrativos)', [11]);

        $this->assertSame([
            'title' => 'Actos administrativos',
            'slug' => 'modificaciones-al-presupuesto-(actos-administrativos)',
            'moduleId' => 2,
            'module' => 'Presupuesto CCPET',
            'html' => '<p>Paso 1</p>',
        ], $article);
        $this->assertSame('/api/help/articles/modificaciones-al-presupuesto-%28actos-administrativos%29', $this->sent[0]['request']->getUri()->getPath());
    }

    public function test_an_article_the_user_cannot_see_is_null(): void
    {
        $help = $this->helpCenter([self::json(['message' => 'Not found.'], 404)]);

        $this->assertNull($help->article('otro-modulo', [1]));
    }

    public function test_search_sends_the_term_and_skips_short_terms(): void
    {
        $help = $this->helpCenter([self::json(['data' => [
            ['title' => 'Registrar un recaudo', 'slug' => 'registrar-un-recaudo', 'module' => ['id' => 1, 'name' => 'Tesorería', 'financieroModuleId' => 4]],
        ]])]);

        $this->assertSame([], $help->search(' r ', [4]));
        $this->assertCount(0, $this->sent);

        $this->assertSame(
            [['title' => 'Registrar un recaudo', 'slug' => 'registrar-un-recaudo', 'module' => 'Tesorería']],
            $help->search(' recibo ', [4])
        );
        $this->assertSame(['q' => 'recibo', 'financiero_modules' => '4'], $this->query(0));
    }

    public function test_errors_and_unreachable_site_make_it_unavailable(): void
    {
        $help = $this->helpCenter([
            self::json(['message' => 'Unauthenticated.'], 401),
            new ConnectException('Connection refused', new Request('GET', 'https://ideal-10.com/api/help/modules')),
            new Response(200, [], 'not json'),
        ]);

        foreach (range(1, 3) as $attempt) {
            try {
                $help->modules([1]);
                $this->fail('Expected HelpCenterUnavailable on attempt ' . $attempt);
            } catch (HelpCenterUnavailable $e) {
                $this->assertStringContainsString('modules', $e->getMessage());
            }
        }
    }

    public function test_a_missing_article_still_fails_when_the_site_is_down(): void
    {
        $help = $this->helpCenter([self::json(['message' => 'Server Error'], 500)]);

        $this->expectException(HelpCenterUnavailable::class);
        $help->article('x', [1]);
    }

    public function test_it_needs_the_url_and_token_configured(): void
    {
        $saved = [getenv('HELP_API_URL'), getenv('HELP_API_TOKEN'), $_ENV['HELP_API_URL'] ?? null, $_ENV['HELP_API_TOKEN'] ?? null];
        putenv('HELP_API_URL');
        putenv('HELP_API_TOKEN');
        unset($_ENV['HELP_API_URL'], $_ENV['HELP_API_TOKEN'], $_SERVER['HELP_API_URL'], $_SERVER['HELP_API_TOKEN']);

        try {
            $_ENV['HELP_API_URL'] = 'https://ideal-10.com';
            $this->expectException(HelpCenterUnavailable::class);
            HelpCenter::fromEnv();
        } finally {
            unset($_ENV['HELP_API_URL']);
            if ($saved[2] !== null) {
                $_ENV['HELP_API_URL'] = $saved[2];
            }
            if ($saved[3] !== null) {
                $_ENV['HELP_API_TOKEN'] = $saved[3];
            }
        }
    }
}
