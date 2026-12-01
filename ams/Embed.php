<?php

namespace AMS;

class Embed
{
    private static function queryParams(array $data): string
    {
        $parameters = '';

        foreach ($data as $key => $value) {
            $parameters .= '&' . $key . '=' . urlencode($value);
        }

        return substr_replace($parameters, '?', 0, 1);
    }

    /**
     * The app root (native login), computed like the MVC core's URL constant
     * (Librerias/core/Helpers.php), which embed pages don't load.
     */
    private static function appUrl(): string
    {
        return rtrim(request_scheme() . '://' . $_SERVER['HTTP_HOST'] . str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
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
        $redirect = '/' . ltrim($path, '/') . static::queryParams(array_merge($data, ['embedded' => 1]));

        return ams_embed_base_url() . '/private/embed/login' . static::queryParams([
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

    public static function create(string $path, string $modulo, string $titulo): void
    {
        // Check the session before anything that can fail or print: comun.inc prints a
        // notice on a fresh session, which would make the redirect fail with "headers
        // already sent", and the AMS config lookups below throw when it is incomplete.
        session_start();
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
            header('Content-Security-Policy: default-src \'self\' \'unsafe-inline\' \'unsafe-eval\' ' . $baseUrl . ' https://code.jquery.com');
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
            $iframe = static::iframe($path, [], true);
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

        $script = <<<EOF
<script>
            $(document).ready(() => {
                $('#loading-container').show();
                $('#laravel-iframe').hide();

                $('#laravel-iframe').ready(() => {
                    $('#loading-container').hide();
                    $('#laravel-iframe').show();
                });

                window.addEventListener('message', (e) => {
                    switch (e.data?.action) {
                        case 'newWindow':
                            window.open('{$modulo}-principal', '_blank').focus();
                            break;
                        case 'duplicateWindow':
                            window.open(window.location, '_blank').focus();
                            break;
                        case 'open':
                            window.open(e.data.url, e.data.target ?? '_blank').focus();
                            break;
                        case 'goToModuleIndex':
                            window.location.href = '{$modulo}-principal';
                            break;
                        default:
                            break;
                    }
                });
            });
        </script>
EOF;

        static::renderPage($modulo, $titulo, $content, $script);

        exit;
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
<style>
            .ams-error {
                flex-grow: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
            }

            .ams-error-box {
                max-width: 520px;
                padding: 32px 40px;
                background: var(--color-white, #fff);
                border: 1px solid var(--color-blue);
                border-radius: 10px;
                text-align: center;
            }

            .ams-error-box h2 {
                margin: 0 0 12px;
            }

            .ams-error-box p {
                margin: 0 0 20px;
                line-height: 1.5;
            }

            .ams-error-box .btn {
                display: inline-flex;
            }
        </style>
        <div class="ams-error">
            <div class="ams-error-box">
                <h2 class="text-danger">{$heading}</h2>
                <p>{$message}</p>
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">Reintentar</button>
            </div>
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
     * Print a normal financiero page (module header, title box and menu) with
     * the given markup filling the content area below the menu.
     */
    private static function renderPage(string $modulo, string $titulo, string $content, string $script = ''): void
    {
        $date = date('d_m_Y_h_i_s');

        echo <<<EOF
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
        <meta name="viewport" content="user-scalable=no">
        <title>{$titulo}</title>
        <link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css?{$date}" rel="stylesheet" type="text/css" />
        <link href="css/css3.css?{$date}" rel="stylesheet" type="text/css" />
        <script src="css/programas.js?{$date}"></script>
        <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>

        <style>
            html, body {
                width: 100%;
                height: 100%;
                margin: 0;
            }

            body {
                display: flex;
                flex-direction: column;
            }

            .laravel-iframe {
                flex-grow: 1;
                border: none;
            }
        </style>
    </head>
    <body>
        <span class="cinta" style="display: none;"></span>

        <table>
            <tr><script>barra_imagenes("$modulo");</script>
EOF;
        cuadro_titulos();
        echo <<<EOF
</tr>
            <tr>
EOF;
        menu_desplegable($modulo);
        echo <<<EOF
</tr>
        </table>

        {$content}

        {$script}
    </body>
</html>
EOF;
    }
}
