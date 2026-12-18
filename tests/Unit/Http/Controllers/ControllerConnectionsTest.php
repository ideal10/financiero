<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Database;
use Illuminate\Database\Connection;
use mysqli;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionNamedType;

/**
 * Controllers build their query classes with a connection inline,
 * `new X(Database::mysqli())` or `new X(Database::connection())`. When a
 * class moves from mysqli to illuminate/database the call sites only fail
 * at runtime, with a blank answer (the RP básico third-party search did, its
 * picker finding nobody). This checks every such call against the type the
 * constructor's first parameter declares.
 */
final class ControllerConnectionsTest extends TestCase
{
    private const array CONNECTIONS = ['mysqli' => mysqli::class, 'connection' => Connection::class];

    public function test_every_class_a_controller_builds_with_a_connection_takes_that_kind_of_connection(): void
    {
        $controllers = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 4).'/app/Http/Controllers'));
        $mismatches = [];
        $checked = 0;
        foreach ($controllers as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $source = (string) file_get_contents($file->getPathname());
            preg_match_all('/new\s+(\\\\?[A-Z][\w\\\\]*)\(\s*Database::(mysqli|connection)\(\)/', $source, $calls, PREG_SET_ORDER);
            foreach ($calls as [, $name, $kind]) {
                $class = self::resolve($name, $source);
                if (! class_exists($class)) {
                    continue;
                }
                $parameter = (new ReflectionClass($class))->getConstructor()?->getParameters()[0] ?? null;
                $type = $parameter?->getType();
                if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
                    continue;
                }
                $checked++;
                if (! is_a(self::CONNECTIONS[$kind], $type->getName(), true)) {
                    $mismatches[] = basename($file->getPathname())." builds {$class} with Database::{$kind}(), but it takes {$type->getName()}";
                }
            }
        }

        $this->assertGreaterThan(50, $checked);
        $this->assertSame([], $mismatches);
    }

    /**
     * The class a name stands for in the file: through its `use` imports,
     * else in the file's namespace.
     */
    private static function resolve(string $name, string $source): string
    {
        if (str_starts_with($name, '\\')) {
            return ltrim($name, '\\');
        }
        [$first] = explode('\\', $name, 2);
        if (preg_match('/^use\s+([\w\\\\]+\\\\'.preg_quote($first, '/').')\s*;/m', $source, $import) === 1) {
            return $import[1].substr($name, strlen($first));
        }
        preg_match('/^namespace\s+([\w\\\\]+)\s*;/m', $source, $namespace);

        return ($namespace[1] ?? '').'\\'.$name;
    }

    public function test_the_connections_are_the_ones_database_hands_out(): void
    {
        $this->assertSame(mysqli::class, (string) (new \ReflectionMethod(Database::class, 'mysqli'))->getReturnType());
        $this->assertSame(Connection::class, ltrim((string) (new \ReflectionMethod(Database::class, 'connection'))->getReturnType(), '\\'));
    }
}
