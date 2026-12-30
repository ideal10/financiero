<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Stylebook\Toolbar;
use PHPUnit\Framework\TestCase;

final class ToolbarTest extends TestCase
{
    public function test_it_keeps_the_order_and_leaves_out_what_the_user_may_not_use(): void
    {
        $toolbar = (new Toolbar('https://app.test/solicitud/'))->link('new', 'crear')->link('search', 'buscar', false)->action('save')->action('void', false)->windows('https://app.test/modulo');

        $this->assertSame([
            ['key' => 'new', 'href' => 'https://app.test/solicitud/crear'],
            ['key' => 'save'],
            ['key' => 'window', 'href' => 'https://app.test/modulo', 'target' => '_blank'],
            ['key' => 'duplicate'],
        ], $toolbar->toArray());
    }

    public function test_a_menu_holds_its_actions_in_order(): void
    {
        $toolbar = (new Toolbar('https://app.test/poai/'))->menu('export', ['pdf', 'excel'])->menu('more', ['csv'], false);

        $this->assertSame([['key' => 'export', 'items' => [['key' => 'pdf'], ['key' => 'excel']]]], $toolbar->toArray());
    }
}
