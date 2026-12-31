<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The automatic URLs open any public method of any controller, so each one
 * asks for a login: with its menu option, LoginRequired or its own check.
 * `empty($_SESSION)` is not one: the session always has the entity in it.
 *
 * Only `*Controller` classes count: Fallback opens no other file and the routes
 * name no other class. A helper next to them (the PDF and Excel of a payment)
 * is reached through a controller, which is checked.
 */
final class ControllersAskForLoginTest extends TestCase
{
    private const string FOLDER = __DIR__.'/../../../../app/Http/Controllers';

    /** The sign-in itself, on this page or through IDEAL.10. */
    private const array OPEN = ['Auth/LoginController', 'Auth/LogoutController', 'Auth/IdentityProviderController'];

    /** @var array<string, string> the code of each class and trait, without comments, by its path in FOLDER */
    private array $sources = [];

    public function test_every_controller_asks_for_a_login(): void
    {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::FOLDER, FilesystemIterator::SKIP_DOTS)) as $path => $file) {
            if ($file->getExtension() === 'php') {
                $this->sources[substr((string) $path, strlen(self::FOLDER) + 1, -4)] = php_strip_whitespace((string) $path);
            }
        }
        $controllers = array_filter(
            $this->sources,
            static fn (string $source, string $path): bool => str_ends_with($path, 'Controller') && ! in_array($path, self::OPEN, true) && preg_match('~(?<!abstract )(?<!::)\bclass '.basename($path).'\b~', $source) === 1,
            ARRAY_FILTER_USE_BOTH,
        );

        $this->assertGreaterThan(300, count($controllers));
        $this->assertSame([], array_values(array_filter(array_keys($controllers), fn (string $path): bool => ! $this->asksForLogin($path))));
    }

    /** Looks in the class, its parent and its traits. The files are read and not loaded: some need the legacy helpers. */
    private function asksForLogin(string $path): bool
    {
        $source = $this->sources[$path] ?? '';
        if (preg_match('~middleware\([\'"]menu:|LoginRequired::check\(\)|isLoggedIn\(|(isset|empty)\(\$_SESSION\[\'login\'\]\)~', $source) === 1) {
            return true;
        }
        preg_match('~\bclass '.basename($path).' extends \\\\?(?:\w+\\\\)*(\w+)~', $source, $parent);
        $body = (string) strstr($source, '{');
        preg_match_all('~(?<=[{;}]) ?use ([\w\\\\, ]+)[;{]~', $body, $uses);
        $others = array_map(static fn (string $used): string => basename(strtr(trim($used), '\\', '/')), explode(',', implode(',', $uses[1])));

        foreach ([...array_slice($parent, 1), ...$others] as $other) {
            $found = array_filter(array_keys($this->sources), static fn (string $candidate): bool => $candidate !== $path && basename($candidate) === $other);
            if ($found !== [] && array_all($found, fn (string $candidate): bool => $this->asksForLogin($candidate))) {
                return true;
            }
        }

        return false;
    }
}
