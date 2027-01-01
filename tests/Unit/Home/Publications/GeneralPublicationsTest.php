<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\GeneralPublications;
use App\Home\Publications\Importance;
use App\Home\Publications\PublicationSource;
use AMS\Client;
use AMS\Content;
use AMS\ContentUnavailable;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Tests\Unit\ConfiguresAmsBridge;

/** The general publications come from AMS through the bridge, with no module filter. */
final class GeneralPublicationsTest extends TestCase
{
    use ConfiguresAmsBridge;

    /** @var list<array{request: RequestInterface}> */
    private array $sent = [];

    /** @param  list<Response|\Throwable>  $responses */
    private function generalPublications(array $responses): GeneralPublications
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        return new GeneralPublications(new Content(new Client(new GuzzleClient(['handler' => $stack]))));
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

        $this->assertSame('http://castillo.ams.test/office/api/financiero/content/publications', (string) $this->sent[0]['request']->getUri());
        $this->assertSame('Bearer secret', $this->sent[0]['request']->getHeaderLine('Authorization'));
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
            self::json(['code' => 'data.document_missing', 'message' => 'El registro no existe en AMS.'], 404),
            self::json(['message' => 'Server Error'], 500),
        ]);

        $this->assertSame('Cierre', $general->find(4)?->title);
        $this->assertSame('http://castillo.ams.test/office/api/financiero/content/publications/4', (string) $this->sent[0]['request']->getUri());
        $this->assertNull($general->find(9));
        $this->expectException(ContentUnavailable::class);
        $general->find(5);
    }
}
