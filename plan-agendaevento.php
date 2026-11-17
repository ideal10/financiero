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
require_once 'Helpers/HelperAgenda.php';
session_start();
date_default_timezone_set('America/Bogota');

$linkbd = conectar_v7();
$usuario = (string) ($_SESSION['cedulausu'] ?? '');
$tipos = HelperAgenda::dominio($linkbd, 'TIPO_EVENTO_AG');
$prioridades = HelperAgenda::dominio($linkbd, 'PRIORIDAD_EVENTOS_AG');
$frecuencias = HelperAgenda::frecuencias();

$fechaOriginal = HelperAgenda::fechaValida($_POST['fecha_original'] ?? $_GET['fecha'] ?? '') ?? date('Y-m-d');
$horaOriginal = HelperAgenda::horaValida($_POST['hora_original'] ?? $_GET['horaini'] ?? '') ?? '08:00:00';

$buscarEvento = fn (string $fecha, string $hora): ?array => HelperAgenda::consulta(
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
    HelperAgenda::ejecutar(
        $linkbd,
        'DELETE FROM agenda WHERE usrecibe = ? AND fechaevento = ? AND horainicial = ?',
        [$usuario, $fechaOriginal, $horaOriginal]
    );
    $cerrar = true;
}

if ($accion === 'guardar') {
    $fecha = HelperAgenda::fechaValida($_POST['fecha'] ?? '');
    $horaInicial = HelperAgenda::horaValida($_POST['horainicial'] ?? '');
    $horaFinal = HelperAgenda::horaValida($_POST['horafinal'] ?? '');
    $tipo = (string) ($_POST['evento'] ?? '');
    $prioridad = (string) ($_POST['prioridad'] ?? '');
    $frecuencia = (string) ($_POST['frecuencia'] ?? '');
    $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
    $meses = max(0, min(99, (int) ($_POST['recordar_meses'] ?? 0)));
    $dias = max(0, min(31, (int) ($_POST['recordar_dias'] ?? 0)));

    if (! $fecha || ! $horaInicial || ! $horaFinal || ! isset($tipos[$tipo]) || ! isset($prioridades[$prioridad])
        || ! in_array($frecuencia, $frecuencias, true) || $descripcion === '') {
        $error = 'Todos los campos son obligatorios.';
    } elseif (HelperAgenda::minutos($horaFinal) < HelperAgenda::minutos($horaInicial)) {
        $error = 'La hora final no puede ser anterior a la hora de inicio.';
    } elseif (mb_strlen($descripcion) > 200) {
        $error = 'La descripción admite máximo 200 caracteres.';
    } else {
        $esElMismo = $modo === 'editar' && $fecha === $fechaOriginal && $horaInicial === $horaOriginal;
        if (! $esElMismo && $buscarEvento($fecha, $horaInicial)) {
            $error = 'Ya tienes un evento que empieza el '.$fecha.' a las '.HelperAgenda::hora12($horaInicial).'.';
        }
    }

    if ($error === '') {
        $tiempoAlerta = $meses.':'.$dias;
        if ($modo === 'editar') {
            HelperAgenda::ejecutar(
                $linkbd,
                'UPDATE agenda SET fechaevento = ?, horainicial = ?, horafinal = ?, evento = ?, descripcion = ?, prioridad = ?, tiempoalerta = ?, frecuencia = ?
                 WHERE usrecibe = ? AND fechaevento = ? AND horainicial = ?',
                [$fecha, $horaInicial, $horaFinal, $tipo, $descripcion, $prioridad, $tiempoAlerta, $frecuencia, $usuario, $fechaOriginal, $horaOriginal]
            );
        } else {
            HelperAgenda::ejecutar(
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
    HelperAgenda::cerrarYRecargar();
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
        $html .= '<option value="'.HelperAgenda::escapar($valor).'"'.((string) $valor === $seleccionado ? ' selected' : '').'>'
            .HelperAgenda::escapar($etiqueta).'</option>';
    }

    return $html;
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Agenda - <?php echo HelperAgenda::escapar($titulos[$modo]); ?></title>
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
        <input type="hidden" name="modo" value="<?php echo HelperAgenda::escapar($modo); ?>">
        <input type="hidden" name="fecha_original" value="<?php echo HelperAgenda::escapar($fechaOriginal); ?>">
        <input type="hidden" name="hora_original" value="<?php echo HelperAgenda::escapar($horaOriginal); ?>">

        <header class="agenda-modal-cabecera">
            <div>
                <h1><?php echo HelperAgenda::escapar($titulos[$modo]); ?></h1>
                <p><?php echo HelperAgenda::escapar(HelperAgenda::fechaLarga((string) $valores['fecha'])); ?> · <?php echo HelperAgenda::escapar($_SESSION['usuario'] ?? ''); ?></p>
            </div>
            <button type="button" class="agenda-modal-cerrar" onclick="cerrarModal()" title="Cerrar">&times;</button>
        </header>

        <?php if ($error !== '') { ?>
            <div class="agenda-modal-error"><?php echo HelperAgenda::escapar($error); ?></div>
        <?php } ?>

        <?php if ($modo === 'ver') {
            $prioridad = $prioridades[$valores['prioridad']] ?? ['descripcion' => $valores['prioridad'], 'color' => ''];
            ?>
            <dl class="agenda-detalle">
                <dt>Tipo de evento</dt>
                <dd><?php echo HelperAgenda::escapar($tipos[$valores['evento']]['descripcion'] ?? $valores['evento']); ?></dd>
                <dt>Horario</dt>
                <dd><?php echo HelperAgenda::escapar(HelperAgenda::hora12($valores['horainicial']).' – '.HelperAgenda::hora12($valores['horafinal'])); ?></dd>
                <dt>Prioridad</dt>
                <dd><span class="agenda-etiqueta"><span class="agenda-punto" style="background:<?php echo HelperAgenda::escapar($prioridad['color']); ?>"></span><?php echo HelperAgenda::escapar($prioridad['descripcion']); ?></span></dd>
                <dt>Recordar desde</dt>
                <dd><?php echo HelperAgenda::escapar($valores['recordar_meses'].' meses y '.$valores['recordar_dias'].' días antes'); ?></dd>
                <dt>Frecuencia</dt>
                <dd><?php echo HelperAgenda::escapar($valores['frecuencia'] !== '' ? 'Cada '.$valores['frecuencia'].' (horas:minutos)' : '—'); ?></dd>
                <dt>Estado</dt>
                <dd><?php echo HelperAgenda::escapar(($evento['estado'] ?? '') === 'A' ? 'Pendiente' : 'Cumplido'); ?></dd>
                <dt>Descripción</dt>
                <dd class="descripcion"><?php echo HelperAgenda::escapar($valores['descripcion']); ?></dd>
            </dl>
            <footer class="agenda-modal-pie">
                <button type="button" class="btn btn-danger izquierda" onclick="borrarEvento()">Borrar</button>
                <button type="button" class="btn btn-white" onclick="cerrarModal()">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="location.href='plan-agendaevento.php?modo=editar&fecha=<?php echo HelperAgenda::escapar(urlencode($fechaOriginal)); ?>&horaini=<?php echo HelperAgenda::escapar(urlencode($horaOriginal)); ?>'">Modificar</button>
            </footer>
        <?php } else { ?>
            <div class="agenda-modal-cuerpo">
                <div class="agenda-modal-fila">
                    <div class="form-control">
                        <label class="form-label" for="fecha">Fecha</label>
                        <input type="date" id="fecha" name="fecha" value="<?php echo HelperAgenda::escapar($valores['fecha']); ?>" required>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="horainicial">Hora inicio</label>
                        <input type="time" id="horainicial" name="horainicial" step="900" value="<?php echo HelperAgenda::escapar($valores['horainicial']); ?>" required
                            onchange="if (document.formevento.horafinal.value < this.value) { document.formevento.horafinal.value = this.value; }">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="horafinal">Hora final</label>
                        <input type="time" id="horafinal" name="horafinal" step="900" value="<?php echo HelperAgenda::escapar($valores['horafinal']); ?>" required>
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
                            <input type="number" name="recordar_meses" min="0" max="99" value="<?php echo HelperAgenda::escapar($valores['recordar_meses']); ?>" title="Meses">
                            <input type="number" name="recordar_dias" min="0" max="31" value="<?php echo HelperAgenda::escapar($valores['recordar_dias']); ?>" title="Días">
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
                    <textarea id="descripcion" name="descripcion" maxlength="200" required><?php echo HelperAgenda::escapar($valores['descripcion']); ?></textarea>
                </div>
            </div>
            <footer class="agenda-modal-pie">
                <?php if ($modo === 'editar') { ?>
                    <button type="button" class="btn btn-white izquierda" onclick="location.href='plan-agendaevento.php?modo=ver&fecha=<?php echo HelperAgenda::escapar(urlencode($fechaOriginal)); ?>&horaini=<?php echo HelperAgenda::escapar(urlencode($horaOriginal)); ?>'">Volver</button>
                <?php } ?>
                <button type="button" class="btn btn-white" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </footer>
        <?php } ?>
    </form>
</body>

</html>
