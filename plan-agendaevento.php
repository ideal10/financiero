<?php
/**
 * Agenda event modal: create, view, edit and delete one event of the
 * logged-in user. Opened in an iframe by plan-agenda.php and the agenda
 * search pages. The logic lives in Modules\Planeacion\Agenda; this page only
 * renders it.
 *
 * GET: fecha (Y-m-d), horaini (H:i[:s]), modo (nuevo|ver|editar).
 */

use App\Database;
use App\Html;
use Modules\Planeacion\Agenda\AgendaCatalog;
use Modules\Planeacion\Agenda\AgendaFormat;
use Modules\Planeacion\Agenda\AgendaTime;
use Modules\Planeacion\Agenda\ValorDominio;
use Modules\Planeacion\Agenda\EventoInput;
use Modules\Planeacion\Agenda\EventoRepository;
use Modules\Planeacion\Agenda\InvalidAgendaInput;
use Modules\Planeacion\Agenda\ModalResponse;

header('Cache-control: no-cache, no-store, must-revalidate');
header('Content-Type: text/html;charset=utf8');
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('America/Bogota');

$connection = Database::connection();
$events = new EventoRepository($connection);
$catalog = new AgendaCatalog($connection);
$user = (string) ($_SESSION['cedulausu'] ?? '');
$eventTypes = $catalog->eventTypes();
$priorities = $catalog->priorities();
$frequencies = AgendaTime::reminderFrequencies();

$originalDate = AgendaTime::date($_POST['original_date'] ?? $_GET['fecha'] ?? '') ?? date('Y-m-d');
$originalStart = AgendaTime::time($_POST['original_start'] ?? $_GET['horaini'] ?? '') ?? '08:00:00';
$event = $events->find($user, $originalDate, $originalStart);

$mode = $_POST['mode'] ?? $_GET['modo'] ?? ($event ? 'ver' : 'nuevo');
if (! in_array($mode, ['nuevo', 'ver', 'editar'], true) || ($mode !== 'nuevo' && ! $event)) {
    $mode = 'nuevo';
}

$error = '';
$operation = $_POST['operation'] ?? '';

if ($operation === 'delete' && $event) {
    $events->delete($user, $originalDate, $originalStart);
    echo ModalResponse::closeAndReloadOpener();
    exit;
}

if ($operation === 'save') {
    try {
        $submitted = EventoInput::parse($_POST, $eventTypes, $priorities);
        $isSameEvent = $mode === 'editar' && $submitted->date === $originalDate && $submitted->startTime === $originalStart;
        if (! $isSameEvent && $events->find($user, $submitted->date, $submitted->startTime)) {
            throw new InvalidAgendaInput('Ya tienes un evento que empieza el '.$submitted->date.' a las '.AgendaFormat::twelveHour($submitted->startTime).'.');
        }

        if ($mode === 'editar') {
            $events->update($user, $originalDate, $originalStart, $submitted);
        } else {
            $events->create($user, $submitted);
        }

        echo ModalResponse::closeAndReloadOpener();
        exit;
    } catch (InvalidAgendaInput $e) {
        $error = $e->getMessage();
    }
}

/** @var array{date: string, start_time: string, end_time: string, type: string, priority: string, frequency: string, description: string, alert_months: int, alert_days: int} $form */
$form = $operation === 'save' ? [
    'date' => (string) ($_POST['date'] ?? $originalDate),
    'start_time' => substr((string) ($_POST['start_time'] ?? ''), 0, 5),
    'end_time' => substr((string) ($_POST['end_time'] ?? ''), 0, 5),
    'type' => (string) ($_POST['type'] ?? ''),
    'priority' => (string) ($_POST['priority'] ?? ''),
    'frequency' => (string) ($_POST['frequency'] ?? ''),
    'description' => (string) ($_POST['description'] ?? ''),
    'alert_months' => (int) ($_POST['alert_months'] ?? 0),
    'alert_days' => (int) ($_POST['alert_days'] ?? 0),
] : [
    'date' => $event->date ?? $originalDate,
    'start_time' => substr($event->startTime ?? $originalStart, 0, 5),
    'end_time' => substr($event->endTime ?? AgendaTime::oneHourAfter($originalStart), 0, 5),
    'type' => $event->typeCode ?? '',
    'priority' => $event->priorityCode ?? '',
    'frequency' => $event->reminderFrequency ?? '',
    'description' => $event->description ?? '',
    'alert_months' => $event->alertMonthsBefore ?? 0,
    'alert_days' => $event->alertDaysBefore ?? 0,
];

$titles = ['nuevo' => 'Nuevo evento', 'ver' => 'Evento', 'editar' => 'Modificar evento'];
$selfUrl = fn (string $targetMode): string => 'plan-agendaevento.php?'.http_build_query(['modo' => $targetMode, 'fecha' => $originalDate, 'horaini' => $originalStart]);

/**
 * @param  array<string, ValorDominio|string>  $choices
 */
$options = function (array $choices, string $selected): string {
    $html = '<option value="">Seleccione...</option>';
    foreach ($choices as $value => $choice) {
        $label = $choice instanceof ValorDominio ? $choice->label : $choice;
        $html .= '<option value="'.Html::escape($value).'"'.((string) $value === $selected ? ' selected' : '').'>'.Html::escape($label).'</option>';
    }

    return $html;
};
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Agenda - <?php echo Html::escape($titles[$mode]); ?></title>
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet">
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet">
    <link href="css/plan-agenda.css?<?php echo filemtime('css/plan-agenda.css'); ?>" rel="stylesheet">
    <link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script>
        function closeModal() {
            parent.despliegamodal2('hidden');
        }

        function confirmDeleteEvent() {
            Swal.fire({
                title: '¿Borrar este evento?',
                text: 'Esta acción no se puede deshacer.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, borrar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545',
            }).then(function (result) {
                if (result.isConfirmed) {
                    document.eventForm.operation.value = 'delete';
                    document.eventForm.submit();
                }
            });
        }
    </script>
</head>

<body class="agenda-modal">
    <form name="eventForm" method="post" action="plan-agendaevento.php">
        <input type="hidden" name="operation" value="save">
        <input type="hidden" name="mode" value="<?php echo Html::escape($mode); ?>">
        <input type="hidden" name="original_date" value="<?php echo Html::escape($originalDate); ?>">
        <input type="hidden" name="original_start" value="<?php echo Html::escape($originalStart); ?>">

        <header class="agenda-modal-header">
            <div>
                <h1><?php echo Html::escape($titles[$mode]); ?></h1>
                <p><?php echo Html::escape(AgendaTime::date($form['date']) !== null ? AgendaFormat::longDate($form['date']) : ''); ?> · <?php echo Html::escape($_SESSION['usuario'] ?? ''); ?></p>
            </div>
            <button type="button" class="agenda-modal-close" onclick="closeModal()" title="Cerrar">&times;</button>
        </header>

        <?php if ($error !== '') { ?>
            <div class="agenda-modal-error"><?php echo Html::escape($error); ?></div>
        <?php } ?>

        <?php if ($mode === 'ver') {
            $priority = $priorities[$form['priority']] ?? new ValorDominio($form['priority']);
            ?>
            <dl class="agenda-details">
                <dt>Tipo de evento</dt>
                <dd><?php echo Html::escape($eventTypes[$form['type']]->label ?? $form['type']); ?></dd>
                <dt>Horario</dt>
                <dd><?php echo Html::escape(AgendaFormat::twelveHour($form['start_time']).' – '.AgendaFormat::twelveHour($form['end_time'])); ?></dd>
                <dt>Prioridad</dt>
                <dd><span class="agenda-badge"><span class="agenda-dot" style="background:<?php echo Html::escape($priority->color); ?>"></span><?php echo Html::escape($priority->label); ?></span></dd>
                <dt>Recordar desde</dt>
                <dd><?php echo Html::escape($form['alert_months'].' meses y '.$form['alert_days'].' días antes'); ?></dd>
                <dt>Frecuencia</dt>
                <dd><?php echo Html::escape($form['frequency'] !== '' ? 'Cada '.$form['frequency'].' (horas:minutos)' : '—'); ?></dd>
                <dt>Estado</dt>
                <dd><?php echo Html::escape($event?->isPending ? 'Pendiente' : 'Cumplido'); ?></dd>
                <dt>Descripción</dt>
                <dd class="description"><?php echo Html::escape($form['description']); ?></dd>
            </dl>
            <footer class="agenda-modal-footer">
                <button type="button" class="btn btn-danger start" onclick="confirmDeleteEvent()">Borrar</button>
                <button type="button" class="btn btn-white" onclick="closeModal()">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="location.href='<?php echo Html::escape($selfUrl('editar')); ?>'">Modificar</button>
            </footer>
        <?php } else { ?>
            <div class="agenda-modal-body">
                <div class="agenda-modal-row">
                    <div class="form-control">
                        <label class="form-label" for="date">Fecha</label>
                        <input type="date" id="date" name="date" value="<?php echo Html::escape($form['date']); ?>" required>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="start_time">Hora inicio</label>
                        <input type="time" id="start_time" name="start_time" step="900" value="<?php echo Html::escape($form['start_time']); ?>" required
                            onchange="if (document.eventForm.end_time.value < this.value) { document.eventForm.end_time.value = this.value; }">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="end_time">Hora final</label>
                        <input type="time" id="end_time" name="end_time" step="900" value="<?php echo Html::escape($form['end_time']); ?>" required>
                    </div>
                </div>
                <div class="agenda-modal-row">
                    <div class="form-control">
                        <label class="form-label" for="type">Tipo de evento</label>
                        <select id="type" name="type" required><?php echo $options($eventTypes, $form['type']); ?></select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="priority">Prioridad</label>
                        <select id="priority" name="priority" required><?php echo $options($priorities, $form['priority']); ?></select>
                    </div>
                </div>
                <div class="agenda-modal-row">
                    <div class="form-control">
                        <label class="form-label">Recordar desde <span class="agenda-modal-help">(antes del evento)</span></label>
                        <div class="d-flex" style="gap:6px">
                            <input type="number" name="alert_months" min="0" max="<?php echo EventoInput::MAX_ALERT_MONTHS; ?>" value="<?php echo Html::escape($form['alert_months']); ?>" title="Meses">
                            <input type="number" name="alert_days" min="0" max="<?php echo EventoInput::MAX_ALERT_DAYS; ?>" value="<?php echo Html::escape($form['alert_days']); ?>" title="Días">
                        </div>
                        <span class="agenda-modal-help">Meses · días</span>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="frequency">Frecuencia del aviso</label>
                        <select id="frequency" name="frequency" required><?php echo $options(array_combine($frequencies, $frequencies), $form['frequency']); ?></select>
                        <span class="agenda-modal-help">Horas : minutos</span>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label" for="description">Descripción</label>
                    <textarea id="description" name="description" maxlength="<?php echo EventoInput::MAX_DESCRIPTION_LENGTH; ?>" required><?php echo Html::escape($form['description']); ?></textarea>
                </div>
            </div>
            <footer class="agenda-modal-footer">
                <?php if ($mode === 'editar') { ?>
                    <button type="button" class="btn btn-white start" onclick="location.href='<?php echo Html::escape($selfUrl('ver')); ?>'">Volver</button>
                <?php } ?>
                <button type="button" class="btn btn-white" onclick="closeModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </footer>
        <?php } ?>
    </form>
</body>

</html>
