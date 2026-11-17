<?php
/**
 * Agenda reminder modal (`alertasdiarias`): create, view and edit one
 * reminder of the logged-in user. Opened in an iframe by plan-agenda.php and
 * the reminder search pages.
 *
 * GET: fecha (Y-m-d, for a new reminder), id (codigo), modo (nuevo|ver|editar).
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
$frecuencias = HelperAgenda::frecuencias();
$hoy = date('Y-m-d');

$id = (string) ($_POST['id'] ?? $_GET['id'] ?? '');
$recordatorio = $id !== '' ? (HelperAgenda::consulta(
    $linkbd,
    'SELECT * FROM alertasdiarias WHERE codigo = ? AND usuario = ? LIMIT 1',
    [$id, $usuario]
)[0] ?? null) : null;

$modo = $_POST['modo'] ?? $_GET['modo'] ?? ($recordatorio ? 'ver' : 'nuevo');
if (! in_array($modo, ['nuevo', 'ver', 'editar'], true) || ($modo !== 'nuevo' && ! $recordatorio)) {
    $modo = 'nuevo';
}

$error = '';
if (($_POST['accion'] ?? '') === 'guardar') {
    $fechaEvento = HelperAgenda::fechaValida($_POST['fechaevento'] ?? '');
    $fechaDesde = HelperAgenda::fechaValida($_POST['fechadesde'] ?? '');
    $horaDesde = (int) ($_POST['horadesde'] ?? 0);
    $frecuencia = (string) ($_POST['frecuencia'] ?? '');
    $descripcion = trim((string) ($_POST['descripcion'] ?? ''));

    if (! $fechaEvento || ! $fechaDesde || $horaDesde < 8 || $horaDesde > 17
        || ! in_array($frecuencia, $frecuencias, true) || $descripcion === '') {
        $error = 'Todos los campos son obligatorios.';
    } elseif ($fechaDesde > $fechaEvento) {
        $error = 'La fecha desde la que se recuerda no puede ser posterior a la fecha del evento.';
    } elseif (mb_strlen($descripcion) > 200) {
        $error = 'La descripción admite máximo 200 caracteres.';
    } else {
        $inicio = sprintf('%s %02d:00:00', $fechaDesde, $horaDesde);
        if ($modo === 'editar') {
            HelperAgenda::ejecutar(
                $linkbd,
                'UPDATE alertasdiarias SET fechaevento = ?, fechainicio = ?, frecuencia = ?, descripcion = ? WHERE codigo = ? AND usuario = ?',
                [$fechaEvento, $inicio, $frecuencia, $descripcion, $id, $usuario]
            );
        } else {
            $codigo = (int) (HelperAgenda::consulta($linkbd, 'SELECT MAX(codigo) AS codigo FROM alertasdiarias')[0]['codigo'] ?? 0) + 1;
            HelperAgenda::ejecutar(
                $linkbd,
                "INSERT INTO alertasdiarias (codigo, usuario, fechaevento, fechainicio, frecuencia, descripcion, fechaverificacion, estado)
                 VALUES (?, ?, ?, ?, ?, ?, '', 'A')",
                [$codigo, $usuario, $fechaEvento, $inicio, $frecuencia, $descripcion]
            );
        }
        HelperAgenda::cerrarYRecargar();
        exit;
    }
}

$desde = explode(' ', (string) ($recordatorio['fechainicio'] ?? ''));
$fechaInicial = HelperAgenda::fechaValida($_GET['fecha'] ?? '') ?? $hoy;
$valores = ($_POST['accion'] ?? '') === 'guardar' ? [
    'fechaevento' => (string) ($_POST['fechaevento'] ?? ''),
    'fechadesde' => (string) ($_POST['fechadesde'] ?? ''),
    'horadesde' => (int) ($_POST['horadesde'] ?? 8),
    'frecuencia' => (string) ($_POST['frecuencia'] ?? ''),
    'descripcion' => (string) ($_POST['descripcion'] ?? ''),
] : [
    'fechaevento' => (string) ($recordatorio['fechaevento'] ?? $fechaInicial),
    'fechadesde' => $desde[0] !== '' ? $desde[0] : min($hoy, $fechaInicial),
    'horadesde' => isset($desde[1]) ? (int) $desde[1] : 8,
    'frecuencia' => (string) ($recordatorio['frecuencia'] ?? ''),
    'descripcion' => (string) ($recordatorio['descripcion'] ?? ''),
];

$titulos = ['nuevo' => 'Nuevo recordatorio', 'ver' => 'Recordatorio', 'editar' => 'Modificar recordatorio'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Agenda - <?php echo HelperAgenda::escapar($titulos[$modo]); ?></title>
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet">
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet">
    <link href="css/plan-agenda.css?<?php echo filemtime('css/plan-agenda.css'); ?>" rel="stylesheet">
    <script>
        function cerrarModal() {
            parent.despliegamodal2('hidden');
        }
    </script>
</head>

<body class="agenda-modal">
    <form name="formrecordatorio" method="post" action="plan-agendarecordatorio.php">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="modo" value="<?php echo HelperAgenda::escapar($modo); ?>">
        <input type="hidden" name="id" value="<?php echo HelperAgenda::escapar($id); ?>">

        <header class="agenda-modal-cabecera">
            <div>
                <h1><?php echo HelperAgenda::escapar($titulos[$modo]); ?></h1>
                <p>Aviso diario · <?php echo HelperAgenda::escapar($_SESSION['usuario'] ?? ''); ?></p>
            </div>
            <button type="button" class="agenda-modal-cerrar" onclick="cerrarModal()" title="Cerrar">&times;</button>
        </header>

        <?php if ($error !== '') { ?>
            <div class="agenda-modal-error"><?php echo HelperAgenda::escapar($error); ?></div>
        <?php } ?>

        <?php if ($modo === 'ver') { ?>
            <dl class="agenda-detalle">
                <dt>Fecha del evento</dt>
                <dd><?php echo HelperAgenda::escapar(HelperAgenda::fechaLarga($valores['fechaevento'])); ?></dd>
                <dt>Recordar desde</dt>
                <dd><?php echo HelperAgenda::escapar(HelperAgenda::fechaLarga($valores['fechadesde']).', '.HelperAgenda::hora12(sprintf('%02d:00', $valores['horadesde']))); ?></dd>
                <dt>Frecuencia</dt>
                <dd><?php echo HelperAgenda::escapar('Cada '.$valores['frecuencia'].' (horas:minutos)'); ?></dd>
                <dt>Estado</dt>
                <dd><?php echo HelperAgenda::escapar(($recordatorio['estado'] ?? '') === 'A' ? 'Activo' : 'Cumplido'); ?></dd>
                <dt>Descripción</dt>
                <dd class="descripcion"><?php echo HelperAgenda::escapar($valores['descripcion']); ?></dd>
            </dl>
            <footer class="agenda-modal-pie">
                <button type="button" class="btn btn-white" onclick="cerrarModal()">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="location.href='plan-agendarecordatorio.php?modo=editar&id=<?php echo HelperAgenda::escapar(urlencode($id)); ?>'">Modificar</button>
            </footer>
        <?php } else { ?>
            <div class="agenda-modal-cuerpo">
                <div class="agenda-modal-fila">
                    <div class="form-control">
                        <label class="form-label" for="fechaevento">Fecha del evento</label>
                        <input type="date" id="fechaevento" name="fechaevento" value="<?php echo HelperAgenda::escapar($valores['fechaevento']); ?>" required
                            onchange="document.formrecordatorio.fechadesde.max = this.value">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="fechadesde">Recordar desde</label>
                        <input type="date" id="fechadesde" name="fechadesde" value="<?php echo HelperAgenda::escapar($valores['fechadesde']); ?>" max="<?php echo HelperAgenda::escapar($valores['fechaevento']); ?>" required>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="horadesde">A partir de las</label>
                        <select id="horadesde" name="horadesde">
                            <?php for ($hora = 8; $hora <= 17; $hora++) { ?>
                                <option value="<?php echo $hora; ?>" <?php echo $hora === $valores['horadesde'] ? 'selected' : ''; ?>><?php echo HelperAgenda::escapar(HelperAgenda::hora12(sprintf('%02d:00', $hora))); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="frecuencia">Frecuencia</label>
                        <select id="frecuencia" name="frecuencia" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($frecuencias as $frecuencia) { ?>
                                <option value="<?php echo HelperAgenda::escapar($frecuencia); ?>" <?php echo $frecuencia === $valores['frecuencia'] ? 'selected' : ''; ?>><?php echo HelperAgenda::escapar($frecuencia); ?></option>
                            <?php } ?>
                        </select>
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
                    <button type="button" class="btn btn-white izquierda" onclick="location.href='plan-agendarecordatorio.php?modo=ver&id=<?php echo HelperAgenda::escapar(urlencode($id)); ?>'">Volver</button>
                <?php } ?>
                <button type="button" class="btn btn-white" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </footer>
        <?php } ?>
    </form>
</body>

</html>
