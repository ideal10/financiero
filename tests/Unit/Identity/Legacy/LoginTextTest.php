<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Legacy;

use App\Identity\Legacy\LoginText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The results are the ones strClean() gave before its body moved here.
 */
final class LoginTextTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function texts(): iterable
    {
        yield 'spaces' => ["  ana\t  pérez \n", 'ana pérez'];
        yield 'quote' => ["O'Brien", 'OBrien'];
        yield 'backslashes' => ['a\b\\\\c', 'ab\c'];
        yield 'always true condition' => ["x' OR '1'='1", 'x '];
        yield 'its other spelling' => ['k OR "a"="a"', 'k "'];
        yield 'statements in any case' => ['sélect * FROM t; drop table x', 'sélect * FROM t;  x'];
        yield 'tags' => ['<SCRIPT>alert(1)</script>', 'alert(1)'];
        yield 'dashes' => ['a--b---c', 'ab-c'];
        yield 'dashes joined by what is removed later' => ["-'-", '--'];
        yield 'removed once' => ['SELECSELECT * FROMT * FROM x', 'SELECT * FROM x'];
        yield 'symbols' => ['´^[]==#°', ''];
        yield 'like' => ["LIKE '%x", '%x'];
        yield 'letters with accents' => ['ñandú 12', 'ñandú 12'];
    }

    #[DataProvider('texts')]
    public function test_it_cleans_as_str_clean_did(string $typed, string $cleaned): void
    {
        $this->assertSame($cleaned, LoginText::clean($typed));
    }

    public function test_str_clean_calls_it(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 4).'/Librerias/core/Helpers.php');

        $this->assertStringContainsString("function strClean(\$strCadena){\n        return \\App\\Identity\\Legacy\\LoginText::clean(\$strCadena ?? '');\n    }", $source);
    }
}
