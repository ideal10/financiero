<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use App\Ideal10\Ideal10Api;
use App\Ideal10\Ideal10ApiUnavailable;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Modules\GestionHumana\Norma\NormasIdeal10;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class NormasIdeal10Test extends TestCase
{
    private const array NORMA = [
        'id' => 20, 'concepto' => 'uvt', 'vigencia' => 2027, 'norma' => 'Resolución 1 de 2026', 'articulo' => 'Artículo 1',
        'enlace' => 'https://normograma.dian.gov.co/a.htm', 'dice' => 'Fija la UVT.',
    ];

    /** @var list<array{request: RequestInterface}> */
    private array $enviadas = [];

    private string $errorLog = '';

    protected function setUp(): void
    {
        $this->errorLog = (string) ini_set('error_log', '/dev/null');
    }

    protected function tearDown(): void
    {
        ini_set('error_log', $this->errorLog);
    }

    public function test_las_lee_con_la_clave_y_salta_las_que_no_puede_mostrar(): void
    {
        $citas = $this->normas(new Response(200, [], (string) json_encode(['data' => [
            self::NORMA, ['id' => 21, 'concepto' => 'de otra versión'] + self::NORMA, 'texto', ['id' => 22, 'enlace' => 'https://blog.com'] + self::NORMA,
        ]])))->todas();

        $this->assertSame([20], array_column($citas, 'id'));
        $this->assertSame('https://ideal-10.com/api/financiero/normas-nomina', (string) $this->enviadas[0]['request']->getUri());
        $this->assertSame('Bearer secreto', $this->enviadas[0]['request']->getHeaderLine('Authorization'));
    }

    /** Si no, la entidad se quedaría sin su copia. */
    #[DataProvider('sinNormas')]
    public function test_una_respuesta_sin_normas_es_como_no_responder(int $estado, string $cuerpo): void
    {
        $this->expectException(Ideal10ApiUnavailable::class);

        $this->normas(new Response($estado, [], $cuerpo))->todas();
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function sinNormas(): iterable
    {
        yield 'el sitio todavía no las entrega' => [404, '{"message":"Not found."}'];
        yield 'lista vacía' => [200, '{"data":[]}'];
        yield 'ninguna sirve' => [200, '{"data":[{"id":1}]}'];
        yield 'otra forma' => [200, '{"data":"x"}'];
    }

    private function normas(Response $respuesta): NormasIdeal10
    {
        $stack = HandlerStack::create(new MockHandler([$respuesta]));
        $stack->push(Middleware::history($this->enviadas));

        return new NormasIdeal10(new Ideal10Api(new GuzzleClient(['handler' => $stack]), 'https://ideal-10.com/', 'secreto'));
    }
}
