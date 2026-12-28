<?php

declare(strict_types=1);

namespace App\Navigation;

use App\Database;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Mipg\Tareas\TareaRepository;
use Throwable;

/**
 * The number some options of the module sidebar carry, such as the tasks
 * waiting for the user, on the option and on the menu that folds it. Used by
 * both sidebars (see SidebarLevel).
 *
 * Something is counted only when the module shown has its option and the
 * user can read it, so the other modules make no query. A count that fails
 * leaves the menu without its number, never without the menu.
 */
final readonly class OptionBadges
{
    private const string TASKS = 'mipg/procesos/tareas/buscar';

    private const int MAX = 99;

    /**
     * @param  array<string, int>  $counts  path of the option => its number
     */
    private function __construct(private array $counts)
    {
    }

    /**
     * @param  array<string, mixed>  $module  the module as PermissionMenu builds it
     * @param  string  $userDocument  who the numbers are for (`usuarios.cc_usu`)
     */
    public static function forModule(array $module, string $userDocument): self
    {
        return self::count($module, [
            self::TASKS => static fn (): int => (new TareaRepository(
                Database::connection(),
                (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d'),
            ))->pendingCount($userDocument),
        ]);
    }

    /**
     * @param  array<string, mixed>  $module
     * @param  array<string, Closure(): int>  $counters  path of the option => what counts it
     */
    public static function count(array $module, array $counters): self
    {
        $paths = array_merge([], ...array_map(self::paths(...), array_values($module['niveles']['data'] ?? [])));
        $counts = [];
        foreach ($counters as $path => $counter) {
            if (! in_array($path, $paths, true)) {
                continue;
            }
            try {
                $counts[$path] = $counter();
            } catch (Throwable $e) {
                error_log("Menu number of {$path} unavailable: {$e->getMessage()}");
            }
        }

        return new self($counts);
    }

    /**
     * @param  array<string, mixed>  $option
     * @return string the badge, already escaped; empty without a number
     */
    public function option(array $option): string
    {
        return self::badge($this->optionCount($option));
    }

    /**
     * @param  array<string, mixed>  $option
     * @return string the number alone, for a screen that draws its own badge; empty without one
     */
    public function optionLabel(array $option): string
    {
        return self::label($this->optionCount($option));
    }

    /**
     * The sum of the options a menu folds.
     *
     * @param  array<string, mixed>  $level
     */
    public function level(array $level): string
    {
        return self::badge($this->levelCount($level));
    }

    /**
     * @param  array<string, mixed>  $level
     * @return string as optionLabel()
     */
    public function levelLabel(array $level): string
    {
        return self::label($this->levelCount($level));
    }

    /**
     * @param  array<string, mixed>  $option
     */
    private function optionCount(array $option): int
    {
        return $this->counts[(string) ($option['ruta'] ?? '')] ?? 0;
    }

    /**
     * @param  array<string, mixed>  $level
     */
    private function levelCount(array $level): int
    {
        return array_sum(array_intersect_key($this->counts, array_flip(self::paths($level))));
    }

    /**
     * @param  array<string, mixed>  $level
     * @return list<string> the paths of its readable options, those of its sections included
     */
    private static function paths(array $level): array
    {
        if (! ($level['r'] ?? false)) {
            return [];
        }
        $options = $level['opciones']['data'] ?? [];
        foreach ($level['secciones']['data'] ?? [] as $section) {
            if ($section['r'] ?? false) {
                $options = [...$options, ...($section['opciones']['data'] ?? [])];
            }
        }

        return array_values(array_map(
            static fn (array $option): string => (string) ($option['ruta'] ?? ''),
            array_filter($options, static fn (array $option): bool => (bool) ($option['r'] ?? false)),
        ));
    }

    private static function badge(int $count): string
    {
        if ($count <= 0) {
            return '';
        }

        return '<span class="menu-contador" title="'.$count.($count === 1 ? ' pendiente' : ' pendientes').'">'.self::label($count).'</span>';
    }

    private static function label(int $count): string
    {
        return $count <= 0 ? '' : ($count > self::MAX ? self::MAX.'+' : (string) $count);
    }
}
