<?php
/**
 * Goes at the top of the content of a page with the frame of appFrame.php.
 * The first paint waits for #app-top-bar (headerAdmin.php and the end of
 * css/programas.js), which is after the frame, so it never shows without it.
 * With it, the agenda's notices, which are for whoever has a session open.
 *
 * @var string $topBarMarkUrl the app root
 */
use App\Html;
use App\Stylebook\FrameFactory;

?>
<?php if (FrameFactory::isOpen($_SESSION ?? [])) { ?>
<?php /* data-user tells apart who shares the browser, without naming them. */ ?>
<script defer src="<?= Html::escape($topBarMarkUrl) ?>/assets/js/utils/avisos_agenda.js?v=<?= Html::assetVersion(dirname(__DIR__, 3).'/assets/js/utils/avisos_agenda.js') ?>" data-url="<?= Html::escape($topBarMarkUrl) ?>/mipg/procesos/agenda/avisos" data-user="<?= substr(hash('sha256', (string) ($_SESSION['cedulausu'] ?? '')), 0, 12) ?>"></script>
<?php } ?>
<div id="app-top-bar" hidden></div>
