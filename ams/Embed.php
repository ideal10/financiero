<?php

namespace AMS;

use App\Identity\OpenSession;

class Embed
{
    private static function queryParams(array $data): string
    {
        return $data === [] ? '' : '?' . http_build_query($data);
    }

    /**
     * The app root (native login), computed like the MVC core's URL constant
     * (Librerias/core/Helpers.php), which embed pages don't load.
     */
    public static function appUrl(): string
    {
        return rtrim(request_scheme() . '://' . $_SERVER['HTTP_HOST'] . str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    }

    /**
     * financiero's own origin. AMS sends its messages only to it, and only
     * accepts the parent's messages from it (see the AMS embed bridge).
     */
    private static function origin(): string
    {
        return request_scheme() . '://' . $_SERVER['HTTP_HOST'];
    }

    /**
     * Whether the session still carries the identity the embed token is minted
     * from. A session holding only `login` (partially cleared or from another
     * login flow) counts as expired.
     */
    private static function hasIdentity(): bool
    {
        if (empty($_SESSION['login'])) {
            return false;
        }
        return array_all(['nickusu', 'usuario'], fn ($key) => !(! is_string($_SESSION[$key] ?? null) || $_SESSION[$key] === ''));
    }

    /**
     * Same expired-session handling as the MVC controllers: without a usable
     * login in the session, send the user back to the app root (native login).
     * Call it after session_start() and before any output.
     */
    public static function requireSession(): void
    {
        if (static::hasIdentity()) {
            return;
        }

        header('Location: ' . static::appUrl());
        exit;
    }

    /**
     * Build the URL for an embedded AMS page, always going through the
     * embed-login-bridge so the browser exchanges a short-lived token for a
     * real session instead of the page ever seeing a plaintext password.
     */
    public static function get(string $path, array $data = []): string
    {
        $token = Auth::issueEmbedToken(
            $_SESSION['nickusu'],
            $_SESSION['usuario'],
            isset($_SESSION['cedulausu']) ? (string) $_SESSION['cedulausu'] : null,
            isset($_SESSION['correousu']) ? (string) $_SESSION['correousu'] : null,
        );
        $redirect = '/' . ltrim($path, '/') . static::queryParams(array_merge($data, ['embedded' => static::origin()]));

        return ams_embed_base_url() . '/office/embed/login' . static::queryParams([
            'token' => $token,
            'redirect' => $redirect,
        ]);
    }

    public static function iframe(string $path, array $data = [], bool $r = false): ?string
    {
        $iframe = '<iframe src="' . static::get($path, $data) . '" loading="eager" id="laravel-iframe" class="laravel-iframe"></iframe>';

        if ($r) {
            return $iframe;
        }

        echo $iframe;

        return null;
    }

    /**
     * Render the host page of an AMS module (`/ams-{module}/<sub-path>`): the
     * AMS page the URL stands for, in an iframe that mirrors its address and
     * title back into this page. See `Modules`.
     */
    public static function module(string $key): void
    {
        $module = Modules::find($key);
        $appPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        $path = $module === null
            ? null
            : Modules::amsPath($key, Modules::subPath($key, $_SERVER['REQUEST_URI'] ?? '', $appPath));

        if ($module === null || $path === null) {
            http_response_code(404);
            exit;
        }

        parse_str((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY), $query);

        static::create($path, Modules::sidebarCode($key, $path), $module['title'], $key, $query);
    }

    /**
     * Render a page that embeds one AMS page. `$module` is set for the module
     * host pages, which mirror the AMS URL; without it the page keeps its own
     * URL (the older per-page wrappers).
     *
     * @param  array<string, mixed>  $query  Query string of the AMS page.
     */
    public static function create(string $path, string $modulo, string $titulo, ?string $module = null, array $query = []): void
    {
        // Check the session before anything that can fail or print: comun.inc prints a
        // notice on a fresh session, which would make the redirect fail with "headers
        // already sent", and the AMS config lookups below throw when it is incomplete.
        session_start();
        OpenSession::endIfRevoked();
        static::requireSession();

        try {
            $baseUrl = ams_embed_base_url();
        } catch (\RuntimeException $e) {
            error_log('AMS embed misconfigured for path "' . $path . '": ' . $e->getMessage());
            $baseUrl = null;
        }

        header('Cache-control: no-cache, no-store, must-revalidate');
        header('Content-Type: text/html;charset=utf8');

        if ($baseUrl !== null) {
            header('Access-Control-Allow-Origin: ' . $baseUrl);
            header('Content-Security-Policy: ' . static::contentSecurityPolicy($baseUrl));
            header('Vary: Origin');
        }

        // Loaded before rendering anything so an error page also gets the header and menu.
        require __DIR__.'/../comun.inc';
        require __DIR__.'/../funciones.inc';

        date_default_timezone_set('America/Bogota');

        if ($baseUrl === null) {
            static::renderError($modulo, $titulo, 503, 'Configuración incompleta', 'La conexión con AMS no está configurada en este servidor. Comunícate con soporte técnico.');

            return;
        }

        try {
            $iframe = static::iframe($path, $query, true);
        } catch (ApiException $e) {
            error_log('AMS embed failed for path "' . $path . '": ' . $e->getMessage() . ' (status ' . $e->statusCode . ')');

            if (in_array($e->statusCode, [401, 403], true)) {
                static::renderError($modulo, $titulo, 502, 'AMS rechazó la autenticación', 'AMS no aceptó las credenciales con las que Financiero se conecta (token de servicio inválido o vencido). Comunícate con soporte técnico.');
            } else {
                static::renderError($modulo, $titulo, 503, 'No se pudo conectar con AMS', 'El servicio de AMS no respondió correctamente. Por favor intenta nuevamente en unos minutos. Si el problema persiste, comunícate con soporte técnico.');
            }

            return;
        }

        $content = <<<EOF
<div id="loading-container" class="loading-container">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>

        {$iframe}
EOF;

        $script = static::hostScript($modulo, $baseUrl, $module);

        static::renderPage($modulo, $titulo, $content, $script);

        exit;
    }

    /**
     * `data:` images are the ones the styles of the top bar and the menu draw
     * (the arrow of a select).
     */
    private static function contentSecurityPolicy(string $amsUrl): string
    {
        return "default-src 'self' 'unsafe-inline' 'unsafe-eval' {$amsUrl}; img-src 'self' data: {$amsUrl}";
    }

    /**
     * The script that keeps this page and the AMS iframe in step (it handles
     * the messages of the AMS embed bridge) and its configuration.
     */
    private static function hostScript(string $modulo, string $amsOrigin, ?string $module): string
    {
        $appUrl = static::appUrl();
        $hostBases = [];

        foreach (Modules::keys() as $key) {
            $hostBases[$key] = $appUrl . '/ams-' . $key;
        }

        $cover = $appUrl . '/' . $modulo . '-principal';
        $opensCover = $module === null || (Modules::find($module)['opensCover'] ?? false);

        $config = json_encode([
            'amsOrigin' => $amsOrigin,
            'module' => $module,
            'hostBases' => $hostBases,
            'principal' => $cover,
            'newWindow' => $opensCover ? $cover : $hostBases[$module],
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $version = (int) @filemtime(__DIR__ . '/embed-host.js');

        return <<<EOF
<script>window.AMS_EMBED = {$config};</script>
        <script src="ams/embed-host.js?{$version}"></script>
EOF;
    }

    /**
     * The financiero error panel shown in the content area when the AMS page
     * can't be embedded.
     */
    public static function errorContent(string $heading, string $message): string
    {
        $heading = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

        return <<<EOF
<div class="m-2 p-4 shadow border-radius bg-white text-center">
            <h2 class="text-danger m-0 mb-2">{$heading}</h2>
            <p class="mb-3">{$message}</p>
            <button type="button" class="btn btn-primary btn-primary-hover" onclick="window.location.reload()">Reintentar</button>
        </div>
EOF;
    }

    private static function renderError(string $modulo, string $titulo, int $status, string $heading, string $message): void
    {
        if (! headers_sent()) {
            http_response_code($status);
        }

        static::renderPage($modulo, $titulo, static::errorContent($heading, $message));
    }

    /**
     * Print a financiero page with the module sidebar and header of the new
     * interface, included from the shared legacy templates (so interface
     * changes reach AMS pages without touching them), and the given markup
     * filling the content area below the header.
     */
    private static function renderPage(string $modulo, string $titulo, string $content, string $script = ''): void
    {
        $date = date('d_m_Y_h_i_s');
        $base = htmlspecialchars(static::appUrl() . '/', ENT_QUOTES, 'UTF-8');

        echo <<<EOF
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <base href="{$base}">
        <title>{$titulo}</title>
        <link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css?{$date}" rel="stylesheet" type="text/css" />
        <link href="css/css3.css?{$date}" rel="stylesheet" type="text/css" />
        <link href="css/style.css?{$date}" rel="stylesheet" type="text/css" />
        <script src="css/programas.js?{$date}"></script>
        <script src="node_modules/jquery/dist/jquery.min.js"></script>

        <style>
            body {
                margin: 0;
            }

            .ams-embed {
                display: flex;
                flex-direction: column;
            }

            .laravel-iframe {
                flex-grow: 1;
                width: 100%;
                border: none;
            }
        </style>
    </head>
    <body>
        <div class="d-flex" style="height:100vh">

EOF;
        getTemplateLegacy('legacySidebar', ['modulo' => $modulo]);
        echo <<<EOF

        <div class="w-100 content-display ams-embed">

EOF;
        getTemplateLegacy('legacyHeader', ['modulo' => $modulo]);
        echo <<<EOF

        {$content}

        </div>
        </div>

        {$script}
    </body>
</html>
EOF;
    }
}
