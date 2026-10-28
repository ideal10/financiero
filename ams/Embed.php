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
        $protocol = (isset($_SERVER['HTTPS']) || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? 'https' : 'http';

        return rtrim($protocol . '://' . $_SERVER['HTTP_HOST'] . str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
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

        foreach (['nickusu', 'usuario'] as $key) {
            if (! is_string($_SESSION[$key] ?? null) || $_SESSION[$key] === '') {
                return false;
            }
        }

        return true;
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
            static::renderError($titulo, 503, 'Configuración incompleta', 'La conexión con AMS no está configurada en este servidor. Comunícate con soporte técnico.');

            return;
        }

        header('Cache-control: no-cache, no-store, must-revalidate');
        header('Content-Type: text/html;charset=utf8');
        header('Access-Control-Allow-Origin: ' . $baseUrl);
        header('Content-Security-Policy: default-src \'self\' \'unsafe-inline\' \'unsafe-eval\' ' . $baseUrl . ' https://code.jquery.com');
        header('Vary: Origin');

        require __DIR__.'/../comun.inc';
        require __DIR__.'/../funciones.inc';

        date_default_timezone_set('America/Bogota');

        $date = date('d_m_Y_h_i_s');

        try {
            $iframe = static::iframe($path, [], true);
        } catch (ApiException $e) {
            error_log('AMS embed failed for path "' . $path . '": ' . $e->getMessage() . ' (status ' . $e->statusCode . ')');

            if (in_array($e->statusCode, [401, 403], true)) {
                static::renderError($titulo, 502, 'AMS rechazó la autenticación', 'AMS no aceptó las credenciales con las que Financiero se conecta (token de servicio inválido o vencido). Comunícate con soporte técnico.');
            } else {
                static::renderError($titulo, 503, 'No se pudo conectar con AMS', 'El servicio de AMS no respondió correctamente. Por favor intenta nuevamente en unos minutos. Si el problema persiste, comunícate con soporte técnico.');
            }

            return;
        }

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

        <div id="loading-container" class="loading-container">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>

        {$iframe}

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
    </body>
</html>
EOF;

        exit;
    }

    private static function renderError(string $titulo, int $status, string $heading, string $message): void
    {
        if (! headers_sent()) {
            http_response_code($status);
        }

        $heading = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

        echo <<<EOF
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
        <meta name="viewport" content="user-scalable=no">
        <title>{$titulo}</title>
        <link href="favicon.ico" rel="shortcut icon"/>

        <style>
            html, body {
                width: 100%;
                height: 100%;
                margin: 0;
            }

            body {
                display: flex;
                align-items: center;
                justify-content: center;
                font-family: Arial, Helvetica, sans-serif;
                background: #f5f5f5;
            }

            .ams-error-box {
                max-width: 480px;
                padding: 32px 40px;
                background: #fff;
                border-radius: 8px;
                box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
                text-align: center;
            }

            .ams-error-box h1 {
                font-size: 20px;
                color: #b02a2a;
                margin-bottom: 12px;
            }

            .ams-error-box p {
                font-size: 14px;
                color: #333;
                line-height: 1.5;
            }

            .ams-error-box button {
                margin-top: 20px;
                padding: 8px 20px;
                border: none;
                border-radius: 4px;
                background: #2a6fb0;
                color: #fff;
                font-size: 14px;
                cursor: pointer;
            }
        </style>
    </head>
    <body>
        <div class="ams-error-box">
            <h1>{$heading}</h1>
            <p>{$message}</p>
            <button onclick="window.location.reload()">Reintentar</button>
        </div>
    </body>
</html>
EOF;
    }
}
