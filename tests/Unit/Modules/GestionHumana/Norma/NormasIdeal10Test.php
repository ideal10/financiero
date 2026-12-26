<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use AMS\Client;
use AMS\Content;
use AMS\ContentUnavailable;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Modules\GestionHumana\Norma\NormasIdeal10;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Tests\Unit\ConfiguresAmsBridge;

final class NormasIdeal10Test extends TestCase
{
    use ConfiguresAmsBridge {
        setUp as configureAmsBridge;
        tearDown as restoreEnvironment;
    }

    private const array NORMA = [
        'id' => 20, 'concepto' => 'uvt', 'vigencia' => 2027, 'norma' => 'Resolución 1 de 2026', 'articulo' => 'Artículo 1',
        'enlace' => 'https://normograma.dian.gov.co/a.htm', 'dice' => 'Fija la UVT.',
    ];

    /** @var list<array{request: RequestInterface}> */
    private array $enviadas = [];

    private string $errorLog = '';

    protected function setUp(): void
    {
        $this->configureAmsBridge();
        $this->errorLog = (string) ini_set('error_log', '/dev/null');
    }

    protected function tearDown(): void
    {
        ini_set('error_log', $this->errorLog);
        $this->restoreEnvironment();
    }

    public function test_las_lee_con_la_clave_y_salta_las_que_no_puede_mostrar(): void
    {
        $citas = $this->normas(new Response(200, [], (string) json_encode(['data' => [
            self::NORMA, ['id' => 21, 'concepto' => 'de otra versión'] + self::NORMA, 'texto', ['id' => 22, 'enlace' => 'https://blog.com'] + self::NORMA,
        ]])))->todas();

        $this->assertSame([20], array_column($citas, 'id'));
        $this->assertSame('http://castillo.ams.test/office/api/financiero/content/normas-nomina', (string) $this->enviadas[0]['request']->getUri());
        $this->assertSame('Bearer secret', $this->enviadas[0]['request']->getHeaderLine('Authorization'));
    }

    /** Si no, la entidad se quedaría sin su copia. */
    #[DataProvider('sinNormas')]
    public function test_una_respuesta_sin_normas_es_como_no_responder(int $estado, string $cuerpo): void
    {
        $this->expectException(ContentUnavailable::class);

        $this->normas(new Response($estado, [], $cuerpo))->todas();
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function sinNormas(): iterable
    {
        yield 'AMS todavía no las entrega' => [404, '{"message":"Not found."}'];
        yield 'lista vacía' => [200, '{"data":[]}'];
        yield 'ninguna sirve' => [200, '{"data":[{"id":1}]}'];
        yield 'otra forma' => [200, '{"data":"x"}'];
    }

    private function normas(Response $respuesta): NormasIdeal10
    {
        $stack = HandlerStack::create(new MockHandler([$respuesta]));
        $stack->push(Middleware::history($this->enviadas));

        return new NormasIdeal10(new Content(new Client(new GuzzleClient(['handler' => $stack]))));
    }
}
