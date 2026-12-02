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

    public function test_asset_version_is_the_file_modification_time(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'asset');
        touch($file, 1700000000);

        try {
            $this->assertSame('1700000000', Html::assetVersion($file));
        } finally {
            unlink($file);
        }
    }

    public function test_asset_version_of_a_missing_file_is_zero(): void
    {
        $this->assertSame('0', Html::assetVersion(sys_get_temp_dir().'/missing-asset.js'));
    }
}
