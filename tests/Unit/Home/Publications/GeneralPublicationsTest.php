<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\GeneralPublications;
use App\Home\Publications\Importance;
use App\Home\Publications\PublicationSource;
use App\Ideal10\Ideal10Api;
use App\Ideal10\Ideal10ApiUnavailable;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/** The general publications come from ideal-10.com's API, with no module filter. */
final class GeneralPublicationsTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $sent = [];

    /** @param  list<Response|\Throwable>  $responses */
    private function generalPublications(array $responses): GeneralPublications
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        return new GeneralPublications(new Ideal10Api(new GuzzleClient(['handler' => $stack]), 'https://ideal-10.com/', 'secreto'));
    }

    private static function json(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
    }

    public function test_the_active_ones_are_read_with_the_token(): void
    {
        $general = $this->generalPublications([self::json(['data' => [
            ['id' => 4, 'title' => 'Cierre de vigencia', 'date' => '2026-12-15', 'endsOn' => null, 'importance' => 'urgent',
                'imageUrl' => 'https://ideal-10.com/storage/publicaciones/portadas/c.jpg', 'html' => '<p>Hola</p>', 'link' => null],
            ['id' => 2, 'title' => 'Otra', 'date' => '2026-12-01', 'importance' => 'algo-nuevo', 'html' => ''],
        ]])]);

        $publications = $general->all();

        $this->assertSame('https://ideal-10.com/api/financiero/publications', (string) $this->sent[0]['request']->getUri());
        $this->assertSame('Bearer secreto', $this->sent[0]['request']->getHeaderLine('Authorization'));
        $this->assertCount(2, $publications);
        $this->assertSame(PublicationSource::General, $publications[0]->source);
        $this->assertSame(Importance::Urgent, $publications[0]->importance);
        $this->assertSame('https://ideal-10.com/storage/publicaciones/portadas/c.jpg', $publications[0]->imageUrl);
        $this->assertSame('<p>Hola</p>', $publications[0]->html);
        $this->assertSame(Importance::Normal, $publications[1]->importance);
        $this->assertNull($publications[1]->imageUrl);
    }

    public function test_one_is_read_by_id_and_null_when_not_active(): void
    {
        $general = $this->generalPublications([
            self::json(['data' => ['id' => 4, 'title' => 'Cierre', 'date' => '2026-12-15', 'importance' => 'normal', 'html' => '<p>x</p>', 'link' => 'https://ideal-10.com']]),
            self::json(['message' => 'Not found.'], 404),
            self::json(['message' => 'Server Error'], 500),
        ]);

        $this->assertSame('Cierre', $general->find(4)?->title);
        $this->assertSame('https://ideal-10.com/api/financiero/publications/4', (string) $this->sent[0]['request']->getUri());
        $this->assertNull($general->find(9));
        $this->expectException(Ideal10ApiUnavailable::class);
        $general->find(5);
    }
}
