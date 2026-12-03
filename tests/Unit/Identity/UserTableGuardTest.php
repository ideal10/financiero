<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\Inventory\UserTableReference;
use App\Identity\Inventory\UserTableScanner;
use PHPUnit\Framework\TestCase;

/**
 * Keeps the legacy `usuarios` table from gaining readers while it is being
 * retired: only the files in user-table-allowlist.php may reference it, each
 * with at most its listed number of statements, and the list must be
 * regenerated when a file drops references, so it can only shrink.
 *
 * New code reads users through App\Identity instead. Files under
 * app/Identity/Legacy are the one place allowed to query the table.
 */
final class UserTableGuardTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../..';

    private const string REGENERATE = 'php tools/identity/user-table-inventory.php --allowlist --docs';

    /** Path prefixes allowed to query `usuarios` without being listed. */
    private const array EXEMPT_PREFIXES = ['app/Identity/Legacy'];

    /** @var array<string, int> */
    private static array $counts;

    public static function setUpBeforeClass(): void
    {
        $references = array_values(array_filter(
            (new UserTableScanner())->scanTree(self::ROOT),
            static fn (UserTableReference $reference): bool => ! self::isExempt($reference->path),
        ));
        self::$counts = UserTableScanner::countByPath($references);
    }

    public function test_no_file_gains_a_reference_to_the_table(): void
    {
        $allowed = self::allowlist();
        $gained = [];
        foreach (self::$counts as $path => $count) {
            if ($count > ($allowed[$path] ?? 0)) {
                $gained[] = sprintf('%s: %d statement(s), %d allowed', $path, $count, $allowed[$path] ?? 0);
            }
        }

        $this->assertSame(
            [],
            $gained,
            "These files reference the legacy `usuarios` table more than allowed. Read users through App\\Identity instead;\n"
            .'run `php tools/identity/user-table-inventory.php` to see each statement.',
        );
    }

    public function test_the_allowlist_shrinks_with_the_references(): void
    {
        $stale = [];
        foreach (self::allowlist() as $path => $count) {
            if (($actual = self::$counts[$path] ?? 0) < $count) {
                $stale[] = sprintf('%s: %d statement(s), %d allowed', $path, $actual, $count);
            }
        }

        $this->assertSame(
            [],
            $stale,
            'These files dropped references to the `usuarios` table; lock that in with `'.self::REGENERATE.'`.',
        );
    }

    public function test_the_allowlist_is_sorted_and_has_no_exempt_or_empty_entries(): void
    {
        $allowed = self::allowlist();
        $sorted = $allowed;
        ksort($sorted);

        $this->assertSame(array_keys($sorted), array_keys($allowed), 'Regenerate the allowlist with `'.self::REGENERATE.'`.');
        foreach ($allowed as $path => $count) {
            $this->assertFalse(self::isExempt($path), "{$path} is exempt and must not be listed.");
            $this->assertGreaterThan(0, $count, "{$path} must list at least one statement.");
        }
    }

    /**
     * @return array<string, int>
     */
    private static function allowlist(): array
    {
        return require __DIR__.'/user-table-allowlist.php';
    }

    private static function isExempt(string $path): bool
    {
        foreach (self::EXEMPT_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
