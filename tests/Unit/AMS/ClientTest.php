<?php

declare(strict_types=1);

namespace Tests\Unit\AMS;

use AMS\ApiException;
use AMS\Client;
use AMS\PropertyTax;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ConfiguresAmsBridge;
use Throwable;

/**
 * What a screen reads from AMS is its answer or an error, never an empty list
 * that means nobody answered.
 */
final class ClientTest extends TestCase
{
    use ConfiguresAmsBridge;

    private const string MISSING = '{"ok":false,"outcome":null,"code":"data.document_missing","message":"El predio no existe en AMS."}';

    public function test_an_empty_list_is_an_answer(): void
    {
        $this->assertSame([], self::client(new Response(200, [], '[]'))->get('/x'));
    }

    #[DataProvider('silences')]
    public function test_anything_that_is_not_an_answer_is_an_error(Response|Throwable $answer, int $status): void
    {
        try {
            self::client($answer)->get('/x');
            $this->fail('It was taken for an answer.');
        } catch (ApiException $e) {
            $this->assertSame([$status, ApiException::NO_ANSWER, false], [$e->statusCode, $e->forStaff(), $e->isMissing()]);
        }
    }

    /**
     * @return array<string, array{Response|Throwable, int}>
     */
    public static function silences(): array
    {
        return [
            'nothing' => [new ConnectException('timeout', new Request('GET', 'http://ams.test')), 0],
            'an empty 200' => [new Response(200), 200],
            'an empty 204' => [new Response(204), 204],
            'a null' => [new Response(200, [], 'null'), 200],
            'a page' => [new Response(200, [], '<html></html>'), 200],
            'a redirect to the login' => [new Response(302, ['Location' => 'http://ams.test/login']), 302],
            'a 404 that is a page' => [new Response(404, [], '<html></html>'), 404],
            'a 404 without the code of the contract' => [new Response(404, [], '{"message":"Not Found"}'), 404],
            'a 404 whose body is not an object' => [new Response(404, [], '"no"'), 404],
            'an unexpected error' => [new Response(500, [], '{"ok":false,"code":"temporary.internal","message":"AMS tuvo un error inesperado."}'), 500],
        ];
    }

    public function test_a_redirect_is_not_followed(): void
    {
        $answers = new MockHandler([new Response(302, ['Location' => 'http://ams.test/login']), new Response(200, [], '[]')]);

        try {
            (new Client(new GuzzleClient(['handler' => HandlerStack::create($answers)])))->get('/x');
            $this->fail('It was followed.');
        } catch (ApiException) {
            $this->assertCount(1, $answers);
        }
    }

    public function test_a_missing_setting_is_an_error_of_the_client_too(): void
    {
        $_ENV['AMS_HOST'] = '';

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('AMS_HOST');

        self::client(new Response(200, [], '[]'))->get('/x');
    }

    public function test_staff_read_what_ams_refused(): void
    {
        foreach (['config.token_invalid' => 403, 'data.payload_invalid' => 422] as $code => $status) {
            try {
                self::client(new Response($status, [], json_encode(['code' => $code, 'message' => 'El motivo.'], JSON_THROW_ON_ERROR)))->get('/x');
                $this->fail('It was taken for an answer.');
            } catch (ApiException $e) {
                $this->assertSame('AMS respondió: El motivo.', $e->forStaff());
            }
        }
    }

    public function test_there_is_nothing_only_when_ams_says_so(): void
    {
        $this->assertNull((new PropertyTax(self::client(new Response(404, [], self::MISSING))))->lookupProperty('01', '1'));
        $this->assertNull((new PropertyTax(self::client(new Response(404, [], self::MISSING))))->getEnvironmentalRate(2026));
        $this->assertFalse((new PropertyTax(self::client(new Response(404, [], self::MISSING))))->reverseInvoicePaymentIfRecorded(1));

        foreach ([['lookupProperty', '01', '1'], ['getEnvironmentalRate', 2026], ['reverseInvoicePaymentIfRecorded', 1]] as $call) {
            try {
                (new PropertyTax(self::client(new Response(404, [], '{"ok":false,"code":"config.endpoint_missing","message":"No."}'))))->{$call[0]}(...array_slice($call, 1));
                $this->fail("{$call[0]}: it was taken for nothing.");
            } catch (ApiException $e) {
                $this->assertSame(404, $e->statusCode);
            }
        }
    }

    private static function client(Response|Throwable $answer): Client
    {
        return new Client(new GuzzleClient(['handler' => HandlerStack::create(new MockHandler([$answer]))]));
    }
}
