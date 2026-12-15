<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\MarkdownRenderer;
use PHPUnit\Framework\TestCase;

final class MarkdownRendererTest extends TestCase
{
    public function test_markdown_from_the_editor_becomes_html(): void
    {
        $html = (new MarkdownRenderer())->render("### Pasos\n\n1. Abra **Tesorería**\n2. Clic en [ayuda](https://ideal-10.com)\n\n![Paso](/file.php?z=uploads&p=informacion%2Fpublicaciones%2Fcontenido%2Fa.png)");

        $this->assertStringContainsString('<h3>Pasos</h3>', $html);
        $this->assertStringContainsString('<strong>Tesorería</strong>', $html);
        $this->assertStringContainsString('<a href="https://ideal-10.com">ayuda</a>', $html);
        $this->assertStringContainsString('<img src="/file.php?z=uploads&amp;p=informacion%2Fpublicaciones%2Fcontenido%2Fa.png" alt="Paso" />', $html);
    }

    public function test_raw_html_and_unsafe_links_are_removed(): void
    {
        $html = (new MarkdownRenderer())->render("<script>alert(1)</script>\n\n[clic](javascript:alert(1)) <b onclick=\"x\">hola</b>");

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onclick', $html);
    }

    public function test_empty_content_renders_nothing(): void
    {
        $this->assertSame('', (new MarkdownRenderer())->render(null));
        $this->assertSame('', (new MarkdownRenderer())->render("  \n "));
    }
}
