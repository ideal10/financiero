<?php
    require __DIR__ . '/vendor/autoload.php';

    use Laravel\Route;

    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
    date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
        <meta name="viewport" content="user-scalable=no">
        <title>:: IDEAL 10 - Tesoreria</title>
        <link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>

        <style>
            .laravel-iframe {
                width: 100%;
                height: 76vh;
                border: none;
            }
        </style>
    </head>
    <body>
        <iframe src="alertas.php" name="alertas" id="alertas" style="display:none"></iframe>
        <table>
            <tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>
            <tr><?php menu_desplegable("teso");?></tr>
        </table>
        <div style="height: 89%;">
            <table class="inicio">
                <tr style="height: 5%;">
                    <td id="title" class="titulos" colspan="2"></td>
                    <td id="fullscreen-btn" class="cerrar" style="width: 10%;">
                        <svg style="width: 24px; height: 24px;" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M4 4a2 2 0 0 0-2 2v12c0 1.1.9 2 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H4Zm16 7H4v7h16v-7ZM5 8c0-.6.4-1 1-1a1 1 0 0 1 0 2 1 1 0 0 1-1-1Zm4-1a1 1 0 0 0 0 2 1 1 0 0 0 0-2Zm2 1c0-.6.4-1 1-1a1 1 0 1 1 0 2 1 1 0 0 1-1-1Z" clip-rule="evenodd"/>
                        </svg>
                    </td>
                    <td id="back-btn" class="cerrar" style="width: 5%;">
                        <svg style="width: 24px; height: 24px;" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12l4-4m-4 4 4 4"/>
                        </svg>
                    </td>
                    <td id="forward-btn" class="cerrar" style="width: 5%;">
                        <svg style="width: 24px; height: 24px;" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m14 0-4 4m4-4-4-4"/>
                        </svg>
                    </td>
                    <td class="cerrar" style="width: 7%;" onClick="location.href = 'cont-principal.php'">Cerrar</td>
                </tr>
                <tr>
                    <td colspan="6">
                        <?php
                            $username = $_SESSION['nickusu'];

                            $result = mysqli_query($linkbd, 'SELECT pass_usu FROM usuarios WHERE usu_usu = \'' . $username . '\';');

                            $password = mysqli_fetch_object($result)->pass_usu;
                        
                            Route::iframe('financiero', ['username' => $username, 'password' => $password]);
                        ?>
                    </td>
                </tr>
            </table>
        </div>

        <script>
            $(document).ready(() => {
                $('#laravel-iframe').load(() => {
                    let title = $(this).contents().find('title').text()
                    $('#title').text(title)
                })

                $('#fullscreen-btn').click(() =>
                    window.open($('#laravel-iframe').src, '_blank')
                )

                $('#back-btn').click(() =>
                    $('#laravel-iframe').contentWindow.history.back()
                )

                $('#forward-btn').click(() =>
                    $('#laravel-iframe').contentWindow.history.forward()
                )
            })
        </script>
    </body>
</html>
