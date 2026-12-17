<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Routing;

use App\Http\Routing\Route;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

final class RouteTest extends TestCase
{
    public function test_fixed_segments_match_in_any_case_and_parameters_keep_theirs(): void
    {
        $route = new Route(['GET'], 'tesoreria/recaudos/ver/{id}/{tipo?}', []);
        $request = Request::create('/Tesoreria/RECAUDOS/ver/AbC');

        $this->assertTrue($route->matches($request));
        $route->bind($request);
        $this->assertSame(['id' => 'AbC'], $route->parametersWithoutNulls());
    }

    public function test_it_does_not_match_other_paths(): void
    {
        $route = new Route(['GET'], 'tesoreria/recaudos/ver/{id}', []);

        $this->assertFalse($route->matches(Request::create('/tesoreria/recaudos/ver')));
        $this->assertFalse($route->matches(Request::create('/tesoreria/recaudos/ver/1/2')));
        $this->assertFalse($route->matches(Request::create('/tesoreria/pagos/ver/1')));
    }
}
