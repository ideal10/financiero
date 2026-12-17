<?php
/**
 * Agenda of the logged-in user: month navigator, day view with the events
 * of `agenda` and the reminders of `alertasdiarias` that are active that day.
 * Events and reminders are created and edited in plan-agendaevento.php and
 * plan-agendarecordatorio.php, opened in a modal. The logic lives in
 * Modules\Planeacion\Agenda; this page only renders it.
 */

use App\Database;
use App\Html;
use Modules\Planeacion\Agenda\AgendaCatalog;
use Modules\Planeacion\Agenda\AgendaFormat;
use Modules\Planeacion\Agenda\AgendaTime;
use Modules\Planeacion\Agenda\DiaLayout;
use Modules\Planeacion\Agenda\ValorDominio;
use Modules\Planeacion\Agenda\EventoRepository;
use Modules\Planeacion\Agenda\MesGrid;
use Modules\Planeacion\Agenda\RecordatorioRepository;

header('Cache-control: no-cache, no-store, must-revalidate');
header('Content-Type: text/html;charset=utf8');
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION['nivel'] ?? '');
date_default_timezone_set('America/Bogota');

$connection = Database::connection();
$events = new EventoRepository($connection);
$catalog = new AgendaCatalog($connection);
$user = (string) ($_SESSION['cedulausu'] ?? '');
$today = date('Y-m-d');
$date = AgendaTime::date($_POST['fecha'] ?? null)
    ?? AgendaTime::date($_GET['fecha'] ?? null)
    ?? AgendaTime::date($_GET['fechamen'] ?? null)
    ?? $today;

$eventTypes = $catalog->eventTypes();
$priorities = $catalog->priorities();
$counts = $events->counts($user, $today);
$dayEvents = $events->on($user, $date);
$reminders = (new RecordatorioRepository($connection))->activeOn($user, $date);
$month = MesGrid::for($date);
$datesWithEvents = $events->datesWithEvents($user, $month->start->format('Y-m-d'), $month->end->format('Y-m-d'));
$layout = DiaLayout::for($dayEvents);
$selected = new DateTimeImmutable($date);
$now = (int) date('G') * 60 + (int) date('i');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Herramientas MIPG</title>
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet">
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet">
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet">
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/plan-agenda.css?<?php echo filemtime('css/plan-agenda.css'); ?>" rel="stylesheet">
    <script src="css/programas.js?<?php echo filemtime('css/programas.js'); ?>"></script>
    <script>
        var agendaDate = <?php echo json_encode($date); ?>;

        function despliegamodal2(visibility) {
            document.getElementById('bgventanamodal2').style.visibility = visibility;
            if (visibility === 'hidden') {
                document.getElementById('modal-container').innerHTML = '';
            }
        }

        function openModal(url) {
            document.getElementById('modal-container').innerHTML = '<div id="bgventanamodal2"><div id="ventanamodal2"><iframe src="' + url + '" name="buster" frameborder="0" id="ventana2" style="width:900px; height:500px;"></iframe></div></div>';
            despliegamodal2('visible');
        }

        function newEvent(hora) {
            openModal('plan-agendaevento.php?modo=nuevo&fecha=' + agendaDate + '&horaini=' + hora);
        }

        function showEvent(hora) {
            openModal('plan-agendaevento.php?modo=ver&fecha=' + agendaDate + '&horaini=' + hora);
        }

        function newReminder() {
            openModal('plan-agendarecordatorio.php?modo=nuevo&fecha=' + agendaDate);
        }

        function showReminder(id) {
            openModal('plan-agendarecordatorio.php?modo=ver&id=' + id);
        }

        window.addEventListener('load', function () {
            var dayBody = document.getElementById('agenda-day-body');
            var slot = document.querySelector('.agenda-slot');
            dayBody.scrollTop = Math.max(0, <?php echo json_encode($layout->slotOffset($layout->firstEventStart()) - 2); ?> * slot.offsetHeight);
        });
    </script>
</head>

<body class="agenda-page">
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>
    <span id="modal-container"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" onclick="newEvent('08:00')" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
        <button type="button" onclick="mypop=window.open('<?php echo Html::escape($url2.'?fecha='.$date); ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
            </svg>
        </button>
    </div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>

    <form name="form2" method="post" action="plan-agenda.php">
        <input type="hidden" name="fecha" value="<?php echo Html::escape($date); ?>">
    </form>

    <div class="agenda">
        <aside class="agenda-sidebar">
            <section class="agenda-panel">
                <div class="agenda-month-header">
                    <a href="plan-agenda.php?fecha=<?php echo $month->sameDayIn(-1); ?>" title="Mes anterior">&#8249;</a>
                    <span><?php echo Html::escape(AgendaFormat::monthTitle($month->firstOfMonth)); ?></span>
                    <a href="plan-agenda.php?fecha=<?php echo $month->sameDayIn(1); ?>" title="Mes siguiente">&#8250;</a>
                </div>
                <div class="agenda-month">
                    <?php foreach (['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $weekday) { ?>
                        <span class="agenda-month-weekday"><?php echo $weekday; ?></span>
                    <?php } ?>
                    <?php foreach ($month->days() as $day) {
                        $dayDate = $day->format('Y-m-d');
                        $classes = array_filter([
                            $month->isInMonth($day) ? '' : 'outside-month',
                            $dayDate === $today ? 'today' : '',
                            $dayDate === $date ? 'selected' : '',
                            in_array($dayDate, $datesWithEvents, true) ? 'has-events' : '',
                        ]);
                        ?>
                        <a href="plan-agenda.php?fecha=<?php echo $dayDate; ?>" class="<?php echo implode(' ', $classes); ?>"><?php echo $day->format('j'); ?></a>
                    <?php } ?>
                </div>
                <?php if ($date !== $today) { ?>
                    <a class="agenda-go-today" href="plan-agenda.php?fecha=<?php echo $today; ?>">Ir a hoy</a>
                <?php } ?>
            </section>

            <section class="agenda-panel">
                <h3 class="agenda-section-title">Mis eventos</h3>
                <ul class="agenda-counters">
                    <li><strong><?php echo $counts['pending']; ?></strong><span>Pendientes</span></li>
                    <li class="overdue"><strong><?php echo $counts['overdue']; ?></strong><span>Vencidos</span></li>
                    <li><strong><?php echo $counts['total']; ?></strong><span>Total</span></li>
                </ul>
            </section>

            <section class="agenda-panel">
                <h3 class="agenda-section-title">Prioridades</h3>
                <ul class="agenda-legend">
                    <?php foreach ($priorities as $priority) { ?>
                        <li><span class="agenda-dot" style="background:<?php echo Html::escape($priority->color); ?>"></span><?php echo Html::escape($priority->label); ?></li>
                    <?php } ?>
                </ul>
            </section>

            <section class="agenda-panel">
                <h3 class="agenda-section-title">
                    Recordatorios del día
                    <span class="d-flex" style="gap:4px">
                        <a class="agenda-icon-button" href="plan-alertasbusca.php" title="Ver todos los recordatorios">&#8942;</a>
                        <button type="button" class="agenda-icon-button" onclick="newReminder()" title="Nuevo recordatorio">+</button>
                    </span>
                </h3>
                <ul class="agenda-reminders">
                    <?php foreach ($reminders as $reminder) { ?>
                        <li onclick="showReminder(<?php echo Html::escape(json_encode($reminder->id)); ?>)">
                            <?php echo Html::escape($reminder->description); ?><br>
                            <small>Evento: <?php echo Html::escape($reminder->eventDate); ?> · cada <?php echo Html::escape($reminder->frequency); ?></small>
                        </li>
                    <?php } ?>
                    <?php if ($reminders === []) { ?>
                        <li class="agenda-empty">Sin recordatorios activos.</li>
                    <?php } ?>
                </ul>
            </section>
        </aside>

        <section class="agenda-panel agenda-day">
            <header class="agenda-day-header">
                <div>
                    <h2><?php echo Html::escape(AgendaFormat::longDate($date)); ?></h2>
                    <p><?php echo count($dayEvents) === 1 ? '1 evento' : count($dayEvents).' eventos'; ?><?php echo $date === $today ? ' · Hoy' : ''; ?></p>
                </div>
                <nav class="agenda-day-nav">
                    <a href="plan-agenda.php?fecha=<?php echo $selected->modify('-1 day')->format('Y-m-d'); ?>" title="Día anterior">&#8249;</a>
                    <a href="plan-agenda.php?fecha=<?php echo $today; ?>">Hoy</a>
                    <a href="plan-agenda.php?fecha=<?php echo $selected->modify('+1 day')->format('Y-m-d'); ?>" title="Día siguiente">&#8250;</a>
                </nav>
            </header>
            <div class="agenda-day-body" id="agenda-day-body">
                <div class="agenda-grid">
                    <div class="agenda-hours">
                        <?php for ($hour = $layout->firstHour; $hour < $layout->lastHour; $hour++) { ?>
                            <div><?php echo $hour === $layout->firstHour ? '' : Html::escape(date('g a', mktime($hour, 0))); ?></div>
                        <?php } ?>
                    </div>
                    <div class="agenda-column">
                        <?php for ($minutes = $layout->firstHour * 60; $minutes < $layout->lastHour * 60; $minutes += DiaLayout::SLOT_MINUTES) {
                            $slotTime = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
                            ?>
                            <button type="button" class="agenda-slot<?php echo $minutes % 60 === 0 ? ' on-the-hour' : ''; ?>" onclick="newEvent('<?php echo $slotTime; ?>')" title="Nuevo evento a las <?php echo Html::escape(AgendaFormat::twelveHour($slotTime)); ?>"></button>
                        <?php } ?>

                        <?php foreach ($layout->blocks as $block) {
                            $event = $block->event;
                            $priority = $priorities[$event->priorityCode] ?? new ValorDominio('');
                            $width = 100 / $block->lanes;
                            $style = sprintf(
                                '--agenda-event-color:%s; top:calc(var(--agenda-slot-height) * %s + 1px); height:calc(var(--agenda-slot-height) * %s - 2px); left:calc(%s%% + 4px); width:calc(%s%% - 8px);',
                                $priority->color !== '' ? $priority->color : 'var(--agenda-accent)',
                                $layout->slotOffset($block->start),
                                ($block->end - $block->start) / DiaLayout::SLOT_MINUTES,
                                $width * $block->lane,
                                $width
                            );
                            ?>
                            <div class="agenda-event<?php echo $event->isPending ? '' : ' done'; ?>" style="<?php echo Html::escape($style); ?>"
                                onclick="showEvent('<?php echo Html::escape($event->startTime); ?>')"
                                title="<?php echo Html::escape($priority->label.' · '.$event->description); ?>">
                                <strong><?php echo Html::escape($eventTypes[$event->typeCode]->label ?? 'Evento'); ?></strong>
                                <span><?php echo Html::escape(AgendaFormat::twelveHour($event->startTime).' – '.AgendaFormat::twelveHour($event->endTime)); ?></span>
                                <div><?php echo Html::escape($event->description); ?></div>
                            </div>
                        <?php } ?>

                        <?php if ($date === $today && $layout->shows($now)) { ?>
                            <div class="agenda-now" style="top:calc(var(--agenda-slot-height) * <?php echo $layout->slotOffset($now); ?>)"></div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </section>
    </div>
    </div>
    </div>
</body>

</html>
