<?php

/**
 * auto_prepend_file of the Docker images (see the php.ini files): runs before
 * every PHP file, legacy pages included. It does nothing unless LOG_TO_FILE
 * is on; see App\Logging\ErrorLog.
 */

declare(strict_types=1);

(static function (): void {
    $root = dirname(__DIR__);

    // The class has no dependencies and this runs before any page, so it is
    // loaded directly instead of waiting for composer's autoloader.
    require_once $root . '/app/Logging/ErrorLog.php';

    \App\Logging\ErrorLog::fromEnvironment(getenv(), $root, PHP_SAPI === 'cli')?->register();
})();
