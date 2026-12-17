<?php

declare(strict_types=1);

namespace App\Console\Rename;

use PhpToken;

/**
 * Finds names of first-party classes (`App\`, `Modules\`, `Tests\`) in the
 * tracked PHP files that point at no file: the second half of
 * modules:verify. Nothing is loaded or run (legacy pages execute on include):
 * a name is good when its PSR-4 file or namespace folder exists, or when a
 * tracked file declares it (fixtures loaded by hand).
 *
 * Checked: qualified names in code (not function calls) and string literals
 * that are a whole FQCN (`'App\\X'` as passed to class_exists()).
 */
final readonly class ReferenceCheck
{
    private const string FIRST_PARTY = '/^\\\\?(App|Modules|Tests)(\\\\[A-Za-z_][A-Za-z0-9_]*)+$/';

    /** Tests that write generated classes to a temporary folder. */
    private const array IGNORED = ['tests/Unit/Console/MakeCommandsTest.php'];

    public function __construct(private string $root, private Git $git)
    {
    }

    /**
     * @return list<string> "file:line name" of each name that points nowhere
     */
    public function dangling(): array
    {
        $files = [];
        $declared = [];
        foreach (RepositoryFiles::text($this->git->files()) as $file) {
            if (! RepositoryFiles::isPhp($file) || in_array($file, self::IGNORED, true)) {
                continue;
            }
            $code = (string) file_get_contents("{$this->root}/{$file}");
            if (preg_match('/\b(App|Modules|Tests)\\\\/', $code)) {
                $files[$file] = $code;
                $declared += self::declarations(PhpToken::tokenize($code));
            }
        }

        $dangling = [];
        foreach ($files as $file => $code) {
            $tokens = PhpToken::tokenize($code);
            foreach ($tokens as $index => $token) {
                $name = match (true) {
                    $token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED]) && ! self::isFunctionName($tokens, $index) => $token->text,
                    $token->is(T_CONSTANT_ENCAPSED_STRING) => str_replace('\\\\', '\\', substr($token->text, 1, -1)),
                    default => null,
                };
                if ($name !== null && preg_match(self::FIRST_PARTY, $name) && ! isset($declared[ltrim($name, '\\')]) && ! $this->exists(ltrim($name, '\\'))) {
                    $dangling[] = "{$file}:{$token->line} {$name}";
                }
            }
        }

        return $dangling;
    }

    /**
     * The namespace and the classes a file declares.
     *
     * @param  list<PhpToken>  $tokens
     * @return array<string, true>
     */
    private static function declarations(array $tokens): array
    {
        $declared = [];
        $namespace = '';
        foreach ($tokens as $index => $token) {
            $next = self::neighbour($tokens, $index, 1);
            if ($token->is(T_NAMESPACE) && $next?->is([T_STRING, T_NAME_QUALIFIED])) {
                $namespace = $next->text;
                $declared[$namespace] = true;
            } elseif ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM]) && $next?->is(T_STRING) && ! self::neighbour($tokens, $index, -1)?->is([T_DOUBLE_COLON, T_NEW])) {
                $declared[ltrim("{$namespace}\\{$next->text}", '\\')] = true;
            }
        }

        return $declared;
    }

    private function exists(string $name): bool
    {
        foreach (RenameMap::PSR4 as $prefix => $folder) {
            if (str_starts_with($name, $prefix)) {
                $path = $this->root.'/'.$folder.str_replace('\\', '/', substr($name, strlen($prefix)));

                return is_file("{$path}.php") || is_dir($path);
            }
        }

        return true;
    }

    /**
     * A name followed by `(` and not after `new`, or imported with
     * `use function` / `use const`.
     *
     * @param  list<PhpToken>  $tokens
     */
    private static function isFunctionName(array $tokens, int $index): bool
    {
        $previous = self::neighbour($tokens, $index, -1);
        if ($previous?->is([T_FUNCTION, T_CONST]) && self::neighbour($tokens, $index - 2, -1)?->is(T_USE)) {
            return true;
        }

        return self::neighbour($tokens, $index, 1)?->text === '(' && ! $previous?->is(T_NEW);
    }

    /**
     * @param  list<PhpToken>  $tokens
     */
    private static function neighbour(array $tokens, int $index, int $direction): ?PhpToken
    {
        for ($i = $index + $direction; isset($tokens[$i]); $i += $direction) {
            if (! $tokens[$i]->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                return $tokens[$i];
            }
        }

        return null;
    }
}
