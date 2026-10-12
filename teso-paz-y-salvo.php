<?php
require __DIR__ . '/vendor/autoload.php';

use AMS\Embed;

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

// Check the session before the legacy includes (see Embed::create()).
session_start();
Embed::requireSession();

require "comun.inc";
require "funciones.inc";
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Tesoreria</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>

    <style>
        html,
        body {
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

    <table>
        <tr>
            <script>
                barra_imagenes("teso");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("teso"); ?></tr>
    </table>

    <?php
    try {
        Embed::iframe('private/treasury/paz_y_salvos');
    } catch (\AMS\ApiException $e) {
        error_log('AMS embed failed for path "private/treasury/paz_y_salvos": ' . $e->getMessage() . ' (status ' . $e->statusCode . ')');
        echo '<div class="ams-embed-error">No se pudo cargar este módulo. Por favor intenta nuevamente en unos minutos.</div>';
    }
    ?>

    <script>
        $(document).ready(() => {
            $('#fullscreen-btn').click(() =>
                window.open($('#laravel-iframe').src, '_blank')
            )

            $('#back-btn').click(() =>
                $('#laravel-iframe').contentWindow.history.back()
            )

            $('#forward-btn').click(() =>
                $('#laravel-iframe').contentWindow.history.forward()
            )

            window.addEventListener('message', evt => {
                if (evt.data == 'duplicateWindow') {
                    window.open('teso-principal', '_blank')
                }
            })
        })
    </script>
</body>

</html>