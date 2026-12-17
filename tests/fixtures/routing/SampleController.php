<?php

declare(strict_types=1);

namespace App\Http\Controllers\FallbackDemo;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A controller the routing tests dispatch to (RoutingKernelTest,
 * FallbackTest). It lives in the controllers namespace so the fallback can
 * find it under a temporary app/Http/Controllers.
 */
final class SampleController extends Controller
{
    public function __construct(private readonly SampleGreeting $greeting)
    {
        $this->middleware(SampleMiddleware::class)->only('guarded');
        $this->middleware('menu:demo/opcion')->only('inject');
    }

    /** @return array<string, mixed> */
    public function show(string $id, string $tipo = 'todos'): array
    {
        return ['id' => $id, 'tipo' => $tipo, 'greeting' => $this->greeting->text];
    }

    /** @return array<string, mixed> */
    public function inject(Request $request, string $id): array
    {
        return ['id' => $id, 'method' => $request->getMethod(), 'permisos' => $_SESSION['permisos'] ?? null];
    }

    /** @return array<string, int> */
    public function count(int $total): array
    {
        return ['total' => $total];
    }

    /** @return array<string, mixed> */
    public function store(Request $request): array
    {
        return $this->validate($request, ['nombre' => 'required|string|max:5']);
    }

    /** @return array<string, bool> */
    public function guarded(): array
    {
        return ['guarded' => true];
    }

    public function legacy(): void
    {
        echo 'legacy output';
    }

    /** @return array<string, string> */
    public static function staticHelper(): array
    {
        return [];
    }

    /** @return array<string, string> */
    protected function hidden(): array
    {
        return [];
    }
}

final class SampleGreeting
{
    public string $text = 'hola';
}

final class SampleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Sample', 'guarded');

        return $response;
    }
}
