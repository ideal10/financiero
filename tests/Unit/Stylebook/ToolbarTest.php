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

    public function test_an_action_can_have_its_own_text_and_icon(): void
    {
        $this->assertSame(
            [['key' => 'excel_detallado', 'label' => 'Exportar Excel Ant', 'icon' => 'excel']],
            (new Toolbar(''))->custom('excel_detallado', 'Exportar Excel Ant', 'excel')->custom('x', 'X', 'pdf', false)->toArray(),
        );
    }

    public function test_the_formats_of_an_export_go_in_one_menu(): void
    {
        $ant = ['key' => 'excel_detallado', 'label' => 'Exportar Excel Ant', 'icon' => 'excel'];

        $this->assertSame(
            [['key' => 'export', 'items' => [['key' => 'pdf'], $ant]]],
            (new Toolbar(''))->menu('export', ['pdf', $ant])->menu('export', ['csv'], false)->toArray(),
        );
    }

    public function test_a_menu_holds_its_actions_in_order(): void
    {
        $toolbar = (new Toolbar('https://app.test/poai/'))->menu('export', ['pdf', 'excel'])->menu('more', ['csv'], false);

        $this->assertSame([['key' => 'export', 'items' => [['key' => 'pdf'], ['key' => 'excel']]]], $toolbar->toArray());
    }
}
