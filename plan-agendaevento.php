<?php
/**
 * Agenda event modal: create, view, edit and delete one event of the
 * logged-in user. Opened in an iframe by plan-agenda.php and the agenda
 * search pages.
 *
 * GET: fecha (Y-m-d), horaini (H:i[:s]), modo (nuevo|ver|editar).
 */
header('Cache-control: no-cache, no-store, must-revalidate');
header('Content-Type: text/html;charset=utf8');
require 'comun.inc';
require 'funciones.inc';
require 'plan-agenda.inc';
session_start();
date_default_timezone_set('America/Bogota');

$linkbd = conectar_v7();
$usuario = (string) ($_SESSION['cedulausu'] ?? '');
$tipos = agenda_dominio($linkbd, 'TIPO_EVENTO_AG');
$prioridades = agenda_dominio($linkbd, 'PRIORIDAD_EVENTOS_AG');
$frecuencias = agenda_frecuencias();

$fechaOriginal = agenda_fecha_valida($_POST['fecha_original'] ?? $_GET['fecha'] ?? '') ?? date('Y-m-d');
$horaOriginal = agenda_hora_valida($_POST['hora_original'] ?? $_GET['horaini'] ?? '') ?? '08:00:00';

$buscarEvento = fn (string $fecha, string $hora): ?array => agenda_consulta(
    $linkbd,
    'SELECT * FROM agenda WHERE usrecibe = ? AND fechaevento = ? AND horainicial = ? LIMIT 1',
    [$usuario, $fecha, $hora]
)[0] ?? null;

$evento = $buscarEvento($fechaOriginal, $horaOriginal);
$modo = $_POST['modo'] ?? $_GET['modo'] ?? ($evento ? 'ver' : 'nuevo');
if (! in_array($modo, ['nuevo', 'ver', 'editar'], true) || ($modo !== 'nuevo' && ! $evento)) {
    $modo = 'nuevo';
}

$error = '';
$cerrar = false;
$accion = $_POST['accion'] ?? '';

if ($accion === 'borrar' && $evento) {
    agenda_ejecuta(
        $linkbd,
        'DELETE FROM agenda WHERE usrecibe = ? AND fechaevento = ? AND horainicial = ?',
        [$usuario, $fechaOriginal, $horaOriginal]
    );
    $cerrar = true;
}

if ($accion === 'guardar') {
    $fecha = agenda_fecha_valida($_POST['fecha'] ?? '');
    $horaInicial = agenda_hora_valida($_POST['horainicial'] ?? '');
    $horaFinal = agenda_hora_valida($_POST['horafinal'] ?? '');
    $tipo = (string) ($_POST['evento'] ?? '');
    $prioridad = (string) ($_POST['prioridad'] ?? '');
    $frecuencia = (string) ($_POST['frecuencia'] ?? '');
    $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
    $meses = max(0, min(99, (int) ($_POST['recordar_meses'] ?? 0)));
    $dias = max(0, min(31, (int) ($_POST['recordar_dias'] ?? 0)));

    if (! $fecha || ! $horaInicial || ! $horaFinal || ! isset($tipos[$tipo]) || ! isset($prioridades[$prioridad])
        || ! in_array($frecuencia, $frecuencias, true) || $descripcion === '') {
        $error = 'Todos los campos son obligatorios.';
    } elseif (agenda_minutos($horaFinal) < agenda_minutos($horaInicial)) {
        $error = 'La hora final no puede ser anterior a la hora de inicio.';
    } elseif (mb_strlen($descripcion) > 200) {
        $error = 'La descripción admite máximo 200 caracteres.';
    } else {
        $esElMismo = $modo === 'editar' && $fecha === $fechaOriginal && $horaInicial === $horaOriginal;
        if (! $esElMismo && $buscarEvento($fecha, $horaInicial)) {
            $error = 'Ya tienes un evento que empieza el '.$fecha.' a las '.agenda_hora_12($horaInicial).'.';
        }
    }

    if ($error === '') {
        $tiempoAlerta = $meses.':'.$dias;
        if ($modo === 'editar') {
            agenda_ejecuta(
                $linkbd,
                'UPDATE agenda SET fechaevento = ?, horainicial = ?, horafinal = ?, evento = ?, descripcion = ?, prioridad = ?, tiempoalerta = ?, frecuencia = ?
                 WHERE usrecibe = ? AND fechaevento = ? AND horainicial = ?',
                [$fecha, $horaInicial, $horaFinal, $tipo, $descripcion, $prioridad, $tiempoAlerta, $frecuencia, $usuario, $fechaOriginal, $horaOriginal]
            );
        } else {
            agenda_ejecuta(
                $linkbd,
                "INSERT INTO agenda (usremitente, usrecibe, fechaevento, horainicial, horafinal, evento, descripcion, prioridad, tiempoalerta, frecuencia, fechaverificacion, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', 'A')",
                [$usuario, $usuario, $fecha, $horaInicial, $horaFinal, $tipo, $descripcion, $prioridad, $tiempoAlerta, $frecuencia]
            );
        }
        $cerrar = true;
    }
}

if ($cerrar) {
    agenda_cerrar_y_recargar();
    exit;
}

$alerta = explode(':', (string) ($evento['tiempoalerta'] ?? '0:0'));
$valores = $accion === 'guardar' ? [
    'fecha' => $_POST['fecha'] ?? $fechaOriginal,
    'horainicial' => substr((string) ($_POST['horainicial'] ?? ''), 0, 5),
    'horafinal' => substr((string) ($_POST['horafinal'] ?? ''), 0, 5),
    'evento' => (string) ($_POST['evento'] ?? ''),
    'prioridad' => (string) ($_POST['prioridad'] ?? ''),
    'frecuencia' => (string) ($_POST['frecuencia'] ?? ''),
    'descripcion' => (string) ($_POST['descripcion'] ?? ''),
    'recordar_meses' => (int) ($_POST['recordar_meses'] ?? 0),
    'recordar_dias' => (int) ($_POST['recordar_dias'] ?? 0),
] : [
    'fecha' => $evento['fechaevento'] ?? $fechaOriginal,
    'horainicial' => substr((string) ($evento['horainicial'] ?? $horaOriginal), 0, 5),
    'horafinal' => substr((string) ($evento['horafinal'] ?? date('H:i:s', strtotime('2000-01-01 '.$horaOriginal.' +1 hour'))), 0, 5),
    'evento' => (string) ($evento['evento'] ?? ''),
    'prioridad' => (string) ($evento['prioridad'] ?? ''),
    'frecuencia' => (string) ($evento['frecuencia'] ?? ''),
    'descripcion' => (string) ($evento['descripcion'] ?? ''),
    'recordar_meses' => (int) ($alerta[0] ?? 0),
    'recordar_dias' => (int) ($alerta[1] ?? 0),
];

$titulos = ['nuevo' => 'Nuevo evento', 'ver' => 'Evento', 'editar' => 'Modificar evento'];
$opciones = function (array $lista, string $seleccionado): string {
    $html = '<option value="">Seleccione...</option>';
    foreach ($lista as $valor => $texto) {
        $etiqueta = is_array($texto) ? $texto['descripcion'] : $texto;
        $html .= '<option value="'.agenda_e($valor).'"'.((string) $valor === $seleccionado ? ' selected' : '').'>'
            .agenda_e($etiqueta).'</option>';
    }

    return $html;
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Agenda - <?php echo agenda_e($titulos[$modo]); ?></title>
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet">
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet">
    <link href="css/plan-agenda.css?<?php echo filemtime('css/plan-agenda.css'); ?>" rel="stylesheet">
    <link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script>
        function cerrarModal() {
            parent.despliegamodal2('hidden');
        }

        function borrarEvento() {
            Swal.fire({
                title: '¿Borrar este evento?',
                text: 'Esta acción no se puede deshacer.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, borrar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545',
            }).then(function (respuesta) {
                if (respuesta.isConfirmed) {
                    document.formevento.accion.value = 'borrar';
                    document.formevento.submit();
                }
            });
        }
    </script>
</head>

<body class="agenda-modal">
    <form name="formevento" method="post" action="plan-agendaevento.php">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="modo" value="<?php echo agenda_e($modo); ?>">
        <input type="hidden" name="fecha_original" value="<?php echo agenda_e($fechaOriginal); ?>">
        <input type="hidden" name="hora_original" value="<?php echo agenda_e($horaOriginal); ?>">

        <header class="agenda-modal-cabecera">
            <div>
                <h1><?php echo agenda_e($titulos[$modo]); ?></h1>
                <p><?php echo agenda_e(agenda_fecha_larga((string) $valores['fecha'])); ?> · <?php echo agenda_e($_SESSION['usuario'] ?? ''); ?></p>
            </div>
            <button type="button" class="agenda-modal-cerrar" onclick="cerrarModal()" title="Cerrar">&times;</button>
        </header>

        <?php if ($error !== '') { ?>
            <div class="agenda-modal-error"><?php echo agenda_e($error); ?></div>
        <?php } ?>

        <?php if ($modo === 'ver') {
            $prioridad = $prioridades[$valores['prioridad']] ?? ['descripcion' => $valores['prioridad'], 'color' => ''];
            ?>
            <dl class="agenda-detalle">
                <dt>Tipo de evento</dt>
                <dd><?php echo agenda_e($tipos[$valores['evento']]['descripcion'] ?? $valores['evento']); ?></dd>
                <dt>Horario</dt>
                <dd><?php echo agenda_e(agenda_hora_12($valores['horainicial']).' – '.agenda_hora_12($valores['horafinal'])); ?></dd>
                <dt>Prioridad</dt>
                <dd><span class="agenda-etiqueta"><span class="agenda-punto" style="background:<?php echo agenda_e($prioridad['color']); ?>"></span><?php echo agenda_e($prioridad['descripcion']); ?></span></dd>
                <dt>Recordar desde</dt>
                <dd><?php echo agenda_e($valores['recordar_meses'].' meses y '.$valores['recordar_dias'].' días antes'); ?></dd>
                <dt>Frecuencia</dt>
                <dd><?php echo agenda_e($valores['frecuencia'] !== '' ? 'Cada '.$valores['frecuencia'].' (horas:minutos)' : '—'); ?></dd>
                <dt>Estado</dt>
                <dd><?php echo agenda_e(($evento['estado'] ?? '') === 'A' ? 'Pendiente' : 'Cumplido'); ?></dd>
                <dt>Descripción</dt>
                <dd class="descripcion"><?php echo agenda_e($valores['descripcion']); ?></dd>
            </dl>
            <footer class="agenda-modal-pie">
                <button type="button" class="btn btn-danger izquierda" onclick="borrarEvento()">Borrar</button>
                <button type="button" class="btn btn-white" onclick="cerrarModal()">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="location.href='plan-agendaevento.php?modo=editar&fecha=<?php echo agenda_e(urlencode($fechaOriginal)); ?>&horaini=<?php echo agenda_e(urlencode($horaOriginal)); ?>'">Modificar</button>
            </footer>
        <?php } else { ?>
            <div class="agenda-modal-cuerpo">
                <div class="agenda-modal-fila">
                    <div class="form-control">
                        <label class="form-label" for="fecha">Fecha</label>
                        <input type="date" id="fecha" name="fecha" value="<?php echo agenda_e($valores['fecha']); ?>" required>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="horainicial">Hora inicio</label>
                        <input type="time" id="horainicial" name="horainicial" step="900" value="<?php echo agenda_e($valores['horainicial']); ?>" required
                            onchange="if (document.formevento.horafinal.value < this.value) { document.formevento.horafinal.value = this.value; }">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="horafinal">Hora final</label>
                        <input type="time" id="horafinal" name="horafinal" step="900" value="<?php echo agenda_e($valores['horafinal']); ?>" required>
                    </div>
                </div>
                <div class="agenda-modal-fila">
                    <div class="form-control">
                        <label class="form-label" for="evento">Tipo de evento</label>
                        <select id="evento" name="evento" required><?php echo $opciones($tipos, $valores['evento']); ?></select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="prioridad">Prioridad</label>
                        <select id="prioridad" name="prioridad" required><?php echo $opciones($prioridades, $valores['prioridad']); ?></select>
                    </div>
                </div>
                <div class="agenda-modal-fila">
                    <div class="form-control">
                        <label class="form-label">Recordar desde <span class="agenda-modal-ayuda">(antes del evento)</span></label>
                        <div class="d-flex" style="gap:6px">
                            <input type="number" name="recordar_meses" min="0" max="99" value="<?php echo agenda_e($valores['recordar_meses']); ?>" title="Meses">
                            <input type="number" name="recordar_dias" min="0" max="31" value="<?php echo agenda_e($valores['recordar_dias']); ?>" title="Días">
                        </div>
                        <span class="agenda-modal-ayuda">Meses · días</span>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="frecuencia">Frecuencia del aviso</label>
                        <select id="frecuencia" name="frecuencia" required><?php echo $opciones(array_combine($frecuencias, $frecuencias), $valores['frecuencia']); ?></select>
                        <span class="agenda-modal-ayuda">Horas : minutos</span>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label" for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" maxlength="200" required><?php echo agenda_e($valores['descripcion']); ?></textarea>
                </div>
            </div>
            <footer class="agenda-modal-pie">
                <?php if ($modo === 'editar') { ?>
                    <button type="button" class="btn btn-white izquierda" onclick="location.href='plan-agendaevento.php?modo=ver&fecha=<?php echo agenda_e(urlencode($fechaOriginal)); ?>&horaini=<?php echo agenda_e(urlencode($horaOriginal)); ?>'">Volver</button>
                <?php } ?>
                <button type="button" class="btn btn-white" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </footer>
        <?php } ?>
    </form>
</body>

</html>
