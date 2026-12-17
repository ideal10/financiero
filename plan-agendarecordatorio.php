<?php
/**
 * Agenda reminder modal (`alertasdiarias`): create, view and edit one
 * reminder of the logged-in user. Opened in an iframe by plan-agenda.php and
 * the reminder search pages. The logic lives in Modules\Planeacion\Agenda; this
 * page only renders it.
 *
 * GET: fecha (Y-m-d, for a new reminder), id (codigo), modo (nuevo|ver|editar).
 */

use App\Database;
use App\Html;
use Modules\Planeacion\Agenda\AgendaFormat;
use Modules\Planeacion\Agenda\AgendaTime;
use Modules\Planeacion\Agenda\InvalidAgendaInput;
use Modules\Planeacion\Agenda\ModalResponse;
use Modules\Planeacion\Agenda\Recordatorio;
use Modules\Planeacion\Agenda\RecordatorioInput;
use Modules\Planeacion\Agenda\RecordatorioRepository;

header('Cache-control: no-cache, no-store, must-revalidate');
header('Content-Type: text/html;charset=utf8');
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('America/Bogota');

$reminders = new RecordatorioRepository(Database::connection());
$user = (string) ($_SESSION['cedulausu'] ?? '');
$frequencies = AgendaTime::reminderFrequencies();
$today = date('Y-m-d');

$id = (string) ($_POST['id'] ?? $_GET['id'] ?? '');
$reminder = $id !== '' ? $reminders->find($user, $id) : null;

$mode = $_POST['mode'] ?? $_GET['modo'] ?? ($reminder ? 'ver' : 'nuevo');
if (! in_array($mode, ['nuevo', 'ver', 'editar'], true) || ($mode !== 'nuevo' && ! $reminder)) {
    $mode = 'nuevo';
}

$error = '';
$isSaving = ($_POST['operation'] ?? '') === 'save';
if ($isSaving) {
    try {
        $submitted = RecordatorioInput::parse($_POST);
        if ($mode === 'editar') {
            $reminders->update($user, $id, $submitted);
        } else {
            $reminders->create($user, $submitted);
        }

        echo ModalResponse::closeAndReloadOpener();
        exit;
    } catch (InvalidAgendaInput $e) {
        $error = $e->getMessage();
    }
}

$initialDate = AgendaTime::date($_GET['fecha'] ?? '') ?? $today;
/** @var array{event_date: string, remind_from_date: string, remind_from_hour: int, frequency: string, description: string} $form */
$form = $isSaving ? [
    'event_date' => (string) ($_POST['event_date'] ?? ''),
    'remind_from_date' => (string) ($_POST['remind_from_date'] ?? ''),
    'remind_from_hour' => (int) ($_POST['remind_from_hour'] ?? Recordatorio::FIRST_HOUR),
    'frequency' => (string) ($_POST['frequency'] ?? ''),
    'description' => (string) ($_POST['description'] ?? ''),
] : [
    'event_date' => $reminder->eventDate ?? $initialDate,
    'remind_from_date' => ($reminder?->remindFromDate ?: null) ?? min($today, $initialDate),
    'remind_from_hour' => $reminder->remindFromHour ?? Recordatorio::FIRST_HOUR,
    'frequency' => $reminder->frequency ?? '',
    'description' => $reminder->description ?? '',
];

$titles = ['nuevo' => 'Nuevo recordatorio', 'ver' => 'Recordatorio', 'editar' => 'Modificar recordatorio'];
$selfUrl = fn (string $targetMode): string => 'plan-agendarecordatorio.php?'.http_build_query(['modo' => $targetMode, 'id' => $id]);
$hourLabel = fn (int $hour): string => AgendaFormat::twelveHour(sprintf('%02d:00', $hour));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Agenda - <?php echo Html::escape($titles[$mode]); ?></title>
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet">
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet">
    <link href="css/plan-agenda.css?<?php echo filemtime('css/plan-agenda.css'); ?>" rel="stylesheet">
    <script>
        function closeModal() {
            parent.despliegamodal2('hidden');
        }
    </script>
</head>

<body class="agenda-modal">
    <form name="reminderForm" method="post" action="plan-agendarecordatorio.php">
        <input type="hidden" name="operation" value="save">
        <input type="hidden" name="mode" value="<?php echo Html::escape($mode); ?>">
        <input type="hidden" name="id" value="<?php echo Html::escape($id); ?>">

        <header class="agenda-modal-header">
            <div>
                <h1><?php echo Html::escape($titles[$mode]); ?></h1>
                <p>Aviso diario · <?php echo Html::escape($_SESSION['usuario'] ?? ''); ?></p>
            </div>
            <button type="button" class="agenda-modal-close" onclick="closeModal()" title="Cerrar">&times;</button>
        </header>

        <?php if ($error !== '') { ?>
            <div class="agenda-modal-error"><?php echo Html::escape($error); ?></div>
        <?php } ?>

        <?php if ($mode === 'ver') { ?>
            <dl class="agenda-details">
                <dt>Fecha del evento</dt>
                <dd><?php echo Html::escape(AgendaFormat::longDate($form['event_date'])); ?></dd>
                <dt>Recordar desde</dt>
                <dd><?php echo Html::escape(AgendaFormat::longDate($form['remind_from_date']).', '.$hourLabel($form['remind_from_hour'])); ?></dd>
                <dt>Frecuencia</dt>
                <dd><?php echo Html::escape('Cada '.$form['frequency'].' (horas:minutos)'); ?></dd>
                <dt>Estado</dt>
                <dd><?php echo Html::escape($reminder?->isActive ? 'Activo' : 'Cumplido'); ?></dd>
                <dt>Descripción</dt>
                <dd class="description"><?php echo Html::escape($form['description']); ?></dd>
            </dl>
            <footer class="agenda-modal-footer">
                <button type="button" class="btn btn-white" onclick="closeModal()">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="location.href='<?php echo Html::escape($selfUrl('editar')); ?>'">Modificar</button>
            </footer>
        <?php } else { ?>
            <div class="agenda-modal-body">
                <div class="agenda-modal-row">
                    <div class="form-control">
                        <label class="form-label" for="event_date">Fecha del evento</label>
                        <input type="date" id="event_date" name="event_date" value="<?php echo Html::escape($form['event_date']); ?>" required
                            onchange="document.reminderForm.remind_from_date.max = this.value">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="remind_from_date">Recordar desde</label>
                        <input type="date" id="remind_from_date" name="remind_from_date" value="<?php echo Html::escape($form['remind_from_date']); ?>" max="<?php echo Html::escape($form['event_date']); ?>" required>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="remind_from_hour">A partir de las</label>
                        <select id="remind_from_hour" name="remind_from_hour">
                            <?php for ($hour = Recordatorio::FIRST_HOUR; $hour <= Recordatorio::LAST_HOUR; $hour++) { ?>
                                <option value="<?php echo $hour; ?>" <?php echo $hour === $form['remind_from_hour'] ? 'selected' : ''; ?>><?php echo Html::escape($hourLabel($hour)); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="frequency">Frecuencia</label>
                        <select id="frequency" name="frequency" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($frequencies as $frequency) { ?>
                                <option value="<?php echo Html::escape($frequency); ?>" <?php echo $frequency === $form['frequency'] ? 'selected' : ''; ?>><?php echo Html::escape($frequency); ?></option>
                            <?php } ?>
                        </select>
                        <span class="agenda-modal-help">Horas : minutos</span>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label" for="description">Descripción</label>
                    <textarea id="description" name="description" maxlength="<?php echo RecordatorioInput::MAX_DESCRIPTION_LENGTH; ?>" required><?php echo Html::escape($form['description']); ?></textarea>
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
