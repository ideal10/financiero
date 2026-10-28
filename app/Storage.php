<?php

namespace App;

/**
 * Laravel-Storage-facade-style API with per-tenant disks. url() does not
 * return a direct webroot/filesystem path — it points at an app-served route
 * (to be added when a bucket family is migrated onto this class, see Phase 5)
 * so tenant files are never reachable by guessing a static path.
 *
 * Standing up the class only in this phase — no call sites are migrated onto
 * it yet (see Phase 5 for the incremental, bucket-by-bucket rollout).
 */
class Storage
{
    private function __construct(private readonly string $tenant) {}

    public static function disk(string $tenant): self
    {
        return new self($tenant);
    }

    public function put(string $path, string $contents): bool
    {
        $full = $this->fullPath($path);
        $dir = dirname($full);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return file_put_contents($full, $contents) !== false;
    }

    public function get(string $path): string
    {
        return file_get_contents($this->fullPath($path));
    }

    public function exists(string $path): bool
    {
        return file_exists($this->fullPath($path));
    }

    public function delete(string $path): bool
    {
        return $this->exists($path) ? unlink($this->fullPath($path)) : true;
    }

    /**
     * Route through financiero itself rather than a direct static path.
     * The serving endpoint (checking the current tenant context before
     * streaming) is added when the first bucket family migrates (Phase 5).
     */
    public function url(string $path): string
    {
        return Request::baseUrl().'/storage/serve.php?tenant='.urlencode($this->tenant).'&path='.urlencode($path);
    }

    private function root(): string
    {
        return BASE_URL.'/storage/tenants/'.$this->tenant;
    }

    private function fullPath(string $path): string
    {
        return $this->root().'/'.ltrim($path, '/');
    }
}
