<?php

declare(strict_types=1);

namespace Tests\Unit\AMS;

use AMS\Client;
use AMS\Content;
use AMS\ContentUnavailable;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ConfiguresAmsBridge;

/** The help and the general publications are read through the AMS bridge. */
final class ContentTest extends TestCase
{
    use ConfiguresAmsBridge;

    private static function content(Response $response): Content
    {
        return new Content(new Client(new GuzzleClient(['handler' => HandlerStack::create(new MockHandler([$response]))])));
    }

    public function test_a_missing_bridge_setting_makes_it_unavailable(): void
    {
        $_ENV['AMS_HOST'] = '';

        $this->expectException(ContentUnavailable::class);
        $this->expectExceptionMessage('AMS_HOST');

        self::content(new Response(200, [], '{}'))->get('publications');
    }

    public function test_a_404_is_empty_only_when_allowed(): void
    {
        $missing = '{"ok":false,"code":"data.document_missing","message":"No existe."}';
        $this->assertSame([], self::content(new Response(404, [], $missing))->get('publications/9', allowNotFound: true));

        $this->expectException(ContentUnavailable::class);
        self::content(new Response(404, [], $missing))->get('publications');
    }

    /** @return array<string, array{Response}> */
    public static function failures(): array
    {
        return [
            'a token without content:read' => [new Response(403, [], '{"message":"Forbidden"}')],
            'an entity AMS does not know, sent to its home page' => [new Response(200, [], '<html></html>')],
            'a 404 that is not of the content' => [new Response(404, [], '{}')],
        ];
    }

    #[DataProvider('failures')]
    public function test_other_answers_make_it_unavailable(Response $response): void
    {
        $this->expectException(ContentUnavailable::class);
        $this->expectExceptionMessage('help/modules');

        self::content($response)->get('help/modules', allowNotFound: true);
    }
}
