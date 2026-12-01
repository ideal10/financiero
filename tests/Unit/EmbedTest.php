<?php

declare(strict_types=1);

namespace Tests\Unit;

use AMS\Embed;
use PHPUnit\Framework\TestCase;

final class EmbedTest extends TestCase
{
    public function test_error_content_shows_the_heading_message_and_retry_button(): void
    {
        $html = Embed::errorContent('No se pudo conectar con AMS', 'Intenta nuevamente.');

        $this->assertStringContainsString('<h2 class="text-danger">No se pudo conectar con AMS</h2>', $html);
        $this->assertStringContainsString('<p>Intenta nuevamente.</p>', $html);
        $this->assertStringContainsString('onclick="window.location.reload()">Reintentar</button>', $html);
    }

    public function test_error_content_is_a_fragment_for_the_content_area(): void
    {
        $html = Embed::errorContent('Error', 'Mensaje');

        $this->assertStringNotContainsString('<html', $html);
        $this->assertStringNotContainsString('<body', $html);
        $this->assertStringContainsString('class="ams-error"', $html);
    }

    public function test_error_content_escapes_the_heading_and_message(): void
    {
        $html = Embed::errorContent('<script>alert(1)</script>', 'Tom & "Jerry" \'s');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('Tom &amp; &quot;Jerry&quot; &#039;s', $html);
    }
}
