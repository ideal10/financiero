<?php

declare(strict_types=1);

namespace App\Stylebook;

/**
 * The buttons over a stylebook screen, as <ui-toolbar> takes them: `key` gives
 * the text and the icon. One that the user may not use is left out, and the
 * script knows by that (can() in assets/js/stylebook/page.js).
 */
final readonly class Toolbar
{
    /**
     * @param  string  $base  what the pages of the screen start with, ending in a slash
     * @param  list<array<string, string>>  $actions
     */
    public function __construct(private string $base, private array $actions = [])
    {
    }

    /**
     * A button that opens another page of the screen.
     */
    public function link(string $key, string $page, bool $allowed = true): self
    {
        return $this->with(['key' => $key, 'href' => $this->base.$page], $allowed);
    }

    /**
     * A button that the script of the screen answers to.
     */
    public function action(string $key, bool $allowed = true): self
    {
        return $this->with(['key' => $key], $allowed);
    }

    /**
     * The module in another window, and this same page in another one.
     */
    public function windows(string $module): self
    {
        return $this->with(['key' => 'window', 'href' => $module, 'target' => '_blank'])->action('duplicate');
    }

    /**
     * @return list<array<string, string>>
     */
    public function toArray(): array
    {
        return $this->actions;
    }

    /**
     * @param  array<string, string>  $action
     */
    private function with(array $action, bool $allowed = true): self
    {
        return $allowed ? new self($this->base, [...$this->actions, $action]) : $this;
    }
}
