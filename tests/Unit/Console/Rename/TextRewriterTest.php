<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Rename;

use App\Console\Rename\TextRewriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TextRewriterTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function texts(): iterable
    {
        yield 'import' => ['use App\Budget\Signatory;', 'use App\Pdf\Signatory;'];
        yield 'fully qualified' => ['\App\Budget\Signatory::class', '\App\Pdf\Signatory::class'];
        yield 'doubled backslashes' => ['"\\\\App\\\\Budget\\\\Signatory"', '"\\\\App\\\\Pdf\\\\Signatory"'];
        yield 'longer class left alone' => ['App\Budget\SignatoryRepository', 'App\Budget\SignatoryRepository'];
        yield 'namespace inside a longer one left alone' => ['App\Budget\Rp\Other', 'App\Budget\Rp\Other'];
        yield 'namespace with a trailing backslash' => ['`App\Budget\Rp\`', '`Modules\Presupuesto\Rp\`'];
        yield 'inside a longer name' => ['Foo\App\Budget\Rp', 'Foo\App\Budget\Rp'];
        yield 'path with .php' => ['see app/Budget/Signatory.php:12', 'see app/Pdf/Signatory.php:12'];
        yield 'path without .php' => ['### `app/Budget/Signatory`', '### `app/Pdf/Signatory`'];
        yield 'path inside a longer path' => ['/var/app/Budget/Signatory', '/var/app/Budget/Signatory'];
    }

    #[DataProvider('texts')]
    public function test_it_replaces_only_whole_names(string $text, string $expected): void
    {
        $rewriter = new TextRewriter([
            'App\Budget\Signatory' => 'App\Pdf\Signatory',
            'App\\\\Budget\\\\Signatory' => 'App\\\\Pdf\\\\Signatory',
            'App\Budget\Rp' => 'Modules\Presupuesto\Rp',
            'app/Budget/Signatory' => 'app/Pdf/Signatory',
        ]);

        $this->assertSame($expected, $rewriter->rewrite($text));
    }

    public function test_a_replacement_is_not_replaced_again(): void
    {
        $rewriter = new TextRewriter(['App\A' => 'App\B', 'App\B' => 'App\C']);

        $this->assertSame('App\B and App\C', $rewriter->rewrite('App\A and App\B'));
    }

    public function test_without_replacements_the_text_is_unchanged(): void
    {
        $this->assertSame('App\Budget\Signatory', (new TextRewriter([]))->rewrite('App\Budget\Signatory'));
    }
}
