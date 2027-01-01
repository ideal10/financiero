<?php

declare(strict_types=1);

namespace Tests\Unit;

use AMS\BridgeClient;
use AMS\Client;
use AMS\PropertyTax;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\PuenteAms\TipoSalida;
use mysqli;
use PHPUnit\Framework\Attributes\Before;
use Psr\Http\Message\RequestInterface;

/**
 * An AMS that answers what the test queues, in order, for the code that calls
 * it with AMS\BridgeClient, and what it was sent.
 */
trait FakesAmsAnswers
{
    private ?MockHandler $amsAnswers = null;

    /** @var array<int, array{request: RequestInterface, options: array<string, mixed>}> */
    private $amsCalls = [];

    #[Before]
    protected function configureAms(): void
    {
        foreach (['AMS_SCHEME' => 'http', 'AMS_HOST' => 'ams.test', 'AMS_PORT' => '80', 'AMS_TOKEN' => 'secret'] as $key => $value) {
            $_ENV[$key] = $value;
        }
        $_SERVER['HTTP_HOST'] = 'demo.financiero.test';
    }

    private function ams(): BridgeClient
    {
        return new BridgeClient($this->amsHttp());
    }

    /** The same AMS, for the code that reads it with AMS\PropertyTax. */
    private function amsPropertyTax(): PropertyTax
    {
        return new PropertyTax(new Client($this->amsHttp()));
    }

    private function amsHttp(): GuzzleClient
    {
        $this->amsAnswers ??= new MockHandler();
        $stack = HandlerStack::create($this->amsAnswers);
        $stack->push(Middleware::history($this->amsCalls));

        return new GuzzleClient(['handler' => $stack]);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers
     */
    private function amsWillAnswer(int $status, array $body, array $headers = []): void
    {
        $this->amsAnswers ??= new MockHandler();
        $this->amsAnswers->append(new Response($status, $headers, json_encode($body, JSON_THROW_ON_ERROR)));
    }

    /** @param  string  $name  of the answer in the example file */
    private function amsWillAnswerAs(string $message, string $name): void
    {
        $answer = array_column(self::contractExample($message)['answers'], null, 'name')[$name];
        $this->amsWillAnswer($answer['status'], $answer['body']);
    }

    /**
     * AMS answers the document of the example file with these changes.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function amsWillAnswerDocument(array $overrides = []): void
    {
        $this->amsWillAnswer(200, [...self::contractExample('document')['answers'][0]['body'], ...$overrides]);
    }

    /**
     * A year of a document with these amounts, and the rest in zero.
     *
     * @param  array<string, string>  $amounts
     * @return array<string, int|string>
     */
    private static function documentYear(int $fiscalYear, array $amounts): array
    {
        $year = self::contractExample('document')['answers'][0]['body']['years'][0];

        return [...array_fill_keys(array_keys($year), '0'), 'fiscal_year' => $fiscalYear, ...$amounts];
    }

    private function amsWillRefuse(string $code, int $status, string $message = 'No.'): void
    {
        $this->amsWillAnswer($status, ['ok' => false, 'outcome' => null, 'code' => $code, 'message' => $message]);
    }

    private function amsWillNotAnswer(): void
    {
        $this->amsAnswers ??= new MockHandler();
        $this->amsAnswers->append(static fn (RequestInterface $request): PromiseInterface => Create::rejectionFor(new ConnectException('timeout', new Request('GET', 'http://ams.test'))));
    }

    /**
     * @return list<string> the method and the path of each call, without what all share
     */
    private function amsPaths(): array
    {
        return array_map(static fn (array $call): string => $call['request']->getMethod().' '.str_replace('/office/api/financiero/property-tax', '', $call['request']->getUri()->getPath()), array_values((array) $this->amsCalls));
    }

    /**
     * @return array<string, mixed> the body of a call
     */
    private function amsBody(int $call): array
    {
        return json_decode((string) $this->amsCalls[$call]['request']->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Leaves a message with that key in the outbox, so queueing another with it fails. */
    private function takeMessageKey(mysqli $con, string $key): void
    {
        $messages = new SalidasRepository($con);
        $messages->createTable();
        $messages->queue(TipoSalida::PaymentReceipt, $key, 'invoice:0', [], '');
        $con->query("UPDATE ams_salidas SET estado = 'enviado'");
    }

    /**
     * @return array<string, mixed> an example file of the contract
     */
    private static function contractExample(string $message): array
    {
        return json_decode((string) file_get_contents(__DIR__."/../Fixtures/AmsBridge/v1/{$message}.json"), true, flags: JSON_THROW_ON_ERROR);
    }
}
