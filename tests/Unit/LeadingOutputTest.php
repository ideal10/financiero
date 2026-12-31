<?php

declare(strict_types=1);

namespace Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Without output buffering (the Docker images load no php.ini), anything
 * before the opening PHP tag reaches the client before session_start() and
 * header(): the session never starts, so controllers answer an HTML fatal
 * instead of JSON. Apache's output_buffering used to hide it.
 *
 * Database/ is left out: its migrations run from the command line. So is
 * .claude/, which holds worktrees of other branches.
 */
final class LeadingOutputTest extends TestCase
{
    private const SKIPPED_DIRECTORIES = ['.git', '.claude', 'vendor', 'node_modules', 'ams-dfu', 'Database'];

    public function test_no_php_file_sends_output_before_its_opening_tag(): void
    {
        $root = dirname(__DIR__, 2);
        $offenders = [];

        foreach ($this->phpFiles($root) as $file) {
            $head = (string) file_get_contents($file->getPathname(), false, null, 0, 16);
            if (str_starts_with($head, "\xEF\xBB\xBF") || preg_match('/^\s+<\?/', $head) === 1) {
                $offenders[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }

        $this->assertSame([], $offenders);
    }

    /**
     * @return iterable<SplFileInfo>
     */
    private function phpFiles(string $root): iterable
    {
        $directories = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $file): bool => $file->isDir()
                ? ! in_array($file->getFilename(), self::SKIPPED_DIRECTORIES, true)
                : in_array($file->getExtension(), ['php', 'inc'], true)
        );

        return new RecursiveIteratorIterator($directories);
    }
}
