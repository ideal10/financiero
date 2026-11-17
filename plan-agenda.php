<?php
/**
 * Agenda of the logged-in user: month navigator, day view with the events
 * of `agenda` and the reminders of `alertasdiarias` that are active that day.
 * Events and reminders are created and edited in plan-agendaevento.php and
 * plan-agendarecordatorio.php, opened in a modal.
 */
header('Cache-control: no-cache, no-store, must-revalidate');
header('Content-Type: text/html;charset=utf8');
require 'comun.inc';
require 'funciones.inc';
require_once 'Helpers/HelperAgenda.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION['nivel'] ?? '');
date_default_timezone_set('America/Bogota');

$linkbd = conectar_v7();
$usuario = (string) ($_SESSION['cedulausu'] ?? '');
$hoy = date('Y-m-d');
$fecha = HelperAgenda::fechaValida($_POST['fecha'] ?? null)
    ?? HelperAgenda::fechaValida($_GET['fecha'] ?? null)
    ?? HelperAgenda::fechaValida($_GET['fechamen'] ?? null)
    ?? $hoy;

$tipos = HelperAgenda::dominio($linkbd, 'TIPO_EVENTO_AG');
$prioridades = HelperAgenda::dominio($linkbd, 'PRIORIDAD_EVENTOS_AG');

$contadores = HelperAgenda::consulta(
    $linkbd,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(estado = 'A' AND fechaevento < ?), 0) AS vencidos,
            COALESCE(SUM(estado = 'A' AND fechaevento >= ?), 0) AS pendientes
     FROM agenda WHERE usrecibe = ?",
    [$hoy, $hoy, $usuario]
)[0];

$eventos = HelperAgenda::consulta(
    $linkbd,
    'SELECT * FROM agenda WHERE usrecibe = ? AND fechaevento = ? ORDER BY horainicial, horafinal',
    [$usuario, $fecha]
);

$recordatorios = HelperAgenda::consulta(
    $linkbd,
    "SELECT codigo, fechaevento, fechainicio, frecuencia, descripcion FROM alertasdiarias
     WHERE usuario = ? AND estado = 'A' AND DATE(fechainicio) <= ? AND fechaevento >= ?
     ORDER BY fechainicio",
    [$usuario, $fecha, $fecha]
);

/* Month grid, weeks starting on Monday. */
$primeroDelMes = new DateTimeImmutable(substr($fecha, 0, 8).'01');
$inicioRejilla = $primeroDelMes->modify('-'.(((int) $primeroDelMes->format('N')) - 1).' days');
$ultimoDelMes = $primeroDelMes->modify('last day of this month');
$finRejilla = $ultimoDelMes->modify('+'.(7 - (int) $ultimoDelMes->format('N')).' days');
$diasConEventos = array_column(HelperAgenda::consulta(
    $linkbd,
    'SELECT DISTINCT fechaevento FROM agenda WHERE usrecibe = ? AND fechaevento BETWEEN ? AND ?',
    [$usuario, $inicioRejilla->format('Y-m-d'), $finRejilla->format('Y-m-d')]
), 'fechaevento');
$meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$fechaSeleccionada = new DateTimeImmutable($fecha);
$mismoDiaEnMes = fn (DateTimeImmutable $mes): string => $mes->format('Y-m-').str_pad(
    (string) min((int) $fechaSeleccionada->format('j'), (int) $mes->format('t')),
    2,
    '0',
    STR_PAD_LEFT
);

/* Visible hours: the default range, widened to fit every event of the day. */
$horaInicio = HelperAgenda::HORA_MINIMA;
$horaFin = HelperAgenda::HORA_MAXIMA;
foreach ($eventos as $evento) {
    $horaInicio = min($horaInicio, intdiv(HelperAgenda::minutos((string) $evento['horainicial']), 60));
    $horaFin = max($horaFin, (int) ceil(HelperAgenda::minutos((string) $evento['horafinal']) / 60));
}
$horaFin = min(24, max($horaFin, $horaInicio + 1));

/*
 * Overlapping events share the width of the column: each one gets a lane, and
 * every event of a group of overlapping events knows how many lanes it has.
 */
$bloques = [];
$grupo = [];
$finGrupo = -1;
$cerrarGrupo = function () use (&$grupo, &$bloques): void {
    $carriles = 0;
    foreach ($grupo as $bloque) {
        $carriles = max($carriles, $bloque['carril'] + 1);
    }
    foreach ($grupo as $bloque) {
        $bloque['carriles'] = $carriles;
        $bloques[] = $bloque;
    }
    $grupo = [];
};
foreach ($eventos as $evento) {
    $inicio = HelperAgenda::minutos((string) $evento['horainicial']);
    $fin = max($inicio + 15, HelperAgenda::minutos((string) $evento['horafinal']));
    if ($inicio >= $finGrupo && $grupo !== []) {
        $cerrarGrupo();
    }
    $ocupados = [];
    foreach ($grupo as $bloque) {
        if ($bloque['fin'] > $inicio) {
            $ocupados[] = $bloque['carril'];
        }
    }
    $carril = 0;
    while (in_array($carril, $ocupados, true)) {
        $carril++;
    }
    $grupo[] = ['evento' => $evento, 'inicio' => $inicio, 'fin' => $fin, 'carril' => $carril];
    $finGrupo = max($finGrupo, $fin);
}
if ($grupo !== []) {
    $cerrarGrupo();
}

$franja = fn (int $minutos): float => ($minutos - $horaInicio * 60) / 15;
$primerEvento = $bloques === [] ? 8 * 60 : min(array_column($bloques, 'inicio'));
$ahora = (int) date('G') * 60 + (int) date('i');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Planeaci&oacute;n Estrat&eacute;gica</title>
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet">
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet">
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet">
    <link href="css/plan-agenda.css?<?php echo filemtime('css/plan-agenda.css'); ?>" rel="stylesheet">
    <script src="css/programas.js?<?php echo filemtime('css/programas.js'); ?>"></script>
    <script>
        var fechaAgenda = <?php echo json_encode($fecha); ?>;

        function despliegamodal2(_valor) {
            document.getElementById('bgventanamodal2').style.visibility = _valor;
            if (_valor == 'hidden') {
                document.getElementById('todastablas').innerHTML = '';
            }
        }

        function abrirModal(url) {
            document.getElementById('todastablas').innerHTML = '<div id="bgventanamodal2"><div id="ventanamodal2"><iframe src="' + url + '" name="buster" frameborder="0" id="ventana2" style="width:900px; height:500px;"></iframe></div></div>';
            despliegamodal2('visible');
        }

        function nuevoEvento(hora) {
            abrirModal('plan-agendaevento.php?modo=nuevo&fecha=' + fechaAgenda + '&horaini=' + hora);
        }

        function verEvento(hora) {
            abrirModal('plan-agendaevento.php?modo=ver&fecha=' + fechaAgenda + '&horaini=' + hora);
        }

        function nuevoRecordatorio() {
            abrirModal('plan-agendarecordatorio.php?modo=nuevo&fecha=' + fechaAgenda);
        }

        function verRecordatorio(id) {
            abrirModal('plan-agendarecordatorio.php?modo=ver&id=' + id);
        }

        window.addEventListener('load', function () {
            var cuerpo = document.getElementById('agenda-dia-cuerpo');
            var franja = document.querySelector('.agenda-franja');
            cuerpo.scrollTop = Math.max(0, <?php echo json_encode($franja($primerEvento) - 2); ?> * franja.offsetHeight);
        });
    </script>
</head>

<body class="agenda-pagina">
    <span id="todastablas"></span>
    <table>
        <tr>
            <script>
                barra_imagenes("meci");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable('meci'); ?></tr>
    </table>
    <div class="bg-white group-btn p-1">
        <button type="button" onclick="nuevoEvento('08:00')" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button>
        <button type="button" onclick="window.location.href='plan-agendabusca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
            </svg>
        </button>
        <button type="button" onclick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
        <button type="button" onclick="mypop=window.open('<?php echo HelperAgenda::escapar($url2.'?fecha='.$fecha); ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
            </svg>
        </button>
    </div>

    <form name="form2" method="post" action="plan-agenda.php">
        <input type="hidden" name="fecha" value="<?php echo HelperAgenda::escapar($fecha); ?>">
    </form>

    <div class="agenda">
        <aside class="agenda-lateral">
            <section class="agenda-panel">
                <div class="agenda-mes-cabecera">
                    <a href="plan-agenda.php?fecha=<?php echo $mismoDiaEnMes($primeroDelMes->modify('-1 month')); ?>" title="Mes anterior">&#8249;</a>
                    <span><?php echo HelperAgenda::escapar($meses[(int) $primeroDelMes->format('n') - 1].' '.$primeroDelMes->format('Y')); ?></span>
                    <a href="plan-agenda.php?fecha=<?php echo $mismoDiaEnMes($primeroDelMes->modify('+1 month')); ?>" title="Mes siguiente">&#8250;</a>
                </div>
                <div class="agenda-mes">
                    <?php foreach (['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $diaSemana) { ?>
                        <span class="agenda-mes-dia-semana"><?php echo $diaSemana; ?></span>
                    <?php } ?>
                    <?php for ($dia = $inicioRejilla; $dia <= $finRejilla; $dia = $dia->modify('+1 day')) {
                        $valor = $dia->format('Y-m-d');
                        $clases = array_filter([
                            $dia->format('m') !== $primeroDelMes->format('m') ? 'fuera-de-mes' : '',
                            $valor === $hoy ? 'hoy' : '',
                            $valor === $fecha ? 'seleccionado' : '',
                            in_array($valor, $diasConEventos, true) ? 'con-eventos' : '',
                        ]);
                        ?>
                        <a href="plan-agenda.php?fecha=<?php echo $valor; ?>" class="<?php echo implode(' ', $clases); ?>"><?php echo $dia->format('j'); ?></a>
                    <?php } ?>
                </div>
                <?php if ($fecha !== $hoy) { ?>
                    <a class="agenda-ir-hoy" href="plan-agenda.php?fecha=<?php echo $hoy; ?>">Ir a hoy</a>
                <?php } ?>
            </section>

            <section class="agenda-panel">
                <h3 class="agenda-titulo-seccion">Mis eventos</h3>
                <ul class="agenda-contadores">
                    <li><strong><?php echo (int) $contadores['pendientes']; ?></strong><span>Pendientes</span></li>
                    <li class="vencidos"><strong><?php echo (int) $contadores['vencidos']; ?></strong><span>Vencidos</span></li>
                    <li><strong><?php echo (int) $contadores['total']; ?></strong><span>Total</span></li>
                </ul>
            </section>

            <section class="agenda-panel">
                <h3 class="agenda-titulo-seccion">Prioridades</h3>
                <ul class="agenda-leyenda">
                    <?php foreach ($prioridades as $prioridad) { ?>
                        <li><span class="agenda-punto" style="background:<?php echo HelperAgenda::escapar($prioridad['color']); ?>"></span><?php echo HelperAgenda::escapar($prioridad['descripcion']); ?></li>
                    <?php } ?>
                </ul>
            </section>

            <section class="agenda-panel">
                <h3 class="agenda-titulo-seccion">
                    Recordatorios del día
                    <span class="d-flex" style="gap:4px">
                        <a class="agenda-boton-icono" href="plan-alertasbusca.php" title="Ver todos los recordatorios">&#8942;</a>
                        <button type="button" class="agenda-boton-icono" onclick="nuevoRecordatorio()" title="Nuevo recordatorio">+</button>
                    </span>
                </h3>
                <ul class="agenda-recordatorios">
                    <?php foreach ($recordatorios as $recordatorio) { ?>
                        <li onclick="verRecordatorio(<?php echo HelperAgenda::escapar(json_encode((string) $recordatorio['codigo'])); ?>)">
                            <?php echo HelperAgenda::escapar($recordatorio['descripcion']); ?><br>
                            <small>Evento: <?php echo HelperAgenda::escapar($recordatorio['fechaevento']); ?> · cada <?php echo HelperAgenda::escapar($recordatorio['frecuencia']); ?></small>
                        </li>
                    <?php } ?>
                    <?php if ($recordatorios === []) { ?>
                        <li class="agenda-vacio">Sin recordatorios activos.</li>
                    <?php } ?>
                </ul>
            </section>
        </aside>

        <section class="agenda-panel agenda-dia">
            <header class="agenda-dia-cabecera">
                <div>
                    <h2><?php echo HelperAgenda::escapar(HelperAgenda::fechaLarga($fecha)); ?></h2>
                    <p><?php echo count($eventos) === 1 ? '1 evento' : count($eventos).' eventos'; ?><?php echo $fecha === $hoy ? ' · Hoy' : ''; ?></p>
                </div>
                <nav class="agenda-dia-navegacion">
                    <a href="plan-agenda.php?fecha=<?php echo $fechaSeleccionada->modify('-1 day')->format('Y-m-d'); ?>" title="Día anterior">&#8249;</a>
                    <a href="plan-agenda.php?fecha=<?php echo $hoy; ?>">Hoy</a>
                    <a href="plan-agenda.php?fecha=<?php echo $fechaSeleccionada->modify('+1 day')->format('Y-m-d'); ?>" title="Día siguiente">&#8250;</a>
                </nav>
            </header>
            <div class="agenda-dia-cuerpo" id="agenda-dia-cuerpo">
                <div class="agenda-rejilla">
                    <div class="agenda-horas">
                        <?php for ($hora = $horaInicio; $hora < $horaFin; $hora++) { ?>
                            <div><?php echo $hora === $horaInicio ? '' : HelperAgenda::escapar(date('g a', mktime($hora, 0))); ?></div>
                        <?php } ?>
                    </div>
                    <div class="agenda-columna">
                        <?php for ($minutos = $horaInicio * 60; $minutos < $horaFin * 60; $minutos += 15) {
                            $hora = sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
                            ?>
                            <button type="button" class="agenda-franja<?php echo $minutos % 60 === 0 ? ' en-punto' : ''; ?>" onclick="nuevoEvento('<?php echo $hora; ?>')" title="Nuevo evento a las <?php echo HelperAgenda::escapar(HelperAgenda::hora12($hora)); ?>"></button>
                        <?php } ?>

                        <?php foreach ($bloques as $bloque) {
                            $evento = $bloque['evento'];
                            $prioridad = $prioridades[(string) $evento['prioridad']] ?? ['descripcion' => '', 'color' => ''];
                            $ancho = 100 / $bloque['carriles'];
                            $estilo = sprintf(
                                '--color-evento:%s; top:calc(var(--agenda-alto-franja) * %s + 1px); height:calc(var(--agenda-alto-franja) * %s - 2px); left:calc(%s%% + 4px); width:calc(%s%% - 8px);',
                                $prioridad['color'] !== '' ? $prioridad['color'] : 'var(--agenda-acento)',
                                $franja($bloque['inicio']),
                                ($bloque['fin'] - $bloque['inicio']) / 15,
                                $ancho * $bloque['carril'],
                                $ancho
                            );
                            ?>
                            <div class="agenda-evento<?php echo $evento['estado'] === 'A' ? '' : ' cumplido'; ?>" style="<?php echo HelperAgenda::escapar($estilo); ?>"
                                onclick="verEvento('<?php echo HelperAgenda::escapar(substr((string) $evento['horainicial'], 0, 8)); ?>')"
                                title="<?php echo HelperAgenda::escapar($prioridad['descripcion'].' · '.$evento['descripcion']); ?>">
                                <strong><?php echo HelperAgenda::escapar($tipos[(string) $evento['evento']]['descripcion'] ?? 'Evento'); ?></strong>
                                <span><?php echo HelperAgenda::escapar(HelperAgenda::hora12((string) $evento['horainicial']).' – '.HelperAgenda::hora12((string) $evento['horafinal'])); ?></span>
                                <div><?php echo HelperAgenda::escapar($evento['descripcion']); ?></div>
                            </div>
                        <?php } ?>

                        <?php if ($fecha === $hoy && $ahora >= $horaInicio * 60 && $ahora < $horaFin * 60) { ?>
                            <div class="agenda-ahora" style="top:calc(var(--agenda-alto-franja) * <?php echo $franja($ahora); ?>)"></div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </section>
    </div>
</body>

</html>
