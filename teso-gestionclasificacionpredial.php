<?php
    require __DIR__ . '/vendor/autoload.php';

    use Laravel\Route;

    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");
    header("Access-Control-Allow-Origin: https://laravel.ideal-10.com");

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

            <?php
                $username = $_SESSION['nickusu'];

                $result = mysqli_query($linkbd, 'SELECT pass_usu FROM usuarios WHERE usu_usu = \'' . $username . '\';');

                $password = mysqli_fetch_object($result)->pass_usu;
            ?>

            <table class="inicio">
                <tr style="height: 5%;">
                    <td class="titulos" colspan="2">.: Clasificaci&oacute;n Predial</td>
                    <td class="cerrar" style="width: 10%;" onClick="window.open('<?php echo Route::get('financiero', ['username' => $username, 'password' => $password]); ?>', '_blank')">Pantalla completa</td>
                    <td class="cerrar" style="width: 10%;" onClick="document.getElementById('laravel-iframe').contentWindow.history.back()">Atrás</td>
                    <td class="cerrar" style="width: 10%;" onClick="document.getElementById('laravel-iframe').contentWindow.history.forward()">Adelante</td>
                    <td class="cerrar" style="width: 7%;" onClick="location.href = 'cont-principal.php'">Cerrar</td>
                </tr>
                <tr>
                    <td colspan="6">
                        <?php Route::iframe('financiero', ['username' => $username, 'password' => $password]); ?>
                    </td>
                </tr>
            </table>
        </div>
    </body>
</html>
