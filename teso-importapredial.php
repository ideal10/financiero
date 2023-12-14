<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");

    require "comun.inc";
    require "funciones.inc";
    require "conversor.php";
    require "validaciones.inc";

    session_start();
    date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE html> 
<html lang="es">
    <head>
        <meta charset="utf-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
        <meta name="viewport" content="user-scalable=no">
        <title>:: IDEAL 10 - Tesorer&iacute;a</title>
        <link href="favicon.ico" rel="shortcut icon"/>
        <script src="css/calendario.js"></script>
        <script src="css/programas.js"></script>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <link href=" https://cdn.jsdelivr.net/npm/nprogress@0.2.0/nprogress.min.css " rel="stylesheet">
    </head>
    <body>
        <iframe src="alertas.php" name="alertas" id="alertas" style="display:none"></iframe>
        <span id="todastablas2"></span>
        <table>
            <tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>
            <tr><?php menu_desplegable("teso");?></tr>
            <tr>
                <td colspan="3" class="cinta">
                    <a href="/" class="mgbt"><img src="imagenes/add.png"  alt="Nuevo" title="Nuevo"/></a>
                    <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
                    <a href="#" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt" ><img src="imagenes/nv.png" alt="nueva ventana" title="Nueva Ventana"></a>
                    <a href="teso-gestionpredial.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                </td>
            </tr>
        </table>
        <table style="margin: 0 auto;" class="inicio" >
            <tr>
                <td class="titulos" colspan="2">.: Importar Predial</td>
                <td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
            </tr>
            <div id="uploadForm">
            <?php
                $laravelRoute = $_SERVER['HTTP_HOST']; // Assume this is rosalia.localhost
                $laravelRoute = $laravelRoute . ':8008'; // Laravel api port
                $laravelRoute = 'http://' . $laravelRoute . '/api/igac'; // Protocol and route
                // Result: http://rosalia.localhost:8008/api/igac

                echo <<<EOF
                <form action="$laravelRoute" enctype="multipart/form-data" method="post">
EOF;?>
                    <tr>
                        <td class="saludo1" style="height: 36px; width: 70vw;"><label for="igac_r1">Seleccione Archivo IGAC R1: </label></td>
                        <td style="width: 30vw;"><input id="igac_r1" name="igac_r1" type="file" style="height: 100%; width: 100%;" /></td>
                    </tr>
                    <tr>
                        <td class="saludo1" style="height: 36px; width: 70vw;"><label for="scales">Activar R2</label></td>
                        <td style="width: 30vw;"><input type="checkbox" id="enable_r2" name="enable_r2" onchange="toggleR2();" /></td>
                    </tr>
                    <tr id="r2" style="display: none;">
                        <td class="saludo1" style="height: 36px; width: 70vw;"><label for="igac_r2">Seleccione Archivo IGAC R2: </label></td>
                        <td style="width: 30vw;"><input id="igac_r2" name="igac_r2" type="file" style="height: 100%; width: 100%;" /></td>
                    </tr>
                    <tr>
                        <td width="555"><input type="button" value="Cargar" onclick="submitForm();"></td>
                    </tr>
                </form>
            </div>
            <div id="status" style="display: none;">
                <tr>
                    <td class="saludo1" style="height: 36px; width: 70vw;"><span>Procesado: </span></td>
                    <td style="width: 30vw;"><span id="status_qty">0</span></td>
                </tr>
                <tr>
                    <td class="saludo1" style="height: 36px; width: 70vw;"><span>Velocidad: </span></td>
                    <td style="width: 30vw;"><span id="status_speed">0 lineas/segundo</span></td>
                </tr>
            </div>
        </table>

        <script src="https://code.jquery.com/jquery-3.7.1.slim.min.js" integrity="sha256-kmHvs0B+OpCW5GVHUNjv9rOmY0IvSIRcf7zGUDTDQM8=" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/nprogress@0.2.0/nprogress.min.js"></script>
        <script>
            function toggleR2() {
                $("tr#r2")[0].style = $("input#enable_r2")[0].checked ? '' : 'display: none;';
            }

            async function showProgress(endpoint) {
                $("div#uploadForm")[0].hide();
                $("div#status")[0].show();

                NProgress.start();

                let finished = false;
                let lastCount = await axios.get(endpoint).data.count;

                while (!finished) {
                    let count = await axios.get(endpoint).data.count;
                    let diff = count - lastCount;

                    if (diff > 0) {
                        $("span#status_qty").innerText =  $("span#status_qty").innerText + diff;
                        $("span#status_speed").innerText =  `${diff * 5} lineas/segundo`;
                    }

                    sleep(5);
                }
            }

            async function submitForm() {
                if (await validateForm()) {
                    let endpoint = $("form")[0].action;

                    let form_data = new FormData($("form")[0]);

                    await axios.post(endpoint, form_data, {
                        headers: {
                            'Content-Type': 'multipart/form-data'
                        }
                    }).then(async () => await Swal.fire({
                        text: 'Solicitud completada satisfactoriamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok'
                    })).catch(async (err) => await Swal.fire({
                        title: 'Error!',
                        html: `No se ha podido completar la solicitud!<br><pre>${err}</pre>`,
                        icon: 'error',
                        confirmButtonText: 'Ok'
                    }));

                    await showProgress(endpoint);
                }
            }
            
            async function validateForm() {
                let flag = true;

                if ($("input#igac_r1")[0].files.length === 0 || !$("input#igac_r1")[0].files[0].name.endsWith("R1.TXT")) {
                    flag = false;

                    await Swal.fire({
                        title: 'Advertencia!',
                        text: 'El archivo R1 que ha seleccionado es invalido!',
                        icon: 'warning',
                        confirmButtonText: 'Ok'
                    });
                }

                if ($("input#enable_r2").checked && ($("input#igac_r2")[0].files.length === 0 || !$("input#igac_r2")[0].files[0].name.endsWith("R2.TXT"))) {
                    flag = false;

                    await Swal.fire({
                        title: 'Advertencia!',
                        text: 'El archivo R2 que ha seleccionado es invalido!',
                        icon: 'warning',
                        confirmButtonText: 'Ok'
                    });
                }

                return flag;
            }
        </script>
    </body>
</html>
