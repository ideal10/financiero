<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Middleware\MenuOption;
use App\Identity\OpenSession;
use App\Request;
use App\Storage\FileServer;
use App\Tenancy;

/**
 * Every legacy page the browser opens by its own address calls check() first:
 * it does not go through the router, so no middleware protects it. Without a
 * logged-in user of the tenant the request ends here, as in MenuOption: a page
 * goes to the login, a script asking for data gets a 401.
 *
 * It only asks for a login. What the user may do is still checkPermisoLegacy().
 */
final class LoginRequired
{
    /** Does nothing on the CLI, nor again when a page includes another one. */
    public static function check(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        Tenancy::guardSession();
        OpenSession::endIfRevoked();
        if (FileServer::isLoggedIn($_SESSION ?? [])) {
            return;
        }
        if (self::opensPage($_SERVER)) {
            header('Location: '.Request::appBaseUrl(dirname(__DIR__, 2)).'/', true, 302);
        } else {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => false, 'msg' => MenuOption::SESSION_ENDED], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        exit;
    }

    /**
     * Whether the browser is opening a page and not a script asking for data.
     * Browsers without Sec-Fetch-Dest are told apart by the method.
     *
     * @param  array<string, mixed>  $server
     */
    public static function opensPage(array $server): bool
    {
        $destination = $server['HTTP_SEC_FETCH_DEST'] ?? null;

        return $destination === null ? ($server['REQUEST_METHOD'] ?? 'GET') === 'GET' : $destination !== 'empty';
    }
}
