<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Html;
use PHPUnit\Framework\TestCase;

final class HtmlTest extends TestCase
{
    public function test_escape_covers_text_and_both_attribute_quotes(): void
    {
        $this->assertSame('&lt;b&gt;Tom &amp; &quot;Jerry&quot; &#039;s&lt;/b&gt;', Html::escape('<b>Tom & "Jerry" \'s</b>'));
    }

    public function test_escape_casts_scalars_and_null(): void
    {
        $this->assertSame('42', Html::escape(42));
        $this->assertSame('', Html::escape(null));
    }
}
